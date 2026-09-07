<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EquipmentModel;
use App\Models\GpsDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GpsDeviceApiController extends Controller
{
    public function index(Request $request)
    {
        $query = GpsDevice::query()->with(['simCard', 'gpsBatch', 'warehouse', 'distributionPoint']);

        // ── Conteos Iniciales ────────────────────────────────────────
        $totalRecords = GpsDevice::count();

        // ── Filtros por Parámetros de URL ────────────────────────────
        if ($request->filled('point_id')) {
            $query->where('gps_devices.distribution_point_id', $request->point_id);
        }

        if ($request->filled('status')) {
            $query->where('gps_devices.status', $request->status);
        }

        // ── Búsqueda Global (DataTables) ─────────────────────────────
        $search = $request->input('search.value');
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('gps_devices.imei', 'like', "%{$search}%")
                    ->orWhere('gps_devices.model', 'like', "%{$search}%")
                    ->orWhere('gps_devices.brand', 'like', "%{$search}%")
                    ->orWhere('gps_devices.box_code', 'like', "%{$search}%");

                // Mapeo inteligente para estados
                $statusMap = [
                    'desinstalado' => 'desinstalado',
                    'instalado' => 'installed',
                    'stock' => 'stock',
                    'en stock' => 'stock',
                    'revisado' => 'checked',
                    'programado' => 'programmed',
                    'distribuido' => 'distributed',
                    'dañado' => 'damaged',
                ];

                $searchLower = mb_strtolower($search);
                $matchedStatuses = [];
                foreach ($statusMap as $label => $dbValue) {
                    if (str_contains($label, $searchLower)) {
                        $matchedStatuses[] = $dbValue;
                    }
                }

                if (! empty($matchedStatuses)) {
                    $q->orWhereIn('gps_devices.status', array_unique($matchedStatuses));
                }

                $q->orWhereHas('gpsBatch', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%");
                })
                    ->orWhereHas('simCard', function ($sq) use ($search) {
                        $sq->where('iccid', 'like', "%{$search}%");
                    });
            });
        }

        // ── Conteo Filtrado ──────────────────────────────────────────
        $recordsFiltered = $query->count();

        // ── Ordenamiento ─────────────────────────────────────────────
        // Los índices vienen desplazados en +1 por la columna de autoincremento (#) en el frontend
        $columns = [
            1 => 'gps_batch_id',
            2 => 'brand',
            3 => 'model',
            4 => 'imei',
            5 => 'distribution_point_id',
            6 => 'sim_card_id',
            7 => 'warehouse_id',
            8 => 'box_code',
            9 => 'status',
        ];

        $orderColumnIndex = $request->input('order.0.column');
        $orderDir = strtolower($request->input('order.0.dir', 'asc'));

        if (isset($columns[$orderColumnIndex])) {
            $colName = $columns[$orderColumnIndex];
            if ($colName === 'gps_batch_id') {
                $query->join('gps_batches', 'gps_devices.gps_batch_id', '=', 'gps_batches.id')
                    ->orderBy('gps_batches.name', $orderDir)
                    ->select('gps_devices.*');
            } else {
                $query->orderBy('gps_devices.'.$colName, $orderDir);
            }
        } else {
            $query->latest('gps_devices.created_at');
        }

        // ── Paginación y Obtención ───────────────────────────────────
        $start = $request->input('start', 0);
        $length = $request->input('length', 25);

        $devices = $query->skip($start)->take($length)->get();

        $data = $devices->map(function ($device) {
            return [
                'batch_name' => $device->gpsBatch ? $device->gpsBatch->name : null,
                'batch_id' => $device->gps_batch_id,
                'brand' => $device->brand,
                'model' => $device->model,
                'imei' => $device->imei,
                'distribution_point' => $device->distributionPoint ? $device->distributionPoint->name : 'N/A',
                'iccid' => $device->simCard ? $device->simCard->iccid : null,
                'warehouse_name' => $device->warehouse ? $device->warehouse->name : null,
                'box_code' => $device->box_code,
                'status' => $device->status,
                'actions_url' => route('gps-batches.show', $device->gps_batch_id ?? 1),
            ];
        });

        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function searchDistributionGps(Request $request)
    {
        $query = $request->get('q', '');
        $sourceId = $request->get('source_id');

        // Sanear valores inválidos que puede enviar JS (undefined, null, string vacío)
        if (in_array($sourceId, ['undefined', 'null', '', null], true)) {
            $sourceId = null;
        }

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $gpsQuery = GpsDevice::query();

        if ($sourceId) {
            if (str_contains($sourceId, ':')) {
                [$type, $id] = explode(':', $sourceId);

                if ($type === 'Warehouse') {
                    // Buscar equipos en un almacén específico
                    $gpsQuery->where('warehouse_id', $id)
                        ->whereIn('status', ['programmed', 'Programado', 'checked', 'stock'])
                        ->whereNull('distribution_point_id');
                } else {
                    // Buscar equipos en un punto de distribución (Cascada)
                    $gpsQuery->where('distribution_point_id', $id)
                        ->whereIn('status', ['distributed', 'installed']);
                }
            } else {
                // Fallback para IDs numéricos (asumir DistributionPoint por compatibilidad)
                $gpsQuery->where('distribution_point_id', $sourceId)
                    ->whereIn('status', ['distributed', 'installed']);
            }
        } else {
            // Buscamos en bodega central (Stock Global)
            $gpsQuery->whereIn('status', ['programmed', 'Programado', 'checked', 'stock'])
                ->whereNull('distribution_point_id');
        }

        $gpsList = $gpsQuery->where('imei', 'LIKE', '%'.$query.'%')
            ->limit(15)
            ->get(['id', 'imei', 'brand', 'model', 'box_code']);

        return response()->json($gpsList->map(function ($g) {
            return [
                'value' => $g->id,
                'text' => $g->imei.' ('.$g->model.')'.($g->box_code ? " [Caja: {$g->box_code}]" : ''),
                'imei' => $g->imei,
                'brand' => $g->brand,
                'model' => $g->model,
                'box_code' => $g->box_code,
            ];
        }));
    }

    public function availableBoxes(Request $request)
    {
        $sourceId = $request->get('source_id');
        $query = GpsDevice::query();

        if ($sourceId) {
            if (str_contains($sourceId, ':')) {
                [$type, $id] = explode(':', $sourceId);
                if ($type === 'Warehouse') {
                    $query->where('gps_devices.warehouse_id', $id)
                        ->whereIn('gps_devices.status', ['programmed', 'Programado', 'checked', 'stock'])
                        ->whereNull('gps_devices.distribution_point_id');
                } else {
                    $query->where('gps_devices.distribution_point_id', $id)
                        ->whereIn('gps_devices.status', ['distributed', 'installed']);
                }
            } else {
                $query->whereIn('gps_devices.status', ['distributed', 'installed']);
            }
        } else {
            $query->whereIn('gps_devices.status', ['programmed', 'Programado', 'checked', 'stock'])
                ->whereNull('gps_devices.distribution_point_id');
        }

        $boxes = $query->whereNotNull('gps_devices.box_code')
            ->leftJoin('gps_batches', 'gps_devices.gps_batch_id', '=', 'gps_batches.id')
            ->select(
                'gps_devices.box_code',
                'gps_devices.gps_batch_id',
                'gps_batches.name as batch_name',
                DB::raw('count(gps_devices.id) as count')
            )
            ->groupBy('gps_devices.box_code', 'gps_devices.gps_batch_id', 'gps_batches.name')
            ->get();

        $result = [];
        foreach ($boxes as $box) {
            $key = $box->box_code.'|'.$box->gps_batch_id;
            $result[$key] = [
                'box_code' => $box->box_code,
                'batch_name' => $box->batch_name ?? 'Sin Lote',
                'count' => $box->count,
            ];
        }

        return response()->json($result);
    }

    public function getByBox(Request $request)
    {
        $boxParam = $request->get('box');
        $sourceId = $request->get('source_id');
        $query = GpsDevice::with('gpsBatch');

        if ($sourceId) {
            if (str_contains($sourceId, ':')) {
                [$type, $id] = explode(':', $sourceId);
                if ($type === 'Warehouse') {
                    $query->where('warehouse_id', $id)
                        ->whereIn('status', ['programmed', 'Programado', 'checked', 'stock'])
                        ->whereNull('distribution_point_id');
                } else {
                    $query->where('distribution_point_id', $id)
                        ->whereIn('status', ['distributed', 'installed']);
                }
            } else {
                $query->whereIn('status', ['distributed', 'installed']);
            }
        } else {
            $query->whereIn('status', ['programmed', 'Programado', 'checked', 'stock'])
                ->whereNull('distribution_point_id');
        }

        if (str_contains($boxParam, '|')) {
            [$boxCode, $batchId] = explode('|', $boxParam);
            $query->where('box_code', $boxCode)->where('gps_batch_id', $batchId);
        } else {
            $query->where('box_code', $boxParam);
        }

        $devices = $query->get();

        return response()->json($devices);
    }

    public function searchImei(Request $request)
    {
        $imei = $request->get('imei');
        $device = GpsDevice::with('gpsBatch')
            ->whereIn('status', ['programmed', 'Programado', 'checked', 'stock'])
            ->where('imei', $imei)
            ->first();

        return response()->json($device);
    }

    public function searchImeisBulk(Request $request)
    {
        $imeisText = $request->input('imeis', '');
        $sourceId = $request->input('source_id');

        $imeis = preg_split('/[\r\n, ]+/', $imeisText, -1, PREG_SPLIT_NO_EMPTY);
        $imeis = array_unique($imeis);

        if (empty($imeis)) {
            return response()->json([]);
        }

        $query = GpsDevice::with('gpsBatch');

        if ($sourceId) {
            if (str_contains($sourceId, ':')) {
                [$type, $id] = explode(':', $sourceId);
                if ($type === 'Warehouse') {
                    $query->where('warehouse_id', $id)
                        ->whereIn('status', ['programmed', 'Programado', 'checked', 'stock'])
                        ->whereNull('distribution_point_id');
                } else {
                    $query->where('distribution_point_id', $id)
                        ->whereIn('status', ['distributed', 'installed']);
                }
            } else {
                $query->where('distribution_point_id', $sourceId)
                    ->whereIn('status', ['distributed', 'installed']);
            }
        } else {
            $query->whereIn('status', ['programmed', 'Programado', 'checked', 'stock'])
                ->whereNull('distribution_point_id');
        }

        $devices = $query->whereIn('imei', $imeis)->get();
        $foundImeis = $devices->pluck('imei')->toArray();
        $notFoundImeis = array_diff($imeis, $foundImeis);

        return response()->json([
            'found' => $devices,
            'not_found' => array_values($notFoundImeis),
        ]);
    }

    public function getModelsByBrand(Request $request)
    {
        $brandId = $request->get('brand_id');
        $models = EquipmentModel::where('brand_id', $brandId)->get();

        return response()->json($models);
    }
}
