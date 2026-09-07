<?php

namespace App\Jobs;

use App\Models\InstallationLog;
use App\Models\MassSyncLog;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReprocessInstallationLogJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600; // 10 minutos

    /**
     * Create a new job instance.
     */
    public function __construct(public MassSyncLog $massLog)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        DB::connection()->disableQueryLog();

        try {
            // Actualizar estado a procesando
            $summary = $this->massLog->summary ?? [];
            $summary['status'] = 'processing';
            $summary['progress'] = 0;
            $this->massLog->update(['summary' => $summary]);

            $lines = explode("\n", $this->massLog->raw_data);
            $totalLines = count($lines);
            $logsToInsert = [];
            $processedCount = 0;

            // Obtener todo el historial de instalaciones en memoria
            // Con ~22k registros, esto es eficiente y evita problemas de duplicidad o filtrado por fecha.
            $existingLogs = DB::table('installation_logs')
                ->select('imei', 'installed_at')
                ->get()
                ->mapWithKeys(function ($log) {
                    return [$log->imei.'_'.$log->installed_at => true];
                })
                ->toArray();

            foreach ($lines as $line) {
                $processedCount++;

                // Actualizar progreso cada 1000 líneas para no saturar DB
                if ($processedCount % 1000 === 0) {
                    $summary['progress'] = round(($processedCount / $totalLines) * 100);
                    $this->massLog->update(['summary' => $summary]);
                }

                $cols = explode("\t", $line);
                if (count($cols) < 5) {
                    continue;
                }

                $localizador = trim($cols[0]);
                $imei = trim($cols[1]);
                $grupo = trim($cols[2]);
                $modelo = trim($cols[3]);
                $fechaStr = trim($cols[4]);

                $installedAt = $this->parseDate($fechaStr) ?? now()->toDateTimeString();

                $compositeKey = $imei.'_'.$installedAt;

                if (! empty($imei) && ! isset($existingLogs[$compositeKey])) {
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

                    // Evitar duplicados dentro del mismo bucle
                    $existingLogs[$compositeKey] = true;
                }

                // Insertar en bloques cada 1000
                if (count($logsToInsert) >= 1000) {
                    InstallationLog::insert($logsToInsert);
                    $logsToInsert = [];
                }
            }

            // Insertar remanente
            if (! empty($logsToInsert)) {
                InstallationLog::insert($logsToInsert);
            }

            // Actualizar resumen del log como completado
            $summary['status'] = 'completed';
            $summary['progress'] = 100;
            $summary['reprocessed_at'] = now()->toDateTimeString();
            $this->massLog->update(['summary' => $summary]);

        } catch (\Exception $e) {
            Log::error("Error reprocesando log {$this->massLog->id}: ".$e->getMessage());

            $summary = $this->massLog->summary ?? [];
            $summary['status'] = 'failed';
            $summary['error'] = $e->getMessage();
            $this->massLog->update(['summary' => $summary]);
        }
    }

    private function parseDate($value): ?string
    {
        if (empty($value)) {
            return null;
        }
        try {
            return Carbon::parse($value)->format('Y-m-d H:i:s');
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
}
