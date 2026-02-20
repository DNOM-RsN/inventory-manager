<?php

namespace App\Http\Controllers;

use App\Models\GpsBatch;
use App\Models\GpsDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GpsBatchController extends Controller
{
    public function index()
    {
        $batches = GpsBatch::withCount(['devices', 'devices as received_count' => function ($query) {
            $query->where('status', 'stock');
        }])->latest()->get();

        $warehouses = \App\Models\Warehouse::all();

        return view('pages.gps-devices.batches.index', compact('batches', 'warehouses') + ['title' => 'Lotes de GPS']);
    }

    public function create()
    {
        return view('pages.gps-devices.batches.create', ['title' => 'Nuevo Lote GPS']);
    }

    public function show(GpsBatch $gpsBatch)
    {
        $gpsBatch->load(['devices' => function ($query) {
            $query->with('warehouse');
        }]);

        $uniqueBoxesCount = $gpsBatch->devices->whereNotNull('box_code')->unique('box_code')->count();

        return view('pages.gps-devices.batches.show', [
            'batch' => $gpsBatch,
            'uniqueBoxesCount' => $uniqueBoxesCount,
            'title' => 'Detalle de Lote GPS'
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'imeis' => 'required_without:file|nullable|string',
            'file' => 'required_without:imeis|nullable|file|mimes:xls,xlsx,csv',
            'type' => 'required|in:individual,box',
        ]);

        $type = $request->type;
        $deviceData = [];
        $tempPath = null;

        try {
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $path = $file->getRealPath();
                $extension = $file->getClientOriginalExtension();

                $reader = \Spatie\SimpleExcel\SimpleExcelReader::create($path, $extension);

                // For Teltonika/Box mode, we might need a specific header row or no headers
                if ($type === 'box') {
                    // Try to detect headers or just iterate all rows if it's a raw dump
                    $rows = $reader->getRows();
                } else {
                    $rows = $reader->noHeaderRow()->getRows();
                }

                $rows->each(function (array $row) use (&$deviceData, $type) {
                    $imei = null;
                    $boxCode = null;

                    foreach ($row as $col) {
                        $col = trim((string)$col);
                        if (empty($col)) continue;

                        // Identify IMEI (15 digits)
                        if (!$imei && preg_match('/^\d{15}$/', $col)) {
                            $imei = $col;
                        }

                        // Identify Box Code (only for box mode)
                        if ($type === 'box' && !$boxCode) {
                            if (preg_match('/^\d{3}-\d{3}$/', $col)) {
                                $boxCode = $col;
                            } elseif (preg_match('/^Box\s*[:#]?\s*([A-Za-z0-9\-\.]+)/i', $col, $matches)) {
                                $boxCode = $matches[1];
                            }
                        }
                    }

                    if ($imei) {
                        $deviceData[$imei] = [
                            'imei' => $imei,
                            'box_code' => $boxCode
                        ];
                    }
                });
            } else {
                // Parse from textarea (existing logic)
                $lines = preg_split('/[\r\n]+/', $request->imeis, -1, PREG_SPLIT_NO_EMPTY);

                foreach ($lines as $line) {
                    if ($type === 'box') {
                        if (stripos($line, 'Box No') !== false && stripos($line, 'IMEI') !== false) {
                            continue;
                        }

                        $columns = preg_split('/\t+/', trim($line));
                        $imei = null;
                        $boxCode = null;

                        foreach ($columns as $col) {
                            $col = trim($col);
                            if (empty($col)) continue;

                            if (!$imei && preg_match('/^\d{15}$/', $col)) {
                                $imei = $col;
                            }

                            if (!$boxCode && preg_match('/^\d{3}-\d{3}$/', $col)) {
                                $boxCode = $col;
                            } elseif (!$boxCode && preg_match('/^Box\s*[:#]?\s*([A-Za-z0-9\-\.]+)/i', $col, $matches)) {
                                $boxCode = $matches[1];
                            }
                        }

                        // Fallback: Loose Regex
                        if (!$imei) {
                            if (preg_match('/(\d{15})/', $line, $matches)) $imei = $matches[1];
                        }
                        if (!$boxCode) {
                            if (preg_match('/(\d{3}-\d{3})/', $line, $matches)) $boxCode = $matches[1];
                        }

                        if ($imei) {
                            $deviceData[$imei] = ['imei' => $imei, 'box_code' => $boxCode];
                        }
                    } else {
                        // Individual mode
                        $imeiList = preg_split('/[\n,\s]+/', $line, -1, PREG_SPLIT_NO_EMPTY);
                        foreach ($imeiList as $i) {
                            $i = trim($i);
                            if (preg_match('/^\d{15}$/', $i)) {
                                $deviceData[$i] = ['imei' => $i, 'box_code' => null];
                            }
                        }
                    }
                }
            }

            if (empty($deviceData)) {
                return back()->withErrors(['imeis' => 'No se encontraron datos válidos.'])->withInput();
            }

            DB::beginTransaction();

            $batch = GpsBatch::create([
                'name' => $request->name,
                'brand' => $request->brand,
                'model' => $request->model,
                'quantity' => count($deviceData),
                'type' => $type,
            ]);

            foreach ($deviceData as $data) {
                GpsDevice::create([
                    'imei' => $data['imei'],
                    'model' => $request->model,
                    'brand' => $request->brand,
                    'status' => 'pending_reception',
                    'gps_batch_id' => $batch->id,
                    'box_code' => $data['box_code'],
                ]);
            }

            DB::commit();
            return redirect()->route('gps-batches.index')->with('success', 'Lote de GPS registrado exitosamente.');
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) DB::rollBack();
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                return back()->withErrors(['error' => 'Uno o más IMEIs ya están registrados en el sistema.'])->withInput();
            }
            return back()->withErrors(['error' => 'Error: ' . $e->getMessage()])->withInput();
        }
    }
    public function validateView(GpsBatch $gpsBatch)
    {
        $gpsBatch->loadCount(['devices', 'devices as received_count' => function ($query) {
            $query->where('status', 'stock');
        }]);

        $warehouses = \App\Models\Warehouse::all();

        return view('pages.gps-devices.batches.validate', compact('gpsBatch', 'warehouses') + ['title' => 'Validar Lote GPS']);
    }

    public function validateBox(Request $request, GpsBatch $gpsBatch)
    {
        $request->validate([
            'qr_content' => 'required|string',
            'warehouse_id' => 'required|exists:warehouses,id',
        ]);

        $qrContent = trim($request->qr_content);
        $warehouseId = $request->warehouse_id;
        $warehouse = \App\Models\Warehouse::find($warehouseId);

        $updatedCount = 0;
        $boxCode = null;

        try {
            DB::beginTransaction();

            if ($gpsBatch->type === 'box') {
                // --- BOX MODE ---
                // Input is simply the Box Code (e.g., "037-654")
                $boxCode = $qrContent;

                // Update all devices in this batch with matching box_code
                $affected = GpsDevice::where('gps_batch_id', $gpsBatch->id)
                    ->where('box_code', $boxCode)
                    ->where('status', 'pending_reception') // Only update pending ones? Or re-validate allowed?
                    ->update([
                        'warehouse_id' => $warehouseId,
                        'status' => 'stock'
                    ]);

                if ($affected == 0) {
                    // Check if they exist but are already validated
                    $exists = GpsDevice::where('gps_batch_id', $gpsBatch->id)->where('box_code', $boxCode)->exists();
                    if (!$exists) {
                        throw new \Exception("No se encontró ninguna caja con el código '{$boxCode}' en este lote.");
                    }
                    // If exists but 0 affected, maybe they are already validated.
                }
                $updatedCount = $affected;
            } else {
                // --- INDIVIDUAL MODE (Jimi/QR) ---

                // 1. Extract Box Number
                if (preg_match('/(?:Boxno:|BOX NO:)\s*([^\s]+)/i', $qrContent, $matches)) {
                    $boxCode = $matches[1];
                }

                // 2. Extract IMEIs
                preg_match_all('/\d{15}/', $qrContent, $matches);
                $scannedImeis = $matches[0] ?? [];

                if (empty($scannedImeis)) {
                    // Maybe user scanned just one IMEI text?
                    if (preg_match('/^\d{15}$/', $qrContent)) {
                        $scannedImeis = [$qrContent];
                    } else {
                        return back()->with('error', 'No se detectaron IMEIs válidos.');
                    }
                }

                // Find devices from this batch that match scanned IMEIs
                $devices = GpsDevice::where('gps_batch_id', $gpsBatch->id)
                    ->whereIn('imei', $scannedImeis)
                    ->get();

                foreach ($devices as $device) {
                    $device->update([
                        'warehouse_id' => $warehouseId,
                        'box_code' => $boxCode ?? $device->box_code, // Keep existing if null? or update
                        'status' => 'stock'
                    ]);
                    $updatedCount++;
                }
            }

            // Update session history
            $historyItem = [
                'id' => uniqid(),
                'time' => now()->format('H:i:s'),
                'mode' => $gpsBatch->type,
                'warehouse' => $warehouse->name,
                'box_code' => $boxCode ?? 'N/A',
                'count' => $updatedCount,
                'code' => $gpsBatch->name . " ({$updatedCount})",
            ];

            $history = session('reception_history', []);
            array_unshift($history, $historyItem);
            $history = array_slice($history, 0, 10); // Keep last 10
            session(['reception_history' => $history]);

            DB::commit();

            $message = $gpsBatch->type === 'box'
                ? "Caja {$boxCode} validada con éxito ({$updatedCount} dispositivos)."
                : "Se validaron {$updatedCount} equipos exitosamente.";

            return redirect()->route('gps-batches.validate', $gpsBatch)->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }
}
