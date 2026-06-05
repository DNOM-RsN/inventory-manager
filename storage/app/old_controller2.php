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
        if ($request->ajax()) {
            $batches = SimCardBatch::query();

            return \Yajra\DataTables\Facades\DataTables::of($batches)
                ->addColumn('created_at_fmt', function ($batch) {
                    return '<span class="text-xs font-black text-gray-400">'.format_date($batch->created_at).'</span>';
                })
                ->addColumn('name_html', function ($batch) {
                    return '<div class="flex items-center gap-3 font-black text-gray-900 dark:text-gray-100">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                                    <span class="material-symbols-outlined">sim_card</span>
                                </div>
                                <span>'.$batch->name.'</span>
                            </div>';
                })
                ->addColumn('brand_html', function ($batch) {
                    return '<span class="text-xs font-black uppercase text-gray-900 dark:text-gray-300">'.$batch->brand.'</span>';
                })
                ->addColumn('devices_html', function ($batch) {
                    $count = $batch->simCards()->count();

                    return '<span class="text-sm font-black text-brand-600" data-total="'.$count.'">'.$count.'</span>';
                })
                ->addColumn('received_html', function ($batch) {
                    $count = $batch->simCards()->where('sim_status', 'stock')->count();

                    return '<span class="text-sm font-black text-emerald-600" data-received="'.$count.'">'.$count.'</span>';
                })
                ->addColumn('progress_html', function ($batch) {
                    $total = $batch->simCards()->count();
                    $received = $batch->simCards()->where('sim_status', 'stock')->count();
                    $percentage = $total > 0 ? round(($received / $total) * 100) : 0;
                    $color = $percentage == 100 ? 'bg-emerald-500 shadow-[0_0_10px_rgba(16,185,129,0.3)]' : 'bg-brand-500 shadow-[0_0_10px_rgba(37,99,235,0.3)]';

                    return '<div class="flex flex-col gap-1.5 min-w-[100px]">
                                <div class="flex items-center justify-between text-[9px] font-black uppercase text-gray-400">
                                    <span>'.$percentage.'%</span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                    <div class="h-full rounded-full transition-all duration-700 '.$color.'" style="width: '.$percentage.'%"></div>
                                </div>
                            </div>';
                })
                ->addColumn('actions', function ($batch) {
                    $user = auth()->user();
                    $btn = '<div class="flex justify-end gap-2">';
                    $total = $batch->simCards()->count();
                    $received = $batch->simCards()->where('sim_status', 'stock')->count();

                    if ($received < $total && $user->can('sim_cards.validate')) {
                        $btn .= '<a href="'.route('sim-cards.validate', $batch->id).'" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter bg-linear-to-r from-brand-600 to-indigo-600 text-white shadow-lg hover:from-brand-500 hover:to-indigo-500 text-xs h-8"><span class="material-symbols-outlined !text-sm">qr_code_scanner</span> Validar</a>';
                    }

                    $btn .= '<a href="'.route('sim-cards.show', $batch->id).'" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-slate-200 bg-transparent text-slate-700 hover:border-slate-300 hover:bg-slate-50 text-xs h-8"><span class="material-symbols-outlined !text-sm">visibility</span> Ver</a>';

                    if ($user->can('sim_cards.delete')) {
                        $btn .= '<button type="button" onclick="confirmDelete(\''.$batch->id.'\', \''.htmlspecialchars($batch->name, ENT_QUOTES).'\')" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-red-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-red-200 bg-transparent text-red-600 hover:border-red-300 hover:bg-red-50 text-xs h-8"><span class="material-symbols-outlined !text-sm">delete</span> Eliminar</button>';
                    }

                    $btn .= '</div>';

                    return $btn;
                })
                ->rawColumns(['created_at_fmt', 'name_html', 'brand_html', 'devices_html', 'received_html', 'progress_html', 'actions'])
                ->make(true);
        }

        return view('pages.sim-cards.index', ['title' => 'Lotes de SIM Cards']);
    }

    public function create()
    {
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
        if ($request->ajax()) {
            $simCards = $batch->simCards()->with('warehouse')->select('sim_cards.*');

            return \Yajra\DataTables\Facades\DataTables::of($simCards)
                ->addColumn('index', function ($row) {
                    static $index = 0;
                    $index++;

                    return '';
                })
                ->addColumn('iccid_html', function ($sim) {
                    return '<div class="flex items-center gap-2 font-mono text-sm font-bold tracking-widest text-gray-800 dark:text-gray-200">
                                <span class="material-symbols-outlined text-gray-300 dark:text-gray-600 text-[16px]">sim_card</span>
                                '.$sim->iccid.'
                            </div>';
                })
                ->addColumn('warehouse_html', function ($sim) {
                    $name = $sim->warehouse ? $sim->warehouse->name : 'N/A';

                    return '<span class="text-xs font-black text-gray-700 dark:text-gray-300 uppercase">'.$name.'</span>';
                })
                ->addColumn('box_html', function ($sim) {
                    if ($sim->box_no) {
                        return '<div class="flex items-center gap-2 text-sm font-black text-blue-500">
                                    <span class="material-symbols-outlined text-sm">package_2</span>
                                    '.$sim->box_no.'
                                </div>';
                    }

                    return '<span class="text-[10px] font-bold text-gray-300 uppercase">N/A</span>';
                })
                ->addColumn('status_html', function ($sim) {
                    return \App\Helpers\StatusBadge::render($sim->sim_status);
                })
                ->rawColumns(['iccid_html', 'warehouse_html', 'box_html', 'status_html'])
                ->make(true);
        }

        $uniqueBoxesCount = $batch->simCards()->whereNotNull('box_no')->distinct()->count('box_no');
        $simCardsCount = $batch->simCards()->count();

        return view('pages.sim-cards.show', [
            'batch' => $batch,
            'uniqueBoxesCount' => $uniqueBoxesCount,
            'simCardsCount' => $simCardsCount,
            'title' => 'Detalle de Lote SIM',
        ]);
    }

    public function store(StoreSimCardBatchRequest $request)
    {

        $tempPath = null;
        $tempFileHandle = null;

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
            $reader1 = \Spatie\SimpleExcel\SimpleExcelReader::create($path, $originalExtension)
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

                $isAutoValidating = $request->boolean('apply_validation') && $request->user()->hasPermission('sim_cards.auto_validate');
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
                return back()->withErrors(['file' => 'No se encontraron registros válidos (IccId, Box No).']);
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
        $batch->loadCount(['simCards', 'simCards as received_count' => function ($query) {
            $query->where('sim_status', 'stock');
        }]);
        $warehouses = Warehouse::select('id', 'name')->get();

        return view('pages.sim-cards.validate', compact('batch', 'warehouses') + ['title' => 'Validar Lote SIM']);
    }

    public function validateAction(ValidateSimCardBatchRequest $request, SimCardBatch $batch)
    {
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
