<?php

use App\Models\Client;
use App\Models\ClientContract;
use App\Models\ContractType;
use App\Models\CrmExternalDevice;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\RolePermissionCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

beforeEach(function () {
    Gate::define('sales.view', fn () => true);
    Gate::define('sales.create', fn () => true);
    Gate::define('reports.view', fn () => true);
    Gate::define('reports.export', fn () => true);
    Gate::define('clients.view', fn () => true);
});

function createTestAdmin(): User
{
    $role = Role::firstOrCreate(['name' => 'Admin']);
    $permissions = ['sales.view', 'sales.create', 'reports.view', 'reports.export', 'clients.view'];
    foreach ($permissions as $slug) {
        $p = Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'module' => 'general']);
        $role->permissions()->syncWithoutDetaching([$p->id]);
    }
    RolePermissionCacheService::rebuild($role);

    return User::factory()->create([
        'role_id' => $role->id,
        'is_active' => true,
    ]);
}

test('sales model resolves plan name and sale type badge for external devices and contracts', function () {
    $admin = createTestAdmin();
    $client = Client::create(['name' => 'Transportes del Norte', 'is_active' => true]);
    $plan = ContractType::create(['name' => 'Plan Empresarial Flota', 'price' => 350.00, 'billing_period_months' => 1, 'is_active' => true]);

    $extDevice = CrmExternalDevice::create([
        'client_id' => $client->id,
        'vehicle_plate' => 'HAA1234',
        'gps_imei' => '865432109876543',
    ]);

    $contract = ClientContract::create([
        'client_id' => $client->id,
        'contract_type_id' => $plan->id,
        'crm_external_device_id' => $extDevice->id,
        'amount' => 350.00,
        'start_date' => now(),
        'next_payment_date' => now()->addMonth(),
        'status' => 'active',
    ]);

    $sale = Sale::create([
        'client_id' => $client->id,
        'user_id' => $admin->id,
        'total_amount' => 350.00,
        'status' => 'completed',
        'sale_type' => 'servicio',
        'notes' => 'Venta de servicio para GPS propio',
    ]);

    SaleItem::create([
        'sale_id' => $sale->id,
        'itemable_type' => CrmExternalDevice::class,
        'itemable_id' => $extDevice->id,
        'quantity' => 1,
        'price' => 0,
    ]);

    expect($extDevice->contracts)->toHaveCount(1);
    expect($sale->sale_type_label)->toBe('Servicio GPS');
    expect($sale->plan_name)->toBe('Plan Empresarial Flota');
});

test('sales index view displays the service type badge and plan name', function () {
    $admin = createTestAdmin();
    $client = Client::create(['name' => 'Auto Transportes S.A.', 'is_active' => true]);
    $plan = ContractType::create(['name' => 'Plan Anual GPS Pro', 'price' => 2500.00, 'billing_period_months' => 12, 'is_active' => true]);

    $contract = ClientContract::create([
        'client_id' => $client->id,
        'contract_type_id' => $plan->id,
        'amount' => 2500.00,
        'start_date' => now(),
        'next_payment_date' => now()->addYear(),
        'status' => 'active',
    ]);

    $sale = Sale::create([
        'client_id' => $client->id,
        'user_id' => $admin->id,
        'total_amount' => 2500.00,
        'status' => 'completed',
        'sale_type' => 'venta',
    ]);

    $response = $this->actingAs($admin)->get(route('sales.index'));
    $response->assertSuccessful();
    $response->assertSee('Auto Transportes S.A.');
    $response->assertSee('Venta de Equipo');
    $response->assertSee('Plan Anual GPS Pro');
});

test('crm cobros displays clients with overdue pending installments', function () {
    $admin = createTestAdmin();
    $client = Client::create(['name' => 'Juan Perez Cobro', 'is_active' => true]);
    $plan = ContractType::create(['name' => 'Plan Cuatrimestral', 'price' => 280.00, 'billing_period_months' => 4, 'is_active' => true]);

    // Contrato con next_payment_date en el futuro, pero con cuota 1 vencida ayer
    $contract = ClientContract::create([
        'client_id' => $client->id,
        'contract_type_id' => $plan->id,
        'amount' => 280.00,
        'start_date' => now()->subDays(5),
        'next_payment_date' => now()->addMonths(3), // Fecha futura en el contrato
        'status' => 'active',
    ]);

    $payment = Payment::create([
        'client_id' => $client->id,
        'client_contract_id' => $contract->id,
        'client_name' => $client->name,
        'plan_name' => $plan->name,
        'amount' => 280.00,
        'status' => 'pendiente',
        'period' => 'Cuota 1 de 3',
        'due_date' => now()->subDays(2), // Vencida hace 2 días
        'notes' => 'Pendiente confirmación de transferencia Banpaís',
    ]);

    $response = $this->actingAs($admin)->get('/crm');
    $response->assertSuccessful();
    $response->assertSee('Juan Perez Cobro');
    $response->assertSee('Cuota 1 de 3');
});

test('sales report loads with KPI metrics and supports csv export', function () {
    $admin = createTestAdmin();
    $client = Client::create(['name' => 'Cliente Reporte', 'is_active' => true]);

    $sale = Sale::create([
        'client_id' => $client->id,
        'user_id' => $admin->id,
        'total_amount' => 1500.00,
        'status' => 'completed',
        'sale_type' => 'venta',
        'created_at' => now(),
    ]);

    $response = $this->actingAs($admin)->get(route('reports.sales.index'));
    $response->assertSuccessful();
    $response->assertSee('Reporte de Ventas');
    $response->assertSee('Total Facturado');

    // Test CSV export
    $exportResponse = $this->actingAs($admin)->get(route('reports.sales.export'));
    $exportResponse->assertSuccessful();
    expect($exportResponse->headers->get('content-type'))->toContain('text/csv');
});

test('void sale button visibility and void action on sales index and show', function () {
    Gate::define('sales.void', fn () => true);

    $admin = createTestAdmin();
    $role = Role::find($admin->role_id);
    $voidPerm = Permission::firstOrCreate(['slug' => 'sales.void'], ['name' => 'Anular Ventas', 'module' => 'sales']);
    $role->permissions()->syncWithoutDetaching([$voidPerm->id]);
    RolePermissionCacheService::rebuild($role);

    $client = Client::create(['name' => 'Cliente Anulacion', 'is_active' => true]);
    $sale = Sale::create([
        'client_id' => $client->id,
        'user_id' => $admin->id,
        'total_amount' => 840.00,
        'status' => 'completed',
        'sale_type' => 'servicio',
        'created_at' => now(),
    ]);

    // Index view should show Anular button for completed sale
    $responseIndex = $this->actingAs($admin)->get(route('sales.index'));
    $responseIndex->assertSuccessful();
    $responseIndex->assertSee('Anular');
    $responseIndex->assertSee('modal-void-sale-index');

    // Show view should show Anular Venta button for completed sale
    $responseShow = $this->actingAs($admin)->get(route('sales.show', $sale));
    $responseShow->assertSuccessful();
    $responseShow->assertSee('Anular Venta');

    // Void the sale via controller
    $voidResponse = $this->actingAs($admin)->post(route('sales.void', $sale), [
        'void_reason' => 'Error de digitacion de prueba',
    ]);
    $voidResponse->assertRedirect(route('sales.show', $sale));

    $sale->refresh();
    expect($sale->isVoided())->toBeTrue();
    expect($sale->status)->toBe('voided');
    expect($sale->void_reason)->toBe('Error de digitacion de prueba');

    // After voiding, show view should show ANULADA and not the void button
    $responseShowAfter = $this->actingAs($admin)->get(route('sales.show', $sale));
    $responseShowAfter->assertSuccessful();
    $responseShowAfter->assertSee('ANULADA');
    $responseShowAfter->assertSee('Esta venta fue anulada');
    $responseShowAfter->assertDontSee('id="btn-void-sale"', false);
});
