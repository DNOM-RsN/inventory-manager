<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GpsDevice;
use Illuminate\Http\Request;

class GpsDeviceApiController extends Controller
{
    public function index(Request $request)
    {
        $query = GpsDevice::with(['simCard', 'gpsBatch', 'warehouse']);

        // DataTables sent parameters
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        $search = $request->input('search.value');
        $orderColumnIndex = $request->input('order.0.column');
        $orderDir = strtolower($request->input('order.0.dir', 'asc'));
        if (!in_array($orderDir, ['asc', 'desc'])) {
            $orderDir = 'asc';
        }

        // Total count before filtering
        $totalRecords = GpsDevice::count();

        // Search Filter
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('imei', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('box_code', 'like', "%{$search}%")
                    ->orWhereHas('gpsBatch', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('simCard', function ($sq) use ($search) {
                        $sq->where('primary_msisdn', 'like', "%{$search}%")
                            ->orWhere('iccid', 'like', "%{$search}%");
                    });
            });
        }

        // Filtered count
        $recordsFiltered = $query->count();

        // Ordering
        $columns = [
            0 => 'gps_batch_id',
            1 => 'brand',
            2 => 'model',
            3 => 'imei',
            4 => 'id', // MSISDN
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

        // Pagination
        $devices = $query->skip($start)->take($length)->get();

        $data = $devices->map(function ($device) {
            return [
                'batch_name' => $device->gpsBatch ? $device->gpsBatch->name : null,
                'batch_id' => $device->gps_batch_id,
                'brand' => $device->brand,
                'model' => $device->model,
                'imei' => $device->imei,
                'msisdn' => $device->simCard ? $device->simCard->primary_msisdn : null,
                'iccid' => $device->simCard ? $device->simCard->iccid : null,
                'warehouse_name' => $device->warehouse ? $device->warehouse->name : null,
                'box_code' => $device->box_code,
                'status' => $device->status,
                'actions_url' => route('gps-batches.show', $device->gps_batch_id ?? 1)
            ];
        });

        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }
}
