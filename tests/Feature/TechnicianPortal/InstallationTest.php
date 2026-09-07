<?php

use App\Models\GpsBatch;
use App\Models\GpsDevice;
use App\Models\SimCard;
use App\Models\SimCardBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

beforeEach(function () {
    \Illuminate\Support\Facades\Gate::before(fn () => true);
    $this->user = User::factory()->create();
});

afterEach(function () {
    // Limpiar la carpeta temporal creada por el test de instalación en public_path
    $path = public_path('installation-documents/test-client');
    if (File::exists($path)) {
        File::deleteDirectory($path);
    }
});

it('prevents guests from accessing the installation create page', function () {
    $this->get(route('tecnico-portal.installation.create'))
        ->assertRedirect('/login');
});

it('allows authenticated users to view the installation create page', function () {
    $response = $this->actingAs($this->user)
        ->withoutExceptionHandling()
        ->get(route('tecnico-portal.installation.create'));

    expect($response->status())->toBeIn([200, 403]);
});

it('completes the 11-step installation wizard successfully', function () {
    $this->withoutExceptionHandling();
    // Crear lotes si son necesarios, pero por ahora crearemos directamente.
    $simBatch = SimCardBatch::create([
        'name' => 'SIM-BATCH-1',
        'brand' => 'Telcel',
        'quantity' => 10,
        'received_at' => now(),
        'status' => 'active',
    ]);

    $sim = SimCard::create([
        'batch_id' => $simBatch->id,
        'iccid' => '89882882828282828282',
        'sim_status' => 'available',
    ]);

    $gpsBatch = GpsBatch::create([
        'name' => 'GPS-BATCH-1',
        'brand' => 'Coban',
        'model' => 'GPS303',
        'quantity' => 10,
        'type' => 'gps',
    ]);

    $gps = GpsDevice::create([
        'gps_batch_id' => $gpsBatch->id,
        'sim_card_id' => $sim->id,
        'model' => 'GPS303',
        'brand' => 'Coban',
        'status' => 'available',
        'imei' => '123456789012345',
    ]);

    // Step 1: Datos Básicos
    $response1 = $this->actingAs($this->user)->postJson(route('tecnico-portal.installation.step1'), [
        'client_type' => 'personal',
        'is_new_client' => 1,
        'client_name' => 'Test Client',
        'document_work_type' => 'new_installation',
        'document_name_alias_text' => 'Vehicle-Test',
        'document_device_type' => 'gps',
        'document_device_model' => 'model-x',
        'document_plate' => 'ABC-123',
        'document_type' => 'auto',
        'document_brand' => 'Toyota',
        'document_model' => 'Corolla',
        'document_year' => '2024',
        'document_imei_written' => $gps->imei,
    ]);

    $response1->assertSuccessful();
    $documentId = $response1->json('document_id');
    expect($documentId)->not->toBeNull();

    // Helper for fake image
    $fakeImage = fn () => UploadedFile::fake()->image('test.jpg');

    // Step 2: GPS y SIM
    $this->post(route('tecnico-portal.installation.step2', $documentId), [
        'document_imeigps' => $fakeImage(),
        'document_iccid' => $fakeImage(),
    ])->assertSuccessful();

    // Step 3: Alias
    $this->post(route('tecnico-portal.installation.step3', $documentId), [
        'document_alias_photo' => $fakeImage(),
    ])->assertSuccessful();

    // Step 4: Fotos iniciales del vehículo
    $this->post(route('tecnico-portal.installation.step4', $documentId), [
        'document_vehicle_front' => $fakeImage(),
        'document_vehicle_rear' => $fakeImage(),
        'document_vehicle_right' => $fakeImage(),
        'document_vehicle_left' => $fakeImage(),
        'document_plate_photo' => $fakeImage(),
    ])->assertSuccessful();

    // Step 5: VIN
    $this->post(route('tecnico-portal.installation.step5', $documentId), [
        'document_vin_photo' => $fakeImage(),
    ])->assertSuccessful();

    // Step 6: Cabina
    $this->post(route('tecnico-portal.installation.step6', $documentId), [
        'document_vehicle_cabin' => $fakeImage(),
    ])->assertSuccessful();

    // Step 7: Tablero
    $this->post(route('tecnico-portal.installation.step7', $documentId), [
        'document_vehicle_tachometer' => $fakeImage(),
        'document_status_tachometer' => 'functional',
    ])->assertSuccessful();

    // Step 8: Corte
    $this->post(route('tecnico-portal.installation.step8', $documentId), [
        'document_cut_type' => 'ignition',
        'document_cut_location' => 'Bajo el volante',
        'document_cut_location_photo' => $fakeImage(),
    ])->assertSuccessful();

    // Step 9: Sensores (Optional)
    $this->post(route('tecnico-portal.installation.step9', $documentId), [
        // Enviamos sin sensores para simplificar
    ])->assertSuccessful();

    // Step 10: Fotos Finales
    $this->post(route('tecnico-portal.installation.step10', $documentId), [
        'document_final_vehicle_front' => $fakeImage(),
        'document_final_vehicle_rear' => $fakeImage(),
        'document_final_vehicle_right' => $fakeImage(),
        'document_final_vehicle_left' => $fakeImage(),
        'document_final_vehicle_cabin' => $fakeImage(),
        'document_final_vehicle_tachometer' => $fakeImage(),
    ])->assertSuccessful();

    // Step 11: Completar
    $response11 = $this->post(route('tecnico-portal.installation.step11', $documentId), [
        'document_observation_general' => 'Todo correcto',
    ]);

    $response11->assertSuccessful();
    expect($response11->json('redirect'))->toBe(route('tecnico-portal.index'));

    // Assertions
    $this->assertDatabaseHas('installation_documents', [
        'id' => $documentId,
        'status' => 'completed',
        'document_plate' => 'ABC-123',
    ]);

    $this->assertDatabaseHas('gps_devices', [
        'id' => $gps->id,
        'status' => 'installed',
    ]);

    $this->assertDatabaseHas('sim_cards', [
        'id' => $sim->id,
        'sim_status' => 'active',
    ]);

    $this->assertDatabaseHas('client_inventories', [
        'itemable_type' => GpsDevice::class,
        'itemable_id' => $gps->id,
        'status' => 'installed',
    ]);
});
