<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GpsDevice;

use App\Models\GpsBatch;

class GpsDeviceController extends Controller
{
    public function index()
    {
        return view('pages.gps-devices.index', [
            'gpsDevices' => [], // Now loaded via server-side DataTables
            'title' => 'Inventario GPS',
        ]);
    }

    public function reception()
    {
        $warehouses = \App\Models\Warehouse::all();
        if ($warehouses->isEmpty()) {
            // Create defaults if empty
            if (\App\Models\Warehouse::count() === 0) {
                \App\Models\Warehouse::create(['name' => 'Almacen 1', 'location' => 'Default']);
                \App\Models\Warehouse::create(['name' => 'Almacen 2', 'location' => 'Default']);
                $warehouses = \App\Models\Warehouse::all();
            }
        }
        return view('pages.gps-devices.reception', compact('warehouses') + ['title' => 'Recepción de Equipos']);
    }

    public function storeReception(Request $request)
    {
        $request->validate([
            'scan_mode' => 'required|in:imei,box',
            'warehouse_id' => 'required|exists:warehouses,id',
            'code' => 'required|string',
            'box_code' => 'nullable|string',
        ]);

        $code = trim($request->code);
        $warehouseId = $request->warehouse_id;
        $boxCode = $request->box_code ? trim($request->box_code) : null;
        $warehouse = \App\Models\Warehouse::find($warehouseId);
        $warehouseName = $warehouse->name;

        $mode = $request->scan_mode;
        $updatedCount = 0;
        $message = '';

        if ($mode === 'imei') {
            // Find specific device
            $device = GpsDevice::where('imei', $code)->first();
            if (!$device) {
                return back()->with('error', "Device with IMEI {$code} not found.")->withInput();
            }

            $updateData = [
                'warehouse_id' => $warehouseId,
                'status' => 'stock'
            ];

            if ($boxCode) {
                $updateData['box_code'] = $boxCode;
            }

            $device->update($updateData);
            $updatedCount = 1;
            $message = "Device {$code} assigned to {$warehouseName}" . ($boxCode ? " (Box: {$boxCode})" : "");
        } else {
            // Box Mode
            // 1. Check if it's a GpsBatch Name
            $batch = GpsBatch::where('name', $code)->first();

            if ($batch) {
                // Update all devices in this batch
                $updatedCount = GpsDevice::where('gps_batch_id', $batch->id)
                    ->update([
                        'warehouse_id' => $warehouseId,
                        'status' => 'stock',
                        'box_code' => $code // Assigning the batch name as box_code if scanned as box
                    ]);
                $message = "Batch {$code}: {$updatedCount} devices assigned to {$warehouseName}";
            } else {
                // 2. Check if it's a box_code on GpsDevices directly
                $updatedCount = GpsDevice::where('box_code', $code)
                    ->update([
                        'warehouse_id' => $warehouseId,
                        'status' => 'stock'
                    ]);

                if ($updatedCount == 0) {
                    return back()->with('error', "No Batch or Devices found with Box Code {$code}")->withInput();
                }
                $message = "Box {$code}: {$updatedCount} devices assigned to {$warehouseName}";
            }
        }

        // Update session history
        $historyItem = [
            'id' => uniqid(),
            'time' => now()->format('H:i:s'),
            'mode' => $mode,
            'warehouse' => $warehouseName,
            'box_code' => $boxCode ?? ($mode === 'box' ? $code : null),
            'count' => $updatedCount,
            'code' => $code,
        ];

        $history = session('reception_history', []);
        array_unshift($history, $historyItem);
        $history = array_slice($history, 0, 10); // Keep last 10
        session(['reception_history' => $history]);

        return back()->with('success', $message)->with('success_data', [
            'count' => $updatedCount,
            'last_box_code' => $boxCode
        ]);
    }
}
