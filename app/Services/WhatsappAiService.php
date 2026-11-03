<?php

namespace App\Services;

use App\Models\WhatsappChat;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappAiService
{
    /** Cantidad de mensajes recientes a incluir como historial de contexto. */
    protected const HISTORY_LIMIT = 8;

    /** Temperatura conservadora para respuestas factuales (evita alucinaciones). */
    protected const TEMPERATURE = 0.3;

    public function __construct(
        protected SpintaxParserService $spintaxParser
    ) {}

    /**
     * Determina si la IA está activa y tiene credenciales o servidor local configurado.
     */
    public function isEnabled(): bool
    {
        $enabled = (bool) (app_setting('whatsapp_ai_enabled') ?? config('services.whatsapp_ai.enabled', false));
        $provider = app_setting('whatsapp_ai_provider') ?? config('services.whatsapp_ai.provider', 'openai');

        if (! $enabled || $provider === 'none') {
            return false;
        }

        if ($provider === 'ollama') {
            return true;
        }

        $apiKey = app_setting('whatsapp_ai_api_key') ?? config('services.whatsapp_ai.api_key');

        return ! empty($apiKey);
    }

    /**
     * Evalúa si el mensaje del cliente contiene una solicitud explícita de agente humano.
     */
    public function wantsHumanAgent(string $message): bool
    {
        $normalized = mb_strtolower(trim($message));
        $keywords = ['asesor', 'humano', 'persona', 'operador', 'agente', 'representante', 'hablar con alguien'];

        foreach ($keywords as $kw) {
            if (str_contains($normalized, $kw)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detecta si hay un posible bucle de bots (múltiples respuestas consecutivas de la IA sin que el usuario cambie de patrón).
     */
    public function hasLoopRisk(WhatsappChat $chat): bool
    {
        $recentMessages = $chat->messages()
            ->latest('id')
            ->take(5)
            ->get();

        if ($recentMessages->count() < 4) {
            return false;
        }

        $consecutiveBotCount = 0;
        foreach ($recentMessages as $msg) {
            if ($msg->sender_type === 'ai_bot') {
                $consecutiveBotCount++;
            } else {
                break;
            }
        }

        return $consecutiveBotCount >= 4;
    }

    /**
     * Genera una respuesta para el chat entrante.
     *
     * @return array{action: string, response: ?string, reason?: string}
     */
    public function processMessage(WhatsappChat $chat, string $incomingText): array
    {
        // 1. Detección de petición de asesor humano
        if ($this->wantsHumanAgent($incomingText)) {
            $chat->update([
                'ai_enabled' => false,
                'requires_human_attention' => true,
            ]);

            $handoffTemplate = '{Hola|Estimado/a}, {hemos notificado a|te transferimos con} un asesor humano. {En breve|En un momento} se comunicará contigo personalmente.';
            $handoffMessage = $this->spintaxParser->parse($handoffTemplate);

            return [
                'action' => 'human_handoff',
                'response' => $handoffMessage,
            ];
        }

        // 2. Si la IA no está activada en la conversación o en el sistema
        if (! $chat->ai_enabled || ! $this->isEnabled()) {
            return [
                'action' => 'ai_disabled',
                'response' => null,
            ];
        }

        // 3. Control de bucles anti-baneo
        if ($this->hasLoopRisk($chat)) {
            $chat->update(['requires_human_attention' => true]);
            Log::channel('daily')->warning('Posible bucle de IA detectado. Silenciando respuestas automáticas.', [
                'chat_id' => $chat->id,
                'phone' => $chat->phone_number,
            ]);

            return [
                'action' => 'loop_detected',
                'response' => null,
                'reason' => 'Límite de respuestas automáticas consecutivas alcanzado.',
            ];
        }

        // 4. Llamar al proveedor de IA configurado
        $provider = app_setting('whatsapp_ai_provider') ?? config('services.whatsapp_ai.provider', 'openai');

        try {
            $response = match ($provider) {
                'gemini' => $this->callGemini($chat, $incomingText),
                'ollama' => $this->callOllama($chat, $incomingText),
                'openrouter' => $this->callOpenRouter($chat, $incomingText),
                'joingonka' => $this->callJoinGonka($chat, $incomingText),
                default => $this->callOpenAi($chat, $incomingText),
            };

            return [
                'action' => 'ai_generated',
                'response' => $response,
            ];
        } catch (\Throwable $e) {
            Log::channel('daily')->error('Error en servicio de IA para WhatsApp: '.$e->getMessage(), [
                'chat_id' => $chat->id,
            ]);

            $chat->update(['requires_human_attention' => true]);

            return [
                'action' => 'error_fallback',
                'response' => null,
                'reason' => $e->getMessage(),
            ];
        }
    }

    /**
     * Construye el system prompt enriquecido con contexto del negocio y del cliente.
     *
     * Estructura:
     * 1. Instrucciones personalizadas del usuario (system prompt de la UI).
     * 2. Base de conocimiento de la empresa (servicios, precios, horarios, FAQ).
     * 3. Contexto del cliente actual (nombre, estado, contrato, plataforma).
     * 4. Reglas anti-alucinación y formato WhatsApp.
     *
     * @return string System prompt completo listo para enviar al proveedor de IA.
     */
    protected function buildSystemPrompt(WhatsappChat $chat): string
    {
        $userPrompt = app_setting('whatsapp_ai_system_prompt')
            ?? config('services.whatsapp_ai.system_prompt', '');

        $knowledgeBase = app_setting('whatsapp_ai_knowledge_base')
            ?? config('services.whatsapp_ai.knowledge_base', '');

        $sections = [];

        // 1. Instrucciones personalizadas del usuario
        if (! empty(trim($userPrompt))) {
            $sections[] = "=== INSTRUCCIONES DEL NEGOCIO ===\n{$userPrompt}";
        }

        // 2. Base de conocimiento (servicios, precios, FAQ)
        if (! empty(trim($knowledgeBase))) {
            $sections[] = "=== BASE DE CONOCIMIENTO ===\nLa siguiente informacion es VERIFICADA y REAL de la empresa. Usa SOLO esta informacion para responder:\n{$knowledgeBase}";
        }

        // 3. Contexto del cliente actual
        $clientContext = $this->buildClientContext($chat);
        if (! empty($clientContext)) {
            $sections[] = "=== CONTEXTO DEL CLIENTE ACTUAL ===\n{$clientContext}";
        }

        // 4. Reglas estrictas anti-alucinación y formato WhatsApp
        $sections[] = "=== REGLAS OBLIGATORIAS ===\n"
            ."- Respuestas cortas, concretas y directas (maximo 2 a 3 oraciones por mensaje).\n"
            ."- Tono amable, profesional y empatico.\n"
            ."- NUNCA inventes informacion que no este en tu contexto o base de conocimiento.\n"
            ."- NUNCA inventes precios, horarios, direcciones, numeros de telefono ni servicios.\n"
            ."- Si el cliente pregunta algo que NO conoces con certeza, responde exactamente: \"Permiteme verificar esa informacion con nuestro equipo. Un asesor te contactara en breve.\"\n"
            ."- Si el usuario solicita hablar con una persona o asesor humano, invitalo a escribir la palabra ASESOR.\n"
            ."- No repitas saludos si ya hay historial de conversacion.\n"
            .'- Usa el nombre del cliente cuando lo conozcas para personalizar las respuestas.';

        return implode("\n\n", $sections);
    }

    /**
     * Construye el bloque de contexto del cliente a partir de la base de datos.
     *
     * @return string Texto con datos del cliente o cadena vacia si no hay cliente vinculado.
     */
    protected function buildClientContext(WhatsappChat $chat): string
    {
        $chat->loadMissing(['client.contracts.contractType']);

        $client = $chat->client;

        if (! $client) {
            $contactName = $chat->contact_name;

            return $contactName
                ? "Nombre del contacto: {$contactName} (cliente no registrado en el sistema)."
                : 'Cliente no identificado en el sistema.';
        }

        $lines = [];
        $lines[] = "Nombre: {$client->name}";

        if ($client->crm_status) {
            $lines[] = "Estado CRM: {$client->crm_status->value}";
        }

        if ($client->client_type) {
            $lines[] = "Tipo: {$client->client_type}";
        }

        if ($client->platform_username) {
            $lines[] = "Plataforma: Usuario={$client->platform_username}";
        }

        // Contratos activos
        $activeContracts = $client->contracts
            ->where('status', 'active');

        if ($activeContracts->isNotEmpty()) {
            $contractLines = [];
            foreach ($activeContracts as $contract) {
                $typeName = $contract->contractType?->name ?? 'Plan sin tipo';
                $amount = $contract->amount ? number_format($contract->amount, 2) : 'N/A';
                $nextPayment = $contract->next_payment_date?->format('d/m/Y') ?? 'N/A';
                $contractLines[] = "  - {$typeName}: L.{$amount}/mes, proximo pago: {$nextPayment}";
            }
            $lines[] = "Contratos activos:\n".implode("\n", $contractLines);
        }

        if ($client->notes) {
            $lines[] = "Notas internas: {$client->notes}";
        }

        return implode("\n", $lines);
    }

    /**
     * Obtiene los mensajes recientes del historial como array de roles/contenido.
     *
     * @param  string  $assistantRole  Nombre del rol del asistente según el proveedor ('assistant' o 'model').
     * @return array<int, array{role: string, content: string}>
     */
    protected function getHistoryMessages(WhatsappChat $chat, string $assistantRole = 'assistant'): array
    {
        $history = $chat->messages()
            ->latest('id')
            ->take(self::HISTORY_LIMIT)
            ->get()
            ->reverse();

        $messages = [];
        foreach ($history as $msg) {
            $role = ($msg->sender_type === 'client') ? 'user' : $assistantRole;
            $messages[] = ['role' => $role, 'content' => $msg->message];
        }

        return $messages;
    }

    /**
     * Llamada a Ollama local (por ejemplo llama3.2:3b o qwen2.5-coder:3b).
     */
    protected function callOllama(WhatsappChat $chat, string $incomingText): string
    {
        $baseUrl = app_setting('whatsapp_ai_ollama_url')
            ?? config('services.whatsapp_ai.ollama_url', 'http://127.0.0.1:11434');
        $model = app_setting('whatsapp_ai_model')
            ?? config('services.whatsapp_ai.model', 'llama3.2:3b');

        $systemContent = $this->buildSystemPrompt($chat);

        $messages = [
            ['role' => 'system', 'content' => $systemContent],
            ...$this->getHistoryMessages($chat),
            ['role' => 'user', 'content' => $incomingText],
        ];

        $endpoint = rtrim($baseUrl, '/').'/api/chat';

        $response = Http::timeout(45)->post($endpoint, [
            'model' => $model,
            'messages' => $messages,
            'stream' => false,
            'options' => [
                'temperature' => self::TEMPERATURE,
                'num_predict' => 200,
            ],
        ]);

        if ($response->failed()) {
            throw new \RuntimeException('Ollama API Error: '.$response->body());
        }

        return trim($response->json('message.content', ''));
    }

    /**
     * Llamada a OpenAI (por defecto gpt-4o-mini).
     */
    protected function callOpenAi(WhatsappChat $chat, string $incomingText): string
    {
        $apiKey = app_setting('whatsapp_ai_api_key') ?? config('services.whatsapp_ai.api_key');
        $model = app_setting('whatsapp_ai_model') ?? config('services.whatsapp_ai.model', 'gpt-4o-mini');

        $systemContent = $this->buildSystemPrompt($chat);

        $messages = [
            ['role' => 'system', 'content' => $systemContent],
            ...$this->getHistoryMessages($chat),
            ['role' => 'user', 'content' => $incomingText],
        ];

        $response = Http::withToken($apiKey)
            ->timeout(15)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $model,
                'messages' => $messages,
                'temperature' => self::TEMPERATURE,
                'max_tokens' => 200,
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('OpenAI API Error: '.$response->body());
        }

        return trim($response->json('choices.0.message.content', ''));
    }

    /**
     * Llamada a Google Gemini.
     */
    protected function callGemini(WhatsappChat $chat, string $incomingText): string
    {
        $apiKey = app_setting('whatsapp_ai_api_key') ?? config('services.whatsapp_ai.api_key');
        $model = app_setting('whatsapp_ai_model') ?? config('services.whatsapp_ai.model', 'gemini-1.5-flash');

        $systemContent = $this->buildSystemPrompt($chat);

        $contents = [];
        $history = $chat->messages()->latest('id')->take(self::HISTORY_LIMIT)->get()->reverse();
        foreach ($history as $msg) {
            $role = ($msg->sender_type === 'client') ? 'user' : 'model';
            $contents[] = [
                'role' => $role,
                'parts' => [['text' => $msg->message]],
            ];
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $incomingText]],
        ];

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        $response = Http::timeout(15)->post($url, [
            'systemInstruction' => [
                'parts' => [['text' => $systemContent]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => self::TEMPERATURE,
                'maxOutputTokens' => 200,
            ],
        ]);

        if ($response->failed()) {
            throw new \RuntimeException('Gemini API Error: '.$response->body());
        }

        return trim($response->json('candidates.0.content.parts.0.text', ''));
    }

    /**
     * Llamada a OpenRouter (acceso unificado a DeepSeek, Llama 3, Claude, GPT, etc.).
     */
    protected function callOpenRouter(WhatsappChat $chat, string $incomingText): string
    {
        $apiKey = app_setting('whatsapp_ai_api_key') ?? config('services.whatsapp_ai.api_key');
        $model = app_setting('whatsapp_ai_model') ?? config('services.whatsapp_ai.model', 'deepseek/deepseek-chat');

        $systemContent = $this->buildSystemPrompt($chat);

        $messages = [
            ['role' => 'system', 'content' => $systemContent],
            ...$this->getHistoryMessages($chat),
            ['role' => 'user', 'content' => $incomingText],
        ];

        $response = Http::withToken($apiKey)
            ->withHeaders([
                'HTTP-Referer' => config('app.url', 'http://localhost'),
                'X-Title' => config('app.name', 'FuelCheck WhatsApp CRM'),
            ])
            ->timeout(25)
            ->post('https://openrouter.ai/api/v1/chat/completions', [
                'model' => $model,
                'messages' => $messages,
                'temperature' => self::TEMPERATURE,
                'max_tokens' => 200,
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('OpenRouter API Error: '.$response->body());
        }

        return trim($response->json('choices.0.message.content', ''));
    }

    /**
     * Llamada a JoinGonka Gateway (gate.joingonka.ai - red descentralizada de IA).
     */
    protected function callJoinGonka(WhatsappChat $chat, string $incomingText): string
    {
        $apiKey = app_setting('whatsapp_ai_api_key') ?? config('services.whatsapp_ai.api_key');
        $model = app_setting('whatsapp_ai_model') ?? config('services.whatsapp_ai.model', 'zai-org/GLM-5.3-Flash');

        $systemContent = $this->buildSystemPrompt($chat);

        $messages = [
            ['role' => 'system', 'content' => $systemContent],
            ...$this->getHistoryMessages($chat),
            ['role' => 'user', 'content' => $incomingText],
        ];

        $response = Http::withToken($apiKey)
            ->timeout(25)
            ->post('https://gate.joingonka.ai/v1/chat/completions', [
                'model' => $model,
                'messages' => $messages,
                'temperature' => self::TEMPERATURE,
                'max_tokens' => 200,
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('JoinGonka API Error: '.$response->body());
        }

        return trim($response->json('choices.0.message.content', ''));
    }
}
