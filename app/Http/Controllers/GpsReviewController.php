<?php

namespace App\Http\Controllers;

use App\Models\DistributionReturn;
use App\Models\GpsDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GpsReviewController extends Controller
{
    public function index()
    {
        // Obtener todos los GPS pendientes de revisión (agrupados o listados)
        $pendingDevices = GpsDevice::with(['gpsBatch', 'warehouse'])
            ->where('status', 'pending_check')
            ->latest('updated_at')
            ->get();

        // Obtener todos los GPS marcados como dañados
        $damagedDevices = GpsDevice::with(['gpsBatch', 'warehouse', 'reviewer'])
            ->where('status', 'damaged')
            ->latest('updated_at')
            ->get();

        // Obtener devoluciones de GPS desconocidos (aquellos que no estaban en el sistema)
        $unknownReturns = DistributionReturn::where('type', 'gps')
            ->where('item_id', 1)
            ->whereNotNull('confirmed_at')
            ->with('drop')
            ->latest()
            ->get();

        // Obtener almacenes (todos)
        $warehouses = \App\Models\Warehouse::select('id', 'name')->get();

        // Categorías de daño comunes
        $damageReasons = [
            'No enciende',
            'Falla de módulo GPS/GSM',
            'Daño físico (Carcasa/Antenas)',
            'Falla de batería interna',
            'No lee la SIM Card',
            'Otro',
        ];

        return view('pages.inventory.gps-devices.review.index', [
            'pendingDevices' => $pendingDevices,
            'damagedDevices' => $damagedDevices,
            'unknownReturns' => $unknownReturns,
            'warehouses' => $warehouses,
            'damageReasons' => $damageReasons,
            'title' => 'Revisión de GPS',
        ]);
    }

    public function updateStatus(Request $request, GpsDevice $device)
    {
        $request->validate([
            'status' => 'required|in:checked,damaged',
            'status_reason' => 'required_if:status,damaged|nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();

            $device->update([
                'status' => $request->status,
                'status_reason' => $request->status === 'damaged' ? $request->status_reason : null,
                'reviewed_by' => $request->user()->id,
            ]);

            DB::commit();

            $message = $request->status === 'checked'
                ? 'Dispositivo marcado como Revisado y disponible para distribución.'
                : 'Dispositivo marcado como Dañado.';

            // Enviar respuesta JSON si es una petición AJAX (opcional, para UI fluida)
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'status' => $request->status,
                ]);
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al actualizar: '.$e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Error al actualizar el dispositivo: '.$e->getMessage());
        }
    }

    public function createUnknownRegistration($return_id)
    {
        $distReturn = DistributionReturn::with('drop')->findOrFail($return_id);

        // Comprobación de seguridad para asegurar que realmente es una devolución de equipo desconocido
        if ($distReturn->type !== 'gps' || $distReturn->item_id !== 1) {
            return redirect()->route('gps-devices.review.index')->with('error', 'Registro inválido.');
        }

        $warehouses = \App\Models\Warehouse::select('id', 'name')->get();

        return view('pages.inventory.gps-devices.review.register-unknown', [
            'distReturn' => $distReturn,
            'warehouses' => $warehouses,
            'title' => 'Integrar GPS Desconocido',
        ]);
    }

    public function registerUnknown(Request $request, $return_id)
    {
        $request->validate([
            'imei' => 'required|digits:15',
            'model' => 'required|string|max:50',
            'brand' => 'nullable|string|max:50',
            'warehouse_id' => 'required|exists:warehouses,id',
        ], [
            'imei.digits' => 'El IMEI debe tener exactamente 15 dígitos numéricos.',
            'imei.required' => 'El IMEI es obligatorio.',
        ]);

        try {
            DB::beginTransaction();

            $distReturn = DistributionReturn::findOrFail($return_id);

            // Crear o Buscar el Lote Diario
            $batchName = 'R-[DESC]-'.date('dmyY'); // example: R-[DESC]-26022026
            $batch = \App\Models\GpsBatch::firstOrCreate(
                ['name' => $batchName],
                [
                    'brand' => 'VARIOUS',
                    'model' => 'VARIOUS',
                    'quantity' => 0,
                    'type' => 'manual',
                ]
            );
            // Verificamos si el IMEI ya existe en el sistema
            $gps = GpsDevice::where('imei', $request->imei)->first();

            if ($gps) {
                // El equipo ya existe en otra parte; tomamos posesión de él y lo pasamos a pendiente de revisión
                $gps->update([
                    'status' => 'pending_check',
                    'gps_batch_id' => $batch->id,
                    'warehouse_id' => $request->warehouse_id,
                    'model' => $request->model,
                    'brand' => $request->brand ?? $gps->brand,
                ]);
            } else {
                // Es un dispositivo completamente nuevo que nunca se ha registrado
                $gps = GpsDevice::create([
                    'imei' => $request->imei,
                    'model' => $request->model,
                    'brand' => $request->brand ?? 'S/M',
                    'status' => 'pending_check',
                    'gps_batch_id' => $batch->id,
                    'warehouse_id' => $request->warehouse_id,
                ]);
            }

            // Lo eliminamos de la cola de devoluciones "desconocidas" puesto que ya se identificó y pasará a revisión
            $distReturn->delete();

            DB::commit();

            return redirect()->route('gps-devices.review.index')->with('success', 'Equipo registrado con éxito en '.$batchName.' y enviado a pendientes de revisión.');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Error al registrar el equipo: '.$e->getMessage())->withInput();
        }
    }
}
