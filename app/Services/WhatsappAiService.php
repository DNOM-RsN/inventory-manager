<?php

namespace App\Services;

use App\Models\WhatsappChat;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappAiService
{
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
     * Llamada a Ollama local (por ejemplo llama3.2:3b o qwen2.5-coder:3b).
     */
    protected function callOllama(WhatsappChat $chat, string $incomingText): string
    {
        $baseUrl = app_setting('whatsapp_ai_ollama_url')
            ?? config('services.whatsapp_ai.ollama_url', 'http://127.0.0.1:11434');
        $model = app_setting('whatsapp_ai_model')
            ?? config('services.whatsapp_ai.model', 'llama3.2:3b');
        $systemPrompt = app_setting('whatsapp_ai_system_prompt')
            ?? config('services.whatsapp_ai.system_prompt', '');

        $systemContent = $systemPrompt."\nInstrucciones clave para WhatsApp:\n- Respuestas cortas, concretas y directas (máximo 2 a 3 oraciones).\n- Si el usuario solicita hablar con una persona o asesor humano, invítalo a escribir 'ASESOR'.\n- Tono amable y profesional.";

        $messages = [
            ['role' => 'system', 'content' => $systemContent],
        ];

        // Historial reciente de contexto (últimos 4 mensajes)
        $history = $chat->messages()->latest('id')->take(4)->get()->reverse();
        foreach ($history as $msg) {
            $role = ($msg->sender_type === 'client') ? 'user' : 'assistant';
            $messages[] = ['role' => $role, 'content' => $msg->message];
        }

        $messages[] = ['role' => 'user', 'content' => $incomingText];

        $endpoint = rtrim($baseUrl, '/').'/api/chat';

        $response = Http::timeout(45)->post($endpoint, [
            'model' => $model,
            'messages' => $messages,
            'stream' => false,
            'options' => [
                'temperature' => 0.7,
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
        $systemPrompt = app_setting('whatsapp_ai_system_prompt') ?? config('services.whatsapp_ai.system_prompt');

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt."\nInstrucciones para WhatsApp:\n- Respuestas cortas (máximo 2 a 3 oraciones).\n- Tono profesional, cálido y empático.\n- Si te preguntan algo fuera de tu alcance o insisten en hablar con una persona, invítalos a escribir 'ASESOR'."],
        ];

        // Añadir los últimos 4 mensajes como historial de contexto
        $history = $chat->messages()->latest('id')->take(4)->get()->reverse();
        foreach ($history as $msg) {
            $role = ($msg->sender_type === 'client') ? 'user' : 'assistant';
            $messages[] = ['role' => $role, 'content' => $msg->message];
        }

        $messages[] = ['role' => 'user', 'content' => $incomingText];

        $response = Http::withToken($apiKey)
            ->timeout(15)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $model,
                'messages' => $messages,
                'temperature' => 0.7,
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
        $systemPrompt = app_setting('whatsapp_ai_system_prompt') ?? config('services.whatsapp_ai.system_prompt');

        $contents = [];
        $history = $chat->messages()->latest('id')->take(4)->get()->reverse();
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
                'parts' => [['text' => $systemPrompt."\nRespuestas breves para WhatsApp (máximo 3 oraciones)."]],
            ],
            'contents' => $contents,
        ]);

        if ($response->failed()) {
            throw new \RuntimeException('Gemini API Error: '.$response->body());
        }

        return trim($response->json('candidates.0.content.parts.0.text', ''));
    }
}
