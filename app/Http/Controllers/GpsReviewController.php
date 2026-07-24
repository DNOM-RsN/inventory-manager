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
        // Solo necesitamos los contadores para las pestañas
        $pendingCount = GpsDevice::where('status', 'pending_check')->count();
        $damagedCount = GpsDevice::where('status', 'damaged')->count();
        $unknownCount = DistributionReturn::where('type', 'gps')
            ->where('item_id', 1)
            ->whereNotNull('confirmed_at')
            ->whereNull('resolved_at')
            ->count();
        $historyCount = \App\Models\GpsReview::count();

        // Obtener almacenes (todos)
        $warehouses = \App\Models\Warehouse::select('id', 'name')->get();

        // Obtener marcas y modelos
        $brands = \App\Models\Brand::with('models')->where('type', 'gps')->get();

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
            'pendingCount' => $pendingCount,
            'damagedCount' => $damagedCount,
            'unknownCount' => $unknownCount,
            'historyCount' => $historyCount,
            'warehouses' => $warehouses,
            'brands' => $brands,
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

            // Crear el registro de historial en la nueva tabla
            \App\Models\GpsReview::create([
                'gps_device_id' => $device->id,
                'user_id' => $request->user()->id,
                'status' => $request->status,
                'reason' => $request->status === 'damaged' ? $request->status_reason : 'Revisión exitosa',
                'observations' => $request->status === 'checked' ? 'El equipo pasó todas las pruebas técnicas.' : 'Equipo retirado por falla técnica.',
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
            // Marcamos como resuelto en lugar de borrar para mantener la trazabilidad
            $distReturn->update([
                'resolved_at' => now(),
                'resolved_gps_id' => $gps->id,
            ]);

            DB::commit();

            return redirect()->route('gps-devices.review.index')->with('success', 'Equipo registrado con éxito en '.$batchName.' y enviado a pendientes de revisión.');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Error al registrar el equipo: '.$e->getMessage())->withInput();
        }
    }

    public function history()
    {
        $reviews = \App\Models\GpsReview::with(['gpsDevice', 'user'])
            ->latest()
            ->paginate(25);

        return view('pages.inventory.gps-devices.review.history', [
            'reviews' => $reviews,
            'title' => 'Historial de Revisiones',
        ]);
    }

    public function registerManual(Request $request)
    {
        $request->validate([
            'imei' => 'required|digits:15|unique:gps_devices,imei',
            'brand' => 'required|string|max:50',
            'model' => 'required|string|max:50',
            'warehouse_id' => 'required|exists:warehouses,id',
        ], [
            'imei.digits' => 'El IMEI debe tener exactamente 15 dígitos numéricos.',
            'imei.required' => 'El IMEI es obligatorio.',
            'imei.unique' => 'El IMEI ya existe en la base de datos.',
            'brand.required' => 'La marca es obligatoria.',
            'model.required' => 'El modelo es obligatorio.',
            'warehouse_id.required' => 'El almacén es obligatorio.',
        ]);

        try {
            DB::beginTransaction();

            // Crear o Buscar el Lote Diario
            $batchName = 'R-[MANUAL]-'.date('dmyY');
            $batch = \App\Models\GpsBatch::firstOrCreate(
                ['name' => $batchName],
                [
                    'brand' => $request->brand,
                    'model' => $request->model,
                    'quantity' => 0,
                    'type' => 'manual',
                ]
            );

            // Crear el dispositivo GPS
            $gps = GpsDevice::create([
                'imei' => $request->imei,
                'model' => $request->model,
                'brand' => $request->brand,
                'status' => 'pending_check',
                'gps_batch_id' => $batch->id,
                'warehouse_id' => $request->warehouse_id,
            ]);

            // Actualizar la cantidad del lote
            $batch->increment('quantity');

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'GPS registrado con éxito en el lote '.$batchName.' y enviado a pendientes de revisión.',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al registrar el GPS: '.$e->getMessage(),
            ], 500);
        }
    }

    public function registerMassive(Request $request, \App\Services\GpsIngestionService $ingestionService)
    {
        $request->validate([
            'brand' => 'required|string|max:50',
            'model' => 'required|string|max:50',
            'warehouse_id' => 'required|exists:warehouses,id',
        ], [
            'brand.required' => 'La marca es obligatoria.',
            'model.required' => 'El modelo es obligatorio.',
            'warehouse_id.required' => 'El almacén es obligatorio.',
        ]);

        try {
            $deviceData = $ingestionService->parseInputFromRequest($request);

            if (empty($deviceData)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontraron IMEIs válidos en los datos proporcionados.',
                ], 400);
            }

            DB::beginTransaction();

            $batchName = 'R-[MASIVO]-'.date('dmyY');
            $batch = \App\Models\GpsBatch::firstOrCreate(
                ['name' => $batchName],
                [
                    'brand' => $request->brand,
                    'model' => $request->model,
                    'quantity' => 0,
                    'type' => 'manual',
                ]
            );

            $insertData = [];
            $now = now();
            $existingCount = 0;
            $insertedCount = 0;
            $existingImeis = [];

            // Obtener los IMEIs extraídos
            $extractedImeis = array_column($deviceData, 'imei');
            
            // Buscar cuáles ya existen
            $existingDevices = \App\Models\GpsDevice::whereIn('imei', $extractedImeis)->pluck('imei')->toArray();

            foreach ($deviceData as $data) {
                if (in_array($data['imei'], $existingDevices)) {
                    $existingCount++;
                    $existingImeis[] = $data['imei'];
                    continue;
                }

                // Evitar duplicados dentro del mismo lote de inserción
                if (in_array($data['imei'], array_column($insertData, 'imei'))) {
                    continue;
                }

                $insertData[] = [
                    'imei' => $data['imei'],
                    'model' => $request->model,
                    'brand' => $request->brand,
                    'status' => 'pending_check',
                    'gps_batch_id' => $batch->id,
                    'warehouse_id' => $request->warehouse_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $insertedCount++;
            }

            if ($insertedCount > 0) {
                foreach (array_chunk($insertData, 500) as $chunk) {
                    \App\Models\GpsDevice::insert($chunk);
                }
                $batch->increment('quantity', $insertedCount);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Se registraron {$insertedCount} equipos exitosamente." . ($existingCount > 0 ? " Se omitieron {$existingCount} IMEIs porque ya existen." : ""),
                'inserted' => $insertedCount,
                'omitted' => $existingCount,
                'omitted_imeis' => $existingImeis,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al registrar masivamente: '.$e->getMessage(),
            ], 500);
        }
    }
}
