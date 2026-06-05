<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\RolePermissionCacheService;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    // Seed basic permissions needed for the test
    Permission::updateOrCreate(['slug' => 'gps_devices.view'], ['name' => 'View Devices', 'module' => 'gps_devices']);
    \Illuminate\Support\Facades\Cache::forget('all_permission_slugs');

    $this->role = Role::create(['name' => 'Test Role '.uniqid()]);
    $this->role->permissions()->sync(Permission::where('slug', 'gps_devices.view')->pluck('id'));
    RolePermissionCacheService::rebuild($this->role);

    $this->user = User::factory()->create(['role_id' => $this->role->id]);

    // Preparar datos compartidos en base de datos
    DB::table('warehouses')->insertOrIgnore([
        'id' => 1,
        'name' => 'W1',
        'location' => 'W1',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('sim_card_batches')->insertOrIgnore([
        'id' => 1,
        'name' => 'B1',
        'brand' => 'B1',
        'quantity' => 10,
        'received_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->gpsId1 = DB::table('gps_devices')->insertGetId([
        'imei' => '111111111111111',
        'warehouse_id' => 1,
        'sim_card_id' => null,
        'status' => 'stock',
        'model' => 'Model A',
        'brand' => 'Brand A',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->gpsId2 = DB::table('gps_devices')->insertGetId([
        'imei' => '222222222222222',
        'warehouse_id' => 1,
        'sim_card_id' => null,
        'status' => 'stock',
        'model' => 'Model B',
        'brand' => 'Brand B',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->simId1 = DB::table('sim_cards')->insertGetId([
        'iccid' => '11111',
        'sim_status' => 'stock',
        'warehouse_id' => 1,
        'batch_id' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->simId2 = DB::table('sim_cards')->insertGetId([
        'iccid' => '22222',
        'sim_status' => 'stock',
        'warehouse_id' => 1,
        'batch_id' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
});

it('permite a un usuario autenticado listar sus borradores', function () {
    // Insertamos un borrador manual
    DB::table('gps_programming_drafts')->insert([
        'user_id' => $this->user->id,
        'gps_device_id' => $this->gpsId1,
        'sim_card_id' => $this->simId1,
        'gps_snapshot' => json_encode(['id' => $this->gpsId1, 'imei' => '111111111111111', 'model' => 'Model A', 'brand' => 'Brand A']),
        'sim_snapshot' => json_encode(['id' => $this->simId1, 'iccid' => '11111', 'status' => 'stock']),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->actingAs($this->user)->getJson(route('inventory.gps-devices.draft.index'));

    $response->assertSuccessful();
    $response->assertJsonCount(1);
    $response->assertJsonPath('0.gps.imei', '111111111111111');
});

it('permite agregar un nuevo borrador a la cola', function () {
    $payload = [
        'gps_id' => $this->gpsId1,
        'sim_id' => $this->simId1,
        'gps_data' => ['id' => $this->gpsId1, 'imei' => '111111111111111', 'model' => 'Model A', 'brand' => 'Brand A'],
        'sim_data' => ['id' => $this->simId1, 'iccid' => '11111', 'status' => 'stock'],
    ];

    $response = $this->actingAs($this->user)->postJson(route('inventory.gps-devices.draft.add'), $payload);

    $response->assertSuccessful();
    $response->assertJsonPath('status', 'success');

    $this->assertDatabaseHas('gps_programming_drafts', [
        'user_id' => $this->user->id,
        'gps_device_id' => $this->gpsId1,
        'sim_card_id' => $this->simId1,
    ]);
});

it('permite eliminar un borrador de la cola', function () {
    $draftId = DB::table('gps_programming_drafts')->insertGetId([
        'user_id' => $this->user->id,
        'gps_device_id' => $this->gpsId1,
        'sim_card_id' => $this->simId1,
        'gps_snapshot' => json_encode([]),
        'sim_snapshot' => json_encode([]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->actingAs($this->user)->deleteJson(route('inventory.gps-devices.draft.remove', ['id' => $draftId]));

    $response->assertSuccessful();
    $response->assertJsonPath('status', 'success');

    $this->assertDatabaseMissing('gps_programming_drafts', [
        'id' => $draftId,
    ]);
});

it('permite vaciar la cola de borradores', function () {
    DB::table('gps_programming_drafts')->insert([
        [
            'user_id' => $this->user->id,
            'gps_device_id' => $this->gpsId1,
            'sim_card_id' => $this->simId1,
            'gps_snapshot' => json_encode([]),
            'sim_snapshot' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'user_id' => $this->user->id,
            'gps_device_id' => $this->gpsId2,
            'sim_card_id' => $this->simId2,
            'gps_snapshot' => json_encode([]),
            'sim_snapshot' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $response = $this->actingAs($this->user)->deleteJson(route('inventory.gps-devices.draft.clear'));

    $response->assertSuccessful();
    $response->assertJsonPath('status', 'success');

    $this->assertDatabaseMissing('gps_programming_drafts', [
        'user_id' => $this->user->id,
    ]);
});

it('vacia la cola de borradores automaticamente tras un enlace exitoso', function () {
    // 1. Agregar borrador a la cola
    DB::table('gps_programming_drafts')->insert([
        'user_id' => $this->user->id,
        'gps_device_id' => $this->gpsId1,
        'sim_card_id' => $this->simId1,
        'gps_snapshot' => json_encode([]),
        'sim_snapshot' => json_encode([]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // 2. Ejecutar el enlace (submit batch)
    $payload = [
        'links' => [
            [
                'gps_id' => $this->gpsId1,
                'sim_id' => $this->simId1,
            ],
        ],
    ];

    $response = $this->actingAs($this->user)->postJson(route('inventory.gps-devices.link'), $payload);

    $response->assertSuccessful();

    // 3. Comprobar que el borrador fue eliminado
    $this->assertDatabaseMissing('gps_programming_drafts', [
        'user_id' => $this->user->id,
    ]);
});
