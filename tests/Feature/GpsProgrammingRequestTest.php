<?php

use App\Http\Requests\GpsProgramming\LinkGpsProgrammingRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

uses(RefreshDatabase::class);

it('permite autorizar enlace a un equipo GPS limpio (sin SIM)', function () {
    $user = User::factory()->create();

    DB::table('warehouses')->insertOrIgnore(['id' => 1, 'name' => 'W1', 'location' => 'W1', 'created_at' => now(), 'updated_at' => now()]);

    $gpsId = DB::table('gps_devices')->insertGetId([
        'imei' => '123456789012345',
        'warehouse_id' => 1,
        'sim_card_id' => null,
        'status' => 'stock',
        'model' => 'Modelo Default',
        'brand' => 'Marca Default',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $request = new LinkGpsProgrammingRequest;
    $request->merge(['links' => [
        ['gps_id' => $gpsId, 'sim_id' => 1],
    ]]);
    $request->setUserResolver(fn () => $user);

    expect($request->authorize())->toBeTrue();
});

it('rechaza con 403 la sobreescritura si el usuario no tiene rol administrador', function () {
    $user = User::factory()->create();

    DB::table('warehouses')->insertOrIgnore(['id' => 1, 'name' => 'W1', 'location' => 'W1', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('sim_card_batches')->insertOrIgnore(['id' => 1, 'name' => 'B1', 'brand' => 'B1', 'quantity' => 10, 'received_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    DB::table('sim_cards')->insertOrIgnore(['id' => 999, 'iccid' => '9999', 'sim_status' => 'Programado', 'warehouse_id' => 1, 'batch_id' => 1, 'created_at' => now(), 'updated_at' => now()]);

    $gpsId = DB::table('gps_devices')->insertGetId([
        'imei' => '987654321098765',
        'warehouse_id' => 1,
        'sim_card_id' => 999,
        'status' => 'Programado',
        'model' => 'Modelo Default',
        'brand' => 'Marca Default',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $request = new LinkGpsProgrammingRequest;
    $request->merge(['links' => [
        ['gps_id' => $gpsId, 'sim_id' => 999],
    ]]);
    $request->setUserResolver(fn () => $user);

    // Un usuario normal disparará false porque ya tiene sim_card_id != null
    expect($request->authorize())->toBeFalse();
});

it('permite reemplazar la SIM si el usuario cuenta con poder global', function () {
    // Usamos un Mock para forzar que el usuario tenga el permiso
    $userMock = Mockery::mock(User::class)->makePartial();
    $userMock->shouldReceive('hasPermission')->with('inventory.gps.override_link')->andReturn(true);

    DB::table('warehouses')->insertOrIgnore(['id' => 1, 'name' => 'W1', 'location' => 'W1', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('sim_card_batches')->insertOrIgnore(['id' => 1, 'name' => 'B1', 'brand' => 'B1', 'quantity' => 10, 'received_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    DB::table('sim_cards')->insertOrIgnore(['id' => 888, 'iccid' => '8888', 'sim_status' => 'Programado', 'warehouse_id' => 1, 'batch_id' => 1, 'created_at' => now(), 'updated_at' => now()]);

    $gpsId = DB::table('gps_devices')->insertGetId([
        'imei' => '555555555555555',
        'warehouse_id' => 1,
        'sim_card_id' => 888,
        'status' => 'Programado',
        'model' => 'Modelo Default',
        'brand' => 'Marca Default',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $request = new LinkGpsProgrammingRequest;
    $request->merge(['links' => [
        ['gps_id' => $gpsId, 'sim_id' => 888],
    ]]);
    $request->setUserResolver(fn () => $userMock);

    expect($request->authorize())->toBeTrue();
});

it('comprueba que la validación falla si el equipo o la tarjeta sim no existen en DB', function () {
    $request = new LinkGpsProgrammingRequest;

    // IDs inventados (1000 y 2000) que no fueron insertados en SQLite Test
    $data = [
        'links' => [
            [
                'gps_id' => 1000,
                'sim_id' => 2000,
            ],
        ],
    ];

    $validator = Validator::make($data, $request->rules());

    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->has('links.0.gps_id'))->toBeTrue('Falla en la restricción exists:gps_devices en el array');
    expect($validator->errors()->has('links.0.sim_id'))->toBeTrue('Falla en la restricción exists:sim_cards en el array');
});
