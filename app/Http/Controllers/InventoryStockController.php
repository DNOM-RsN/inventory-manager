<?php

namespace App\Http\Controllers;

use App\Models\GpsDevice;
use App\Models\SimCard;
use App\Models\Material;
use Illuminate\Http\Request;

class InventoryStockController extends Controller
{
    public function index()
    {
        // GPS Counts by status
        $gpsStock = GpsDevice::where('status', 'stock')->count();
        $gpsProgrammed = GpsDevice::whereIn('status', ['programmed', 'Programado'])->count();
        $gpsChecked = GpsDevice::where('status', 'checked')->count();
        $gpsDamaged = GpsDevice::where('status', 'damaged')->count();
        $gpsPending = GpsDevice::where('status', 'pending_check')->count();
        $gpsDistributed = GpsDevice::where('status', 'distributed')->count();
        $gpsInstalled = GpsDevice::where('status', 'installed')->count();
        $gpsTotal = GpsDevice::count();

        // SIM Counts
        $simTotal = SimCard::count();
        $simAvailable = SimCard::whereDoesntHave('gpsDevice')->count();

        // Materials
        $materials = Material::all();

        return view('pages.inventory.stock.index', compact(
            'gpsStock',
            'gpsProgrammed',
            'gpsChecked',
            'gpsDamaged',
            'gpsPending',
            'gpsDistributed',
            'gpsInstalled',
            'gpsTotal',
            'simTotal',
            'simAvailable',
            'materials'
        ));
    }
}
