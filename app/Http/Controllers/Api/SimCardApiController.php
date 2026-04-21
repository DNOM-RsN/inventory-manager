<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SimCardBatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SimCardApiController extends Controller
{
    /**
     * DataTables para el listado de Lotes (Batches)
     */
    public function batches(Request $request): JsonResponse
    {
        $query = SimCardBatch::query();

        // ── Búsqueda global ──────────────────────────────────────────
        $search = $request->input('search.value');
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%");
            });
        }

        $totalRecords = SimCardBatch::count();
        $recordsFiltered = $query->count();

        // ── Ordenamiento ─────────────────────────────────────────────
        $sortableColumns = [
            1 => 'created_at',
            2 => 'name',
            3 => 'brand',
        ];

        $orderColumnIndex = (int) $request->input('order.0.column', 1);
        $orderDir = strtolower($request->input('order.0.dir', 'desc'));

        if (! in_array($orderDir, ['asc', 'desc'])) {
            $orderDir = 'desc';
        }

        if (isset($sortableColumns[$orderColumnIndex])) {
            $query->orderBy($sortableColumns[$orderColumnIndex], $orderDir);
        } else {
            $query->latest();
        }

        // ── Paginación ───────────────────────────────────────────────
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 15);

        if ($length > 0) {
            $batches = $query->skip($start)->take($length)->get();
        } else {
            $batches = $query->get();
        }

        // ── Transformación ───────────────────────────────────────────
        $user = auth()->user();

        $data = $batches->map(function ($batch) use ($user) {
            $total = $batch->simCards()->count();
            $received = $batch->simCards()->where('sim_status', 'stock')->count();

            $createdAtFmt = '<span class="text-xs font-black text-gray-400">'.format_date($batch->created_at).'</span>';

            $nameHtml = '<div class="flex items-center gap-3 font-black text-gray-900 dark:text-gray-100">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                                <span class="material-symbols-outlined">sim_card</span>
                            </div>
                            <span>'.e($batch->name).'</span>
                        </div>';

            $brandHtml = '<span class="text-xs font-black uppercase text-gray-900 dark:text-gray-300">'.e($batch->brand).'</span>';

            $devicesHtml = '<span class="text-sm font-black text-brand-600" data-total="'.$total.'">'.$total.'</span>';

            $receivedHtml = '<span class="text-sm font-black text-emerald-600" data-received="'.$received.'">'.$received.'</span>';

            $percentage = $total > 0 ? round(($received / $total) * 100) : 0;
            $color = $percentage == 100 ? 'bg-emerald-500 shadow-[0_0_10px_rgba(16,185,129,0.3)]' : 'bg-brand-500 shadow-[0_0_10px_rgba(37,99,235,0.3)]';

            $progressHtml = '<div class="flex flex-col gap-1.5 min-w-[100px]">
                                <div class="flex items-center justify-between text-[9px] font-black uppercase text-gray-400">
                                    <span>'.$percentage.'%</span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                    <div class="h-full rounded-full transition-all duration-700 '.$color.'" style="width: '.$percentage.'%"></div>
                                </div>
                            </div>';

            $actionsHtml = '';
            if ($user->can('sim_cards.validate') || $user->can('sim_cards.view') || $user->can('sim_cards.delete')) {
                $actionsHtml .= '<div class="flex justify-end gap-2">';

                if ($received < $total && $user->can('sim_cards.validate')) {
                    $actionsHtml .= '<a href="'.route('sim-cards.validate', $batch->id).'" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter bg-linear-to-r from-brand-600 to-indigo-600 text-white shadow-lg hover:from-brand-500 hover:to-indigo-500 text-xs h-8"><span class="material-symbols-outlined !text-sm">qr_code_scanner</span> Validar</a>';
                }

                if ($user->can('sim_cards.view')) {
                    $actionsHtml .= '<a href="'.route('sim-cards.show', $batch->id).'" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-slate-200 bg-transparent text-slate-700 hover:border-slate-300 hover:bg-slate-50 text-xs h-8"><span class="material-symbols-outlined !text-sm">visibility</span> Ver</a>';
                }

                if ($user->can('sim_cards.delete')) {
                    $actionsHtml .= '<button type="button" onclick="confirmDelete(\''.$batch->id.'\', \''.htmlspecialchars($batch->name, ENT_QUOTES).'\')" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-red-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-red-200 bg-transparent text-red-600 hover:border-red-300 hover:bg-red-50 text-xs h-8"><span class="material-symbols-outlined !text-sm">delete</span> Eliminar</button>';
                }

                $actionsHtml .= '</div>';
            }

            return [
                'id' => $batch->id,
                'created_at_fmt' => $createdAtFmt,
                'name_html' => $nameHtml,
                'brand_html' => $brandHtml,
                'devices_html' => $devicesHtml,
                'received_html' => $receivedHtml,
                'progress_html' => $progressHtml,
                'actions' => $actionsHtml,
            ];
        });

        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    /**
     * DataTables para las SIMs dentro de un lote (batch) específico
     */
    public function batchSims(Request $request, SimCardBatch $batch): JsonResponse
    {
        $query = $batch->simCards()->with('warehouse');

        // ── Búsqueda global ──────────────────────────────────────────
        $search = $request->input('search.value');
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('iccid', 'like', "%{$search}%")
                    ->orWhere('box_no', 'like', "%{$search}%")
                    ->orWhereHas('warehouse', function ($w) use ($search) {
                        $w->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $totalRecords = $batch->simCards()->count();
        $recordsFiltered = $query->count();

        // ── Ordenamiento ─────────────────────────────────────────────
        $sortableColumns = [
            1 => 'iccid',
            2 => 'warehouse_id', // sortable by warehouse name requires join in full scale, we fallback to id or similar, but for simplicity here's standard handling
            3 => 'box_no',
            4 => 'sim_status',
        ];

        $orderColumnIndex = (int) $request->input('order.0.column', 1);
        $orderDir = strtolower($request->input('order.0.dir', 'asc'));

        if (! in_array($orderDir, ['asc', 'desc'])) {
            $orderDir = 'asc';
        }

        if (isset($sortableColumns[$orderColumnIndex])) {
            $query->orderBy($sortableColumns[$orderColumnIndex], $orderDir);
        } else {
            $query->latest();
        }

        // ── Paginación ───────────────────────────────────────────────
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 15);

        if ($length > 0) {
            $sims = $query->skip($start)->take($length)->get();
        } else {
            $sims = $query->get();
        }

        // ── Transformación ───────────────────────────────────────────
        $data = $sims->map(function ($sim) {
            $iccidHtml = '<div class="flex items-center gap-2 font-mono text-sm font-bold tracking-widest text-gray-800 dark:text-gray-200">
                                <span class="material-symbols-outlined text-gray-300 dark:text-gray-600 text-[16px]">sim_card</span>
                                '.e($sim->iccid).'
                            </div>';

            $warehouseName = $sim->warehouse ? e($sim->warehouse->name) : 'N/A';
            $warehouseHtml = '<span class="text-xs font-black text-gray-700 dark:text-gray-300 uppercase">'.$warehouseName.'</span>';

            if ($sim->box_no) {
                $boxHtml = '<div class="flex items-center gap-2 text-sm font-black text-blue-500">
                                <span class="material-symbols-outlined text-sm">package_2</span>
                                '.e($sim->box_no).'
                            </div>';
            } else {
                $boxHtml = '<span class="text-[10px] font-bold text-gray-300 uppercase">N/A</span>';
            }

            $statusHtml = \App\Helpers\StatusBadge::render($sim->sim_status);

            return [
                'id' => $sim->id,
                'iccid_html' => $iccidHtml,
                'warehouse_html' => $warehouseHtml,
                'box_html' => $boxHtml,
                'status_html' => $statusHtml,
            ];
        });

        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }
}
