<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class AccessoryController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $accessories = Accessory::with(['accessoryType', 'warehouse'])->select('accessories.*');

            return DataTables::of($accessories)
                ->addColumn('type_name', function ($accessory) {
                    return $accessory->accessoryType ? $accessory->accessoryType->name : 'N/A';
                })
                ->addColumn('warehouse_name', function ($accessory) {
                    return $accessory->warehouse ? $accessory->warehouse->name : 'N/A';
                })
                ->make(true);
        }

        return view('pages.accessories.items.index', ['title' => 'Inventario de Accesorios']);
    }
}
