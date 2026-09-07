<?php

use App\Models\Client;
use App\Models\ContractType;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    \Illuminate\Support\Facades\Gate::before(fn () => true);
    $this->user = User::factory()->create();
});

it('creates a new client when a sale is created with no existing client', function () {
    $this->withoutExceptionHandling();
    $contractType = ContractType::create([
        'name' => 'Plan Basico',
        'price' => 150,
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->user)->post(route('crm.ventas.store'), [
        'sale_type' => 'venta',
        'account_type' => 'cuenta_diferente',
        'name' => 'Test Sales Client',
        'phone' => '5551234567',
        'whatsapp_number' => '5551234567',
        'email' => 'sales@test.com',
        'contract_type_id' => $contractType->id,
        'amount' => 1500,
        'vehicle_plate' => 'SAL-123',
        'vehicle_vin' => 'VIN1234567890SALES',
        'vehicle_model' => 'Sales Model 2024',
    ]);

    // The endpoint redirects to crm.show
    $response->assertRedirect();
    
    // Check if client was created
    $this->assertDatabaseHas('clients', [
        'name' => 'Test Sales Client',
        'email' => 'sales@test.com',
    ]);

    // Check if client was created
    $this->assertDatabaseHas('clients', [
        'name' => 'Test Sales Client',
        'email' => 'sales@test.com',
    ]);
});
