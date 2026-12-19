<?php

namespace App\Http\Controllers;

use App\Helpers\StatusBadge;
use App\Http\Requests\StoreGpsBatchRequest;
use App\Http\Requests\UpdateGpsBatchRequest;
use App\Http\Requests\ValidateGpsBatchRequest;
use App\Models\Brand;
use App\Models\DistributionItem;
use App\Models\EquipmentModel;
use App\Models\GpsBatch;
use App\Models\GpsDevice;
use App\Models\Warehouse;
use App\Services\GpsIngestionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class GpsBatchController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected GpsIngestionService $ingestionService
    ) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $batches = GpsBatch::with('equipmentModel.brand')
                ->withCount([
                    'devices',
                    'devices as received_count' => function ($query) {
                        $query->where('status', '!=', 'pending_reception');
                    },
                ]);

            return DataTables::of($batches)
                ->addColumn('created_at_fmt', function ($batch) {
                    return '<span class="text-xs font-black text-gray-400">'.format_date($batch->created_at).'</span>';
                })
                ->addColumn('name_html', function ($batch) {
                    return view('pages.gps-devices.batches.columns._name', ['batch' => $batch])->render();
                })
                ->addColumn('brand_html', function ($batch) {
                    return '<span class="text-xs font-black uppercase text-gray-900 dark:text-gray-300">'.e($batch->brand).'</span>';
                })
                ->addColumn('model_html', function ($batch) {
                    return '<span class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter">'.e($batch->model).'</span>';
                })
                ->addColumn('devices_html', function ($batch) {
                    return '<span class="text-sm font-black text-brand-600" data-total="'.$batch->devices_count.'">'.$batch->devices_count.'</span>';
                })
                ->addColumn('received_html', function ($batch) {
                    return '<span class="text-sm font-black text-emerald-600" data-received="'.$batch->received_count.'">'.$batch->received_count.'</span>';
                })
                ->addColumn('progress_html', function ($batch) {
                    return view('pages.gps-devices.batches.columns._progress', ['batch' => $batch])->render();
                })
                ->addColumn('actions', function ($batch) {
                    return view('pages.gps-devices.batches.columns._actions', ['batch' => $batch])->render();
                })
                ->rawColumns(['created_at_fmt', 'name_html', 'brand_html', 'model_html', 'devices_html', 'received_html', 'progress_html', 'actions'])
                ->make(true);
        }

        return view('pages.gps-devices.batches.index', ['title' => 'Lotes de GPS']);
    }

    public function create()
    {
        $brands = Brand::select('id', 'name')->get();
        $warehouses = Warehouse::select('id', 'name')->get();

        return view('pages.gps-devices.batches.create', [
            'title' => 'Nuevo Lote GPS',
            'brands' => $brands,
            'warehouses' => $warehouses,
        ]);
    }

    public function show(Request $request, GpsBatch $gpsBatch)
    {
        $this->authorize('view', $gpsBatch);
        if ($request->ajax()) {
            $devices = $gpsBatch->devices()->with('warehouse')->select('gps_devices.*');

            return DataTables::of($devices)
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
                    return StatusBadge::render($device->status);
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
    public function store(StoreGpsBatchRequest $request)
    {

        $equipmentModel = EquipmentModel::with('brand')->find($request->equipment_model_id);
        $brandName = $equipmentModel->brand->name;
        $modelName = $equipmentModel->name;
        $type = $request->type;

        try {
            // --- Uso del servicio centralizado ---
            $rawDeviceData = $this->ingestionService->parseInputFromRequest($request);
            $deviceData = [];
            foreach ($rawDeviceData as $item) {
                if (! empty($item['imei'])) {
                    $deviceData[] = $item;
                }
            }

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
            $canAutoValidate = $request->user()->can('autoValidate', GpsBatch::class);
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
        $this->authorize('validate', $gpsBatch);
        $gpsBatch->loadCount(['devices', 'devices as received_count' => function ($query) {
            $query->where('status', '!=', 'pending_reception');
        }]);

        $warehouses = Warehouse::select('id', 'name')->get();

        return view('pages.gps-devices.batches.validate', compact('gpsBatch', 'warehouses') + ['title' => 'Validar Lote GPS']);
    }

    public function validateBox(ValidateGpsBatchRequest $request, GpsBatch $gpsBatch)
    {
        $this->authorize('validate', $gpsBatch);

        $warehouseId = $request->warehouse_id;
        $warehouse = Warehouse::find($warehouseId);

        $updatedCount = 0;
        $globalBoxCode = null;

        try {
            DB::beginTransaction();

            // --- Uso del servicio centralizado (usa qr_content para escaneos) ---
            $parsed = $this->ingestionService->parseInputFromRequest($request, 'qr_content');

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
        $this->authorize('update', $gpsBatch);
        $gpsBatch->load('equipmentModel');
        $brands = Brand::select('id', 'name')->get();
        $warehouses = Warehouse::select('id', 'name')->get();

        return view('pages.gps-devices.batches.create', [
            'title' => 'Editar Lote GPS',
            'brands' => $brands,
            'warehouses' => $warehouses,
            'batch' => $gpsBatch,
        ]);
    }

    public function update(UpdateGpsBatchRequest $request, GpsBatch $gpsBatch)
    {
        $this->authorize('update', $gpsBatch);

        try {
            DB::beginTransaction();

            $gpsBatch->update([
                'name' => $request->name,
            ]);

            // Añadir más dispositivos si se proporcionan
            if ($request->hasFile('file') || ! empty($request->imeis)) {
                $deviceData = $this->ingestionService->parseInputFromRequest($request);

                if (! empty($deviceData)) {
                    $now = now();
                    // Check if user has permission to auto-validate
                    $canAutoValidate = $request->user()->can('autoValidate', GpsBatch::class);
                    $applyValidation = $canAutoValidate && $request->boolean('apply_validation');

                    $warehouseId = $request->warehouse_id;
                    $status = $applyValidation ? 'stock' : 'pending_reception';
                    $insertData = [];

                    foreach ($deviceData as $data) {
                        if (empty($data['imei'])) {
                            continue;
                        }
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
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            return response()->json(['error' => 'Error al actualizar el lote: '.$e->getMessage()], 500);
        }
    }

    // =========================================================================
    //  DESTROY
    // =========================================================================
    public function destroy(GpsBatch $gpsBatch)
    {
        $this->authorize('delete', $gpsBatch);
        try {

            // DB QUE NO SE ELIMINE SI HAY DISTRIBUCIONES
            $hasDistributedDevices = DistributionItem::where('itemable_type', GpsDevice::class)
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

}
