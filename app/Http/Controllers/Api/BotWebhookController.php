<?php

namespace App\Http\Controllers\Api;

use App\CrmStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\WhatsappController;
use App\Models\Client;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class BotWebhookController extends Controller
{
    /**
     * Recibe mensajes de texto entrantes desde el microservicio Node.js (Canal A/B).
     * El microservicio llama este endpoint cada vez que un cliente responde.
     */
    public function receiveMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string'],
            'message' => ['required', 'string'],
            'channel' => ['nullable', 'in:qr,official'],
        ]);

        Log::channel('daily')->info('WhatsApp Mensaje Entrante', $validated);

        // Buscar cliente por número de WhatsApp
        $client = Client::where('whatsapp_number', $validated['phone'])->first();

        // Si el mensaje contiene la respuesta del menú de pagos, procesarlo
        if ($client && $this->isPaymentMenuResponse($validated['message'])) {
            // El bot guía al cliente a subir el comprobante — no hay acción automática aquí,
            // el comprobante llegará por receiveMedia()
            return response()->json(['action' => 'await_media', 'client_id' => $client?->id]);
        }

        return response()->json(['action' => 'received', 'client_id' => $client?->id]);
    }

    /**
     * Recibe una imagen/comprobante de pago enviado por el cliente.
     * El microservicio Node.js descarga la foto y la envía aquí en base64 o como URL.
     */
    public function receiveMedia(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string'],
            'media_url' => ['nullable', 'url'],
            'media_b64' => ['nullable', 'string'],
            'media_type' => ['nullable', 'string'],
        ]);

        Log::channel('daily')->info('WhatsApp Comprobante Recibido', ['phone' => $validated['phone']]);

        $client = Client::where('whatsapp_number', $validated['phone'])->first();

        if (! $client) {
            return response()->json(['action' => 'client_not_found'], 200);
        }

        // Guardar el comprobante directamente en public/comprobantes
        $path = null;
        if (! empty($validated['media_b64'])) {
            $decoded = base64_decode($validated['media_b64']);
            $filename = 'comprobantes/'.$client->id.'_'.now()->timestamp.'.jpg';
            $destDir = public_path('comprobantes');
            if (! File::exists($destDir)) {
                File::makeDirectory($destDir, 0777, true, true);
            }
            File::put(public_path($filename), $decoded);
            chmod(public_path($filename), 0644);
            $path = $filename;
        }

        // Crear el registro de pago pendiente de validación
        $payment = Payment::create([
            'client_id' => $client->id,
            'status' => 'comprobante_recibido',
            'voucher_path' => $path,
        ]);

        // Cambiar el estado del cliente a "comprobante_recibido"
        $client->changeStatus(CrmStatus::ComprobanteRecibido, null, 'Comprobante recibido vía WhatsApp');

        return response()->json([
            'action' => 'voucher_saved',
            'payment_id' => $payment->id,
            'client_id' => $client->id,
        ]);
    }

    /**
     * El microservicio actualiza el estado de la conexión QR.
     * Delegamos al WhatsappController para mantener DRY.
     */
    public function updateStatus(Request $request): JsonResponse
    {
        return app(WhatsappController::class)->updateQrStatus($request);
    }

    // ─── Helpers Privados ──────────────────────────────────────────────────────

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
