<?php

namespace App\Http\Controllers;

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
