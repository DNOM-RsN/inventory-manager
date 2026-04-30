<?php

namespace App\Jobs;

use App\Models\SimCardBatch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ImportSimCardsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600; // 10 minutos

    /**
     * Create a new job instance.
     */
    public function __construct(
        public SimCardBatch $batch,
        public bool $applyValidation = false,
        public ?int $warehouseId = null,
        public ?int $userId = null
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        DB::connection()->disableQueryLog();

        try {
            $this->batch->update(['status' => 'processing']);
            $summary = $this->batch->summary ?? [];
            $summary['progress'] = 0;
            $this->batch->update(['summary' => $summary]);

            $rawData = $this->batch->raw_data;
            if (empty($rawData)) {
                throw new \Exception('No hay datos para procesar.');
            }

            // Convertir raw_data (que puede venir de CSV o tabulado) a filas
            $lines = explode("\n", trim($rawData));
            // Detectar si la primera fila es encabezado (lo omitimos si ya sacamos el nombre en el controlador)
            // Pero para simplificar, el controlador ya nos pasará los datos limpios si es posible,
            // o el Job se encarga de todo. Vamos a hacer que el Job sea robusto.

            $totalLines = count($lines);
            $processedCount = 0;
            $simData = [];
            $seenIccids = [];
            $duplicates = 0;
            $inserted = 0;

            // Mapeo selectivo (asumimos formato: IccId, BoxNo o viceversa)
            // El controlador original usaba Spatie SimpleExcel, pero aquí tenemos un string.
            // Vamos a normalizar el parsing.

            // Si la primera línea tiene "icc" o "box", es encabezado
            $firstLine = strtolower($lines[0]);
            $startIndex = 0;
            $iccidCol = 0;
            $boxCol = 1;

            if (str_contains($firstLine, 'icc') || str_contains($firstLine, 'box')) {
                $cols = explode("\t", $lines[0]);
                if (count($cols) < 2) {
                    $cols = str_getcsv($lines[0], ',');
                }

                foreach ($cols as $idx => $col) {
                    $col = trim(strtolower($col));
                    if (str_contains($col, 'icc')) {
                        $iccidCol = $idx;
                    } elseif (str_contains($col, 'box')) {
                        $boxCol = $idx;
                    }
                }
                $startIndex = 1;
            }

            $now = now();
            $status = $this->applyValidation ? 'stock' : 'pending_reception';

            for ($i = $startIndex; $i < $totalLines; $i++) {
                $processedCount++;
                $line = trim($lines[$i]);
                if (empty($line)) {
                    continue;
                }

                $cols = explode("\t", $line);
                if (count($cols) < 2) {
                    $cols = str_getcsv($line, ',');
                }

                $iccid = trim($cols[$iccidCol] ?? '');
                $boxNo = trim($cols[$boxCol] ?? '');

                if (empty($iccid)) {
                    continue;
                }

                if (isset($seenIccids[$iccid])) {
                    $duplicates++;

                    continue;
                }
                $seenIccids[$iccid] = true;

                $simData[] = [
                    'batch_id' => $this->batch->id,
                    'iccid' => substr($iccid, 0, 50),
                    'box_no' => substr($boxNo, 0, 50),
                    'sim_status' => $status,
                    'warehouse_id' => $this->applyValidation ? $this->warehouseId : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                // Procesar en bloques
                if (count($simData) >= 500) {
                    $this->insertAndClean($simData, $inserted);

                    $summary['progress'] = round(($processedCount / $totalLines) * 100);
                    $this->batch->update(['summary' => $summary]);
                }
            }

            // Insertar remanente
            if (! empty($simData)) {
                $this->insertAndClean($simData, $inserted);
            }

            $summary['progress'] = 100;
            $summary['inserted'] = $inserted;
            $summary['duplicates'] = $duplicates;
            $summary['completed_at'] = now()->toDateTimeString();

            $this->batch->update([
                'status' => 'completed',
                'summary' => $summary,
                'quantity' => $inserted,
                'raw_data' => null, // Liberar memoria
            ]);

        } catch (\Throwable $e) {
            Log::error("Error importando SIMs en lote {$this->batch->id}: ".$e->getMessage());
            $summary = $this->batch->summary ?? [];
            $summary['status'] = 'failed';
            $summary['error'] = $e->getMessage();
            $this->batch->update([
                'status' => 'failed',
                'summary' => $summary,
            ]);
        }
    }

    private function insertAndClean(array &$data, int &$insertedCount): void
    {
        // Filtrar duplicados contra DB (por si acaso)
        $iccids = array_column($data, 'iccid');
        $existing = DB::table('sim_cards')->whereIn('iccid', $iccids)->pluck('iccid')->flip()->toArray();

        $finalData = [];
        foreach ($data as $item) {
            if (! isset($existing[$item['iccid']])) {
                $finalData[] = $item;
                $insertedCount++;
            }
        }

        if (! empty($finalData)) {
            DB::table('sim_cards')->insert($finalData);
        }
        $data = [];
    }
}
