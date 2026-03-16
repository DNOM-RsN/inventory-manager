<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GpsDevice;

use App\Models\GpsBatch;

class GpsDeviceController extends Controller
{
    public function index()
    {
        return view('pages.gps-devices.index', [
            'gpsDevices' => [], // Now loaded via server-side DataTables
            'title' => 'Inventario GPS',
        ]);
    }


}
