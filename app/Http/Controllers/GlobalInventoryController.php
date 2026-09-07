<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class GlobalInventoryController extends Controller
{
    public function index()
    {
        // 1. Materiales
        $materials = DB::table('materials')
            ->select('id', 'image_path as photo', 'name', DB::raw('"Material" as category'), 'quantity as stock', DB::raw('"materials.index" as route_name'))
            ->get();

        // 2. Dispositivos GPS (agrupados por modelo)
        $gps = DB::table('gps_devices')
            ->join('equipment_models', 'gps_devices.equipment_model_id', '=', 'equipment_models.id')
            ->select('equipment_models.id', 'equipment_models.image_path as photo', 'equipment_models.name', DB::raw('"Dispositivo GPS" as category'), DB::raw('count(*) as stock'), DB::raw('"gps-devices.index" as route_name'))
            ->where('gps_devices.status', 'stock')
            ->groupBy('equipment_models.id', 'equipment_models.image_path', 'equipment_models.name')
            ->get();

        // 3. Simcards (agrupadas por carrier)
        $simcards = DB::table('sim_cards')
            ->join('sim_card_batches', 'sim_cards.batch_id', '=', 'sim_card_batches.id')
            ->select(DB::raw('MIN(sim_cards.id) as id'), DB::raw('NULL as photo'), 'sim_card_batches.brand as name', DB::raw('"Simcard" as category'), DB::raw('count(*) as stock'), DB::raw('"sim-cards.index" as route_name'))
            ->where('sim_cards.sim_status', 'stock')
            ->groupBy('sim_card_batches.brand')
            ->get();

        // 4. Accesorios (agrupados por tipo)
        $accessories = DB::table('accessories')
            ->join('accessory_types', 'accessories.accessory_type_id', '=', 'accessory_types.id')
            ->select('accessory_types.id', 'accessory_types.image_path as photo', 'accessory_types.name', DB::raw('"Accesorio" as category'), DB::raw('count(*) as stock'), DB::raw('"accessories.index" as route_name'))
            ->where('accessories.status', 'available')
            ->groupBy('accessory_types.id', 'accessory_types.image_path', 'accessory_types.name')
            ->get();

        $inventory = $materials->concat($gps)->concat($simcards)->concat($accessories);

        return view('pages.global-inventory.index', compact('inventory'), ['title' => 'Inventario Global']);
    }
}
