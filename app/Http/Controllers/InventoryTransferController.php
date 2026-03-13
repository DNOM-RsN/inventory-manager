<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class InventoryTransferController extends Controller
{
    public function index()
    {
        $warehouses = \App\Models\Warehouse::all();

        return view('pages.inventory.traslados.index', [
            'title' => 'Traslados de Inventario',
            'warehouses' => $warehouses
        ]);
    }

    public function process(Request $request)
    {
        $request->validate([
            'type' => 'required|in:gps,sim',
            'warehouse_id' => 'required|exists:warehouses,id',
            'identifiers' => 'required|string',
            'box_code' => 'nullable|string|max:255',
        ]);

        $type = $request->type;
        $destinationWarehouseId = $request->warehouse_id;
        $identifiersText = $request->identifiers;
        $boxCode = $request->box_code ? trim($request->box_code) : null;

        // Limpiar y extraer identificadores (IMEIs o ICCIDs)
        // Soporta saltos de línea (CRLF o LF) y comas
        $lines = preg_split('/[\r\n,]+/', $identifiersText, -1, PREG_SPLIT_NO_EMPTY);

        $requestedIdentifiers = [];
        foreach ($lines as $line) {
            $cleaned = trim($line);
            if (!empty($cleaned)) {
                $requestedIdentifiers[] = $cleaned;
            }
        }

        if (empty($requestedIdentifiers)) {
            return response()->json(['error' => 'No se encontraron identificadores válidos en el texto.'], 400);
        }

        $requestedCount = count($requestedIdentifiers);
        $foundCount = 0;
        $notFoundItems = [];

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            if ($type === 'gps') {
                $foundDevices = \App\Models\GpsDevice::whereIn('imei', $requestedIdentifiers)->get();
                $foundImeis = $foundDevices->pluck('imei')->toArray();

                // Realizar actualización
                $updateData = [
                    'warehouse_id' => $destinationWarehouseId,
                    'status' => 'stock'
                ];
                if ($boxCode) {
                    $updateData['box_code'] = $boxCode;
                }

                \App\Models\GpsDevice::whereIn('imei', $foundImeis)->update($updateData);

                $foundCount = count($foundImeis);
                $notFoundItems = array_diff($requestedIdentifiers, $foundImeis);
            } else {
                $foundSims = \App\Models\SimCard::whereIn('iccid', $requestedIdentifiers)->get();
                $foundIccids = $foundSims->pluck('iccid')->toArray();

                // Realizar actualización
                $updateData = [
                    'warehouse_id' => $destinationWarehouseId,
                    'sim_status' => 'stock' // Assuming SIM models trace status via sim_status or similar, otherwise remove this and box_code specifically for SIMs if unused
                ];
                if ($boxCode) {
                    $updateData['box_no'] = $boxCode; // Taking box_code into box_no column for SIMCards based on migration
                }

                \App\Models\SimCard::whereIn('iccid', $foundIccids)->update($updateData);

                $foundCount = count($foundIccids);
                $notFoundItems = array_diff($requestedIdentifiers, $foundIccids);
            }

            \Illuminate\Support\Facades\DB::commit();

            $message = "Se trasladaron exitosamente {$foundCount} de {$requestedCount} dispositivos seleccionados.";

            if (!empty($notFoundItems)) {
                $errorMsg = "Los siguientes identificadores no se encontraron en la base de datos: " . implode(', ', $notFoundItems);
                return response()->json([
                    'success' => $message,
                    'warning' => $errorMsg,
                    'not_found' => array_values($notFoundItems)
                ]);
            }

            return response()->json(['success' => $message]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['error' => 'Error al procesar el traslado: ' . $e->getMessage()], 500);
        }
    }
}
