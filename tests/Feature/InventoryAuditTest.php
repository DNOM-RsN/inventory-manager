<?php

use App\Models\GpsDevice;
use App\Models\InventoryAudit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\RolePermissionCacheService;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    // Seed basic permissions
    Permission::updateOrCreate(['slug' => 'audit.view'], ['name' => 'View Audits', 'module' => 'audit']);

    \Illuminate\Support\Facades\Cache::forget('all_permission_slugs');
    $this->role = Role::create(['name' => 'Audit Tester '.uniqid()]);
    $this->user = User::factory()->create(['role_id' => $this->role->id]);

    // Explicitly define the gate in test to avoid AppServiceProvider cache issues
    \Illuminate\Support\Facades\Gate::define('audit.view', function ($user) {
        return $user->hasPermission('audit.view');
    });
});

test('unauthorized user cannot access audits index', function () {
    actingAs($this->user->fresh())
        ->get(route('inventory-audits.index'))
        ->assertStatus(403);
});

test('authorized user can access audits index', function () {
    $perm = Permission::where('slug', 'audit.view')->first();
    $this->role->permissions()->sync([$perm->id]);
    RolePermissionCacheService::rebuild($this->role);

    actingAs($this->user->fresh())
        ->get(route('inventory-audits.index'))
        ->assertStatus(200);
});

test('user can create a new audit', function () {
    $this->role->permissions()->sync(Permission::where('slug', 'audit.view')->pluck('id'));
    RolePermissionCacheService::rebuild($this->role);

    $warehouse = Warehouse::factory()->create();

    actingAs($this->user->fresh())
        ->post(route('inventory-audits.store'), [
            'name' => 'Test Audit',
            'warehouse_id' => $warehouse->id,
            'audit_gps' => 1,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('inventory_audits', [
        'name' => 'Test Audit',
        'warehouse_id' => $warehouse->id,
        'status' => 'in_progress',
    ]);
});

test('user can process a scan and update stats', function () {
    $this->role->permissions()->sync(Permission::where('slug', 'audit.view')->pluck('id'));
    RolePermissionCacheService::rebuild($this->role);

    $warehouse = Warehouse::factory()->create();
    $gps = GpsDevice::create([
        'imei' => '123456789012345',
        'model' => 'GT06',
        'brand' => 'GENERIC', // Required field
        'warehouse_id' => $warehouse->id,
        'status' => 'stock',
    ]);

    $audit = InventoryAudit::factory()->create([
        'warehouse_id' => $warehouse->id,
        'created_by' => $this->user->id,
    ]);

    // Manually add the item to audit (like store() does)
    \App\Models\InventoryAuditItem::create([
        'inventory_audit_id' => $audit->id,
        'device_type' => GpsDevice::class,
        'device_id' => $gps->id,
        'expected_identifier' => $gps->imei,
        'status' => 'missing',
    ]);

    actingAs($this->user->fresh())
        ->postJson(route('inventory-audits.scan.process', $audit), [
            'code' => $gps->imei,
        ])
        ->assertStatus(200)
        ->assertJsonPath('status', 'ok');

    $this->assertDatabaseHas('inventory_audit_items', [
        'inventory_audit_id' => $audit->id,
        'expected_identifier' => $gps->imei,
        'status' => 'matched',
    ]);
});

test('user can reconcile an audit', function () {
    $this->role->permissions()->sync(Permission::where('slug', 'audit.view')->pluck('id'));
    RolePermissionCacheService::rebuild($this->role);

    $warehouse = Warehouse::factory()->create();
    $audit = InventoryAudit::factory()->create([
        'warehouse_id' => $warehouse->id,
        'status' => 'in_progress',
        'created_by' => $this->user->id,
    ]);

    actingAs($this->user->fresh())
        ->post(route('inventory-audits.reconcile', $audit))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertEquals('reconciled', $audit->fresh()->status);
});
