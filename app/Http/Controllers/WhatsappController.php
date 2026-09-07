<?php

namespace App\Http\Controllers;

use App\Jobs\SendWhatsappMessageJob;
use App\Models\AppSetting;
use App\Models\WhatsappLog;
use App\Models\WhatsappSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class WhatsappController extends Controller
{
    /**
     * Muestra el módulo de configuración del Bot de WhatsApp.
     */
    public function index(): View
    {
        $setting = WhatsappSetting::instance();

        return view('pages.whatsapp.index', [
            'title' => 'Configuración WhatsApp',
            'setting' => $setting,
        ]);
    }

    /**
     * Guarda las credenciales de la API Oficial (Canal B).
     */
    public function updateCredentials(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'official_access_token' => ['nullable', 'string'],
            'official_phone_number_id' => ['nullable', 'string', 'max:100'],
            'official_verify_token' => ['nullable', 'string', 'max:255'],
            'whatsapp_cobros_destination' => ['nullable', 'string', 'max:255'],
        ]);

        WhatsappSetting::instance()->update(array_filter($validated, fn ($k) => in_array($k, [
            'official_access_token', 'official_phone_number_id', 'official_verify_token',
        ]), ARRAY_FILTER_USE_KEY));

        if (array_key_exists('whatsapp_cobros_destination', $validated)) {
            AppSetting::updateOrCreate(
                ['key' => 'whatsapp_cobros_destination'],
                ['value' => $validated['whatsapp_cobros_destination']]
            );
            Cache::forget('app_settings');
        }

        return redirect()->route('whatsapp.index')
            ->with('success', 'Credenciales de API y configuración de cobros guardadas correctamente.');
    }

    /**
     * Activa o desactiva un toggle de automatización vía AJAX.
     */
    public function toggleAutomation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'toggle' => ['required', 'in:toggle_payment_reminders,toggle_promise_reminders,toggle_postventa_checkin,toggle_contract_reminders,toggle_auto_menu_response'],
            'value' => ['required', 'boolean'],
        ]);

        $setting = WhatsappSetting::instance();
        $setting->update([$validated['toggle'] => $validated['value']]);

        return response()->json([
            'success' => true,
            'toggle' => $validated['toggle'],
            'value' => $validated['value'],
        ]);
    }

    /**
     * Recibe el estado de conexión actualizado desde el microservicio Node.js.
     * Protegido por el middleware BotApiToken.
     */
    public function updateQrStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:connected,disconnected,connecting'],
        ]);

        $setting = WhatsappSetting::instance();
        $setting->update([
            'qr_connection_status' => $validated['status'],
            'qr_last_connected_at' => $validated['status'] === 'connected' ? now() : $setting->qr_last_connected_at,
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Envía un mensaje de prueba a un número específico.
     */
    public function sendTestMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:8'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        // Limpiamos el número
        $phone = preg_replace('/\D/', '', $validated['phone']);

        // Usamos el mensaje del usuario o uno por defecto
        $message = $validated['message'] ?: "🚀 *Prueba de Conexión Exitosa*\n\nEste es un mensaje de prueba enviado desde tu sistema de Inventario/CRM.\n\n✅ *Estado:* Operativo\n📅 *Fecha:* ".now()->format('d/m/Y H:i');

        try {
            // Despachamos el Job con tipo 'test'
            SendWhatsappMessageJob::dispatch($phone, $message, 'test');

            return response()->json([
                'success' => true,
                'message' => "Mensaje de prueba encolado para {$phone}.",
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al intentar enviar la prueba: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cierra la sesión activa en el microservicio.
     */
    public function logout(): JsonResponse
    {
        $botUrl = config('services.bot.url', 'http://localhost:3000').'/api/bot/logout';
        $botToken = trim((string) config('services.bot.api_token'));

        try {
            $response = Http::withToken($botToken)
                ->timeout(5)
                ->post($botUrl);

            if ($response->successful()) {
                // Forzamos actualización local
                WhatsappSetting::instance()->update(['qr_connection_status' => 'disconnected']);

                return response()->json([
                    'success' => true,
                    'message' => 'Sesión cerrada correctamente.',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'El servidor del bot no pudo procesar el cierre de sesión.',
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de conexión con el bot: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Solicita un código de vinculación por número de teléfono al bot.
     */
    public function requestPairingCode(Request $request): JsonResponse
    {
        $request->validate(['phone' => 'required|string']);

        $botUrl = config('services.bot.url', 'http://localhost:3000').'/api/bot/pairing-code';
        $botToken = trim((string) config('services.bot.api_token'));

        try {
            $response = Http::withToken($botToken)
                ->timeout(20)
                ->post($botUrl, ['phone' => $request->phone]);

            return response()->json($response->json(), $response->status());
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Cancela el proceso de vinculación y vuelve a modo QR.
     */
    public function cancelPairingCode(): JsonResponse
    {
        $botUrl = config('services.bot.url', 'http://localhost:3000').'/api/bot/cancel-pairing';
        $botToken = trim((string) config('services.bot.api_token'));

        try {
            $response = Http::withToken($botToken)
                ->post($botUrl);

            return response()->json($response->json(), $response->status());
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Retorna los últimos logs de envío.
     */
    public function getLogs(): JsonResponse
    {
        $logs = WhatsappLog::orderBy('created_at', 'desc')->limit(10)->get();

        return response()->json($logs);
    }

    /**
     * Retorna el estado actual de la conexión QR (para polling de la UI)
     * e incluye el string Base64 del código QR si el bot lo ha generado.
     */
    public function getQrStatus(): JsonResponse
    {
        $setting = WhatsappSetting::instance();

        $status = $setting->qr_connection_status;
        $qrData = null;

        // Si no está conectado, intentamos traer la imagen del QR viva desde el microservicio
        if ($status !== 'connected') {
            try {
                $botPort = env('BOT_PORT', 3000);
                // Como ambos corren en localhost, apuntamos directo
                $response = Http::timeout(2)->get("http://127.0.0.1:{$botPort}/api/bot/status");

                if ($response->successful()) {
                    $qrData = $response->json('qr');

                    // Opcional: auto-sincronizar estado si el microservicio difiere
                    $nodeStatus = $response->json('status');
                    if ($nodeStatus && $nodeStatus !== $status) {
                        $status = $nodeStatus;
                    }
                }
            } catch (\Exception $e) {
                // Silencioso. El microservicio probablemente está apagado.
                $status = 'disconnected';
            }
        }

        return response()->json([
            'status' => $status,
            'qr_base64' => $qrData,
            'last_connected' => $setting->qr_last_connected_at?->diffForHumans() ?? 'Nunca',
        ]);
    }

    /**
     * Sube y reemplaza el manual PDF único para enviar a los clientes.
     */
    public function uploadManual(Request $request): RedirectResponse
    {
        $request->validate([
            'manual_pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'], // max 10MB
        ]);

        $dir = public_path('manualbot');
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $file = $request->file('manual_pdf');
        $file->move($dir, 'Manual_Plataforma_GPS.pdf');

        return redirect()->route('whatsapp.index')
            ->with('success', 'Manual PDF subido y reemplazado exitosamente.');
    }
}
