<?php

use App\Http\Requests\SimCardBatch\StoreSimCardBatchRequest;
use App\Http\Requests\SimCardBatch\ValidateSimCardBatchRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

it('exige archivo Excel/CSV o datos en texto plano crudo (data) para importar Lotes (Store)', function () {
    // Insertar una marca para que el validador pase (regla exists:brands,name)
    DB::table('brands')->insert([
        'name' => 'TIGO',
        'type' => 'sim',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $request = new StoreSimCardBatchRequest;

    // 1. Simular envío vacío (falla porque no hay FILE ni DATA)
    $validatorEmpty = Validator::make(['received_at' => '2026-03-31', 'brand' => 'TIGO'], $request->rules());
    expect($validatorEmpty->fails())->toBeTrue();
    expect($validatorEmpty->errors()->has('file'))->toBeTrue('Debe fallar si no hay FILE ni DATA');
    expect($validatorEmpty->errors()->has('data'))->toBeTrue('Debe fallar si no hay FILE ni DATA');

    // 2. Simular envío solo con DATA
    $validatorData = Validator::make([
        'data' => "Iccid\tBoxNo\n1234567890123456789\tB01",
        'received_at' => '2026-03-31',
        'brand' => 'TIGO',
    ], $request->rules());
    expect($validatorData->passes())->toBeTrue('Debe pasar si proveemos DATA de texto crudo copiando y pegando desde Excel');

    // 3. Simular envío falso de archivo (Falla por ser un PDF y no xls,xlsx,csv)
    $pdfFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
    $validatorFileFail = Validator::make([
        'file' => $pdfFile,
        'received_at' => '2026-03-31',
        'brand' => 'TIGO',
    ], $request->rules());
    expect($validatorFileFail->fails())->toBeTrue('MIME erróneo: El PDF debería ser rechazado.');
    expect($validatorFileFail->errors()->has('file'))->toBeTrue();

    // 4. Simular envío correcto de CSV
    $csvFile = UploadedFile::fake()->create('lote_sim.csv', 100, 'text/csv');
    $validatorFileOk = Validator::make([
        'file' => $csvFile,
        'received_at' => '2026-03-31',
        'brand' => 'TIGO',
    ], $request->rules());
    expect($validatorFileOk->passes())->toBeTrue('MIME correcto: CSV debe ser admitido.');
});

it('rechaza activaciones QR en un Lote si el almacén destino no existe (Validate)', function () {
    $request = new ValidateSimCardBatchRequest;

    // Falla de llave foránea interceptada por Exists:warehouses
    $validator = Validator::make([
        'warehouse_id' => 99999,
        'qr_content' => "1234567890123456789\n0987654321098765432",
    ], $request->rules());

    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->has('warehouse_id'))->toBeTrue('Almacén fantasma detectado e interceptado.');
});

it('valida exitosamente una entrada QR (o Código Batch) con un ID de Almacén real (Validate)', function () {
    // 1. Crear almacén dummy
    DB::table('warehouses')->insert([
        'id' => 50,
        'name' => 'Almacén de SIMs Dummy',
        'location' => 'Patio Central',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $request = new ValidateSimCardBatchRequest;

    $validator = Validator::make([
        'warehouse_id' => 50,
        'qr_content' => 'BOX-A01-TEST', // Activar caja completa
    ], $request->rules());

    expect($validator->passes())->toBeTrue('Petición sanitizada: El flujo puede continuar al Backend Controller para marcar el Batch/SIMs como recibidas.');
});
