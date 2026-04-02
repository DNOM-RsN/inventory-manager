<?php

use App\Models\GpsDevice;
use App\Models\Material;
use App\Models\SimCard;
use App\Models\TechnicianAssignment;
use App\Models\TechnicianAssignmentItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('loads technician profile extremely fast without N+1 queries', function () {
    try {
        // 0. Create a Warehouse to satisfy SQL foreign key constraints
        $warehouse = \App\Models\Warehouse::create([
            'name' => 'Warehouse Test',
            'location' => 'HQ Test',
        ]);

        $simBatch = \App\Models\SimCardBatch::create(['name' => 'Batch Test']);

        // 1. Create a technician manually (No Factories needed)
        $technician = User::create([
            'name' => 'Tech Test',
            'email' => 'tech'.uniqid().'@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        // 2. Create items
        $gps = [];
        for ($i = 0; $i < 15; $i++) {
            $gps[] = GpsDevice::create([
                'imei' => 'IMEITEST'.uniqid(),
                'model' => 'GV300',
                'brand' => 'Queclink',
                'status' => 'campo',
                'warehouse_id' => $warehouse->id,
            ]);
        }

        $sims = [];
        for ($i = 0; $i < 15; $i++) {
            $sims[] = SimCard::create([
                'iccid' => 'ICCIDTEST'.uniqid(),
                'sim_status' => 'stock',
                'warehouse_id' => $warehouse->id,
                'batch_id' => $simBatch->id,
            ]);
        }

        $material = Material::create([
            'name' => 'Cable Test '.uniqid(),
            'description' => 'Material autogenerado para el test',
        ]);
        $materials = [$material];

        // 3. Complete Assignment
        $assignment = TechnicianAssignment::create([
            'user_id' => $technician->id,
            'assigned_by' => $technician->id,
            'status' => 'active',
            'notes' => 'Testing assignment block',
        ]);

        // Populate assignment items
        foreach ($gps as $device) {
            TechnicianAssignmentItem::create([
                'technician_assignment_id' => $assignment->id,
                'item_type' => 'gps',
                'item_id' => $device->id,
                'quantity' => 1,
                'status' => 'assigned',
            ]);
        }

        foreach ($sims as $sim) {
            TechnicianAssignmentItem::create([
                'technician_assignment_id' => $assignment->id,
                'item_type' => 'sim',
                'item_id' => $sim->id,
                'quantity' => 1,
                'status' => 'assigned',
            ]);
        }

        foreach ($materials as $material) {
            TechnicianAssignmentItem::create([
                'technician_assignment_id' => $assignment->id,
                'item_type' => 'material',
                'item_id' => $material->id,
                'quantity' => 5,
                'status' => 'assigned',
            ]);
        }

        // Sanity check: Total assigned items = 31
        $totalAssigned = TechnicianAssignmentItem::where('technician_assignment_id', $assignment->id)->count();
        expect($totalAssigned)->toBe(31);

    } catch (\Throwable $e) {
        file_put_contents(base_path('test_error.log'), $e->getMessage());
        throw $e;
    }

    // 4. Force query tracking
    DB::flushQueryLog();
    DB::enableQueryLog();

    // 5. Navigate to their profile
    $response = $this->actingAs($technician)->get(route('tecnicos.show', $technician->id));

    // The page should load successfully
    $response->assertOk();

    // 6. Assert optimization!
    $queries = DB::getQueryLog();
    $queryCount = count($queries);

    // With N+1, it would be at LEAST 33 queries + base queries (~45 total).
    // Without N+1, it should be exactly ~8 to 12 queries.
    // So we assert strictly less than 15.
    expect($queryCount)->toBeLessThan(15);
});
