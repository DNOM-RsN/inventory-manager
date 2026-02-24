<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\GpsDevice;
use Illuminate\Support\Facades\DB;

class GpsProgrammingHistoryController extends Controller
{
    public function index()
    {
        $query = GpsDevice::whereNotNull('programmed_at');

        // Visibility restriction
        if (!auth()->user()->hasPermission('inventory.gps.view_others_history')) {
            $query->where('programmed_by', auth()->id());
        }

        $history = $query->select(
            DB::raw('DATE(programmed_at) as date'),
            'programmed_by',
            DB::raw('count(*) as total')
        )
            ->with('programmer')
            ->groupBy('date', 'programmed_by')
            ->orderBy('date', 'desc')
            ->get();

        return view('pages.inventory.gps-devices.programming-history.index', compact('history'));
    }

    public function show($date, $user_id)
    {
        // Visibility restriction check
        if ($user_id != auth()->id() && !auth()->user()->hasPermission('inventory.gps.view_others_history')) {
            abort(403, 'No tiene permisos para visualizar registros de otros usuarios.');
        }

        $devices = GpsDevice::whereNotNull('programmed_at')
            ->whereDate('programmed_at', $date)
            ->where('programmed_by', $user_id)
            ->with(['simCard', 'programmer'])
            ->get();

        return view('pages.inventory.gps-devices.programming-history.show', [
            'devices' => $devices,
            'date' => $date,
            'user_id' => $user_id
        ]);
    }
}
