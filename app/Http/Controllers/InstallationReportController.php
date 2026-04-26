<?php

namespace App\Http\Controllers;

use App\Models\InstallationLog;
use App\Models\MassSyncLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\SimpleExcel\SimpleExcelReader;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class InstallationReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:reports.view', only: ['index']),
            new Middleware('can:reports.export', only: ['exportBilling']),
            new Middleware('can:reports.installations', except: ['index', 'exportBilling']),
        ];
    }

    public function index(Request $request)
    {
        $month = $request->get('month', Carbon::now()->month);
        $year = $request->get('year', Carbon::now()->year);

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = Carbon::createFromDate($year, $month, 1)->endOfMonth();
        // Construir opciones de semanas naturales (Lunes a Domingo)
        $weeksOptions = [];
        $iterDate = $startDate->copy();
        $wIndex = 1;

        while ($iterDate <= $endDate) {
            $startD = $iterDate->day;

            $endOfWeek = $iterDate->copy();
            while ($endOfWeek->dayOfWeekIso !== 7 && $endOfWeek->day < $endDate->day) {
                $endOfWeek->addDay();
            }

            $endD = $endOfWeek->day;

            $weeksOptions[strval($wIndex)] = [
                'label' => "Semana $wIndex ($startD al $endD)",
                'start' => $startD,
                'end' => $endD
            ];

            $wIndex++;
            $iterDate = $endOfWeek->copy()->addDay();
        }

        $week = strval($request->get('week', 'all'));
        $startDay = 1;
        $endDay = $endDate->day;

        if ($week !== 'all' && isset($weeksOptions[$week])) {
            $startDay = $weeksOptions[$week]['start'];
            $endDay = $weeksOptions[$week]['end'];
        }

        // Si es el mes actual, solo contar hasta hoy para el promedio
        $isCurrentMonth = ($month == Carbon::now()->month && $year == Carbon::now()->year);
        $daysInReport = $isCurrentMonth ? Carbon::now()->day : $endDate->day;

        // Totales por Grupo Unificado (Ordenados por Prefijo F)
        $totalsByGroup = InstallationLog::select('unified_group', DB::raw('count(*) as total'))
            ->whereBetween('installed_at', [$startDate, $endDate])
            ->groupBy('unified_group')
            ->get()
            // Ordenar por prefijo F
            ->sortBy(function ($item) {
                if (preg_match('/^F(\d+)/i', $item->unified_group, $match)) {
                    return (int) $match[1];
                }
                return 999;
            })->values();

        // Conteo Diario (Matriz para la tabla dinámica, Ordenada por F)
        $dailyData = InstallationLog::select(
            'unified_group',
            DB::raw('DATE(installed_at) as date'),
            DB::raw('count(*) as count')
        )
            ->whereBetween('installed_at', [$startDate, $endDate])
            ->groupBy('unified_group', 'date')
            ->get()
            // Ordenar por prefijo F
            ->groupBy('unified_group')
            ->sortBy(function ($logs, $group) {
                if (preg_match('/^F(\d+)/i', $group, $match)) {
                    return (int) $match[1];
                }
                return 999;
            });

        // Totales Totales
        $grandTotal = $totalsByGroup->sum('total');
        $dailyAverage = $daysInReport > 0 ? $grandTotal / $daysInReport : 0;
        $weeklyAverage = $dailyAverage * 7;

        // Construir Data para el Resumen Semanal
        $weeklyData = [];
        foreach ($totalsByGroup as $item) {
            $group = $item->unified_group;
            $weeklyData[$group] = [];
            foreach ($weeksOptions as $wKey => $wInfo) {
                $weeklyData[$group][$wKey] = 0;
            }
        }

        foreach ($dailyData as $group => $logs) {
            foreach ($logs as $log) {
                $day = Carbon::parse($log->date)->day;
                foreach ($weeksOptions as $wKey => $wInfo) {
                    if ($day >= $wInfo['start'] && $day <= $wInfo['end']) {
                        if (!isset($weeklyData[$group])) {
                            // Parche de seguridad por si no aparece en totalsByGroup (muy raro)
                            $weeklyData[$group] = array_fill_keys(array_keys($weeksOptions), 0);
                        }
                        $weeklyData[$group][$wKey] += $log->count;
                        break;
                    }
                }
            }
        }

        // Construir Data para el Resumen Anual (Por Meses en el año seleccionado)
        $monthlyRaw = InstallationLog::select(
            'unified_group',
            DB::raw('MONTH(installed_at) as month_num'),
            DB::raw('count(*) as count')
        )
            ->whereYear('installed_at', $year)
            ->groupBy('unified_group', 'month_num')
            ->get();

        $monthlyData = [];
        // Preset categories using totalsByGroup to ensure order and presence
        foreach ($totalsByGroup as $item) {
            $group = $item->unified_group;
            $monthlyData[$group] = array_fill(1, 12, 0);
            $monthlyData[$group]['total'] = 0;
        }

        foreach ($monthlyRaw as $row) {
            $group = $row->unified_group;
            if (!isset($monthlyData[$group])) {
                $monthlyData[$group] = array_fill(1, 12, 0);
                $monthlyData[$group]['total'] = 0;
            }
            $monthlyData[$group][$row->month_num] = $row->count;
            $monthlyData[$group]['total'] += $row->count;
        }

        // Historial de Cargas Masivas (Empty, now loaded via AJAX)
        $massLogs = [];

        return view('pages.reports.installations.index', [
            'title' => 'Historial de Instalaciones',
            'totalsByGroup' => $totalsByGroup,
            'dailyData' => $dailyData,
            'weeklyData' => $weeklyData,
            'dailyDataAll' => $dailyData, // Para el dashboard si se requiere
            'monthlyData' => $monthlyData,
            'grandTotal' => $grandTotal,
            'dailyAverage' => $dailyAverage,
            'weeklyAverage' => $weeklyAverage,
            'month' => $month,
            'year' => $year,
            'week' => $week,
            'weeksOptions' => $weeksOptions,
            'daysInReport' => $daysInReport,
            'startDay' => $startDay,
            'endDay' => $endDay,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'massLogs' => $massLogs,
        ]);
    }

    /**
     * Data AJAX para la tabla de cargas masivas
     */
    public function massLogsData(Request $request)
    {
        $query = MassSyncLog::with('user')
            ->where('type', 'history_import');

        // Búsqueda simple
        if ($search = $request->input('search.value')) {
            $query->where(function ($q) use ($search) {
                $q->where('filename', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($quu) use ($search) {
                        $quu->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $totalRecords = $query->count();

        // Ordenamiento
        $orderColumnIndex = $request->input('order.0.column', 0);
        $orderDir = $request->input('order.0.dir', 'desc');
        $columns = ['created_at', 'filename', 'row_count', 'created_at']; // Mapeo de columnas
        
        if (isset($columns[$orderColumnIndex])) {
            $query->orderBy($columns[$orderColumnIndex], $orderDir);
        }

        // Paginación
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        
        $logs = $query->skip($start)->take($length)->get();

        $data = $logs->map(function($log) {
            return [
                'id' => $log->id,
                'created_at' => $log->created_at->format('d/m/Y H:i'),
                'filename' => $log->filename,
                'user_name' => $log->user->name ?? 'Sistema',
                'row_count' => number_format($log->row_count),
                'summary' => $log->summary,
                'view_url' => route('reports.installations.mass_logs.show', $log),
                'reprocess_url' => route('reports.installations.reprocess', $log),
            ];
        });

        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => MassSyncLog::where('type', 'history_import')->count(),
            'recordsFiltered' => $totalRecords,
            'data' => $data,
        ]);
    }

    public function importHistory(Request $request)
    {
        $request->validate([
            'report_file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        $file = $request->file('report_file');
        $extension = $file->getClientOriginalExtension();
        $path = $file->storeAs('temp', 'hist_'.now()->timestamp.'.'.$extension);
        $fullPath = storage_path('app/private/'.$path);

        $updateLastMonth = $request->boolean('update_last_month');

        try {
            if ($updateLastMonth) {
                // Eliminar instalaciones del mes pasado para reemplazarlas totalmente
                $lastMonth = now()->subMonth();
                DB::table('installation_logs')
                    ->whereYear('installed_at', $lastMonth->year)
                    ->whereMonth('installed_at', $lastMonth->month)
                    ->delete();
            }

            $reader = SimpleExcelReader::create($fullPath, $extension)->noHeaderRow();
            $rows = $reader->getRows();

            $textBuffer = [];
            $logsToInsert = [];
            $totalRows = 0;
            $headerMap = null;

            // Optimización brutal: Buscar la última fecha registrada en el sistema
            $lastInstallation = DB::table('installation_logs')->max('installed_at');
            // Damos 3 días de margen de seguridad. Ignoraremos cualquier fila del Excel más vieja que esto.
            $cutoffDate = $lastInstallation ? \Carbon\Carbon::parse($lastInstallation)->subDays(3)->format('Y-m-d H:i:s') : '2000-01-01';

            // Obtener solo los historiales recientes en memoria (ahorra muchísima RAM)
            $existingLogs = DB::table('installation_logs')
                ->where('installed_at', '>=', $cutoffDate)
                ->select('imei', 'installed_at')
                ->get()
                ->mapWithKeys(function ($log) {
                    return [$log->imei . '_' . $log->installed_at => true];
                })
                ->toArray();

            foreach ($rows as $row) {
                $rowValues = array_values($row);

                if (!$headerMap) {
                    $headerMap = $this->detectHeaders($rowValues);
                    continue; // Skip the row (either title row or the detected header row)
                }

                $imei = trim((string)($rowValues[$headerMap['imei']] ?? ''));
                if (empty($imei)) continue;

                $totalRows++;

                $localizador = trim((string)($rowValues[$headerMap['localizador']] ?? ''));
                $grupo = trim((string)($rowValues[$headerMap['grupo']] ?? ''));
                $modelo = trim((string)($rowValues[$headerMap['modelo']] ?? ''));
                $fechaStr = trim((string)($rowValues[$headerMap['fecha']] ?? ''));

                // Buffer para texto (Snapshot completo se guarda siempre por auditoría)
                $textBuffer[] = implode("\t", [$localizador, $imei, $grupo, $modelo, $fechaStr]);

                $installedAt = $this->parseDate($fechaStr) ?? now();

                // Ignorar filas muy antiguas, pasarlas por alto para no procesar 22k líneas cada día
                if ($installedAt < $cutoffDate) {
                    continue;
                }

                $compositeKey = $imei . '_' . $installedAt;

                // Solo insertar en tabla de vista diaria si no existe exactamente con esta fecha
                if (!isset($existingLogs[$compositeKey])) {
                    $logsToInsert[] = [
                        'imei' => $imei,
                        'vehicle_plate' => $localizador,
                        'vehicle_model' => $modelo,
                        'original_group' => $grupo,
                        'unified_group' => $this->unifyGroupName($grupo),
                        'installed_at' => $installedAt,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    // Asegurar que no se duplique dentro de este mismo archivo
                    $existingLogs[$compositeKey] = true;
                }
            }

            // Guardar el log masivo "en texto"
            MassSyncLog::create([
                'user_id' => auth()->id(),
                'type' => 'history_import',
                'filename' => $file->getClientOriginalName(),
                'row_count' => $totalRows,
                'raw_data' => implode("\n", $textBuffer),
                'summary' => [
                    'status' => 'completed',
                    'new_logs_count' => count($logsToInsert),
                    'processed_at' => now()->toDateTimeString(),
                ]
            ]);

            // Inserción masiva de logs únicos en chunks
            if (!empty($logsToInsert)) {
                foreach (array_chunk($logsToInsert, 500) as $chunk) {
                    InstallationLog::insert($chunk);
                }
            }

            return back()->with('success', "Se han procesado $totalRows registros válidos. Se añadieron " . count($logsToInsert) . " nuevos registros a la vista diaria.");

        } catch (\Exception $e) {
            return back()->with('error', 'Error al procesar el historial: ' . $e->getMessage());
        }
    }

    private function detectHeaders(array $rowValues): ?array
    {
        $map = ['localizador' => -1, 'imei' => -1, 'grupo' => -1, 'modelo' => -1, 'fecha' => -1];

        foreach ($rowValues as $index => $val) {
            $val = strtolower(trim((string)$val));
            if (in_array($val, ['localizador', 'placa'])) $map['localizador'] = $index;
            elseif (in_array($val, ['imei'])) $map['imei'] = $index;
            elseif (in_array($val, ['grupo'])) $map['grupo'] = $index;
            elseif (in_array($val, ['modelo de transporte', 'modelo'])) $map['modelo'] = $index;
            elseif (in_array($val, ['created time', 'fecha'])) $map['fecha'] = $index;
        }

        return $map['imei'] !== -1 ? $map : null;
    }

    public function reprocessLog(MassSyncLog $massLog)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(600); // 10 minutos
        DB::connection()->disableQueryLog();

        try {
            $lines = explode("\n", $massLog->raw_data);
            $logsToInsert = [];

            // Optimización brutal: Buscar la última fecha registrada en el sistema
            $lastInstallation = DB::table('installation_logs')->max('installed_at');
            $cutoffDate = $lastInstallation ? \Carbon\Carbon::parse($lastInstallation)->subDays(3)->format('Y-m-d H:i:s') : '2000-01-01';

            // Obtener solo los historiales recientes en memoria
            $existingLogs = DB::table('installation_logs')
                ->where('installed_at', '>=', $cutoffDate)
                ->select('imei', 'installed_at')
                ->get()
                ->mapWithKeys(function ($log) {
                    return [$log->imei . '_' . $log->installed_at => true];
                })
                ->toArray();

            foreach ($lines as $line) {
                $cols = explode("\t", $line);
                if (count($cols) < 5) continue;

                $localizador = trim($cols[0]);
                $imei = trim($cols[1]);
                $grupo = trim($cols[2]);
                $modelo = trim($cols[3]);
                $fechaStr = trim($cols[4]);

                $installedAt = $this->parseDate($fechaStr) ?? now();

                if ($installedAt < $cutoffDate) {
                    continue;
                }

                $compositeKey = $imei . '_' . $installedAt;

                if (!empty($imei) && !isset($existingLogs[$compositeKey])) {

                    // Solo añadir si la fecha cae dentro del mes seleccionado (opcional, pero ayuda a la coherencia)

                    $logsToInsert[] = [
                        'imei' => $imei,
                        'vehicle_plate' => $localizador,
                        'vehicle_model' => $modelo,
                        'original_group' => $grupo,
                        'unified_group' => $this->unifyGroupName($grupo),
                        'installed_at' => $installedAt,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    // Evitar duplicados dentro del mismo bucle si el archivo tiene IMEIs repetidos
                    $existingLogs[$compositeKey] = true;
                }

                // Insertar en bloques cada 1000 para no agotar memoria
                if (count($logsToInsert) >= 1000) {
                    InstallationLog::insert($logsToInsert);
                    $logsToInsert = [];
                }
            }

            // Insertar remanente
            if (!empty($logsToInsert)) {
                InstallationLog::insert($logsToInsert);
            }

            // Actualizar resumen del log
            $summary = $massLog->summary ?? [];
            $summary['reprocessed_at'] = now()->toDateTimeString();
            $massLog->update(['summary' => $summary]);

            return back()->with('success', "Proceso completado. Se han actualizado los registros en la vista diaria.");

        } catch (\Exception $e) {
            \Log::error("Error reprocesando log {$massLog->id}: " . $e->getMessage());
            return back()->with('error', 'Error al reprocesar: ' . $e->getMessage());
        }
    }

    public function showMassLog(MassSyncLog $massLog)
    {
        return view('pages.reports.installations.show', compact('massLog'));
    }

    public function massLogData(\Illuminate\Http\Request $request, MassSyncLog $massLog)
    {
        ini_set('memory_limit', '512M');

        $lines = explode("\n", trim($massLog->raw_data));
        // Remove empty lines early
        $lines = array_filter($lines, fn($line) => trim($line) !== '');

        $recordsTotal = count($lines);
        $recordsFiltered = $recordsTotal;

        $searchValue = $request->input('search.value');
        if (!empty($searchValue)) {
            $searchValue = mb_strtolower($searchValue);
            $lines = array_filter($lines, function($line) use ($searchValue) {
                return str_contains(mb_strtolower($line), $searchValue);
            });
            $recordsFiltered = count($lines);
        }

        // We can ignore sorting for performance since they are chronologically ordered in the raw text
        // and sorting 50K strings in PHP takes memory/time. For mass import logs, search is what matters most.

        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 50);

        if ($length === -1) {
            $pagedLines = array_slice($lines, $start);
        } else {
            $pagedLines = array_slice($lines, $start, $length);
        }

        $data = [];
        foreach ($pagedLines as $line) {
            $cols = explode("\t", trim($line));
            $data[] = [
                'localizador' => $cols[0] ?? '-',
                'imei'        => $cols[1] ?? '-',
                'grupo'       => $cols[2] ?? '-',
                'modelo'      => $cols[3] ?? '-',
                'fecha'       => $cols[4] ?? '-',
            ];
        }

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data
        ]);
    }

    private function parseDate($value): ?string
    {
        if (empty($value)) return null;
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

        if (preg_match('/^(F\d+)\b/', $originalName, $matches)) {
            $prefix = $matches[1];
            return $mapping[$prefix] ?? $originalName;
        }
        return $originalName;
    }

    private function findValue(array $row, array $keys)
    {
        foreach ($keys as $k) {
            foreach ($row as $key => $value) {
                if (strcasecmp(trim($key), $k) === 0) {
                    return trim($value);
                }
            }
        }
        return '';
    }

    public function exportBilling(Request $request)
    {
        $month = (int) $request->get('month', Carbon::now()->month);
        $year = (int) $request->get('year', Carbon::now()->year);

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = Carbon::createFromDate($year, $month, 1)->endOfMonth();

        // Aplicar mismo filtro de semanas si se pide
        $week = strval($request->get('week', 'all'));
        if ($week !== 'all') {
            $iterDate = $startDate->copy();
            $wIndex = 1;
            $weeksOptions = [];
            while ($iterDate <= $endDate) {
                $startD = $iterDate->day;
                $endOfWeek = $iterDate->copy();
                while ($endOfWeek->dayOfWeekIso !== 7 && $endOfWeek->day < $endDate->day) {
                    $endOfWeek->addDay();
                }
                $weeksOptions[strval($wIndex)] = [
                    'start' => $startD,
                    'end' => $endOfWeek->day
                ];
                $wIndex++;
                $iterDate = $endOfWeek->copy()->addDay();
            }

            if (isset($weeksOptions[$week])) {
                $startDate = Carbon::createFromDate($year, $month, $weeksOptions[$week]['start'])->startOfDay();
                $endDate = Carbon::createFromDate($year, $month, $weeksOptions[$week]['end'])->endOfDay();
            }
        }

        $fileName = "facturacion_instalaciones_{$year}_{$month}" . ($week !== 'all' ? "_sem{$week}" : "") . ".xlsx";

        $writer = \Spatie\SimpleExcel\SimpleExcelWriter::streamDownload($fileName);

        // Agrupar e identificar financieras reales del periodo
        $unifiedGroups = InstallationLog::query()
            ->select('unified_group')
            ->whereBetween('installed_at', [$startDate, $endDate])
            ->distinct()
            ->pluck('unified_group')
            ->sortBy(function ($item) {
                if (preg_match('/^F(\d+)/i', $item, $match)) {
                    return (int) $match[1];
                }
                return 999;
            })->values();

        $isFirstSheet = true;

        foreach ($unifiedGroups as $group) {
            // Excel sheet names max 31 valid chars without special symbols
            $sheetName = preg_replace('/[\\\\\/\?\*\[\]\:]/', '', $group);
            $sheetName = substr(trim($sheetName), 0, 31);
            if (empty($sheetName)) $sheetName = 'Unknown';

            if (!$isFirstSheet) {
                $writer->addNewSheetAndMakeItCurrent($sheetName);
            } else {
                $writer->nameCurrentSheet($sheetName);
                $isFirstSheet = false;
            }

            $index = 1;
            InstallationLog::query()
                ->whereBetween('installed_at', [$startDate, $endDate])
                ->where('unified_group', $group)
                ->orderBy('installed_at', 'asc')
                ->chunk(1000, function ($logs) use ($writer, &$index) {
                    foreach ($logs as $log) {
                        $fecha = $log->installed_at ? Carbon::parse($log->installed_at)->format('Y-m-d H:i:s') : '-';
                        $writer->addRow([
                            '#' => $index++,
                            'Fecha' => $fecha,
                            'Financiera' => $log->unified_group ?? '-',
                            'Vehículo (Modelo)' => $log->vehicle_model ?? '-',
                            'Placa' => $log->vehicle_plate ?? '-',
                        ]);
                    }
                });
        }

        if ($isFirstSheet) {
            // Fallback si no hay registros
            $writer->nameCurrentSheet('Sin Datos');
            $writer->addRow(['#' => '-', 'Fecha' => '-', 'Financiera' => '-', 'Vehículo (Modelo)' => '-', 'Placa' => '-']);
        }

        return $writer->toBrowser();
    }
}
