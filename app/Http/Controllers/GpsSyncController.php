<?php

namespace App\Http\Controllers;

use App\Models\DistributionPoint;
use App\Models\GpsDevice;
use App\Models\InstallationLog;
use App\Models\MassSyncLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\SimpleExcel\SimpleExcelReader;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class GpsSyncController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:gps_devices.sync'),
        ];
    }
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

            // Optimization: Fetch all devices and points at once
            $existingDevices = GpsDevice::select('imei')->get()->pluck('imei')->flip();
            $allPoints = DistributionPoint::select('id', 'name')->get();

            foreach ($rows as $row) {
                $stats['total_rows']++;
                $imei = trim($this->findColumn($row, ['IMEI', 'imei']) ?? '');

                if (empty($imei)) {
                    continue;
                }

                $deviceExists = isset($existingDevices[$imei]);
                $grupoName = trim($this->findColumn($row, ['Grupo', 'grupo']) ?? '');
                $point = $this->matchDistributionPointOptimized($grupoName, $allPoints);

                if ($deviceExists) {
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

            $imeis = array_column($syncData, 'imei');
            $devices = GpsDevice::whereIn('imei', $imeis)->get()->keyBy('imei');
            $textBuffer = [];
            $logsToInsert = [];
            
            foreach ($syncData as $data) {
                $device = $devices->get($data['imei']);
                if ($device) {
                    $installedAt = $this->parseDate($data['fecha']);
                    $oldInstalledAt = $device->platform_installed_at ? $device->platform_installed_at->format('Y-m-d H:i:s') : null;

                    $device->update([
                        'vehicle_plate' => $data['localizador'],
                        'vehicle_model' => $data['modelo'],
                        'platform_installed_at' => $installedAt,
                        'last_sync_at' => $syncStartTime,
                        'status' => 'installed',
                        'distribution_point_id' => $data['point_id'] ?? $device->distribution_point_id,
                    ]);

                    // Solo registrar en InstallationLog si es una FECHA NUEVA (Evita duplicados de 20k líneas diarias)
                    if ($installedAt && $installedAt !== $oldInstalledAt) {
                        $logsToInsert[] = [
                            'imei' => $data['imei'],
                            'vehicle_plate' => $data['localizador'],
                            'vehicle_model' => $data['modelo'],
                            'original_group' => $data['grupo'],
                            'unified_group' => $this->unifyGroupName($data['grupo']),
                            'installed_at' => $installedAt,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }

                    $updatedCount++;
                }
                
                // Siempre guardamos en el buffer de texto para el historial masivo
                $textBuffer[] = implode("\t", [
                    $data['imei'],
                    $data['localizador'],
                    $data['grupo'],
                    $data['modelo'],
                    $data['fecha']
                ]);
            }

            // Guardar Historial en Texto (Eficiente para 20k+)
            MassSyncLog::create([
                'user_id' => auth()->id(),
                'type' => 'sync',
                'filename' => session('sync_file'),
                'row_count' => count($syncData),
                'raw_data' => implode("\n", $textBuffer),
                'summary' => [
                    'updated_devices' => $updatedCount,
                    'processed_at' => $syncStartTime->toDateTimeString(),
                ]
            ]);

            // Inserción masiva de logs (Opcional: puedes limitar esto si el usuario quiere CERO duplicidad en rows)
            if (! empty($logsToInsert)) {
                // Si el usuario dijo "separemos sincronización de historial", 
                // tal vez no quiere que el sync llene la tabla de InstallationLog.
                // Por ahora lo dejamos para no romper la vista diaria, 
                // pero procesado en chunks para que no explote.
                foreach (array_chunk($logsToInsert, 500) as $chunk) {
                    InstallationLog::insert($chunk);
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

    private function matchDistributionPointOptimized(string $name, $allPoints)
    {
        if (empty($name)) {
            return null;
        }

        // 1. Exact match
        $point = $allPoints->firstWhere('name', $name);
        if ($point) {
            return $point;
        }

        // 2. Cleaned match (Removing prefixes like "F3 - ")
        $cleanName = trim(preg_replace('/^[A-Z0-9]+\s*-\s*/', '', $name));
        if (! empty($cleanName)) {
            $point = $allPoints->first(function ($p) use ($cleanName) {
                return stripos($p->name, $cleanName) !== false;
            });
            if ($point) {
                return $point;
            }
        }

        return null;
    }

    private function parseDate($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            return null;
        }
    }

    private function unifyGroupName(string $originalName): string
    {
        $mapping = [
            'F1' => 'F1 - CREDI RAPID(Cogasa)',
            'F2' => 'F2 - PRESTA YA (SPS)',
            'F3' => 'F3 - PRESTA AUTO (SPS)',
            'F4' => 'F4 - CREDI MOVIL (SPS)',
            'F5' => 'F5 - CREDI RAPID(Foresta)',
            'F6' => 'F6 - PRESTA YA(TGU)',
            'F7' => 'F7 - PRESTA AUTO(TGU)',
            'F8' => 'F8 - CREDI MOVIL(TGU)',
            'F9' => 'F9 - CREDI RAPID(TGU)',
            'F10' => 'F10 - PRESTA AUTO (CBA)',
            'F11' => 'F11 - PRESTAYA LA ENTRADA',
        ];

        // Extraer FX del inicio del nombre
        if (preg_match('/^(F\d+)\b/', $originalName, $matches)) {
            $prefix = $matches[1];

            return $mapping[$prefix] ?? $originalName;
        }

        return $originalName;
    }
}
