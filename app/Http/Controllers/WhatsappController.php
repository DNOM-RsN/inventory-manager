<?php

namespace App\Http\Controllers;

use App\Jobs\SendWhatsappMessageJob;
use App\Models\AppSetting;
use App\Models\WhatsappAccount;
use App\Models\WhatsappChat;
use App\Models\WhatsappLog;
use App\Models\WhatsappSetting;
use App\Models\WhatsappTemplate;
use App\Services\SpintaxParserService;
use App\Services\WhatsappDispatcherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WhatsappController extends Controller
{
    /**
     * Muestra el módulo principal del CRM Conecta (WhatsApp Multi-Sesión & IA).
     */
    public function index(): View
    {
        $setting = WhatsappSetting::instance();

        // Si no existen cuentas, migramos o creamos la cuenta por defecto
        if (WhatsappAccount::count() === 0) {
            WhatsappAccount::create([
                'name' => 'Línea Principal (Default)',
                'session_id' => 'default',
                'type' => 'qr_baileys',
                'status' => $setting->qr_connection_status ?? 'disconnected',
                'daily_limit' => 120,
                'is_active' => true,
                'is_default' => true,
            ]);
        }

        $accounts = WhatsappAccount::orderBy('is_default', 'desc')->orderBy('name')->get();
        $templates = WhatsappTemplate::orderBy('title')->get();
        $chats = WhatsappChat::with(['account', 'client'])
            ->orderBy('last_message_at', 'desc')
            ->take(40)
            ->get();

        $aiConfig = [
            'enabled' => (bool) (app_setting('whatsapp_ai_enabled') ?? config('services.whatsapp_ai.enabled', false)),
            'provider' => app_setting('whatsapp_ai_provider') ?? config('services.whatsapp_ai.provider', 'openai'),
            'api_key' => app_setting('whatsapp_ai_api_key') ?? config('services.whatsapp_ai.api_key', ''),
            'model' => app_setting('whatsapp_ai_model') ?? config('services.whatsapp_ai.model', 'gpt-4o-mini'),
            'system_prompt' => app_setting('whatsapp_ai_system_prompt') ?? config('services.whatsapp_ai.system_prompt', ''),
        ];

        return view('pages.whatsapp.index', [
            'title' => 'CRM Conecta WhatsApp',
            'setting' => $setting,
            'accounts' => $accounts,
            'templates' => $templates,
            'chats' => $chats,
            'aiConfig' => $aiConfig,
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

        $phone = preg_replace('/\D/', '', $validated['phone']);
        $message = $validated['message'] ?: "🚀 *Prueba CRM Conecta Exitosa*\n\nEste es un mensaje de prueba enviado desde tu sistema de Inventario/CRM.\n\n✅ *Estado:* Operativo\n📅 *Fecha:* ".now()->format('d/m/Y H:i');

        try {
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

    // ─── GESTIÓN DE CUENTAS MULTI-SESIÓN ─────────────────────────────────────

    public function storeAccount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:qr_baileys,official_meta'],
            'daily_limit' => ['required', 'integer', 'min:10', 'max:1000'],
            'is_default' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $sessionId = 'sess_'.Str::lower(Str::random(10));

        if (! empty($validated['is_default'])) {
            WhatsappAccount::where('is_default', true)->update(['is_default' => false]);
        }

        WhatsappAccount::create([
            'name' => $validated['name'],
            'session_id' => $sessionId,
            'type' => $validated['type'],
            'daily_limit' => $validated['daily_limit'],
            'is_default' => ! empty($validated['is_default']),
            'notes' => $validated['notes'] ?? null,
            'status' => 'disconnected',
        ]);

        return redirect()->route('whatsapp.index')
            ->with('success', "Cuenta '{$validated['name']}' creada exitosamente.");
    }

    public function destroyAccount(WhatsappAccount $account): RedirectResponse
    {
        $botUrl = config('services.bot.url', 'http://localhost:3000');
        $botToken = trim((string) config('services.bot.api_token'));

        // Intentar desconectar en el microservicio
        try {
            Http::withToken($botToken)->timeout(4)->post("{$botUrl}/api/sessions/{$account->session_id}/logout");
        } catch (\Throwable $e) {
        }

        $account->delete();

        return redirect()->route('whatsapp.index')
            ->with('success', 'Cuenta eliminada correctamente.');
    }

    public function startAccountSession(WhatsappAccount $account): JsonResponse
    {
        $botUrl = config('services.bot.url', 'http://localhost:3000');
        $botToken = trim((string) config('services.bot.api_token'));

        try {
            $response = Http::withToken($botToken)
                ->timeout(10)
                ->post("{$botUrl}/api/sessions/{$account->session_id}/start");

            return response()->json($response->json(), $response->status());
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Error al contactar microservicio: '.$e->getMessage()], 500);
        }
    }

    public function getAccountStatus(WhatsappAccount $account): JsonResponse
    {
        $botUrl = config('services.bot.url', 'http://localhost:3000');
        $botToken = trim((string) config('services.bot.api_token'));

        try {
            $response = Http::withToken($botToken)
                ->timeout(4)
                ->get("{$botUrl}/api/sessions/{$account->session_id}/status");

            if ($response->successful()) {
                $status = $response->json('status', 'disconnected');
                $phone = $response->json('phone');

                if ($status !== $account->status || ($phone && $phone !== $account->phone_number)) {
                    $account->update([
                        'status' => $status,
                        'phone_number' => $phone ?? $account->phone_number,
                        'last_connected_at' => $status === 'connected' ? now() : $account->last_connected_at,
                    ]);
                }

                return response()->json($response->json());
            }

            return response()->json([
                'status' => $account->status,
                'qr' => null,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => $account->status,
                'qr' => null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function requestAccountPairingCode(Request $request, WhatsappAccount $account): JsonResponse
    {
        $request->validate(['phone' => 'required|string']);

        $botUrl = config('services.bot.url', 'http://localhost:3000');
        $botToken = trim((string) config('services.bot.api_token'));

        try {
            $response = Http::withToken($botToken)
                ->timeout(20)
                ->post("{$botUrl}/api/sessions/{$account->session_id}/pairing-code", [
                    'phone' => $request->phone,
                ]);

            return response()->json($response->json(), $response->status());
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function logoutAccount(WhatsappAccount $account): JsonResponse
    {
        $botUrl = config('services.bot.url', 'http://localhost:3000');
        $botToken = trim((string) config('services.bot.api_token'));

        try {
            $response = Http::withToken($botToken)
                ->timeout(8)
                ->post("{$botUrl}/api/sessions/{$account->session_id}/logout");

            $account->update(['status' => 'disconnected']);

            return response()->json($response->json(), $response->status());
        } catch (\Throwable $e) {
            $account->update(['status' => 'disconnected']);

            return response()->json(['success' => true]);
        }
    }

    // ─── GESTIÓN DE PLANTILLAS SPINTAX ───────────────────────────────────────

    public function storeTemplate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'category' => ['required', 'in:payment_reminder,contract,welcome,general,marketing'],
            'content' => ['required', 'string', 'max:2500'],
        ]);

        $spintax = app(SpintaxParserService::class);
        $variables = $spintax->extractVariables($validated['content']);

        WhatsappTemplate::create([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'content' => $validated['content'],
            'variables' => $variables,
            'is_active' => true,
        ]);

        return redirect()->route('whatsapp.index')
            ->with('success', "Plantilla '{$validated['title']}' creada correctamente.");
    }

    public function updateTemplate(Request $request, WhatsappTemplate $template): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'category' => ['required', 'in:payment_reminder,contract,welcome,general,marketing'],
            'content' => ['required', 'string', 'max:2500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $spintax = app(SpintaxParserService::class);
        $variables = $spintax->extractVariables($validated['content']);

        $template->update([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'content' => $validated['content'],
            'variables' => $variables,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('whatsapp.index')
            ->with('success', "Plantilla '{$template->title}' actualizada correctamente.");
    }

    public function destroyTemplate(WhatsappTemplate $template): RedirectResponse
    {
        $template->delete();

        return redirect()->route('whatsapp.index')
            ->with('success', 'Plantilla eliminada correctamente.');
    }

    public function previewTemplate(Request $request, SpintaxParserService $spintax): JsonResponse
    {
        $request->validate([
            'content' => 'required|string',
        ]);

        $mockVariables = [
            'cliente' => 'Darwin Martínez',
            'fecha' => now()->format('d/m/Y'),
            'monto' => 'L. 850.00',
            'placa' => 'HAB-1234',
            'dispositivo' => 'FMC130',
        ];

        $variants = $spintax->generateVariants($request->content, 4, $mockVariables);

        return response()->json([
            'success' => true,
            'variants' => $variants,
        ]);
    }

    // ─── CONFIGURACIÓN DE IA ─────────────────────────────────────────────────

    public function updateAiSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'whatsapp_ai_enabled' => ['nullable', 'boolean'],
            'whatsapp_ai_provider' => ['required', 'in:openai,gemini,none'],
            'whatsapp_ai_api_key' => ['nullable', 'string', 'max:255'],
            'whatsapp_ai_model' => ['nullable', 'string', 'max:100'],
            'whatsapp_ai_system_prompt' => ['nullable', 'string', 'max:3000'],
        ]);

        AppSetting::updateOrCreate(
            ['key' => 'whatsapp_ai_enabled'],
            ['value' => ! empty($validated['whatsapp_ai_enabled']) ? '1' : '0']
        );
        AppSetting::updateOrCreate(
            ['key' => 'whatsapp_ai_provider'],
            ['value' => $validated['whatsapp_ai_provider']]
        );
        if (! empty($validated['whatsapp_ai_api_key'])) {
            AppSetting::updateOrCreate(
                ['key' => 'whatsapp_ai_api_key'],
                ['value' => $validated['whatsapp_ai_api_key']]
            );
        }
        AppSetting::updateOrCreate(
            ['key' => 'whatsapp_ai_model'],
            ['value' => $validated['whatsapp_ai_model'] ?: 'gpt-4o-mini']
        );
        AppSetting::updateOrCreate(
            ['key' => 'whatsapp_ai_system_prompt'],
            ['value' => $validated['whatsapp_ai_system_prompt'] ?: '']
        );

        Cache::forget('app_settings');

        return redirect()->route('whatsapp.index')
            ->with('success', 'Configuración de Inteligencia Artificial guardada exitosamente.');
    }

    // ─── LIVE CHAT CRM ───────────────────────────────────────────────────────

    public function getChatsList(): JsonResponse
    {
        $chats = WhatsappChat::with(['account', 'client'])
            ->orderBy('last_message_at', 'desc')
            ->take(50)
            ->get();

        return response()->json($chats);
    }

    public function getChatMessages(WhatsappChat $chat): JsonResponse
    {
        $chat->update(['unread_count' => 0]);

        $messages = $chat->messages()
            ->orderBy('created_at', 'asc')
            ->take(50)
            ->get();

        return response()->json([
            'chat' => $chat->load(['client', 'account']),
            'messages' => $messages,
        ]);
    }

    public function sendChatReply(Request $request, WhatsappChat $chat, WhatsappDispatcherService $dispatcher): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $result = $dispatcher->sendTextMessage(
            phone: $chat->phone_number,
            rawText: $validated['message'],
            preferredAccountId: $chat->whatsapp_account_id,
            senderType: 'human_agent'
        );

        return response()->json($result);
    }

    public function toggleChatAi(WhatsappChat $chat): JsonResponse
    {
        $chat->update([
            'ai_enabled' => ! $chat->ai_enabled,
            'requires_human_attention' => false,
        ]);

        return response()->json([
            'success' => true,
            'ai_enabled' => $chat->ai_enabled,
        ]);
    }

    // ─── COMPATIBILIDAD CON SISTEMA PREVIO ───────────────────────────────────

    public function logout(): JsonResponse
    {
        $botUrl = config('services.bot.url', 'http://localhost:3000').'/api/bot/logout';
        $botToken = trim((string) config('services.bot.api_token'));

        try {
            $response = Http::withToken($botToken)->timeout(5)->post($botUrl);
            WhatsappSetting::instance()->update(['qr_connection_status' => 'disconnected']);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function requestPairingCode(Request $request): JsonResponse
    {
        $request->validate(['phone' => 'required|string']);
        $botUrl = config('services.bot.url', 'http://localhost:3000').'/api/bot/pairing-code';
        $botToken = trim((string) config('services.bot.api_token'));

        try {
            $response = Http::withToken($botToken)->timeout(20)->post($botUrl, ['phone' => $request->phone]);

            return response()->json($response->json(), $response->status());
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function cancelPairingCode(): JsonResponse
    {
        $botUrl = config('services.bot.url', 'http://localhost:3000').'/api/bot/cancel-pairing';
        $botToken = trim((string) config('services.bot.api_token'));

        try {
            $response = Http::withToken($botToken)->post($botUrl);

            return response()->json($response->json(), $response->status());
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getLogs(): JsonResponse
    {
        $logs = WhatsappLog::orderBy('created_at', 'desc')->limit(10)->get();

        return response()->json($logs);
    }

    public function getQrStatus(): JsonResponse
    {
        $defaultAccount = WhatsappAccount::where('is_default', true)->first() ?? WhatsappAccount::first();
        if ($defaultAccount) {
            return $this->getAccountStatus($defaultAccount);
        }

        $setting = WhatsappSetting::instance();

        return response()->json([
            'status' => $setting->qr_connection_status,
            'qr_base64' => null,
            'last_connected' => $setting->qr_last_connected_at?->diffForHumans() ?? 'Nunca',
        ]);
    }

    public function uploadManual(Request $request): RedirectResponse
    {
        $request->validate([
            'manual_pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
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
