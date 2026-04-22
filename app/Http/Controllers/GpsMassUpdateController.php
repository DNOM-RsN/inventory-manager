<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class GpsMassUpdateController extends Controller
{
    public function index()
    {
        return view('pages.gps-devices.mass-install', [
            'title' => 'Carga Masiva (Instalado)',
        ]);
    }

    /*
    public function uploadInstalled(Request $request)
    {
        // ... (código existente comentado)
    }
    */
}
