<?php

use App\Http\Requests\Distribution\StoreDistributionRequest;
use App\Http\Requests\Distribution\StoreDropDistributionRequest;
use App\Models\Distribution;
use App\Models\Material;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;

uses(RefreshDatabase::class);

it('rechaza despachos sin destinatario (recipient_id)', function () {
    $request = new StoreDistributionRequest;

    $validator = Validator::make(
        ['type' => 'Distribución General'],
        $request->rules()
    );

    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->has('recipient_id'))->toBeTrue();
});

it('exige obligatoriamente la lista de items cuando se agregan paradas (drops)', function () {
    $request = new StoreDistributionRequest;
    User::factory()->create(['id' => 1]); // Satisfy exists:users,id

    $data = [
        'recipient_id' => 1,
        'drops' => [
            [
                'point_id' => 5, // point_id fails exists rule if no point, but let's test items
            ],
        ],
    ];

    $validator = Validator::make($data, $request->rules());

    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->has('drops.0.items'))->toBeTrue();
});

it('valida rigurosamente la creación de una entrega específica (Drop)', function () {
    $request = new StoreDropDistributionRequest;

    $data = [
        'items' => [
            [
                'id' => 10,
                'quantity' => 0,
            ],
        ],
        'returned_gps_count' => -5,
    ];

    $validator = Validator::make($data, $request->rules());

    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->has('location_name'))->toBeTrue();
    expect($validator->errors()->has('items.0.quantity'))->toBeTrue();
    expect($validator->errors()->has('returned_gps_count'))->toBeTrue();
});

it('acepta peticiones correctamente formadas para StoreDrop', function () {
    $request = new StoreDropDistributionRequest;

    // Create dependencies
    User::factory()->create(['id' => 1]); // Satistfy foreign keys

    // Create distribution & material via DB table (bypass missing factories)
    $distId = DB::table('distributions')->insertGetId([
        'user_id' => 1,
        'recipient_id' => 1,
        'destination' => 'Test',
        'status' => 'pending',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('materials')->insert([
        'id' => 1,
        'name' => 'Cable Coaxial',
        'quantity' => 100,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('distribution_items')->insert([
        'id' => 5,
        'distribution_id' => $distId,
        'itemable_id' => 1,
        'itemable_type' => App\Models\Material::class,
        'quantity' => 10,
        'returned_to_stock' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $data = [
        'location_name' => 'Sucursal Centro',
        'items' => [
            [
                'id' => 5,
                'quantity' => 2,
            ],
        ],
        'returned_gps_count' => 0,
    ];

    $validator = Validator::make($data, $request->rules());

    expect($validator->passes())->toBeTrue();
});
