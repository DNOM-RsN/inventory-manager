<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimCardBatch\StoreSimCardBatchRequest;
use App\Http\Requests\SimCardBatch\ValidateSimCardBatchRequest;
use App\Models\Brand;
use App\Models\SimCard;
use App\Models\SimCardBatch;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\SimpleExcel\SimpleExcelReader;

class SimCardBatchController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', SimCardBatch::class);

        return view('pages.sim-cards.index', ['title' => 'Lotes de SIM Cards']);
    }

    public function create()
    {
        $this->authorize('create', SimCardBatch::class);
        $warehouses = Warehouse::select(['id', 'name'])->get();
        $brands = Brand::where('type', 'sim')->select(['id', 'name'])->orderBy('name')->get();

        return view('pages.sim-cards.create', [
            'title' => 'Nuevo Lote SIM',
            'warehouses' => $warehouses,
            'brands' => $brands,
        ]);
    }

    public function show(Request $request, SimCardBatch $batch)
    {
        $this->authorize('view', $batch);

        // 1. Obtener conteos básicos y cajas únicas en una sola consulta
        $batchCounts = $batch->simCards()
            ->selectRaw('count(*) as total, count(distinct box_no) as unique_boxes')
            ->first();

        $simCardsCount = $batchCounts->total ?? 0;
        $uniqueBoxesCount = $batchCounts->unique_boxes ?? 0;

        // 2. Obtener estadísticas por estado en una sola consulta agrupada
        $statusCounts = $batch->simCards()
            ->select('sim_status', DB::raw('count(*) as count'))
            ->groupBy('sim_status')
            ->pluck('count', 'sim_status')
            ->toArray();

        $stats = [
            'stock' => $statusCounts['stock'] ?? 0,
            'pending' => $statusCounts['pending_reception'] ?? 0,
            'active' => $statusCounts['active'] ?? 0,
            'damaged' => $statusCounts['damaged'] ?? 0,
        ];

        return view('pages.sim-cards.show', [
            'batch' => $batch,
            'uniqueBoxesCount' => $uniqueBoxesCount,
            'simCardsCount' => $simCardsCount,
            'stats' => $stats,
            'title' => 'Detalle de Lote SIM',
        ]);
    }

    public function store(StoreSimCardBatchRequest $request)
    {
        $this->authorize('create', SimCardBatch::class);

        $tempPath = null;
        try {
            set_time_limit(600);
            ini_set('memory_limit', '512M');
            DB::disableQueryLog();

            if ($request->has('data') && ! empty($request->input('data'))) {
                // Crear archivo temporal manualmente para asegurar su captura
                $tempPath = tempnam(sys_get_temp_dir(), 'sim_csv_');
                file_put_contents($tempPath, $request->input('data'));
                $path = $tempPath;
                $originalExtension = 'csv';
            } else {
                $file = $request->file('file');
                $path = $file->getRealPath();
                $originalExtension = $file->getClientOriginalExtension();
            }

            // --- 1. Leer Nombre del Lote (Fila 1) ---
            $batchName = 'Lote '.now()->format('d/m/Y H:i');

            // Crear lector para la Fila 1
            $reader1 = SimpleExcelReader::create($path, $originalExtension)
                ->noHeaderRow();

            // Permitir separador de tabulaciones si la data fue copiada y pegada
            if ($originalExtension === 'csv' || $originalExtension === 'txt') {
                $reader1->useDelimiter("\t");
            }

            $firstRows = $reader1->take(1)->getRows();

            if ($firstRows->isNotEmpty()) {
                $firstRow = $firstRows->first();
                if (isset($firstRow[0]) && ! empty($firstRow[0])) {
                    $cleanedName = trim($firstRow[0]);
                    // Validación básica para garantizar nombres legibles
                    if (strlen($cleanedName) > 2 && strlen($cleanedName) < 100) {
                        $batchName = $cleanedName;
                    }
                }
            }

            // --- 2. Leer Datos (Encabezados en la Fila 2, Datos inician en la Fila 3) ---
            $reader = SimpleExcelReader::create($path, $originalExtension)
                ->headerOnRow(1); // Row 2 is header

            if ($originalExtension === 'csv' || $originalExtension === 'txt') {
                $reader->useDelimiter("\t");
            }

            $rows = $reader->getRows();

            $simData = [];
            $seenIccids = [];
            $now = now();

            $rows->each(function (array $row) use (&$simData, &$seenIccids, $request) {
                // Determinar las claves a partir de los encabezados de la fila (Spatie los extrae)
                // "Box No.", "IccId". Buscaremos normalizarlos para evitar errores comunes de digitación.

                // Función auxiliar para buscar ignorando mayúsculas/minúsculas
                $findKey = function ($target) use ($row) {
                    foreach (array_keys($row) as $key) {
                        if (strcasecmp(trim($key), $target) === 0) {
                            return $key;
                        }
                        // Manejar "Box No." versus "Box No"
                        if (strcasecmp(str_replace('.', '', trim($key)), str_replace('.', '', $target)) === 0) {
                            return $key;
                        }
                    }

                    return null;
                };

                $boxKey = $findKey('Box No') ?? $findKey('BoxNo');
                $iccidKey = $findKey('IccId') ?? $findKey('ICCID');

                if (! $boxKey || ! $iccidKey) {
                    return;
                } // Omitir si faltan columnas indispensables

                $iccid = trim($row[$iccidKey] ?? '');
                $boxNo = trim($row[$boxKey] ?? '');

                if (empty($iccid)) {
                    return;
                }

                if (isset($seenIccids[$iccid])) {
                    return;
                }
                $seenIccids[$iccid] = true;

                $isAutoValidating = $request->boolean('apply_validation') && $request->user()->can('sim_cards.auto_validate');
                $status = $isAutoValidating ? 'stock' : 'pending_reception';
                $warehouseId = $isAutoValidating ? $request->warehouse_id : null;

                $simData[] = [
                    'box_no' => substr($boxNo, 0, 50),
                    'iccid' => substr($iccid, 0, 50),
                    'sim_status' => $status,
                    'warehouse_id' => $warehouseId,
                ];
            });

            if (empty($simData)) {
                return back()->withErrors(['error' => 'No se encontraron registros válidos (IccId, Box No).']);
            }

            // Filtramos duplicados en la Base de Datos
            $allIccids = array_column($simData, 'iccid');
            $existing_iccids = SimCard::whereIn('iccid', $allIccids)->pluck('iccid')->flip()->toArray();

            $finalInsert = [];
            $duplicates = 0;

            foreach ($simData as $data) {
                if (isset($existing_iccids[$data['iccid']])) {
                    $duplicates++;

                    continue;
                }
                $finalInsert[] = $data;
            }

            if (empty($finalInsert)) {
                return back()->with('error', "Todos los registros ya existen ($duplicates duplicados).");
            }

            DB::beginTransaction();

            $batch = SimCardBatch::create([
                'name' => substr($batchName, 0, 255),
                'brand' => $request->brand,
                'quantity' => count($finalInsert),
                'received_at' => $request->received_at,
                'status' => 'completed',
                'summary' => [
                    'progress' => 100,
                    'inserted' => count($finalInsert),
                    'duplicates' => $duplicates,
                    'completed_at' => now()->toDateTimeString(),
                ],
            ]);

            $insertData = [];
            foreach ($finalInsert as $row) {
                $insertData[] = array_merge($row, [
                    'batch_id' => $batch->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach (array_chunk($insertData, 500) as $chunk) {
                SimCard::insert($chunk);
            }

            DB::commit();

            return redirect()->route('sim-cards.index')->with('success', "Lote '$batchName' importado: ".count($finalInsert)." SIMs ($duplicates duplicados omitidos).");
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Error: '.$e->getMessage()]);
        } finally {
            if ($tempPath && file_exists($tempPath)) {
                unlink($tempPath);
            }
        }
    }

    public function destroy(SimCardBatch $batch)
    {
        $this->authorize('delete', $batch);
        // Verificar si alguna SIM en este lote está asignada a un GPS
        $associatedSimsCount = SimCard::where('batch_id', $batch->id)
            ->has('gpsDevice')
            ->count();

        if ($associatedSimsCount > 0) {
            return back()->withErrors(['error' => "No se puede eliminar el lote. Hay $associatedSimsCount SIM Cards asociadas a dispositivos GPS."]);
        }

        try {
            DB::transaction(function () use ($batch) {
                $batch->simCards()->delete();
                $batch->delete();
            });

            return redirect()->route('sim-cards.index')->with('success', 'Lote eliminado correctamente.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Error al eliminar el lote: '.$e->getMessage()]);
        }
    }

    public function validateView(SimCardBatch $batch)
    {
        $this->authorize('validate', $batch);
        $batch->loadCount(['simCards', 'simCards as received_count' => function ($query) {
            $query->where('sim_status', 'stock');
        }]);
        $warehouses = Warehouse::select('id', 'name')->get();

        return view('pages.sim-cards.validate', compact('batch', 'warehouses') + ['title' => 'Validar Lote SIM']);
    }

    public function validateAction(ValidateSimCardBatchRequest $request, SimCardBatch $batch)
    {
        $this->authorize('validate', $batch);
        // Implementación similar a validateBox para GPS pero enfocada en números ICCID

        // La entrada puede ser una lista de lectura QR (ICCIDs) o Códigos de Caja.
        // Las tarjetas SIM no siguen un modo tan estricto con las cajas,
        // pero si el usuario pega ICCIDs, debemos validarlos de igual forma.

        $lines = preg_split('/[\r\n]+/', trim($request->qr_content), -1, PREG_SPLIT_NO_EMPTY);
        $iccidsToValidate = [];
        $boxCode = null;

        // Detectar Modo automáticamente: ¿Es Código de Caja o Lista de ICCIDs?
        // Los Códigos de Caja suelen ser cortos ("001", "037-654"). Los ICCIDs son largos (19-22 dígitos)
        $firstLine = trim($lines[0] ?? '');

        if (count($lines) === 1 && strlen($firstLine) < 15) {
            // Interpretar como Código de Caja
            $boxCode = $firstLine;
        } else {
            // Interpretar como Lista de ICCIDs
            foreach ($lines as $line) {
                $line = trim($line);
                // Extraer el ICCID con expresión regular para cadenas largas
                if (preg_match('/(\d{18,22})/', $line, $matches)) {
                    $iccidsToValidate[] = $matches[1];
                }
            }
        }

        try {
            DB::beginTransaction();
            $updated = 0;

            if ($boxCode) {
                // Actualizar validación completa para la Caja
                $updated = $batch->simCards()
                    ->where('box_no', $boxCode) // Asegurar filtro específico con el nombre oficial 'box_no'
                    ->where('sim_status', 'pending_reception')
                    ->update([
                        'sim_status' => 'stock',
                        'warehouse_id' => $request->warehouse_id,
                    ]);
            } else {
                // Validar mediante lista individual de ICCIDs
                if (count($iccidsToValidate) > 0) {
                    $updated = $batch->simCards()
                        ->whereIn('iccid', $iccidsToValidate)
                        ->where('sim_status', 'pending_reception')
                        ->update([
                            'sim_status' => 'stock',
                            'warehouse_id' => $request->warehouse_id,
                        ]);
                }
            }

            DB::commit();

            $msg = $boxCode
                ? "Caja $boxCode validada ($updated SIMs)."
                : "Se validaron $updated SIM Cards exitosamente.";

            return back()->with('success', $msg);
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Error: '.$e->getMessage());
        }
    }
}
