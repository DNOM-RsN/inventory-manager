<?php

namespace App\Services;

use App\Models\WhatsappAccount;
use App\Models\WhatsappChat;
use App\Models\WhatsappMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappDispatcherService
{
    public function __construct(
        protected SpintaxParserService $spintaxParser
    ) {}

    /**
     * Selecciona la mejor cuenta activa para despachar el mensaje (Balanceo de Carga Anti-Baneo).
     */
    public function selectOptimalAccount(?int $preferredAccountId = null, string $type = 'qr_baileys'): ?WhatsappAccount
    {
        if ($preferredAccountId) {
            $account = WhatsappAccount::find($preferredAccountId);
            if ($account && $account->is_active && $account->hasAvailableDailyQuota()) {
                return $account;
            }
        }

        // Buscar cuenta activa, conectada y con menor número de envíos hoy (Round-Robin balanceado)
        return WhatsappAccount::where('is_active', true)
            ->where('type', $type)
            ->where('status', 'connected')
            ->whereColumn('sent_today', '<', 'daily_limit')
            ->orderBy('sent_today', 'asc')
            ->orderBy('last_sent_at', 'asc')
            ->first()
            ?? WhatsappAccount::where('is_active', true)->where('is_default', true)->first()
            ?? WhatsappAccount::where('is_active', true)->first();
    }

    /**
     * Envía un mensaje de texto a un número con Spintax y balanceo de cuentas.
     *
     * @param  array<string, mixed>  $variables
     * @return array{success: bool, account_id?: int, message: string, error?: string}
     */
    public function sendTextMessage(
        string $phone,
        string $rawText,
        array $variables = [],
        ?int $preferredAccountId = null,
        string $senderType = 'system_template',
        ?bool $immediate = null
    ): array {
        // 1. Limpieza de número
        $cleanPhone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($cleanPhone, '52') && strlen($cleanPhone) === 12) {
            $cleanPhone = '521'.substr($cleanPhone, 2);
        }

        // Despacho instantáneo para Live Chat, plantillas, credenciales y pruebas manuales
        $isImmediate = $immediate ?? in_array($senderType, ['human_agent', 'system_template', 'test']);

        // 2. Parsear Spintax y variables dinámicas
        $finalMessage = $this->spintaxParser->parse($rawText, $variables);

        // 3. Seleccionar cuenta activa
        $account = $this->selectOptimalAccount($preferredAccountId);

        if (! $account) {
            return [
                'success' => false,
                'message' => $finalMessage,
                'error' => 'No hay cuentas de WhatsApp conectadas con cuota disponible.',
            ];
        }

        // 4. Encontrar o registrar el chat en el CRM
        $chat = WhatsappChat::firstOrCreate(
            [
                'whatsapp_account_id' => $account->id,
                'phone_number' => $cleanPhone,
            ],
            [
                'status' => 'open',
                'ai_enabled' => true,
            ]
        );

        // 5. Despachar según el tipo de cuenta
        if ($account->type === 'official_meta') {
            $result = $this->sendViaMetaApi($account, $cleanPhone, $finalMessage);
        } else {
            $result = $this->sendViaBaileysMicroservice($account, $cleanPhone, $finalMessage, $isImmediate);
        }

        // 6. Guardar mensaje en BD
        $messageRecord = WhatsappMessage::create([
            'whatsapp_chat_id' => $chat->id,
            'whatsapp_account_id' => $account->id,
            'direction' => 'outbound',
            'sender_type' => $senderType,
            'message' => $finalMessage,
            'status' => $result['success'] ? 'sent' : 'failed',
            'error_message' => $result['error'] ?? null,
        ]);

        if ($result['success']) {
            $account->recordSentMessage();
            $chat->update([
                'last_message' => $finalMessage,
                'last_message_at' => now(),
            ]);
        }

        return [
            'success' => $result['success'],
            'account_id' => $account->id,
            'message' => $finalMessage,
            'error' => $result['error'] ?? null,
        ];
    }

    /**
     * Envía el estado de presencia ('composing' o 'paused') a un chat de WhatsApp.
     */
    public function sendChatPresence(string $phone, string $presence = 'composing', ?int $preferredAccountId = null): bool
    {
        $cleanPhone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($cleanPhone, '52') && strlen($cleanPhone) === 12) {
            $cleanPhone = '521'.substr($cleanPhone, 2);
        }

        $account = $this->selectOptimalAccount($preferredAccountId);
        if (! $account || $account->type !== 'qr_baileys') {
            return false;
        }

        $botUrl = config('services.bot.url', 'http://127.0.0.1:3000');
        $botToken = trim((string) config('services.bot.api_token'));
        $endpoint = "{$botUrl}/api/sessions/{$account->session_id}/presence";

        try {
            $response = Http::withToken($botToken)
                ->timeout(3)
                ->post($endpoint, [
                    'phone' => $cleanPhone,
                    'presence' => in_array($presence, ['composing', 'paused']) ? $presence : 'composing',
                ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('[WHATSAPP_PRESENCE] Error enviando presencia a microservicio: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Envía a través del microservicio Baileys.
     */
    protected function sendViaBaileysMicroservice(
        WhatsappAccount $account,
        string $phone,
        string $message,
        bool $immediate = false
    ): array {
        $botUrl = config('services.bot.url', 'http://127.0.0.1:3000');
        $botToken = trim((string) config('services.bot.api_token'));

        $endpoint = "{$botUrl}/api/sessions/{$account->session_id}/send";

        $payload = [
            'phone' => $phone,
            'message' => $message,
        ];

        if ($immediate) {
            $payload['immediate'] = true;
            $payload['skipTyping'] = true;
            $payload['verifyExists'] = false;
        }

        try {
            $response = Http::withToken($botToken)
                ->timeout(12)
                ->post($endpoint, $payload);

            if ($response->successful()) {
                return ['success' => true];
            }

            return [
                'success' => false,
                'error' => $response->json('error') ?? 'Error en microservicio: Status '.$response->status(),
            ];
        } catch (\Throwable $e) {
            Log::channel('daily')->error('Error contactando microservicio Baileys: '.$e->getMessage());

            return [
                'success' => false,
                'error' => 'Error de conexión con el bot: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Envía a través de la API Oficial de Meta (WhatsApp Cloud API).
     */
    protected function sendViaMetaApi(WhatsappAccount $account, string $phone, string $message): array
    {
        $creds = $account->meta_credentials ?? [];
        $token = $creds['official_access_token'] ?? null;
        $phoneNumberId = $creds['official_phone_number_id'] ?? null;

        if (! $token || ! $phoneNumberId) {
            return ['success' => false, 'error' => 'Credenciales de Meta Cloud API no configuradas en esta cuenta.'];
        }

        try {
            $url = "https://graph.facebook.com/v21.0/{$phoneNumberId}/messages";
            $response = Http::withToken($token)
                ->timeout(15)
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $phone,
                    'type' => 'text',
                    'text' => ['body' => $message],
                ]);

            if ($response->successful()) {
                return ['success' => true];
            }

            return ['success' => false, 'error' => $response->json('error.message', 'Error en Meta Cloud API')];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
