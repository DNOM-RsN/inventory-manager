<?php

namespace App\Http\Controllers;

use App\Models\DistributionPoint;
use App\Models\GpsDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\SimpleExcel\SimpleExcelReader;

class GpsSyncController extends Controller
{
    public function index()
    {
        return view('pages.gps-devices.sync.index', [
            'title' => 'Sincronización con Plataforma',
        ]);
    }

    public function preview(Request $request)
    {
        $request->validate([
            'report_file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        $file = $request->file('report_file');
        $path = $file->storeAs('temp', 'sync_'.now()->timestamp.'.'.$file->getClientOriginalExtension());
        $fullPath = storage_path('app/private/'.$path);
        $extension = $file->getClientOriginalExtension();

        try {
            $reader = SimpleExcelReader::create($fullPath, $extension);
            $rows = $reader->getRows();

            $stats = [
                'total_rows' => 0,
                'found_devices' => 0,
                'missing_devices' => 0,
                'recognized_points' => [],
                'missing_points' => [],
            ];

            $processedRows = [];

            foreach ($rows as $row) {
                $stats['total_rows']++;
                $imei = trim($this->findColumn($row, ['IMEI', 'imei']) ?? '');

                if (empty($imei)) {
                    continue;
                }

                $device = GpsDevice::where('imei', $imei)->first();
                $grupoName = trim($this->findColumn($row, ['Grupo', 'grupo']) ?? '');
                $point = $this->matchDistributionPoint($grupoName);

                if ($device) {
                    $stats['found_devices']++;
                    if ($point) {
                        $stats['recognized_points'][$grupoName] = $point->name;
                    } elseif (! empty($grupoName)) {
                        $stats['missing_points'][$grupoName] = true;
                    }
                } else {
                    $stats['missing_devices']++;
                }

                $processedRows[] = [
                    'imei' => $imei,
                    'localizador' => $this->findColumn($row, ['Localizador', 'Placa']),
                    'grupo' => $grupoName,
                    'modelo' => $this->findColumn($row, ['Modelo de transporte', 'Modelo']),
                    'fecha' => $this->findColumn($row, ['Created time', 'Fecha']),
                    'point_id' => $point?->id,
                ];
            }

            // Save to session for final process
            session(['sync_data' => $processedRows]);
            session(['sync_file' => $path]);

            return view('pages.gps-devices.sync.preview', [
                'title' => 'Vista Previa de Sincronización',
                'stats' => $stats,
                'missing_points' => array_keys($stats['missing_points']),
            ]);

        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Error al leer el archivo: '.$e->getMessage()]);
        }
    }

    public function process(Request $request)
    {
        $syncData = session('sync_data');
        if (! $syncData) {
            return redirect()->route('gps-devices.sync.index')->with('error', 'No hay datos para procesar.');
        }

        try {
            DB::beginTransaction();

            $syncStartTime = now();
            $updatedCount = 0;

            foreach ($syncData as $data) {
                $device = GpsDevice::where('imei', $data['imei'])->first();
                if ($device) {
                    $device->update([
                        'vehicle_plate' => $data['localizador'],
                        'vehicle_model' => $data['modelo'],
                        'platform_installed_at' => $this->parseDate($data['fecha']),
                        'last_sync_at' => $syncStartTime,
                        'status' => 'installed',
                        'distribution_point_id' => $data['point_id'] ?? $device->distribution_point_id,
                    ]);
                    $updatedCount++;
                }
            }

            // Detectar los que estaban instalados pero no vinieron en el reporte
            $uninstalledCount = GpsDevice::where('status', 'installed')
                ->where(function ($query) use ($syncStartTime) {
                    $query->whereNull('last_sync_at')
                        ->orWhere('last_sync_at', '<', $syncStartTime);
                })
                ->update(['status' => 'desinstalado']);

            DB::commit();

            // Cleanup
            session()->forget(['sync_data', 'sync_file']);

            $message = "Sincronización completada: $updatedCount actualizados, $uninstalledCount marcados como 'Desinstalado'.";

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                ]);
            }

            return redirect()->route('gps-devices.index')->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error en el proceso: '.$e->getMessage(),
                ], 500);
            }

            return back()->withErrors(['error' => 'Error en el proceso: '.$e->getMessage()]);
        }
    }

    private function findColumn(array $row, array $possibilities)
    {
        foreach ($possibilities as $p) {
            foreach ($row as $key => $value) {
                if (strcasecmp(trim($key), $p) === 0) {
                    return $value;
                }
            }
        }

        return null;
    }

    private function matchDistributionPoint(string $name)
    {
        if (empty($name)) {
            return null;
        }

        // 1. Exact match
        $point = DistributionPoint::where('name', $name)->first();
        if ($point) {
            return $point;
        }

        // 2. Cleaned match (Removing prefixes like "F3 - ")
        $cleanName = trim(preg_replace('/^[A-Z0-9]+\s*-\s*/', '', $name));
        if (! empty($cleanName)) {
            $point = DistributionPoint::where('name', 'like', "%$cleanName%")->first();
            if ($point) {
                return $point;
            }
        }

        return null;
    }

    private function parseDate($dateString)
    {
        if (empty($dateString)) {
            return null;
        }
        try {
            return \Carbon\Carbon::parse($dateString);
        } catch (\Exception $e) {
            return null;
        }
    }
}
