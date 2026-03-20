<?php

namespace App\Http\Controllers;

use App\Models\GpsBatch;
use App\Models\GpsDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GpsBatchController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $batches = GpsBatch::with('equipmentModel.brand');

            return \Yajra\DataTables\Facades\DataTables::of($batches)
                ->addColumn('created_at_fmt', function ($batch) {
                    return '<span class="text-xs font-black text-gray-400">' . $batch->created_at->format('Y/m/d H:i') . '</span>';
                })
                ->addColumn('name_html', function ($batch) {
                    return '<div class="flex items-center gap-3 font-black text-gray-900 dark:text-gray-100">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                                    <span class="material-symbols-outlined">inventory_2</span>
                                </div>
                                <span>' . $batch->name . '</span>
                            </div>';
                })
                ->addColumn('brand_html', function ($batch) {
                    return '<span class="text-xs font-black uppercase text-gray-900 dark:text-gray-300">' . $batch->brand . '</span>';
                })
                ->addColumn('model_html', function ($batch) {
                    return '<span class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter">' . $batch->model . '</span>';
                })
                ->addColumn('devices_html', function ($batch) {
                    $count = $batch->devices()->count();
                    return '<span class="text-sm font-black text-brand-600" data-total="' . $count . '">' . $count . '</span>';
                })
                ->addColumn('received_html', function ($batch) {
                    $count = $batch->devices()->where('status', '!=', 'pending_reception')->count();
                    return '<span class="text-sm font-black text-emerald-600" data-received="' . $count . '">' . $count . '</span>';
                })
                ->addColumn('progress_html', function ($batch) {
                    $total = $batch->devices()->count();
                    $received = $batch->devices()->where('status', '!=', 'pending_reception')->count();
                    $percentage = $total > 0 ? round(($received / $total) * 100) : 0;
                    $color = $percentage == 100 ? 'bg-emerald-500 shadow-[0_0_10px_rgba(16,185,129,0.3)]' : 'bg-brand-500 shadow-[0_0_10px_rgba(37,99,235,0.3)]';
                    return '<div class="flex flex-col gap-1.5 min-w-[100px]">
                                <div class="flex items-center justify-between text-[9px] font-black uppercase text-gray-400">
                                    <span>' . $percentage . '%</span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                    <div class="h-full rounded-full transition-all duration-700 ' . $color . '" style="width: ' . $percentage . '%"></div>
                                </div>
                            </div>';
                })
                ->addColumn('actions', function ($batch) {
                    $user = auth()->user();
                    $btn = '<div class="flex justify-end gap-2">';
                    $total = $batch->devices()->count();
                    $received = $batch->devices()->where('status', '!=', 'pending_reception')->count();

                    if ($received < $total && $user->can('gps_devices.validate')) {
                        $btn .= '<a href="' . route('gps-batches.validate', $batch->id) . '" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter bg-linear-to-r from-brand-600 to-indigo-600 text-white shadow-lg hover:from-brand-500 hover:to-indigo-500 text-xs h-8"><span class="material-symbols-outlined !text-sm">qr_code_scanner</span> Validar</a>';
                    }

                    $btn .= '<a href="' . route('gps-batches.show', $batch->id) . '" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-slate-200 bg-transparent text-slate-700 hover:border-slate-300 hover:bg-slate-50 text-xs h-8"><span class="material-symbols-outlined !text-sm">visibility</span> Ver</a>';

                    if ($user->can('gps_devices.edit')) {
                        $btn .= '<a href="' . route('gps-batches.edit', $batch->id) . '" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-slate-200 bg-transparent text-slate-700 hover:border-slate-300 hover:bg-slate-50 text-xs h-8"><span class="material-symbols-outlined !text-sm">edit</span></a>';
                    }
                    if ($user->can('gps_devices.delete')) {
                        $btn .= '<button onclick="deleteBatch(' . $batch->id . ')" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-red-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-slate-200 bg-transparent text-red-600 hover:border-red-300 hover:bg-red-50 text-xs h-8"><span class="material-symbols-outlined !text-sm">delete</span></button>';
                    }

                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['created_at_fmt', 'name_html', 'brand_html', 'model_html', 'devices_html', 'received_html', 'progress_html', 'actions'])
                ->make(true);
        }

        return view('pages.gps-devices.batches.index', ['title' => 'Lotes de GPS']);
    }

    public function create()
    {
        $brands = \App\Models\Brand::all();
        $warehouses = \App\Models\Warehouse::all();
        return view('pages.gps-devices.batches.create', [
            'title' => 'Nuevo Lote GPS',
            'brands' => $brands,
            'warehouses' => $warehouses
        ]);
    }

    public function show(Request $request, GpsBatch $gpsBatch)
    {
        if ($request->ajax()) {
            $devices = $gpsBatch->devices()->with('warehouse')->select('gps_devices.*');

            return \Yajra\DataTables\Facades\DataTables::of($devices)
                ->addColumn('index', function ($row) {
                    static $index = 0;
                    $index++;
                    // Datatables maneja la paginación
                    return '';
                })
                ->addColumn('imei_html', function ($device) {
                    return '<div class="flex items-center gap-3 font-mono text-sm font-bold tracking-widest text-gray-800 dark:text-gray-200">
                                <span class="material-symbols-outlined text-gray-300 dark:text-gray-600 text-[18px]">barcode_scanner</span>
                                ' . $device->imei . '
                            </div>';
                })
                ->addColumn('warehouse_html', function ($device) {
                    $name = $device->warehouse ? $device->warehouse->name : 'N/A';
                    return '<span class="text-xs font-black text-gray-700 dark:text-gray-300 uppercase">' . $name . '</span>';
                })
                ->addColumn('box_html', function ($device) {
                    if ($device->box_code) {
                        return '<div class="flex items-center gap-2 text-sm font-black text-blue-500">
                                    <span class="material-symbols-outlined text-sm">package_2</span>
                                    ' . $device->box_code . '
                                </div>';
                    }
                    return '<span class="text-[10px] font-bold text-gray-300 uppercase">N/A</span>';
                })
                ->addColumn('status_html', function ($device) {
                    return \App\Helpers\StatusBadge::render($device->status);
                })
                ->rawColumns(['imei_html', 'warehouse_html', 'box_html', 'status_html'])
                ->make(true);
        }

        $uniqueBoxesCount = $gpsBatch->devices()->whereNotNull('box_code')->distinct()->count('box_code');
        $devicesCount = $gpsBatch->devices()->count();

        return view('pages.gps-devices.batches.show', [
            'batch' => $gpsBatch,
            'uniqueBoxesCount' => $uniqueBoxesCount,
            'devicesCount' => $devicesCount,
            'title' => 'Detalle de Lote GPS'
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'equipment_model_id' => 'required|exists:equipment_models,id',
            'imeis' => 'required_without:file|nullable|string',
            'file' => 'required_without:imeis|nullable|file|mimes:xls,xlsx,csv',
            'type' => 'required|in:individual,box',
            'apply_validation' => 'nullable|boolean',
            'warehouse_id' => 'required_if:apply_validation,1|nullable|exists:warehouses,id',
        ]);

        $equipmentModel = \App\Models\EquipmentModel::with('brand')->find($request->equipment_model_id);
        $brandName = $equipmentModel->brand->name;
        $modelName = $equipmentModel->name;

        $type = $request->type;
        $deviceData = [];
        $tempPath = null;

        try {
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $path = $file->getRealPath();
                $extension = $file->getClientOriginalExtension();

                $reader = \Spatie\SimpleExcel\SimpleExcelReader::create($path, $extension);

                // En modo Teltonika/Caja, podemos necesitar detectar la fila de encabezados o leer directamente
                if ($type === 'box') {
                    // Intentamos detectar encabezados o simplemente iterar todas las filas
                    $rows = $reader->getRows();
                } else {
                    $rows = $reader->noHeaderRow()->getRows();
                }

                $rows->each(function (array $row) use (&$deviceData, $type) {
                    $imei = null;
                    $boxCode = null;

                    // If user provides specifically col1: box, col2: imei (often without headers)
                    $values = array_values($row);
                    if (count($values) >= 2 && $type === 'box') {
                        $col1 = trim((string)$values[0]);
                        $col2 = trim((string)$values[1]);
                        
                        // Check if col1 looks like a box code and col2 looks like an IMEI
                        if (preg_match('/^\d{15}$/', $col2) && !empty($col1)) {
                            $boxCode = $col1;
                            $imei = $col2;
                        }
                    }

                    // Fallback to dynamic parsing if the specific format (Box, IMEI) is not found
                    if (!$imei) {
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
                                } elseif (preg_match('/^[A-Za-z0-9\-\.]+$/', $col) && strlen($col) < 15) {
                                    // Accept generic strings as box codes if they are short and we don't have one yet
                                    $boxCode = $col;
                                }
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
                // Procesar desde área de texto (lógica de copia y pega)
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

                        // Respaldo (Fallback): Expresión regular flexible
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
                        // Modo individual (lista de IMEIs uno por línea o comas)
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
                'equipment_model_id' => $equipmentModel->id,
                'brand' => $brandName,
                'model' => $modelName,
                'quantity' => count($deviceData),
                'type' => $type,
            ]);

            $now = now();
            $insertData = [];
            $applyValidation = $request->boolean('apply_validation');
            $warehouseId = $request->warehouse_id;
            $status = $applyValidation ? 'stock' : 'pending_reception';

            foreach ($deviceData as $data) {
                $insertData[] = [
                    'imei' => $data['imei'],
                    'equipment_model_id' => $equipmentModel->id,
                    'model' => $modelName,
                    'brand' => $brandName,
                    'status' => $status,
                    'gps_batch_id' => $batch->id,
                    'box_code' => $data['box_code'],
                    'warehouse_id' => $applyValidation ? $warehouseId : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($insertData, 500) as $chunk) {
                GpsDevice::insert($chunk);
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
            $query->where('status', '!=', 'pending_reception');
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
                // --- MODO CAJA COMPLETA ---
                // Extraer Número de Caja si tiene prefijo, si no, usar texto tal cual
                if (preg_match('/(?:Box\s*[:#]?|BOX NO:|Boxno:)\s*([A-Za-z0-9\-\.]+)/i', $qrContent, $matches)) {
                    $boxCode = $matches[1];
                } elseif (preg_match('/(\d{3}-\d{3})/', $qrContent, $matches)) {
                    $boxCode = $matches[1];
                } else {
                    $boxCode = $qrContent;
                }

                // Actualizar todos los dispositivos de este lote que coincidan con la caja
                $affected = GpsDevice::where('gps_batch_id', $gpsBatch->id)
                    ->where('box_code', $boxCode)
                    ->where('status', 'pending_reception') // Solo actualizamos los que estén pendientes
                    ->update([
                        'warehouse_id' => $warehouseId,
                        'status' => 'stock'
                    ]);

                if ($affected == 0) {
                    // Revisamos si existen pero ya fueron validados (evitando falsos errores)
                    $exists = GpsDevice::where('gps_batch_id', $gpsBatch->id)->where('box_code', $boxCode)->exists();
                    if (!$exists) {
                        throw new \Exception("No se encontró ninguna caja con el código '{$boxCode}' en este lote.");
                    }
                    // Si existen pero no actualizó nada, significa que ya están validados
                }
                $updatedCount = $affected;
            } else {
                // --- MODO INDIVIDUAL (Jimi/Lectura QR directa) ---
                $boxCode = null;

                // 1. Extracción de Código de Caja
                if (preg_match('/(?:Box\s*[:#]?|BOX NO:|Boxno:)\s*([A-Za-z0-9\-\.]+)/i', $qrContent, $matches)) {
                    $boxCode = $matches[1];
                } elseif (preg_match('/(\d{3}-\d{3})/', $qrContent, $matches)) {
                    $boxCode = $matches[1];
                }

                // 2. Extracción de IMEIs escaneados
                preg_match_all('/\d{15}/', $qrContent, $matches);
                $scannedImeis = $matches[0] ?? [];

                if (empty($scannedImeis)) {
                    // Quizá el usuario escaneó un solo IMEI en formato de texto puro
                    if (preg_match('/^\d{15}$/', $qrContent)) {
                        $scannedImeis = [$qrContent];
                    } else {
                        return back()->with('error', 'No se detectaron IMEIs válidos.');
                    }
                }

                // Buscamos dispositivos de este lote que coincidan con los IMEIs leídos
                $devices = GpsDevice::where('gps_batch_id', $gpsBatch->id)
                    ->whereIn('imei', $scannedImeis)
                    ->where('status', 'pending_reception') // Evitar doble validación accidental
                    ->get();

                if ($devices->isEmpty()) {
                    throw new \Exception("No se encontraron dispositivos pendientes con estos IMEIs en este lote.");
                }

                foreach ($devices as $device) {
                    $device->update([
                        'warehouse_id' => $warehouseId,
                        'box_code' => $boxCode ?? $device->box_code, // Mantenemos el existente si no viene en el QR
                        'status' => 'stock'
                    ]);
                    $updatedCount++;
                }
            }

            // Actualizamos el historial visible de validaciones de la sesión actual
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
            $history = array_slice($history, 0, 10); // Conservar solo los últimos 10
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

    public function edit(GpsBatch $gpsBatch)
    {
        $gpsBatch->load('equipmentModel');
        $brands = \App\Models\Brand::all();
        $warehouses = \App\Models\Warehouse::all();

        return view('pages.gps-devices.batches.create', [
            'title' => 'Editar Lote GPS',
            'brands' => $brands,
            'warehouses' => $warehouses,
            'batch' => $gpsBatch,
        ]);
    }

    public function update(Request $request, GpsBatch $gpsBatch)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'imeis' => 'nullable|string',
            'file' => 'nullable|file|mimes:xls,xlsx,csv',
            'apply_validation' => 'nullable|boolean',
            'warehouse_id' => 'required_if:apply_validation,1|nullable|exists:warehouses,id',
        ]);

        try {
            DB::beginTransaction();

            $gpsBatch->update([
                'name' => $request->name,
            ]);

            // Lógica para añadir más IMEIs si es necesario (reutilizando lógica de creacion parcial)
            $deviceData = [];
            $type = $gpsBatch->type;

            if ($request->hasFile('file') || !empty($request->imeis)) {
                if ($request->hasFile('file')) {
                    $file = $request->file('file');
                    $path = $file->getRealPath();
                    $extension = $file->getClientOriginalExtension();

                    $reader = \Spatie\SimpleExcel\SimpleExcelReader::create($path, $extension);
                    if ($type === 'box') {
                        $rows = $reader->getRows();
                    } else {
                        $rows = $reader->noHeaderRow()->getRows();
                    }

                    $rows->each(function (array $row) use (&$deviceData, $type) {
                        $imei = null;
                        $boxCode = null;

                        $values = array_values($row);
                        if (count($values) >= 2 && $type === 'box') {
                            $col1 = trim((string)$values[0]);
                            $col2 = trim((string)$values[1]);
                            
                            if (preg_match('/^\d{15}$/', $col2) && !empty($col1)) {
                                $boxCode = $col1;
                                $imei = $col2;
                            }
                        }

                        if (!$imei) {
                            foreach ($row as $col) {
                                $col = trim((string)$col);
                                if (empty($col)) continue;

                                if (!$imei && preg_match('/^\d{15}$/', $col)) {
                                    $imei = $col;
                                }

                                if ($type === 'box' && !$boxCode) {
                                    if (preg_match('/^\d{3}-\d{3}$/', $col)) {
                                        $boxCode = $col;
                                    } elseif (preg_match('/^Box\s*[:#]?\s*([A-Za-z0-9\-\.]+)/i', $col, $matches)) {
                                        $boxCode = $matches[1];
                                    } elseif (preg_match('/^[A-Za-z0-9\-\.]+$/', $col) && strlen($col) < 15) {
                                        $boxCode = $col;
                                    }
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
                } elseif (!empty($request->imeis)) {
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

                if (!empty($deviceData)) {
                    $now = now();
                    $insertData = [];
                    $applyValidation = $request->boolean('apply_validation');
                    $warehouseId = $request->warehouse_id;
                    $status = $applyValidation ? 'stock' : 'pending_reception';

                    foreach ($deviceData as $data) {
                        // Verificamos si no está registrado previamente
                        if (!GpsDevice::where('imei', $data['imei'])->exists()) {
                            $insertData[] = [
                                'imei' => $data['imei'],
                                'equipment_model_id' => $gpsBatch->equipment_model_id,
                                'model' => $gpsBatch->model,
                                'brand' => $gpsBatch->brand,
                                'status' => $status,
                                'gps_batch_id' => $gpsBatch->id,
                                'box_code' => $data['box_code'],
                                'warehouse_id' => $applyValidation ? $warehouseId : null,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }

                    if (!empty($insertData)) {
                        foreach (array_chunk($insertData, 500) as $chunk) {
                            GpsDevice::insert($chunk);
                        }
                        $gpsBatch->increment('quantity', count($insertData));
                    }
                }
            }

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => 'Lote actualizado correctamente.']);
            }
            return redirect()->route('gps-batches.index')->with('success', 'Lote actualizado correctamente.');

        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al actualizar el lote: ' . $e->getMessage()], 500);
        }
    }

    public function destroy(GpsBatch $gpsBatch)
    {
        try {
            DB::beginTransaction();

            // Eliminamos dispositivos asociados primero
            $gpsBatch->devices()->delete();

            // Eliminamos el lote base
            $gpsBatch->delete();

            DB::commit();
            return response()->json(['success' => 'Lote y sus dispositivos eliminados correctamente.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al eliminar el lote: ' . $e->getMessage()], 500);
        }
    }
}
