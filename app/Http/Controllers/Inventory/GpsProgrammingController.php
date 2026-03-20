<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class GpsProgrammingController extends Controller
{
    public function index()
    {
        return view('pages.inventory.gps-devices.programming');
    }

    public function searchGps(Request $request)
    {
        $request->validate(['imei' => 'required|string']);

        $gps = \App\Models\GpsDevice::with('simCard')
            ->where('imei', $request->imei)
            ->first();

        if (!$gps) {
            return response()->json([
                'status' => 'error',
                'message' => 'No se encontró un Equipo GPS con ese IMEI.'
            ], 404);
        }

        if ($gps->status === 'pending_reception') {
            return response()->json([
                'status' => 'error',
                'message' => 'Este Equipo GPS está pendiente de recepción. Debe validarlo primero.'
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $gps->id,
                'imei' => $gps->imei,
                'model' => $gps->model,
                'brand' => $gps->brand,
                'status' => $gps->status,
                'current_sim' => $gps->simCard ? $gps->simCard->iccid : null
            ]
        ]);
    }

    public function searchSim(Request $request)
    {
        $request->validate(['iccid' => 'required|string']);

        $sim = \App\Models\SimCard::where('iccid', $request->iccid)->first();

        if (!$sim) {
            return response()->json([
                'status' => 'error',
                'message' => 'La SIM Card no existe en el sistema.'
            ], 404);
        }

        if ($sim->sim_status === 'pending_reception') {
            return response()->json([
                'status' => 'error',
                'message' => 'Esta SIM Card está pendiente de recepción. Debe validarla primero.'
            ], 400);
        }

        // Debe estar disponible (ya verificamos que el estado es stock)
        // Se puede ajustar si existe otra columna que indique el estado de uso de la SIM
        $isLinked = \App\Models\GpsDevice::where('sim_card_id', $sim->id)->exists();

        if ($isLinked) {
            return response()->json([
                'status' => 'error',
                'message' => 'Esta SIM Card ya está enlazada a otro equipo GPS.'
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $sim->id,
                'iccid' => $sim->iccid,
                'status' => $sim->sim_status ?? 'Stock',
            ]
        ]);
    }

    public function autocompleteGps(Request $request)
    {
        $query = $request->get('q', '');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $gpsList = \App\Models\GpsDevice::where('imei', 'LIKE', '%' . $query . '%')
            ->limit(15)
            ->get(['id', 'imei', 'brand', 'model']);

        $results = $gpsList->map(function ($gps) {
            return [
                'value' => $gps->imei,
                'text'  => $gps->imei . ' (' . ($gps->brand ?? 'N/A') . ' ' . ($gps->model ?? 'N/A') . ')'
            ];
        });

        return response()->json($results);
    }

    public function autocompleteSim(Request $request)
    {
        $query = $request->get('q', '');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        // Solo devolvemos las tarjetas SIM que no estén enlazadas a otro GPS
        $linkedSimIds = \App\Models\GpsDevice::whereNotNull('sim_card_id')->pluck('sim_card_id')->toArray();

        $simList = \App\Models\SimCard::where('iccid', 'LIKE', '%' . $query . '%')
            ->whereNotIn('id', $linkedSimIds)
            ->limit(15)
            ->get(['id', 'iccid', 'sim_status']);

        $results = $simList->map(function ($sim) {
            return [
                'value' => $sim->iccid,
                'text'  => $sim->iccid . ' - ' . ($sim->sim_status ?? 'Stock')
            ];
        });

        return response()->json($results);
    }

    public function link(Request $request)
    {
        $request->validate([
            'gps_id' => 'required|exists:gps_devices,id',
            'sim_id' => 'required|exists:sim_cards,id',
        ]);

        $gps = \App\Models\GpsDevice::findOrFail($request->gps_id);

        // Verificación de Autorización: Si el dispositivo ya fue programado/vinculado,
        // solo los usuarios con el permiso 'override_link' pueden modificarlo.
        if ($gps->sim_card_id !== null && !auth()->user()->hasPermission('inventory.gps.override_link')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Este equipo ya está vinculado. No tiene permisos para sobreescribir la vinculación.'
            ], 403);
        }

        // Última comprobación de sanidad
        $simTaken = \App\Models\GpsDevice::where('sim_card_id', $request->sim_id)
            ->where('id', '!=', $gps->id)
            ->exists();

        if ($simTaken) {
            return response()->json(['status' => 'error', 'message' => 'SIM ya ocupada por otro equipo.'], 400);
        }

        // Si el equipo GPS ya tenía una SIM vinculada, revertimos su estado a stock
        if ($gps->sim_card_id && $gps->sim_card_id !== $request->sim_id) {
            $oldSim = \App\Models\SimCard::find($gps->sim_card_id);
            if ($oldSim) {
                $oldSim->sim_status = 'stock';
                $oldSim->save();
            }
        }

        $gps->sim_card_id = $request->sim_id;
        $gps->status = 'Programado'; // Actualizar estado del GPS
        $gps->programmed_by = auth()->id(); // Registrar qué usuario la programó
        $gps->programmed_at = now(); // Registrar cuándo se programó
        $gps->save();

        // Actualizar el estado de la Tarjeta SIM
        $sim = \App\Models\SimCard::find($request->sim_id);
        if ($sim) {
            $sim->sim_status = 'Programada';
            $sim->save();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Equipo GPS enlazado correctamente con la SIM Card.'
        ]);
    }
}
