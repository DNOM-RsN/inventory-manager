<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimCardBatch\StoreSimCardBatchRequest;
use App\Http\Requests\SimCardBatch\ValidateSimCardBatchRequest;
use App\Models\SimCard;
use App\Models\SimCardBatch;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        $brands = \App\Models\Brand::where('type', 'sim')->select(['id', 'name'])->orderBy('name')->get();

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
            if ($request->has('data') && ! empty($request->input('data'))) {
                $rawData = $request->input('data');
            } else {
                $file = $request->file('file');
                $rawData = file_get_contents($file->getRealPath());
            }

            // --- 1. Detectar Nombre del Lote (Fila 1) ---
            $batchName = 'Lote '.now()->format('d/m/Y H:i');
            $lines = explode("\n", trim($rawData));

            if (! empty($lines)) {
                $firstLine = trim($lines[0]);
                // Si la primera línea no tiene ICC o BOX, probablemente es el nombre del lote
                $lowerFirst = strtolower($firstLine);
                if (! str_contains($lowerFirst, 'icc') && ! str_contains($lowerFirst, 'box') && ! str_contains($lowerFirst, ',')) {
                    if (strlen($firstLine) > 2 && strlen($firstLine) < 100) {
                        $batchName = $firstLine;
                    }
                }
            }

            // Crear el lote primero en estado 'processing'
            $batch = SimCardBatch::create([
                'name' => substr($batchName, 0, 255),
                'brand' => $request->brand,
                'quantity' => 0, // Se actualizará en el Job
                'received_at' => $request->received_at,
                'status' => 'processing',
                'summary' => ['progress' => 0],
                'raw_data' => $rawData,
            ]);

            $isAutoValidating = $request->boolean('apply_validation') && $request->user()->hasPermission('sim_cards.auto_validate');

            // Despachar Job
            \App\Jobs\ImportSimCardsJob::dispatch(
                $batch,
                $isAutoValidating,
                $request->warehouse_id,
                $request->user()->id
            );

            return redirect()->route('sim-cards.index')->with('success', "Se ha iniciado la importación del lote '$batchName' en segundo plano. El progreso se actualizará en breve.");

        } catch (\Throwable $e) {
            return back()->withErrors(['error' => 'Error al iniciar importación: '.$e->getMessage()]);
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
