<?php

namespace App\Http\Controllers;

use App\Models\SimCard;
use App\Models\SimCardBatch;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\SimpleExcel\SimpleExcelReader;

class SimCardBatchController extends Controller
{
    public function index()
    {
        $batches = SimCardBatch::withCount(['simCards', 'simCards as received_count' => function ($query) {
            $query->where('sim_status', 'stock');
        }])->latest()->get();

        $warehouses = Warehouse::all();

        return view('pages.sim-cards.index', compact('batches', 'warehouses') + ['title' => 'Lotes de SIM Cards']);
    }

    public function create()
    {
        return view('pages.sim-cards.create', ['title' => 'Nuevo Lote SIM']);
    }

    public function show(SimCardBatch $batch)
    {
        $batch->load(['simCards.warehouse']);

        $uniqueBoxesCount = $batch->simCards->whereNotNull('box_no')->unique('box_no')->count();

        return view('pages.sim-cards.show', [
            'batch' => $batch,
            'uniqueBoxesCount' => $uniqueBoxesCount,
            'title' => 'Detalle de Lote SIM'
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required_without:data|file|mimes:xls,xlsx,csv',
            'data' => 'required_without:file|string',
            'received_at' => 'required|date',
        ]);

        $tempPath = null;
        $tempFileHandle = null;

        try {
            set_time_limit(600);
            ini_set('memory_limit', '512M');
            DB::disableQueryLog();

            if ($request->has('data') && !empty($request->input('data'))) {
                // Create temp file manually to ensure it persists during read
                $tempPath = tempnam(sys_get_temp_dir(), 'sim_csv_');
                file_put_contents($tempPath, $request->input('data'));
                $path = $tempPath;
                $originalExtension = 'csv';
            } else {
                $file = $request->file('file');
                $path = $file->getRealPath();
                $originalExtension = $file->getClientOriginalExtension();
            }

            // --- 1. Read Batch Name (Row 1) ---
            $batchName = 'Lote ' . now()->format('d/m/Y H:i');

            // Create reader for Row 1
            $reader1 = \Spatie\SimpleExcel\SimpleExcelReader::create($path, $originalExtension)
                ->noHeaderRow();

            // Allow tab delimiter for copy-paste data
            if ($originalExtension === 'csv' || $originalExtension === 'txt') {
                $reader1->useDelimiter("\t");
            }

            $firstRows = $reader1->take(1)->getRows();

            if ($firstRows->isNotEmpty()) {
                $firstRow = $firstRows->first();
                if (isset($firstRow[0]) && !empty($firstRow[0])) {
                    $cleanedName = trim($firstRow[0]);
                    // Basic sanity check for name length
                    if (strlen($cleanedName) > 2 && strlen($cleanedName) < 100) {
                        $batchName = $cleanedName;
                    }
                }
            }

            // --- 2. Read Data (Header on Row 2, Data starts Row 3) ---
            $reader = \Spatie\SimpleExcel\SimpleExcelReader::create($path, $originalExtension)
                ->headerOnRow(1); // Row 2 is header

            if ($originalExtension === 'csv' || $originalExtension === 'txt') {
                $reader->useDelimiter("\t");
            }

            $rows = $reader->getRows();

            $simData = [];
            $seenIccids = [];
            $now = now();

            $rows->each(function (array $row) use (&$simData, &$seenIccids) {
                // Determine keys from the row (Spatie uses keys from header row)
                // User said: "Box No.", "IccId".
                // We'll normalize key search.

                // Helper to find key case-insensitively
                $findKey = function ($target) use ($row) {
                    foreach (array_keys($row) as $key) {
                        if (strcasecmp(trim($key), $target) === 0) return $key;
                        // Handle "Box No." vs "Box No"
                        if (strcasecmp(str_replace('.', '', trim($key)), str_replace('.', '', $target)) === 0) return $key;
                    }
                    return null;
                };

                $boxKey = $findKey('Box No') ?? $findKey('BoxNo');
                $iccidKey = $findKey('IccId') ?? $findKey('ICCID');

                if (!$boxKey || !$iccidKey) return; // Skip if mandatory cols missing

                $iccid = trim($row[$iccidKey] ?? '');
                $boxNo = trim($row[$boxKey] ?? '');

                if (empty($iccid)) return;

                if (isset($seenIccids[$iccid])) return;
                $seenIccids[$iccid] = true;

                $simData[] = [
                    'box_no'        => substr($boxNo, 0, 50),
                    'iccid'         => substr($iccid, 0, 50),
                    'sim_status'    => 'pending_reception',
                ];
            });

            if (empty($simData)) {
                return back()->withErrors(['file' => 'No se encontraron registros válidos (IccId, Box No).']);
            }

            // Filter Duplicates in DB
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
                'quantity' => count($finalInsert),
                'received_at' => $request->received_at,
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

            return redirect()->route('sim-cards.index')->with('success', "Lote '$batchName' importado: " . count($finalInsert) . " SIMs ($duplicates duplicados omitidos).");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Error: ' . $e->getMessage()]);
        } finally {
            if ($tempPath && file_exists($tempPath)) {
                unlink($tempPath);
            }
        }
    }

    public function destroy(SimCardBatch $batch)
    {
        // Check if any SIM Card in this batch is associated with a GPS Device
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
            return back()->withErrors(['error' => 'Error al eliminar el lote: ' . $e->getMessage()]);
        }
    }

    public function validateView(SimCardBatch $batch)
    {
        $batch->loadCount(['simCards', 'simCards as received_count' => function ($query) {
            $query->where('sim_status', 'stock');
        }]);
        $warehouses = Warehouse::all();
        return view('pages.sim-cards.validate', compact('batch', 'warehouses') + ['title' => 'Validar Lote SIM']);
    }

    public function validateAction(Request $request, SimCardBatch $batch)
    {
        // Similar to validateBox in GPS but for ICCIDs
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'qr_content' => 'required|string', // We call it qr_content to match GPS form name, or 'iccids'
        ]);

        // Input can be a list of QRs (ICCIDs) or Box Codes?
        // SIM Cards don't strictly follow "Box Mode" validation in the same way GPS does (where one QR = one Box).
        // But if user pastes CSV of ICCIDs, we validate them.

        $lines = preg_split('/[\r\n]+/', trim($request->qr_content), -1, PREG_SPLIT_NO_EMPTY);
        $iccidsToValidate = [];
        $boxCode = null;

        // Auto-detect mode: Box or List of ICCIDs?
        // Box Codes are usually short (e.g. "001", "037-654"). ICCIDs are long (19-22 digits).
        $firstLine = trim($lines[0] ?? '');

        if (count($lines) === 1 && strlen($firstLine) < 15) {
            // Treat as Box Code
            $boxCode = $firstLine;
        } else {
            // Treat as list of ICCIDs
            foreach ($lines as $line) {
                $line = trim($line);
                // Extract ICCID: simple regex for long numeric strings
                if (preg_match('/(\d{18,22})/', $line, $matches)) {
                    $iccidsToValidate[] = $matches[1];
                }
            }
        }

        try {
            DB::beginTransaction();
            $updated = 0;

            if ($boxCode) {
                // Update by Box
                $updated = $batch->simCards()
                    ->where('box_no', $boxCode) // Ensure column name matches 'box_no'
                    ->where('sim_status', 'pending_reception')
                    ->update([
                        'sim_status' => 'stock',
                        'warehouse_id' => $request->warehouse_id,
                    ]);
            } else {
                // Update by ICCIDs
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
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }
}
