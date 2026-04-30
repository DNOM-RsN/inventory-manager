<?php

namespace App\Http\Controllers;

use App\Models\DistributionPoint;
use App\Models\GpsDevice;
use App\Models\InstallationLog;
use App\Models\MassSyncLog;
use App\Services\GpsIngestionService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Spatie\SimpleExcel\SimpleExcelReader;

class GpsSyncController extends Controller implements HasMiddleware
{
    public function __construct(
        protected GpsIngestionService $ingestionService
    ) {}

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
                'warehouse_devices' => 0,
                'recognized_points' => [],
                'missing_points' => [],
            ];

            $processedRows = [];

            // Optimization: Fetch all devices and points at once
            $existingDevices = GpsDevice::select('imei', 'status')->get()->keyBy('imei');
            $allPoints = DistributionPoint::select('id', 'name')->get();

            foreach ($rows as $row) {
                $stats['total_rows']++;
                $imei = trim($this->findColumn($row, ['IMEI', 'imei']) ?? '');

                // Normaliza el IMEI: Excel convierte números largos a notación científica (8.63E+14 -> 863767071992796)
                $imei = preg_replace('/\.0+$/', '', rtrim(number_format((float) $imei, 0, '.', ''), '.'));
                $imei = (string) (int) $imei;

                if (strlen($imei) < 10) {
                    continue;
                }

                $device = $existingDevices->get($imei);
                $deviceExists = (bool) $device;
                $grupoName = trim($this->findColumn($row, ['Grupo', 'grupo']) ?? '');
                $point = $this->ingestionService->matchDistributionPoint($grupoName, $allPoints);

                if ($deviceExists) {
                    $stats['found_devices']++;

                    if (in_array($device->status, ['stock', 'programmed', 'checked', 'pending_check'])) {
                        $stats['warehouse_devices']++;
                    }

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
            session(['sync_warehouse' => $request->boolean('sync_warehouse')]);
            session(['sync_skip_uninstall' => $request->boolean('skip_uninstall')]);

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

            $syncWarehouse = session('sync_warehouse', false);

            foreach ($syncData as $data) {
                $device = $devices->get($data['imei']);
                if ($device) {
                    $isWarehouseDevice = in_array($device->status, ['stock', 'programmed', 'checked', 'pending_check']);

                    // Si el equipo está en almacén y el toggle está apagado, lo saltamos
                    if ($isWarehouseDevice && ! $syncWarehouse) {
                        continue;
                    }

                    $installedAt = $this->ingestionService->parseDate($data['fecha']);
                    $oldInstalledAt = $device->platform_installed_at ? $device->platform_installed_at->format('Y-m-d H:i:s') : null;

                    // Resolución del Punto de Distribución:
                    // 1. Usar el PD del grupo en el Excel
                    // 2. Si no hay match, conservar el que ya tiene el equipo
                    $resolvedPointId = $data['point_id'] ?? $device->distribution_point_id;

                    $updateData = [
                        'vehicle_plate' => $data['localizador'],
                        'vehicle_model' => $data['modelo'],
                        'platform_installed_at' => $installedAt,
                        'last_sync_at' => $syncStartTime,
                        'status' => 'installed',
                        'distribution_point_id' => $resolvedPointId,
                    ];

                    // Si era un equipo de almacén siendo regularizado, registrar la razón
                    if ($isWarehouseDevice) {
                        $updateData['status_reason'] = 'Regularizado vía sincronización masiva con plataforma.';
                    }

                    $device->update($updateData);

                    // Solo registrar en InstallationLog si es una FECHA NUEVA (Evita duplicados de 20k líneas diarias)
                    if ($installedAt && $installedAt !== $oldInstalledAt) {
                        $logsToInsert[] = [
                            'imei' => $data['imei'],
                            'vehicle_plate' => $data['localizador'],
                            'vehicle_model' => $data['modelo'],
                            'original_group' => $data['grupo'],
                            'unified_group' => $this->ingestionService->unifyGroupName($data['grupo']),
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
                    $data['fecha'],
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
                ],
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
            $skipUninstall = session('sync_skip_uninstall', false);
            $uninstalledCount = 0;

            if (! $skipUninstall) {
                $uninstalledCount = GpsDevice::where('status', 'installed')
                    ->where(function ($query) use ($syncStartTime) {
                        $query->whereNull('last_sync_at')
                            ->orWhere('last_sync_at', '<', $syncStartTime);
                    })
                    ->update(['status' => 'desinstalado']);
            }

            DB::commit();

            // Cleanup
            session()->forget(['sync_data', 'sync_file', 'sync_warehouse', 'sync_skip_uninstall']);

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
}
