<?php

namespace App\Http\Controllers\Api;

use App\CrmStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\WhatsappController;
use App\Jobs\ProcessIncomingWhatsappMessageJob;
use App\Models\Client;
use App\Models\Payment;
use App\Models\WhatsappAccount;
use App\Models\WhatsappChat;
use App\Models\WhatsappMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class BotWebhookController extends Controller
{
    /**
     * Recibe mensajes de texto entrantes desde el microservicio Node.js (Canal A/B).
     */
    public function receiveMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string'],
            'message' => ['required', 'string'],
            'session_id' => ['nullable', 'string'],
            'contact_name' => ['nullable', 'string'],
            'channel' => ['nullable', 'string'],
        ]);

        Log::channel('daily')->info('WhatsApp Mensaje Entrante', $validated);

        // 1. Identificar cuenta de WhatsApp
        $account = null;
        if (! empty($validated['session_id'])) {
            $account = WhatsappAccount::where('session_id', $validated['session_id'])->first();
        }
        if (! $account) {
            $account = WhatsappAccount::where('is_default', true)->first() ?? WhatsappAccount::first();
        }

        // 2. Buscar cliente en CRM
        $cleanPhone = preg_replace('/\D/', '', $validated['phone']);
        $client = Client::where('whatsapp_number', $validated['phone'])
            ->orWhere('whatsapp_number', $cleanPhone)
            ->orWhere('phone', $validated['phone'])
            ->orWhere('phone', $cleanPhone)
            ->first();

        if (! $client && ! empty($validated['contact_name'])) {
            $client = Client::where('name', $validated['contact_name'])
                ->orWhere('name', 'like', '%'.$validated['contact_name'].'%')
                ->first();
        }

        // 3. Registrar o actualizar el Chat (reusar chat del cliente si ya existe para evitar chats duplicados por LID)
        $chat = null;
        if ($client) {
            $chat = WhatsappChat::where('whatsapp_account_id', $account?->id)
                ->where('client_id', $client->id)
                ->first();
        }

        if (! $chat) {
            $chat = WhatsappChat::firstOrCreate(
                [
                    'whatsapp_account_id' => $account?->id,
                    'phone_number' => $cleanPhone,
                ],
                [
                    'client_id' => $client?->id,
                    'contact_name' => $validated['contact_name'] ?? $client?->name,
                    'status' => 'open',
                    'ai_enabled' => true,
                ]
            );
        }

        $chat->increment('unread_count');
        $chat->update([
            'last_message' => $validated['message'],
            'last_message_at' => now(),
            'client_id' => $client?->id ?? $chat->client_id,
        ]);

        // 4. Guardar mensaje entrante
        WhatsappMessage::create([
            'whatsapp_chat_id' => $chat->id,
            'whatsapp_account_id' => $account?->id,
            'direction' => 'inbound',
            'sender_type' => 'client',
            'message' => $validated['message'],
            'status' => 'delivered',
        ]);

        // 5. Si es flujo de menú de pagos, guiar a comprobante
        if ($client && $this->isPaymentMenuResponse($validated['message'])) {
            return response()->json(['action' => 'await_media', 'client_id' => $client->id]);
        }

        // 6. Despachar Job para IA / Auto-Respuesta / Human-Delay
        ProcessIncomingWhatsappMessageJob::dispatch($chat->id, $validated['message'])
            ->delay(now()->addSeconds(rand(2, 4)));

        return response()->json([
            'action' => 'received',
            'chat_id' => $chat->id,
            'client_id' => $client?->id,
        ]);
    }

    /**
     * Recibe una imagen/comprobante de pago enviado por el cliente.
     */
    public function receiveMedia(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string'],
            'session_id' => ['nullable', 'string'],
            'media_url' => ['nullable', 'url'],
            'media_b64' => ['nullable', 'string'],
            'media_type' => ['nullable', 'string'],
            'contact_name' => ['nullable', 'string'],
        ]);

        Log::channel('daily')->info('WhatsApp Comprobante Recibido', ['phone' => $validated['phone']]);

        $cleanPhone = preg_replace('/\D/', '', $validated['phone']);
        $client = Client::where('whatsapp_number', $validated['phone'])
            ->orWhere('whatsapp_number', $cleanPhone)
            ->orWhere('phone', $validated['phone'])
            ->orWhere('phone', $cleanPhone)
            ->first();

        $account = null;
        if (! empty($validated['session_id'])) {
            $account = WhatsappAccount::where('session_id', $validated['session_id'])->first();
        }

        // Guardar el comprobante directamente en public/comprobantes
        $path = null;
        if (! empty($validated['media_b64'])) {
            $decoded = base64_decode($validated['media_b64']);
            $clientIdentifier = 'anon';
            if ($client) {
                $clientIdentifier = $client->id;
            }
            $filename = 'comprobantes/'.$clientIdentifier.'_'.now()->timestamp.'.jpg';
            $destDir = public_path('comprobantes');
            if (! File::exists($destDir)) {
                File::makeDirectory($destDir, 0777, true, true);
            }
            File::put(public_path($filename), $decoded);
            chmod(public_path($filename), 0644);
            $path = $filename;
        }

        if ($client) {
            $payment = Payment::create([
                'client_id' => $client->id,
                'status' => 'comprobante_recibido',
                'voucher_path' => $path,
            ]);

            $client->changeStatus(CrmStatus::ComprobanteRecibido, null, 'Comprobante recibido vía WhatsApp');
        }

        // Registrar en el chat
        $chat = WhatsappChat::firstOrCreate(
            [
                'whatsapp_account_id' => $account?->id,
                'phone_number' => $cleanPhone,
            ],
            [
                'client_id' => $client?->id,
                'contact_name' => $validated['contact_name'] ?? $client?->name,
                'status' => 'open',
            ]
        );

        WhatsappMessage::create([
            'whatsapp_chat_id' => $chat->id,
            'whatsapp_account_id' => $account?->id,
            'direction' => 'inbound',
            'sender_type' => 'client',
            'message' => '[Imagen / Comprobante]',
            'media_type' => 'image',
            'media_url' => $path,
            'status' => 'delivered',
        ]);

        return response()->json([
            'action' => 'voucher_saved',
            'client_id' => $client?->id,
        ]);
    }

    /**
     * Actualiza el estado de conexión del bot y de la sesión específica.
     */
    public function updateStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string'],
            'session_id' => ['nullable', 'string'],
            'phone' => ['nullable', 'string'],
        ]);

        if (! empty($validated['session_id'])) {
            $account = WhatsappAccount::where('session_id', $validated['session_id'])->first();
            if ($account) {
                $account->update([
                    'status' => $validated['status'],
                    'phone_number' => $validated['phone'] ?? $account->phone_number,
                    'last_connected_at' => $validated['status'] === 'connected' ? now() : $account->last_connected_at,
                ]);
            }
        }

        return app(WhatsappController::class)->updateQrStatus($request);
    }

    /**
     * Detecta si el mensaje es una respuesta al menú de pagos del bot.
     */
    private function isPaymentMenuResponse(string $message): bool
    {
        $keywords = ['pago', 'pagos', '2', 'comprobante', 'voucher'];
        $lower = strtolower(trim($message));

        foreach ($keywords as $keyword) {
            if (str_contains($lower, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
