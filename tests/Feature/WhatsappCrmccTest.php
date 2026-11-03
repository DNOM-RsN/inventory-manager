<?php

use App\CrmStatus;
use App\Models\AppSetting;
use App\Models\Client;
use App\Models\User;
use App\Models\WhatsappAccount;
use App\Models\WhatsappChat;
use App\Models\WhatsappFollowup;
use App\Models\WhatsappMessage;
use App\Models\WhatsappTemplate;
use App\Services\WhatsappAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('authenticated user can view whatsapp crmcc index page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('whatsapp.index'));

    $response->assertOk();
    $response->assertSee('CRM Conecta WhatsApp (CRMCC)', false);
    $response->assertSee('Cuentas & Multi-Sesión', false);
    $response->assertSee('Plantillas & Spintax', false);
});

test('can create a new whatsapp account with daily limit', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('whatsapp.accounts.store'), [
        'name' => 'Línea Cobranzas 2',
        'type' => 'qr_baileys',
        'daily_limit' => 150,
        'is_default' => 0,
        'notes' => 'Línea de soporte y avisos',
    ]);

    $response->assertRedirect(route('whatsapp.index'));
    $this->assertDatabaseHas('whatsapp_accounts', [
        'name' => 'Línea Cobranzas 2',
        'type' => 'qr_baileys',
        'daily_limit' => 150,
    ]);
});

test('can create a spintax template and extract its variables', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('whatsapp.templates.store'), [
        'title' => 'Recordatorio Placa',
        'category' => 'payment_reminder',
        'content' => '{Hola|Estimado} {cliente}, su vehículo {placa} tiene cuota de {monto}.',
    ]);

    $response->assertRedirect(route('whatsapp.index'));
    $template = WhatsappTemplate::where('title', 'Recordatorio Placa')->first();

    expect($template)->not->toBeNull()
        ->and($template->variables)->toEqualCanonicalizing(['cliente', 'placa', 'monto']);
});

test('can preview template spintax variations via ajax', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('whatsapp.templates.preview'), [
        'content' => '{Hola|Buen día} {cliente}, {aviso|notificación} de cobro.',
    ]);

    $response->assertOk();
    $response->assertJsonStructure(['success', 'variants']);
    $variants = $response->json('variants');

    expect($variants)->toBeArray()
        ->and(count($variants))->toBeGreaterThanOrEqual(1);
});

test('inbound bot webhook records incoming message and updates chat', function () {
    $account = WhatsappAccount::create([
        'name' => 'Línea Test',
        'session_id' => 'sess_test123',
        'type' => 'qr_baileys',
        'daily_limit' => 100,
        'is_default' => true,
    ]);

    $botToken = 'test-bot-token-12345';
    config(['services.bot.api_token' => $botToken]);

    $response = $this->withToken($botToken)->postJson(route('api.bot.webhook.message'), [
        'phone' => '50499887766',
        'message' => 'Hola, necesito información sobre el GPS',
        'session_id' => 'sess_test123',
        'contact_name' => 'Roberto Gómez',
    ]);

    $response->assertOk();
    $this->assertDatabaseHas('whatsapp_chats', [
        'phone_number' => '50499887766',
        'contact_name' => 'Roberto Gómez',
    ]);

    $this->assertDatabaseHas('whatsapp_messages', [
        'direction' => 'inbound',
        'sender_type' => 'client',
        'message' => 'Hola, necesito información sobre el GPS',
    ]);
});

test('can retrieve chats list and messages via ajax', function () {
    $user = User::factory()->create();
    $chat = WhatsappChat::create([
        'phone_number' => '50499887766',
        'contact_name' => 'Roberto Gómez',
        'unread_count' => 3,
        'last_message' => 'Hola, necesito soporte',
        'last_message_at' => now(),
        'ai_enabled' => true,
    ]);

    WhatsappMessage::create([
        'whatsapp_chat_id' => $chat->id,
        'direction' => 'inbound',
        'sender_type' => 'client',
        'message' => 'Hola, necesito soporte',
    ]);

    // Test list
    $listResponse = $this->actingAs($user)->getJson(route('whatsapp.chats.list'));
    $listResponse->assertOk()
        ->assertJsonCount(1);

    // Test messages
    $messagesResponse = $this->actingAs($user)->getJson(route('whatsapp.chats.messages', $chat));
    $messagesResponse->assertOk()
        ->assertJsonStructure(['chat', 'messages'])
        ->assertJsonPath('messages.0.message', 'Hola, necesito soporte');

    // Unread count should be reset to 0
    expect($chat->fresh()->unread_count)->toBe(0);
});

test('can toggle ai enabled for a chat', function () {
    $user = User::factory()->create();
    $chat = WhatsappChat::create([
        'phone_number' => '50499887766',
        'contact_name' => 'Roberto Gómez',
        'unread_count' => 0,
        'ai_enabled' => true,
    ]);

    $response = $this->actingAs($user)->postJson(route('whatsapp.chats.toggle-ai', $chat));
    $response->assertOk()
        ->assertJson(['success' => true, 'ai_enabled' => false]);

    expect($chat->fresh()->ai_enabled)->toBeFalse();
});

test('can create a client directly from whatsapp chat and link to database', function () {
    $user = User::factory()->create();
    $chat = WhatsappChat::create([
        'phone_number' => '50499887766',
        'contact_name' => 'Carlos Mendoza',
        'unread_count' => 0,
    ]);

    $response = $this->actingAs($user)->postJson(route('whatsapp.chats.create-client', $chat), [
        'name' => 'Transportes Mendoza S. de R.L.',
        'client_type' => 'empresarial',
        'tax_id' => '08011990123456',
        'phone' => '50499887766',
        'whatsapp_number' => '50499887766',
        'email' => 'gerencia@mendoza.hn',
        'address' => 'Tegucigalpa, Honduras',
        'crm_status' => 'prospecto',
        'notes' => 'Interesado en 5 GPS para camiones',
    ]);

    $response->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('clients', [
        'name' => 'Transportes Mendoza S. de R.L.',
        'client_type' => 'empresarial',
        'tax_id' => '08011990123456',
        'email' => 'gerencia@mendoza.hn',
    ]);

    $client = Client::where('email', 'gerencia@mendoza.hn')->first();
    expect($client)->not->toBeNull()
        ->and($client->crm_status)->toBe(CrmStatus::Prospecto)
        ->and($chat->fresh()->client_id)->toBe($client->id)
        ->and($chat->fresh()->contact_name)->toBe('Transportes Mendoza S. de R.L.');
});

test('can update client crm status and full details from whatsapp chat', function () {
    $user = User::factory()->create();
    $client = Client::create([
        'name' => 'Juan Pérez',
        'client_type' => 'personal',
        'phone' => '50499112233',
        'whatsapp_number' => '50499112233',
        'crm_status' => CrmStatus::Prospecto,
        'is_active' => true,
    ]);

    $chat = WhatsappChat::create([
        'phone_number' => '50499112233',
        'contact_name' => 'Juan Pérez',
        'client_id' => $client->id,
    ]);

    // Actualizar estado de embudo CRM
    $statusResponse = $this->actingAs($user)->postJson(route('whatsapp.clients.crm-status', $client), [
        'crm_status' => 'promesa_pago',
    ]);
    $statusResponse->assertOk()->assertJson(['success' => true]);
    expect($client->fresh()->crm_status)->toBe(CrmStatus::PromesaPago);

    // Actualizar ficha completa
    $updateResponse = $this->actingAs($user)->postJson(route('whatsapp.clients.update-data', $client), [
        'name' => 'Juan Pérez Actualizado',
        'client_type' => 'personal',
        'phone' => '50499112233',
        'whatsapp_number' => '50499112233',
        'email' => 'juan.perez@gps.hn',
        'crm_status' => 'comprobante_recibido',
        'notes' => 'Depositó adelanto',
    ]);

    $updateResponse->assertOk()->assertJson(['success' => true]);
    expect($client->fresh()->name)->toBe('Juan Pérez Actualizado')
        ->and($client->fresh()->crm_status)->toBe(CrmStatus::ComprobanteRecibido)
        ->and($chat->fresh()->contact_name)->toBe('Juan Pérez Actualizado');
});

test('can schedule single and quick double followup sequence for interested lead', function () {
    $user = User::factory()->create();
    $chat = WhatsappChat::create([
        'phone_number' => '50499887766',
        'contact_name' => 'Ana López',
    ]);

    // Seguimiento individual personalizado
    $singleResponse = $this->actingAs($user)->postJson(route('whatsapp.chats.followup.store', $chat), [
        'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'message' => 'Hola {cliente}, ¿lograste revisar la propuesta?',
        'type' => 'interest_followup',
        'step_number' => 1,
        'is_automated' => true,
    ]);
    $singleResponse->assertOk()->assertJson(['success' => true]);
    $this->assertDatabaseHas('whatsapp_followups', [
        'whatsapp_chat_id' => $chat->id,
        'type' => 'interest_followup',
        'status' => 'pending',
    ]);

    // Secuencia rápida de 2 interacciones (24h y 48h)
    $doubleResponse = $this->actingAs($user)->postJson(route('whatsapp.chats.followup.double', $chat));
    $doubleResponse->assertOk()->assertJson(['success' => true]);

    $followups = WhatsappFollowup::where('whatsapp_chat_id', $chat->id)->orderBy('step_number')->get();
    expect($followups->count())->toBeGreaterThanOrEqual(2);

    $step1 = $followups->firstWhere('step_number', 1);
    $step2 = $followups->firstWhere('step_number', 2);

    expect($step1)->not->toBeNull()
        ->and($step2)->not->toBeNull()
        ->and($step2->scheduled_at->isAfter($step1->scheduled_at))->toBeTrue();
});

test('process followups command cancels scheduled message if client replied after scheduling', function () {
    $account = WhatsappAccount::create([
        'name' => 'Línea Test',
        'session_id' => 'sess_fup',
        'type' => 'qr_baileys',
        'daily_limit' => 100,
        'is_default' => true,
    ]);

    $chat = WhatsappChat::create([
        'phone_number' => '50499887766',
        'contact_name' => 'Carlos Cliente',
        'whatsapp_account_id' => $account->id,
    ]);

    $followup = WhatsappFollowup::create([
        'whatsapp_chat_id' => $chat->id,
        'whatsapp_account_id' => $account->id,
        'scheduled_at' => now()->subMinute(), // ya vencido
        'message' => 'Hola {cliente}, queríamos confirmar si estás interesado en el GPS.',
        'step_number' => 1,
        'type' => 'interest_followup',
        'status' => 'pending',
        'is_automated' => true,
    ]);
    $followup->created_at = now()->subHours(2);
    $followup->save();

    // El cliente escribió un mensaje DESPUÉS de crearse el seguimiento
    $msg = WhatsappMessage::create([
        'whatsapp_chat_id' => $chat->id,
        'direction' => 'inbound',
        'sender_type' => 'client',
        'message' => '¡Hola! Sí, quiero contratar el servicio hoy.',
    ]);
    $msg->created_at = now()->subHour();
    $msg->save();

    $this->artisan('whatsapp:process-followups')
        ->assertSuccessful();

    // El seguimiento debió cancelarse automáticamente para no enviar spam redundante
    expect($followup->fresh()->status)->toBe('cancelled')
        ->and($followup->fresh()->notes)->toContain('Cancelado automáticamente');
});

test('index page exposes credentials template without emojis', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('whatsapp.index'));

    $response->assertOk();
    $response->assertSee('Enviar Credenciales', false);

    $content = WhatsappTemplate::defaultCredentialsContent();
    expect($content)->toContain('{usuario}')
        ->toContain('{contrasena}')
        ->toContain('{acceso_pc}')
        ->toContain('{directo_movil}')
        ->and(preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $content))->toBe(0);
});

test('can save gps platform credentials and direct links in client record', function () {
    $user = User::factory()->create();
    $client = Client::create([
        'name' => 'Flota Pérez',
        'client_type' => 'empresarial',
        'phone' => '50494730199',
        'whatsapp_number' => '50494730199',
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)->postJson(route('whatsapp.clients.credentials', $client), [
        'platform_username' => 'flotaperez',
        'platform_password' => 'Abc12345',
        'platform_direct_pc_link' => 'https://gps.example.com/direct/pc/xyz',
        'platform_direct_mobile_link' => 'https://gps.example.com/direct/m/xyz',
    ]);

    $response->assertOk()
        ->assertJson(['success' => true])
        ->assertJsonPath('client.platform_username', 'flotaperez');

    $client->refresh();
    expect($client->platform_password)->toBe('Abc12345')
        ->and($client->platform_direct_pc_link)->toBe('https://gps.example.com/direct/pc/xyz')
        ->and($client->platform_direct_mobile_link)->toBe('https://gps.example.com/direct/m/xyz');
});

test('saving gps credentials requires username and password', function () {
    $user = User::factory()->create();
    $client = Client::create([
        'name' => 'Sin Datos',
        'client_type' => 'personal',
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->postJson(route('whatsapp.clients.credentials', $client), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['platform_username', 'platform_password']);
});

test('can toggle chat status between open and closed', function () {
    $user = User::factory()->create();
    $chat = WhatsappChat::create([
        'phone_number' => '50499887711',
        'contact_name' => 'Darwin Ordoñez',
        'status' => 'open',

    ]);

    $response = $this->actingAs($user)
        ->postJson(route('whatsapp.chats.toggle-status', $chat));

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'status' => 'closed',
        ]);

    expect($chat->fresh()->status)->toBe('closed');

    // Toggle back to open
    $response2 = $this->actingAs($user)
        ->postJson(route('whatsapp.chats.toggle-status', $chat));

    $response2->assertOk()
        ->assertJson([
            'success' => true,
            'status' => 'open',
        ]);

    expect($chat->fresh()->status)->toBe('open');
});

test('can send typing presence for chat', function () {
    $user = User::factory()->create();
    $chat = WhatsappChat::create([
        'phone_number' => '50499887711',
        'contact_name' => 'Darwin Ordoñez',
        'status' => 'open',
    ]);

    $response = $this->actingAs($user)
        ->postJson(route('whatsapp.chats.typing', $chat), [
            'presence' => 'composing',
        ]);

    $response->assertOk()
        ->assertJsonStructure(['success']);
});

test('can configure ollama as whatsapp ai provider without api key', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->post(route('whatsapp.ai-settings.update'), [
            'whatsapp_ai_enabled' => '1',
            'whatsapp_ai_provider' => 'ollama',
            'whatsapp_ai_model' => 'llama3.2:3b',
            'whatsapp_ai_ollama_url' => 'http://127.0.0.1:11434',
            'whatsapp_ai_system_prompt' => 'Eres un asistente cordial.',
        ]);

    $response->assertRedirect(route('whatsapp.index'));
    expect(app_setting('whatsapp_ai_enabled'))->toBe('1')
        ->and(app_setting('whatsapp_ai_provider'))->toBe('ollama')
        ->and(app_setting('whatsapp_ai_model'))->toBe('llama3.2:3b')
        ->and(app_setting('whatsapp_ai_ollama_url'))->toBe('http://127.0.0.1:11434');

    $aiService = app(WhatsappAiService::class);
    expect($aiService->isEnabled())->toBeTrue();
});

test('can configure whatsapp ai knowledge base', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->post(route('whatsapp.ai-settings.update'), [
            'whatsapp_ai_enabled' => '1',
            'whatsapp_ai_provider' => 'ollama',
            'whatsapp_ai_model' => 'llama3.2:3b',
            'whatsapp_ai_ollama_url' => 'http://127.0.0.1:11434',
            'whatsapp_ai_system_prompt' => 'Eres un asistente cordial.',
            'whatsapp_ai_knowledge_base' => "Planes:\n- Plan Basico: L.250\n- Plan Full: L.400",
        ]);

    $response->assertRedirect(route('whatsapp.index'));
    expect(app_setting('whatsapp_ai_knowledge_base'))->toContain('Plan Basico: L.250');
});

test('ai service builds enriched system prompt with client and knowledge base context', function () {
    $client = Client::create([
        'name' => 'Carlos Mendoza',
        'client_type' => 'empresa',
        'phone' => '50499887766',
        'crm_status' => CrmStatus::Entregado,
        'platform_username' => 'carlos123',
        'is_active' => true,
    ]);

    $chat = WhatsappChat::create([
        'client_id' => $client->id,
        'phone_number' => '50499887766',
        'contact_name' => 'Carlos Mendoza',
        'status' => 'open',
    ]);

    AppSetting::updateOrCreate(
        ['key' => 'whatsapp_ai_system_prompt'],
        ['value' => 'Instruccion personalizada de soporte.']
    );
    AppSetting::updateOrCreate(
        ['key' => 'whatsapp_ai_knowledge_base'],
        ['value' => 'Horario: 8am a 5pm de lunes a viernes.']
    );
    Cache::forget('app_settings');

    $aiService = app(WhatsappAiService::class);
    $reflection = new ReflectionClass($aiService);
    $method = $reflection->getMethod('buildSystemPrompt');
    $method->setAccessible(true);

    $prompt = $method->invoke($aiService, $chat);

    expect($prompt)
        ->toContain('=== INSTRUCCIONES DEL NEGOCIO ===')
        ->toContain('Instruccion personalizada de soporte.')
        ->toContain('=== BASE DE CONOCIMIENTO ===')
        ->toContain('Horario: 8am a 5pm de lunes a viernes.')
        ->toContain('=== CONTEXTO DEL CLIENTE ACTUAL ===')
        ->toContain('Carlos Mendoza')
        ->toContain('carlos123')
        ->toContain('=== REGLAS OBLIGATORIAS ===')
        ->toContain('NUNCA inventes informacion');
});

test('can configure openrouter as whatsapp ai provider', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->post(route('whatsapp.ai-settings.update'), [
            'whatsapp_ai_enabled' => '1',
            'whatsapp_ai_provider' => 'openrouter',
            'whatsapp_ai_model' => 'deepseek/deepseek-chat',
            'whatsapp_ai_api_key' => 'sk-or-v1-mockkey12345',
            'whatsapp_ai_system_prompt' => 'Eres un asistente cordial.',
        ]);

    $response->assertRedirect(route('whatsapp.index'));
    expect(app_setting('whatsapp_ai_enabled'))->toBe('1')
        ->and(app_setting('whatsapp_ai_provider'))->toBe('openrouter')
        ->and(app_setting('whatsapp_ai_model'))->toBe('deepseek/deepseek-chat')
        ->and(app_setting('whatsapp_ai_api_key'))->toBe('sk-or-v1-mockkey12345');

    $aiService = app(WhatsappAiService::class);
    expect($aiService->isEnabled())->toBeTrue();
});

test('whatsapp ai service can generate response via openrouter', function () {
    Http::fake([
        'openrouter.ai/api/v1/chat/completions' => Http::response([
            'id' => 'gen-12345',
            'choices' => [
                [
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Hola, te saluda FuelCheck. El paquete en SPS es de L.840.',
                    ],
                ],
            ],
        ], 200),
    ]);

    AppSetting::updateOrCreate(['key' => 'whatsapp_ai_enabled'], ['value' => '1']);
    AppSetting::updateOrCreate(['key' => 'whatsapp_ai_provider'], ['value' => 'openrouter']);
    AppSetting::updateOrCreate(['key' => 'whatsapp_ai_model'], ['value' => 'deepseek/deepseek-chat']);
    AppSetting::updateOrCreate(['key' => 'whatsapp_ai_api_key'], ['value' => 'sk-or-v1-test']);
    Cache::forget('app_settings');

    $chat = WhatsappChat::create([
        'phone_number' => '50499887711',
        'contact_name' => 'Cliente Prueba',
        'status' => 'open',
        'ai_enabled' => true,
    ]);

    $aiService = app(WhatsappAiService::class);
    $result = $aiService->processMessage($chat, '¿Cuánto cuesta en San Pedro Sula?');

    expect($result['action'])->toBe('ai_generated')
        ->and($result['response'])->toBe('Hola, te saluda FuelCheck. El paquete en SPS es de L.840.');
});

test('can configure joingonka as whatsapp ai provider', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->post(route('whatsapp.ai-settings.update'), [
            'whatsapp_ai_enabled' => '1',
            'whatsapp_ai_provider' => 'joingonka',
            'whatsapp_ai_model' => 'zai-org/GLM-5.3-Flash',
            'whatsapp_ai_api_key' => 'gnk-testkey12345',
            'whatsapp_ai_system_prompt' => 'Eres un asistente cordial.',
        ]);

    $response->assertRedirect(route('whatsapp.index'));
    expect(app_setting('whatsapp_ai_enabled'))->toBe('1')
        ->and(app_setting('whatsapp_ai_provider'))->toBe('joingonka')
        ->and(app_setting('whatsapp_ai_model'))->toBe('zai-org/GLM-5.3-Flash')
        ->and(app_setting('whatsapp_ai_api_key'))->toBe('gnk-testkey12345');

    $aiService = app(WhatsappAiService::class);
    expect($aiService->isEnabled())->toBeTrue();
});

test('whatsapp ai service can generate response via joingonka gateway', function () {
    Http::fake([
        'gate.joingonka.ai/v1/chat/completions' => Http::response([
            'id' => 'gnk-12345',
            'choices' => [
                [
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Hola, te saluda FuelCheck. Monitoreo GPS 24/7.',
                    ],
                ],
            ],
        ], 200),
    ]);

    AppSetting::updateOrCreate(['key' => 'whatsapp_ai_enabled'], ['value' => '1']);
    AppSetting::updateOrCreate(['key' => 'whatsapp_ai_provider'], ['value' => 'joingonka']);
    AppSetting::updateOrCreate(['key' => 'whatsapp_ai_model'], ['value' => 'zai-org/GLM-5.3-Flash']);
    AppSetting::updateOrCreate(['key' => 'whatsapp_ai_api_key'], ['value' => 'gnk-test']);
    Cache::forget('app_settings');

    $chat = WhatsappChat::create([
        'phone_number' => '50499887711',
        'contact_name' => 'Cliente Gonka',
        'status' => 'open',
        'ai_enabled' => true,
    ]);

    $aiService = app(WhatsappAiService::class);
    $result = $aiService->processMessage($chat, '¿Qué incluye el servicio?');

    expect($result['action'])->toBe('ai_generated')
        ->and($result['response'])->toBe('Hola, te saluda FuelCheck. Monitoreo GPS 24/7.');
});
