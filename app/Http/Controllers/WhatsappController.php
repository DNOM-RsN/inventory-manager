<?php

namespace App\Http\Controllers;

use App\CrmStatus;
use App\Jobs\SendWhatsappMessageJob;
use App\Models\AppSetting;
use App\Models\Client;
use App\Models\WhatsappAccount;
use App\Models\WhatsappChat;
use App\Models\WhatsappFollowup;
use App\Models\WhatsappLog;
use App\Models\WhatsappSetting;
use App\Models\WhatsappTemplate;
use App\Services\SpintaxParserService;
use App\Services\WhatsappDispatcherService;
use Carbon\Carbon;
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
            'knowledge_base' => app_setting('whatsapp_ai_knowledge_base') ?? config('services.whatsapp_ai.knowledge_base', ''),
            'ollama_url' => app_setting('whatsapp_ai_ollama_url') ?? config('services.whatsapp_ai.ollama_url', 'http://127.0.0.1:11434'),
        ];

        $crmStatuses = CrmStatus::cases();
        $promotions = $templates->where('category', 'marketing')->values();
        $followups = WhatsappFollowup::with(['chat', 'client'])
            ->orderBy('scheduled_at', 'desc')
            ->take(30)
            ->get();

        $credentialsTemplate = $templates->firstWhere('title', WhatsappTemplate::CREDENTIALS_TITLE)?->content
            ?? WhatsappTemplate::defaultCredentialsContent();

        $platformDefaults = [
            'company' => app_setting('platform_default_company', 'fleet.fcg'),
            'platform' => app_setting('platform_default_name', 'GPS Control'),
            'pc_url' => app_setting('platform_default_pc_url', ''),
            'mobile_url' => app_setting('platform_default_mobile_url', ''),
        ];

        return view('pages.whatsapp.index', [
            'title' => 'CRM Conecta WhatsApp',
            'setting' => $setting,
            'accounts' => $accounts,
            'templates' => $templates,
            'chats' => $chats,
            'aiConfig' => $aiConfig,
            'crmStatuses' => $crmStatuses,
            'promotions' => $promotions,
            'followups' => $followups,
            'credentialsTemplate' => $credentialsTemplate,
            'platformDefaults' => $platformDefaults,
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
        $message = $validated['message'] ?: "*Prueba CRM Conecta Exitosa*\n\nEste es un mensaje de prueba enviado desde el sistema de Monitoreo GPS / CRM.\n\n*Estado:* Operativo\n*Fecha:* ".now()->format('d/m/Y H:i');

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
            'whatsapp_ai_provider' => ['required', 'in:openai,gemini,ollama,openrouter,joingonka,none'],
            'whatsapp_ai_api_key' => ['nullable', 'string', 'max:255'],
            'whatsapp_ai_model' => ['nullable', 'string', 'max:100'],
            'whatsapp_ai_system_prompt' => ['nullable', 'string', 'max:3000'],
            'whatsapp_ai_knowledge_base' => ['nullable', 'string', 'max:5000'],
            'whatsapp_ai_ollama_url' => ['nullable', 'string', 'max:255'],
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
        if (array_key_exists('whatsapp_ai_system_prompt', $validated)) {
            AppSetting::updateOrCreate(
                ['key' => 'whatsapp_ai_system_prompt'],
                ['value' => $validated['whatsapp_ai_system_prompt'] ?: '']
            );
        }
        if (array_key_exists('whatsapp_ai_knowledge_base', $validated)) {
            AppSetting::updateOrCreate(
                ['key' => 'whatsapp_ai_knowledge_base'],
                ['value' => $validated['whatsapp_ai_knowledge_base'] ?: '']
            );
        }
        if (array_key_exists('whatsapp_ai_ollama_url', $validated)) {
            AppSetting::updateOrCreate(
                ['key' => 'whatsapp_ai_ollama_url'],
                ['value' => $validated['whatsapp_ai_ollama_url'] ?: 'http://127.0.0.1:11434']
            );
        }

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
            ->orderBy('id', 'asc')
            ->take(100)
            ->get();

        $followups = $chat->followups()
            ->whereIn('status', ['pending', 'sent'])
            ->orderBy('scheduled_at', 'asc')
            ->get();

        return response()->json([
            'chat' => $chat->load(['client', 'account']),
            'messages' => $messages,
            'followups' => $followups,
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

    public function sendChatTyping(Request $request, WhatsappChat $chat, WhatsappDispatcherService $dispatcher): JsonResponse
    {
        $validated = $request->validate([
            'presence' => ['nullable', 'string', 'in:composing,paused'],
        ]);

        $presence = $validated['presence'] ?? 'composing';

        $success = $dispatcher->sendChatPresence(
            phone: $chat->phone_number,
            presence: $presence,
            preferredAccountId: $chat->whatsapp_account_id
        );

        return response()->json(['success' => $success]);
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

    public function toggleChatStatus(WhatsappChat $chat): JsonResponse
    {
        $newStatus = $chat->status === 'closed' ? 'open' : 'closed';
        $chat->update(['status' => $newStatus]);

        return response()->json([
            'success' => true,
            'status' => $newStatus,
            'message' => $newStatus === 'closed' ? 'Conversación marcada como cerrada.' : 'Conversación reabierta.',
        ]);
    }

    // ─── CRMCC REGISTRO Y GESTIÓN DE CLIENTES EN CHAT ────────────────────────

    public function createAndAssignClient(Request $request, WhatsappChat $chat): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'client_type' => ['required', 'in:personal,empresarial'],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'whatsapp_number' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'crm_status' => ['nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = CrmStatus::tryFrom($validated['crm_status'] ?? '') ?? CrmStatus::Prospecto;

        $client = Client::create([
            'name' => $validated['name'],
            'client_type' => $validated['client_type'],
            'tax_id' => $validated['tax_id'] ?? null,
            'phone' => $validated['phone'] ?? $chat->phone_number,
            'whatsapp_number' => $validated['whatsapp_number'] ?? $chat->phone_number,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'crm_status' => $status,
            'notes' => $validated['notes'] ?? null,
            'is_active' => true,
        ]);

        $chat->update([
            'client_id' => $client->id,
            'contact_name' => $client->name,
        ]);

        return response()->json([
            'success' => true,
            'client' => $client,
            'chat' => $chat->load(['client', 'account']),
            'message' => "Cliente '{$client->name}' registrado y vinculado exitosamente en el CRM.",
        ]);
    }

    public function assignExistingClient(Request $request, WhatsappChat $chat): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
        ]);

        $client = Client::findOrFail($validated['client_id']);

        $chat->update([
            'client_id' => $client->id,
            'contact_name' => $client->name,
        ]);

        return response()->json([
            'success' => true,
            'client' => $client,
            'chat' => $chat->load(['client', 'account']),
            'message' => "Cliente '{$client->name}' vinculado exitosamente.",
        ]);
    }

    public function updateClientCrmStatus(Request $request, Client $client): JsonResponse
    {
        $validated = $request->validate([
            'crm_status' => ['required', 'string'],
        ]);

        $status = CrmStatus::tryFrom($validated['crm_status']);
        if (! $status) {
            return response()->json(['error' => 'Estado de CRM inválido'], 422);
        }

        $client->update(['crm_status' => $status]);

        return response()->json([
            'success' => true,
            'crm_status' => $status->value,
            'label' => $status->label(),
            'message' => "Estado de cliente actualizado a '{$status->label()}'.",
        ]);
    }

    public function updateClient(Request $request, Client $client): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'client_type' => ['required', 'in:personal,empresarial'],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'whatsapp_number' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'crm_status' => ['nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! empty($validated['crm_status'])) {
            $validated['crm_status'] = CrmStatus::tryFrom($validated['crm_status']) ?? $client->crm_status;
        }

        $client->update($validated);

        // Actualizar el nombre del contacto en los chats asociados
        WhatsappChat::where('client_id', $client->id)->update([
            'contact_name' => $client->name,
        ]);

        return response()->json([
            'success' => true,
            'client' => $client,
            'message' => "Datos de '{$client->name}' actualizados correctamente en la base de datos.",
        ]);
    }

    /**
     * Guarda las credenciales de plataforma GPS y los accesos directos en la ficha del cliente.
     */
    public function saveClientCredentials(Request $request, Client $client): JsonResponse
    {
        $validated = $request->validate([
            'platform_username' => ['required', 'string', 'max:255'],
            'platform_password' => ['required', 'string', 'max:255'],
            'platform_direct_pc_link' => ['nullable', 'string', 'max:2000'],
            'platform_direct_mobile_link' => ['nullable', 'string', 'max:2000'],
        ]);

        $client->update($validated);

        return response()->json([
            'success' => true,
            'client' => $client->fresh(),
            'message' => "Credenciales guardadas en la ficha de '{$client->name}'.",
        ]);
    }

    // ─── CRMCC SEGUIMIENTOS PROGRAMADOS & DOBLE INTERACCIÓN ──────────────────

    public function scheduleFollowup(Request $request, WhatsappChat $chat): JsonResponse
    {
        $validated = $request->validate([
            'scheduled_at' => ['required', 'date'],
            'message' => ['required', 'string', 'max:2000'],
            'type' => ['nullable', 'string', 'max:50'],
            'step_number' => ['nullable', 'integer', 'min:1', 'max:10'],
            'is_automated' => ['nullable', 'boolean'],
        ]);

        $followup = WhatsappFollowup::create([
            'whatsapp_chat_id' => $chat->id,
            'client_id' => $chat->client_id,
            'whatsapp_account_id' => $chat->whatsapp_account_id,
            'created_by' => auth()->id(),
            'scheduled_at' => Carbon::parse($validated['scheduled_at']),
            'message' => $validated['message'],
            'step_number' => $validated['step_number'] ?? 1,
            'type' => $validated['type'] ?? 'interest_followup',
            'is_automated' => $request->boolean('is_automated', true),
            'status' => 'pending',
        ]);

        if ($chat->client) {
            $chat->client->update(['last_followup_at' => now()]);
        }

        return response()->json([
            'success' => true,
            'followup' => $followup,
            'message' => 'Seguimiento programado correctamente.',
        ]);
    }

    public function scheduleDoubleFollowup(Request $request, WhatsappChat $chat): JsonResponse
    {
        $validated = $request->validate([
            'hours_step1' => ['nullable', 'integer', 'min:1', 'max:168'],
            'hours_step2' => ['nullable', 'integer', 'min:2', 'max:336'],
            'message_step1' => ['nullable', 'string', 'max:2000'],
            'message_step2' => ['nullable', 'string', 'max:2000'],
        ]);

        $hours1 = (int) ($validated['hours_step1'] ?? 24);
        $hours2 = (int) ($validated['hours_step2'] ?? 48);

        $defaultMsg1 = ! empty($validated['message_step1']) ? $validated['message_step1'] : '{Hola|Buen día} {cliente}, {un gusto saludarte de nuevo|espero te encuentres muy bien}. {Te escribo para saber si pudiste revisar la información|Quería consultarte si tienes alguna duda sobre el plan de rastreo GPS} que conversamos previamente. {Con gusto te puedo aclarar cualquier detalle o coordinar una prueba.|Quedo a tu total disposición.}';

        $defaultMsg2 = ! empty($validated['message_step2']) ? $validated['message_step2'] : '{Hola|Estimado/a} {cliente}, {te saludo nuevamente|un placer saludarte}. {Solo pasaba a recordarte que los cupos promocionales con descuento que vimos están por finalizar.|Queremos asegurarnos de que no pierdas el precio especial reservado para tu vehículo.} {¿Te gustaría que dejemos programada tu instalación esta semana?|¿Procedemos con la activación de tu servicio?}';

        $f1 = WhatsappFollowup::create([
            'whatsapp_chat_id' => $chat->id,
            'client_id' => $chat->client_id,
            'whatsapp_account_id' => $chat->whatsapp_account_id,
            'created_by' => auth()->id(),
            'scheduled_at' => now()->addHours($hours1),
            'message' => $defaultMsg1,
            'step_number' => 1,
            'type' => 'interest_followup',
            'is_automated' => true,
            'status' => 'pending',
            'notes' => "Paso 1 de secuencia doble (+{$hours1}h)",
        ]);

        $f2 = WhatsappFollowup::create([
            'whatsapp_chat_id' => $chat->id,
            'client_id' => $chat->client_id,
            'whatsapp_account_id' => $chat->whatsapp_account_id,
            'created_by' => auth()->id(),
            'scheduled_at' => now()->addHours($hours2),
            'message' => $defaultMsg2,
            'step_number' => 2,
            'type' => 'interest_followup',
            'is_automated' => true,
            'status' => 'pending',
            'notes' => "Paso 2 de secuencia doble (+{$hours2}h)",
        ]);

        if ($chat->client) {
            $chat->client->update(['last_followup_at' => now()]);
        }

        return response()->json([
            'success' => true,
            'followups' => [$f1, $f2],
            'message' => 'Secuencia de doble interacción programada exitosamente (Paso 1 en 24h y Paso 2 en 48h).',
        ]);
    }

    public function cancelFollowup(WhatsappFollowup $followup): JsonResponse
    {
        $followup->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Seguimiento cancelado exitosamente.',
        ]);
    }

    public function sendFollowupNow(WhatsappFollowup $followup, WhatsappDispatcherService $dispatcher): JsonResponse
    {
        $chat = $followup->chat;
        if (! $chat) {
            return response()->json(['error' => 'Chat no encontrado'], 404);
        }

        $clientName = $followup->client?->name ?? $chat->contact_name ?? 'Cliente';
        $result = $dispatcher->sendTextMessage(
            phone: $chat->phone_number,
            rawText: $followup->message,
            variables: ['cliente' => $clientName, 'fecha' => now()->format('d/m/Y')],
            preferredAccountId: $followup->whatsapp_account_id ?? $chat->whatsapp_account_id,
            senderType: 'followup_bot'
        );

        if (! empty($result['success'])) {
            $followup->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Seguimiento enviado exitosamente.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No se pudo enviar el seguimiento: '.($result['error'] ?? 'Error desconocido'),
        ], 500);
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
