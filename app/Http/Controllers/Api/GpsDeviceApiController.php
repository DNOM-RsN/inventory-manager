<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GpsDevice;
use Illuminate\Http\Request;

class GpsDeviceApiController extends Controller
{
    public function index(Request $request)
    {
        $query = GpsDevice::with(['simCard', 'gpsBatch', 'warehouse', 'distributionPoint']);

        // PARÁMETROS DE DATATABLES
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        $search = $request->input('search.value');
        $orderColumnIndex = $request->input('order.0.column');
        $orderDir = strtolower($request->input('order.0.dir', 'asc'));
        if (! in_array($orderDir, ['asc', 'desc'])) {
            $orderDir = 'asc';
        }

        //  CONTEO TOTAL DE GPS EN STOCK
        $totalRecords = GpsDevice::count();

        // FILTROS ESPECÍFICOS (DESDE URL U OTROS MÓDULOS)
        if ($request->filled('point_id')) {
            $query->where('distribution_point_id', $request->point_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // BUSQUEDA DE GPS EN STOCK
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('imei', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('box_code', 'like', "%{$search}%");

                // Mapeo inteligente para estados en español e inglés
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
                    if (str_contains($label, $searchLower) || str_contains($searchLower, $label)) {
                        $matchedStatuses[] = $dbValue;
                    }
                }

                if (! empty($matchedStatuses)) {
                    $q->orWhereIn('status', array_unique($matchedStatuses));
                }

                $q->orWhereHas('gpsBatch', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%");
                })
                    ->orWhereHas('simCard', function ($sq) use ($search) {
                        $sq->where('iccid', 'like', "%{$search}%");
                    });
            });
        }

        // CONTEO FILTRADO (SOLO UNA VEZ)
        $recordsFiltered = $query->count();

        // ORDENAMIENTO DE GPS EN STOCK
        $columns = [
            0 => 'gps_batch_id',
            1 => 'brand',
            2 => 'model',
            3 => 'imei',
            4 => 'id', // Punto de Dist.
            5 => 'id', // ICCID
            6 => 'warehouse_id',
            7 => 'box_code',
            8 => 'status',
        ];

        if (isset($columns[$orderColumnIndex])) {
            $colName = $columns[$orderColumnIndex];
            if ($colName === 'gps_batch_id') {
                $query->join('gps_batches', 'gps_devices.gps_batch_id', '=', 'gps_batches.id')
                    ->orderBy('gps_batches.name', $orderDir)
                    ->select('gps_devices.*');
            } else {
                $query->orderBy($colName, $orderDir);
            }
        }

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

        $boxes = $query->whereNotNull('box_code')
            ->select('box_code', \Illuminate\Support\Facades\DB::raw('count(*) as count'))
            ->groupBy('box_code')
            ->pluck('count', 'box_code');

        return response()->json($boxes);
    }

    public function getByBox(Request $request)
    {
        $boxCode = $request->get('box');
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

        $devices = $query->where('box_code', $boxCode)->get();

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

    public function getModelsByBrand(Request $request)
    {
        $brandId = $request->get('brand_id');
        $models = \App\Models\EquipmentModel::where('brand_id', $brandId)->get();

        return response()->json($models);
    }
}
