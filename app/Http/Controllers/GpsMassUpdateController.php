<?php

namespace App\Http\Controllers;

use App\Models\GpsDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\SimpleExcel\SimpleExcelReader;

class GpsMassUpdateController extends Controller
{
    public function index()
    {
        return view('pages.gps-devices.mass-install', [
            'title' => 'Carga Masiva (Instalado)'
        ]);
    }

    // Carga masiva de equipos instalados
    public function uploadInstalled(Request $request)
    {
        // Validar que el archivo sea un archivo Excel
        // Validar que el archivo no sea mayor a 20MB
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv|max:20480',
        ]);

        $file = $request->file('excel_file');
        $updatedCount = 0;
        $notFound = [];

        try {
            DB::beginTransaction();

            $rows = SimpleExcelReader::create($file->path())->getRows();

            foreach ($rows as $row) {
                // Validar que el archivo tenga la columna IMEI

                $imei = $row['imei'] ?? $row['IMEI'] ?? $row['Imei'] ?? null;

                if (!$imei) {
                    continue;
                }

                $gps = GpsDevice::where('imei', trim($imei))->first();

                if ($gps) {
                    $gps->update([
                        'status' => 'installed',
                        'status_reason' => 'Actualización masiva via Excel (' . now()->format('d/m/Y') . ')'
                    ]);
                    $updatedCount++;
                } else {
                    $notFound[] = $imei;
                }
            }

            DB::commit();

            $message = "Se actualizaron {$updatedCount} equipos a estado 'INSTALADO'.";

            if ($request->ajax() || $request->wantsJson()) {
                if (count($notFound) > 0) {
                    $warning = "Los siguientes IMEIs no fueron encontrados: " . implode(', ', array_slice($notFound, 0, 10)) . (count($notFound) > 10 ? '...' : '');
                    return response()->json([
                        'success' => $message,
                        'warning' => $warning,
                        'not_found_count' => count($notFound)
                    ]);
                }
                return response()->json(['success' => $message]);
            }

            if (count($notFound) > 0) {
                $warning = "Equipos actualizados: {$updatedCount}. IMEIs no encontrados: " . count($notFound) . ".";
                return redirect()->route('gps-devices.index')->with('success', $message)->with('warning', $warning);
            }

            return redirect()->route('gps-devices.index')->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Error al procesar el archivo: ' . $e->getMessage()], 500);
            }
            return redirect()->back()->with('error', 'Error al procesar el archivo: ' . $e->getMessage());
        }
    }
}
