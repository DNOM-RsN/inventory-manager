<?php

namespace App\Http\Controllers\Api;

use App\Helpers\StatusBadge;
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

        $batches->loadCount([
            'simCards',
            'simCards as received_count' => function ($query) {
                $query->where('sim_status', 'stock');
            },
        ]);

        // ── Transformación ───────────────────────────────────────────
        $user = auth()->user();

        $data = $batches->map(function ($batch) {
            return [
                'id' => $batch->id,
                'created_at_fmt' => '<span class="text-xs font-black text-gray-400">'.format_date($batch->created_at).'</span>',
                'name_html' => view('pages.sim-cards.columns._name', compact('batch'))->render(),
                'brand_html' => '<span class="text-xs font-black uppercase text-gray-900 dark:text-gray-300">'.e($batch->brand).'</span>',
                'devices_html' => '<span class="text-sm font-black text-brand-600" data-total="'.$batch->sim_cards_count.'">'.$batch->sim_cards_count.'</span>',
                'received_html' => '<span class="text-sm font-black text-emerald-600" data-received="'.$batch->received_count.'">'.$batch->received_count.'</span>',
                'progress_html' => view('pages.sim-cards.columns._progress', compact('batch'))->render(),
                'actions' => view('pages.sim-cards.columns._actions', compact('batch'))->render(),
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

            return [
                'id' => $sim->id,
                'iccid_html' => view('pages.sim-cards.columns._iccid', compact('sim'))->render(),
                'warehouse_html' => $warehouseHtml,
                'box_html' => $boxHtml,
                'status_html' => StatusBadge::render($sim->sim_status),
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
