<?php

use App\Models\User;
use App\Models\WhatsappAccount;
use App\Models\WhatsappTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;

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
