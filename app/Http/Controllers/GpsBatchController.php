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
                    return '<span class="text-xs font-black text-gray-400">'.format_date($batch->created_at).'</span>';
                })
                ->addColumn('name_html', function ($batch) {
                    return '<div class="flex items-center gap-3 font-black text-gray-900 dark:text-gray-100">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                                    <span class="material-symbols-outlined">inventory_2</span>
                                </div>
                                <span>'.$batch->name.'</span>
                            </div>';
                })
                ->addColumn('brand_html', function ($batch) {
                    return '<span class="text-xs font-black uppercase text-gray-900 dark:text-gray-300">'.$batch->brand.'</span>';
                })
                ->addColumn('model_html', function ($batch) {
                    return '<span class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter">'.$batch->model.'</span>';
                })
                ->addColumn('devices_html', function ($batch) {
                    $count = $batch->devices()->count();

                    return '<span class="text-sm font-black text-brand-600" data-total="'.$count.'">'.$count.'</span>';
                })
                ->addColumn('received_html', function ($batch) {
                    $count = $batch->devices()->where('status', '!=', 'pending_reception')->count();

                    return '<span class="text-sm font-black text-emerald-600" data-received="'.$count.'">'.$count.'</span>';
                })
                ->addColumn('progress_html', function ($batch) {
                    $total = $batch->devices()->count();
                    $received = $batch->devices()->where('status', '!=', 'pending_reception')->count();
                    $percentage = $total > 0 ? round(($received / $total) * 100) : 0;
                    $color = $percentage == 100 ? 'bg-emerald-500 shadow-[0_0_10px_rgba(16,185,129,0.3)]' : 'bg-brand-500 shadow-[0_0_10px_rgba(37,99,235,0.3)]';

                    return '<div class="flex flex-col gap-1.5 min-w-[100px]">
                                <div class="flex items-center justify-between text-[9px] font-black uppercase text-gray-400">
                                    <span>'.$percentage.'%</span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                    <div class="h-full rounded-full transition-all duration-700 '.$color.'" style="width: '.$percentage.'%"></div>
                                </div>
                            </div>';
                })
                ->addColumn('actions', function ($batch) {
                    $user = auth()->user();
                    $btn = '<div class="flex justify-end gap-2">';
                    $total = $batch->devices()->count();
                    $received = $batch->devices()->where('status', '!=', 'pending_reception')->count();

                    if ($received < $total && $user->can('gps_devices.validate')) {
                        $btn .= '<a href="'.route('gps-batches.validate', $batch->id).'" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter bg-linear-to-r from-brand-600 to-indigo-600 text-white shadow-lg hover:from-brand-500 hover:to-indigo-500 text-xs h-8"><span class="material-symbols-outlined !text-sm">qr_code_scanner</span> Validar</a>';
                    }

                    $btn .= '<a href="'.route('gps-batches.show', $batch->id).'" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-slate-200 bg-transparent text-slate-700 hover:border-slate-300 hover:bg-slate-50 text-xs h-8"><span class="material-symbols-outlined !text-sm">visibility</span> Ver</a>';

                    if ($user->can('gps_batches.edit')) {
                        $btn .= '<a href="'.route('gps-batches.edit', $batch->id).'" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-slate-200 bg-transparent text-slate-700 hover:border-slate-300 hover:bg-slate-50 text-xs h-8"><span class="material-symbols-outlined !text-sm">edit</span></a>';
                    }
                    if ($user->can('gps_batches.delete')) {
                        $btn .= '<button onclick="deleteBatch('.$batch->id.')" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-red-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-slate-200 bg-transparent text-red-600 hover:border-red-300 hover:bg-red-50 text-xs h-8"><span class="material-symbols-outlined !text-sm">delete</span></button>';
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
        $brands = \App\Models\Brand::select('id', 'name')->get();
        $warehouses = \App\Models\Warehouse::select('id', 'name')->get();

        return view('pages.gps-devices.batches.create', [
            'title' => 'Nuevo Lote GPS',
            'brands' => $brands,
            'warehouses' => $warehouses,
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

                    return '';
                })
                ->addColumn('imei_html', function ($device) {
                    return '<div class="flex items-center gap-3 font-mono text-sm font-bold tracking-widest text-gray-800 dark:text-gray-200">
                                <span class="material-symbols-outlined text-gray-300 dark:text-gray-600 text-[18px]">barcode_scanner</span>
                                '.$device->imei.'
                            </div>';
                })
                ->addColumn('warehouse_html', function ($device) {
                    $name = $device->warehouse ? $device->warehouse->name : 'N/A';

                    return '<span class="text-xs font-black text-gray-700 dark:text-gray-300 uppercase">'.$name.'</span>';
                })
                ->addColumn('box_html', function ($device) {
                    if ($device->box_code) {
                        return '<div class="flex items-center gap-2 text-sm font-black text-blue-500">
                                    <span class="material-symbols-outlined text-sm">package_2</span>
                                    '.$device->box_code.'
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

        // Análisis de estados para el Dashboard del Lote
        $stats = [
            'stock' => $gpsBatch->devices()->where('status', 'stock')->count(),
            'distributed' => $gpsBatch->devices()->where('status', 'distributed')->count(),
            'installed' => $gpsBatch->devices()->where('status', 'installed')->count(),
            'review' => $gpsBatch->devices()->whereIn('status', ['pending_check', 'damaged', 'under_review'])->count(),
        ];

        return view('pages.gps-devices.batches.show', [
            'batch' => $gpsBatch,
            'uniqueBoxesCount' => $uniqueBoxesCount,
            'devicesCount' => $devicesCount,
            'stats' => $stats,
            'title' => 'Detalle de Lote GPS',
        ]);
    }

    // =========================================================================
    //  STORE — Crear nuevo lote GPS
    // =========================================================================
    public function store(\App\Http\Requests\StoreGpsBatchRequest $request)
    {

        $equipmentModel = \App\Models\EquipmentModel::with('brand')->find($request->equipment_model_id);
        $brandName = $equipmentModel->brand->name;
        $modelName = $equipmentModel->name;
        $type = $request->type;

        try {
            // --- Parser centralizado ---
            $deviceData = $this->parseInputData($request);

            if (empty($deviceData)) {
                return back()->withErrors(['imeis' => 'No se encontraron registros válidos (IMEI, Código de Caja).'])->withInput();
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
            // Check if user has permission to auto-validate
            $canAutoValidate = $request->user()->hasPermission('gps_batches.auto_validate');
            $applyValidation = $canAutoValidate && $request->boolean('apply_validation');

            $warehouseId = $request->warehouse_id;
            $status = $applyValidation ? 'stock' : 'pending_reception';
            $insertData = [];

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
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                return back()->withErrors(['error' => 'Uno o más IMEIs ya están registrados en el sistema.'])->withInput();
            }

            return back()->withErrors(['error' => 'Error: '.$e->getMessage()])->withInput();
        }
    }

    // =========================================================================
    //  VALIDATE VIEW + VALIDATE BOX
    // =========================================================================
    public function validateView(GpsBatch $gpsBatch)
    {
        $gpsBatch->loadCount(['devices', 'devices as received_count' => function ($query) {
            $query->where('status', '!=', 'pending_reception');
        }]);

        $warehouses = \App\Models\Warehouse::select('id', 'name')->get();

        return view('pages.gps-devices.batches.validate', compact('gpsBatch', 'warehouses') + ['title' => 'Validar Lote GPS']);
    }

    public function validateBox(\App\Http\Requests\ValidateGpsBatchRequest $request, GpsBatch $gpsBatch)
    {

        $warehouseId = $request->warehouse_id;
        $warehouse = \App\Models\Warehouse::find($warehouseId);

        $updatedCount = 0;
        $globalBoxCode = null;

        try {
            DB::beginTransaction();

            // --- Parser centralizado (usa qr_content como campo de texto) ---
            $parsed = $this->parseInputData($request, 'qr_content');

            // Separar IMEIs con caja y cajas sueltas
            $imeisWithBoxes = []; // [imei => box_code]
            $boxCodesToValidate = [];

            foreach ($parsed as $item) {
                if (! empty($item['imei'])) {
                    $imeisWithBoxes[$item['imei']] = $item['box_code'];
                } elseif (! empty($item['box_code'])) {
                    $boxCodesToValidate[] = $item['box_code'];
                }
            }

            // 1. Validar dispositivos específicos por IMEI
            if (! empty($imeisWithBoxes)) {
                $devices = GpsDevice::where('gps_batch_id', $gpsBatch->id)
                    ->whereIn('imei', array_keys($imeisWithBoxes))
                    ->where('status', 'pending_reception')
                    ->get();

                foreach ($devices as $device) {
                    $newBoxCode = $imeisWithBoxes[$device->imei] ?? $device->box_code;
                    $device->update([
                        'warehouse_id' => $warehouseId,
                        'box_code' => $newBoxCode,
                        'status' => 'stock',
                    ]);
                    $globalBoxCode = $newBoxCode;
                    $updatedCount++;
                }
            }

            // 2. Validar cajas enteras (todos los dispositivos de esa caja)
            $boxCodesToValidate = array_unique(array_filter($boxCodesToValidate));
            if (! empty($boxCodesToValidate)) {
                $affected = GpsDevice::where('gps_batch_id', $gpsBatch->id)
                    ->whereIn('box_code', $boxCodesToValidate)
                    ->where('status', 'pending_reception')
                    ->update([
                        'warehouse_id' => $warehouseId,
                        'status' => 'stock',
                    ]);

                if ($affected > 0) {
                    $globalBoxCode = count($boxCodesToValidate) === 1 ? $boxCodesToValidate[0] : 'Múltiples Cajas';
                    $updatedCount += $affected;
                }
            }

            if ($updatedCount == 0) {
                throw new \Exception('No se encontró ningún equipo pendiente de validación que coincida con los datos proporcionados.');
            }

            // Historial de sesión
            $historyItem = [
                'id' => uniqid(),
                'time' => now()->format('H:i:s'),
                'mode' => $gpsBatch->type,
                'warehouse' => $warehouse->name,
                'box_code' => $globalBoxCode ?? 'N/A',
                'count' => $updatedCount,
                'code' => $gpsBatch->name." ({$updatedCount})",
            ];

            $history = session('reception_history', []);
            array_unshift($history, $historyItem);
            $history = array_slice($history, 0, 10);
            session(['reception_history' => $history]);

            DB::commit();

            return redirect()->route('gps-batches.validate', $gpsBatch)->with('success', "Se validaron {$updatedCount} equipos exitosamente.");
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Error: '.$e->getMessage());
        }
    }

    // =========================================================================
    //  EDIT + UPDATE
    // =========================================================================
    public function edit(GpsBatch $gpsBatch)
    {
        $gpsBatch->load('equipmentModel');
        $brands = \App\Models\Brand::select('id', 'name')->get();
        $warehouses = \App\Models\Warehouse::select('id', 'name')->get();

        return view('pages.gps-devices.batches.create', [
            'title' => 'Editar Lote GPS',
            'brands' => $brands,
            'warehouses' => $warehouses,
            'batch' => $gpsBatch,
        ]);
    }

    public function update(\App\Http\Requests\UpdateGpsBatchRequest $request, GpsBatch $gpsBatch)
    {

        try {
            DB::beginTransaction();

            $gpsBatch->update([
                'name' => $request->name,
            ]);

            // Añadir más dispositivos si se proporcionan
            if ($request->hasFile('file') || ! empty($request->imeis)) {
                $deviceData = $this->parseInputData($request);

                if (! empty($deviceData)) {
                    $now = now();
                    // Check if user has permission to auto-validate
                    $canAutoValidate = $request->user()->hasPermission('gps_batches.auto_validate');
                    $applyValidation = $canAutoValidate && $request->boolean('apply_validation');

                    $warehouseId = $request->warehouse_id;
                    $status = $applyValidation ? 'stock' : 'pending_reception';
                    $insertData = [];

                    foreach ($deviceData as $data) {
                        if (! GpsDevice::where('imei', $data['imei'])->exists()) {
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

                    if (! empty($insertData)) {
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
            return response()->json(['error' => 'Error al actualizar el lote: '.$e->getMessage()], 500);
        }
    }

    // =========================================================================
    //  DESTROY
    // =========================================================================
    public function destroy(GpsBatch $gpsBatch)
    {
        try {

            // DB QUE NO SE ELIMINE SI HAY DISTRIBUCIONES
            $hasDistributedDevices = \App\Models\DistributionItem::where('itemable_type', \App\Models\GpsDevice::class)
                ->whereIn('itemable_id', $gpsBatch->devices()->pluck('id'))
                ->exists();

            if ($hasDistributedDevices) {
                return response()->json(['error' => 'No se puede eliminar el lote porque contiene dispositivos que ya han sido asignados a una distribución.'], 403);
            }
            DB::beginTransaction();
            $gpsBatch->devices()->delete();
            $gpsBatch->delete();
            DB::commit();

            // cierre de condicion "DB QUE NO SE ELIMINE SI HAY DISTRIBUCIONES"
            return response()->json(['success' => 'Lote y sus dispositivos eliminados correctamente.']);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['error' => 'Error al eliminar el lote: '.$e->getMessage()], 500);
        }
    }

    // =========================================================================
    //  PARSER CENTRALIZADO — Un solo punto de entrada para toda la extracción
    // =========================================================================

    /**
     * Extrae datos [imei, box_code] desde archivo Excel o texto pegado.
     * Siempre lee formato: CODIGO DE CAJA | IMEI
     * Funciona igual para tipos 'individual' y 'box'.
     *
     * @param  string  $textField  Nombre del campo de texto en el request (default: 'imeis')
     * @return array Lista de ['imei' => string, 'box_code' => string|null]
     */
    private function parseInputData(Request $request, string $textField = 'imeis'): array
    {
        if ($request->hasFile('file')) {
            return $this->parseFileInput($request->file('file'));
        }

        $text = $request->input($textField, '');
        if (! empty($text)) {
            return $this->parseTextInput($text);
        }

        return [];
    }

    /**
     * Parser de archivos Excel/CSV/XLSX.
     * Busca columnas: "Box No" / "Caja" (Col A) + "IMEI" (Col B).
     * Fallback: si no hay encabezados, asume Col A = Caja, Col B = IMEI (si 15 dígitos).
     */
    private function parseFileInput($file): array
    {
        $path = $file->getRealPath();
        $extension = strtolower($file->getClientOriginalExtension());
        $deviceData = [];

        if ($extension === 'xls') {
            // Legacy .xls via PhpSpreadsheet
            $rows = $this->parseExcelFile($file);

            // Primera fila podría ser encabezado — detectamos
            $headerRow = null;
            $boxColIdx = null;
            $imeiColIdx = null;

            if ($rows->isNotEmpty()) {
                $first = $rows->first();
                foreach ($first as $idx => $val) {
                    $clean = strtolower(trim(str_replace(['.', ' '], '', (string) $val)));
                    if (in_array($clean, ['boxno', 'caja', 'codigocaja', 'codigodecaja'])) {
                        $boxColIdx = $idx;
                    }
                    if (in_array($clean, ['imei'])) {
                        $imeiColIdx = $idx;
                    }
                }
                if ($imeiColIdx !== null) {
                    $headerRow = 0;
                } // Primera fila es encabezado
            }

            foreach ($rows as $rIdx => $row) {
                if ($headerRow !== null && $rIdx === $headerRow) {
                    continue;
                } // Skip header

                // Fallback: Col A = caja, Col B = imei
                $bIdx = $boxColIdx ?? 0;
                $iIdx = $imeiColIdx ?? 1;

                $imei = trim((string) ($row[$iIdx] ?? ''));
                $boxCode = trim((string) ($row[$bIdx] ?? ''));

                // Verificar que parece IMEI (15 dígitos)
                if (! preg_match('/^\d{15}$/', $imei)) {
                    // Quizá están invertidos
                    if (preg_match('/^\d{15}$/', $boxCode)) {
                        [$imei, $boxCode] = [$boxCode, $imei];
                    } else {
                        continue; // No hay IMEI válido
                    }
                }

                // No guardar IMEI como box_code
                if (preg_match('/^\d{15}$/', $boxCode)) {
                    $boxCode = null;
                }

                $deviceData[$imei] = [
                    'imei' => $imei,
                    'box_code' => ! empty($boxCode) ? substr($boxCode, 0, 50) : null,
                ];
            }
        } else {
            // CSV/XLSX via Spatie
            $reader = \Spatie\SimpleExcel\SimpleExcelReader::create($path, $extension)->headerOnRow(1);
            if (in_array($extension, ['csv', 'txt'])) {
                $reader->useDelimiter("\t");
            }

            $reader->getRows()->each(function (array $row) use (&$deviceData) {
                // Buscar claves por nombre (case-insensitive)
                $findKey = function ($targets) use ($row) {
                    foreach (array_keys($row) as $key) {
                        $clean = strtolower(str_replace(['.', ' '], '', trim($key)));
                        foreach ($targets as $t) {
                            if ($clean === strtolower(str_replace(['.', ' '], '', $t))) {
                                return $key;
                            }
                        }
                    }

                    return null;
                };

                $boxKey = $findKey(['Box No', 'Caja', 'Codigo Caja', 'Codigo de Caja']);
                $imeiKey = $findKey(['IMEI']);

                // Fallback: sin encabezados reconocidos
                if (! $imeiKey) {
                    $keys = array_keys($row);
                    $vals = array_values($row);

                    if (count($vals) >= 2 && preg_match('/^\d{15}$/', trim((string) $vals[1]))) {
                        $boxKey = $keys[0];
                        $imeiKey = $keys[1];
                    } elseif (count($vals) >= 2 && preg_match('/^\d{15}$/', trim((string) $vals[0]))) {
                        $imeiKey = $keys[0];
                        if (! empty(trim((string) $vals[1])) && ! preg_match('/^\d{15}$/', trim((string) $vals[1]))) {
                            $boxKey = $keys[1]; // IMEI | Caja (invertido)
                        }
                    } elseif (count($vals) == 1 && preg_match('/^\d{15}$/', trim((string) $vals[0]))) {
                        $imeiKey = $keys[0];
                    }
                    // Caso: Spatie usó la primera fila de datos como header
                    elseif (preg_match('/^\d{15}$/', trim((string) ($keys[1] ?? '')))) {
                        $imei = trim($keys[1]);
                        $box = trim($keys[0]);
                        if (preg_match('/^\d{15}$/', $box)) {
                            $box = null;
                        }
                        $deviceData[$imei] = ['imei' => $imei, 'box_code' => ! empty($box) ? substr($box, 0, 50) : null];
                        // Continúa con las filas restantes normalmente
                        $imeiKey = $keys[1];
                        $boxKey = $keys[0];
                    } elseif (preg_match('/^\d{15}$/', trim((string) ($keys[0] ?? '')))) {
                        $imei = trim($keys[0]);
                        $deviceData[$imei] = ['imei' => $imei, 'box_code' => null];
                        $imeiKey = $keys[0];
                    }
                }

                if (! $imeiKey) {
                    return;
                }

                $imei = trim((string) ($row[$imeiKey] ?? ''));
                $boxCode = $boxKey ? trim((string) ($row[$boxKey] ?? '')) : null;

                if (empty($imei) || ! preg_match('/^\d{15}$/', $imei)) {
                    return;
                }
                if ($boxCode && preg_match('/^\d{15}$/', $boxCode)) {
                    $boxCode = null;
                } // No confundir IMEI con caja

                $deviceData[$imei] = [
                    'imei' => substr($imei, 0, 50),
                    'box_code' => ! empty($boxCode) ? substr($boxCode, 0, 50) : null,
                ];
            });
        }

        return array_values($deviceData);
    }

    /**
     * Parser de texto pegado (textarea / QR scan).
     * Lee línea por línea con estado:
     *   - Detecta IMEI (15 dígitos) en cualquier posición de la línea.
     *   - Detecta Código de Caja en el residuo de la línea (con o sin prefijo "Box:", "Caja:", etc).
     *   - Si una línea solo tiene caja (sin IMEI), la guarda como $activeBox.
     *   - IMEIs posteriores heredan la última caja reconocida.
     *
     * Formatos soportados:
     *   XXZ00206                     ← Caja sola (se memoriza)
     *   863767071992796              ← IMEI hereda la caja anterior
     *   XXZ00206  863767071992796    ← Caja + IMEI en misma línea
     *   Box: XXZ00206               ← Caja con prefijo (se memoriza)
     */
    private function parseTextInput(string $text): array
    {
        $lines = preg_split('/[\r\n]+/', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        $deviceData = [];
        $activeBox = null;

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }

            // 1. Extraer IMEI si existe en la línea
            $imei = null;
            if (preg_match('/(\d{15})/', $line, $imeiMatch)) {
                $imei = $imeiMatch[1];
                // Quitar el IMEI de la línea para analizar el residuo
                $line = trim(preg_replace('/[\s\t,;]*'.preg_quote($imei, '/').'[\s\t,;]*/', ' ', $line));
                $line = trim($line);
            }

            // 2. Extraer Código de Caja del residuo
            $boxCodeFound = null;
            if (! empty($line)) {
                // Prefijos explícitos: "Box:", "Caja:", "BOX NO:", etc.
                if (preg_match('/(?:Box\s*[:#]?|Caja\s*[:#]?|BOX\s*NO[.:]?|CAJA\s*NO[.:]?)\s*([A-Za-z0-9\-\._]+)/i', $line, $boxM)) {
                    $boxCodeFound = $boxM[1];
                }
                // Código alfanumérico limpio (no es un IMEI)
                elseif (preg_match('/^[A-Za-z0-9\-\._]+$/', $line) && ! preg_match('/^\d{15}$/', $line)) {
                    $boxCodeFound = $line;
                }
            }

            // 3. Actualizar caja activa si encontramos una
            if ($boxCodeFound) {
                $activeBox = $boxCodeFound;
            }

            // 4. Si encontramos IMEI, guardarlo con su caja
            if ($imei) {
                $deviceData[$imei] = [
                    'imei' => $imei,
                    'box_code' => $boxCodeFound ?: $activeBox,
                ];
            }
            // 5. Si NO hay IMEI pero sí caja sola → para validateBox, se registra como solo-caja
            elseif ($boxCodeFound) {
                $deviceData['box_'.$boxCodeFound] = [
                    'imei' => null,
                    'box_code' => $boxCodeFound,
                ];
            }
        }

        return array_values($deviceData);
    }

    /**
     * Parser de archivos .xls legacy via PhpSpreadsheet.
     * Retorna Collection de arrays numéricos (cada fila es un array indexado).
     */
    private function parseExcelFile($file)
    {
        $path = $file->getRealPath();
        $extension = strtolower($file->getClientOriginalExtension());
        $rows = collect();

        if ($extension === 'xls') {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $worksheet = $spreadsheet->getActiveSheet();
            foreach ($worksheet->getRowIterator() as $rIndex => $rowModel) {
                if ($worksheet->getRowDimension($rIndex)->getVisible() === false) {
                    continue;
                }

                $cellIterator = $rowModel->getCellIterator();
                $cellIterator->setIterateOnlyExistingCells(false);
                $rowData = [];
                foreach ($cellIterator as $cell) {
                    $val = $cell->getValue();
                    $rowData[] = $val !== null ? (string) $val : '';
                }

                if (count(array_filter($rowData, 'strlen')) === 0) {
                    continue;
                }

                $rows->push($rowData);
            }
        } else {
            $reader = \Spatie\SimpleExcel\SimpleExcelReader::create($path, $extension)->noHeaderRow();
            $reader->getRows()->each(function (array $row) use ($rows) {
                $rows->push(array_values($row));
            });
        }

        return $rows;
    }
}
