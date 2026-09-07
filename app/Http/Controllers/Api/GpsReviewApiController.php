<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DistributionReturn;
use App\Models\GpsDevice;
use App\Models\GpsReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GpsReviewApiController extends Controller
{
    public function pending(Request $request): JsonResponse
    {
        $query = GpsDevice::with(['gpsBatch', 'warehouse'])
            ->where('status', 'pending_check');

        // Búsqueda
        $search = $request->input('search.value');
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('imei', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhereHas('gpsBatch', function ($qb) use ($search) {
                        $qb->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $totalRecords = GpsDevice::where('status', 'pending_check')->count();
        $recordsFiltered = $query->count();

        // Ordenamiento
        $sortableColumns = [
            0 => 'gps_batch_id',
            1 => 'imei',
            2 => 'model',
            3 => 'updated_at',
        ];

        $orderColumnIndex = (int) $request->input('order.0.column', 3);
        $orderDir = $request->input('order.0.dir', 'desc');

        if (isset($sortableColumns[$orderColumnIndex])) {
            $query->orderBy($sortableColumns[$orderColumnIndex], $orderDir);
        }

        // Paginación
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);
        $devices = $query->skip($start)->take($length)->get();

        $data = $devices->map(function ($device) {
            $batchHtml = '<div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                                <span class="material-symbols-outlined">inventory_2</span>
                            </div>
                            <div>
                                <span class="block font-bold text-gray-900 dark:text-white">
                                    '.e($device->gpsBatch ? $device->gpsBatch->name : 'N/A').'
                                </span>
                                '.($device->box_code ? '<span class="block text-[10px] text-brand-600 dark:text-brand-400 font-black uppercase tracking-tight">Caja: '.e($device->box_code).'</span>' : '').'
                            </div>
                        </div>';

            return [
                'batch_html' => $batchHtml,
                'imei' => $device->imei,
                'model_html' => e($device->model).' ('.e($device->brand).')',
                'date_html' => '<span class="text-xs font-black text-gray-400 uppercase">'.format_date($device->updated_at).'</span>',
                'actions_html' => '<button type="button" 
                                    class="btn-review inline-flex items-center gap-2 rounded-xl bg-gray-100 hover:bg-brand-50 hover:text-brand-600 dark:bg-gray-700 dark:hover:bg-brand-500/10 dark:text-gray-300 px-4 py-2 text-xs font-black uppercase tracking-widest transition-all shadow-sm"
                                    data-id="'.$device->id.'" data-imei="'.$device->imei.'" 
                                    data-batch="'.e($device->gpsBatch ? $device->gpsBatch->name : 'N/A').'">
                                    <span class="material-symbols-outlined text-[18px]">verified</span>
                                    Revisar
                                </button>',
            ];
        });

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function damaged(Request $request): JsonResponse
    {
        $query = GpsDevice::with(['gpsBatch', 'warehouse', 'reviewer'])
            ->where('status', 'damaged');

        // Búsqueda
        $search = $request->input('search.value');
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('imei', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('status_reason', 'like', "%{$search}%");
            });
        }

        $totalRecords = GpsDevice::where('status', 'damaged')->count();
        $recordsFiltered = $query->count();

        // Ordenamiento
        $sortableColumns = [
            0 => 'imei',
            1 => 'status_reason',
            2 => 'model',
            3 => 'gps_batch_id',
            4 => 'reviewed_by',
            5 => 'updated_at',
        ];

        $orderColumnIndex = (int) $request->input('order.0.column', 5);
        $orderDir = $request->input('order.0.dir', 'desc');

        if (isset($sortableColumns[$orderColumnIndex])) {
            $query->orderBy($sortableColumns[$orderColumnIndex], $orderDir);
        }

        // Paginación
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);
        $devices = $query->skip($start)->take($length)->get();

        $data = $devices->map(function ($device) {
            $imeiHtml = '<div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400">
                                <span class="material-symbols-outlined">broken_image</span>
                            </div>
                            <span class="font-mono font-bold text-gray-900 dark:text-gray-100">'.e($device->imei).'</span>
                        </div>';

            $reasonHtml = '<span class="inline-flex items-center rounded-lg bg-red-50 dark:bg-red-500/10 px-2.5 py-1 text-[10px] font-black uppercase tracking-tight text-red-700 dark:text-red-400 border border-red-100 dark:border-red-900/30">
                            '.e($device->status_reason ?? 'No especificado').'
                           </span>';

            $reviewerHtml = '<div class="flex items-center gap-2">
                                <div class="h-6 w-6 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center text-[10px] font-bold text-gray-600 dark:text-gray-300">
                                    '.e($device->reviewer ? substr($device->reviewer->name, 0, 1) : 'S').'
                                </div>
                                <span class="text-xs font-medium text-gray-900 dark:text-gray-300">
                                    '.e($device->reviewer ? $device->reviewer->name : 'Sistema').'
                                </span>
                            </div>';

            return [
                'imei_html' => $imeiHtml,
                'reason_html' => $reasonHtml,
                'model' => e($device->model),
                'batch' => '<span class="text-xs font-black text-gray-900 dark:text-gray-300">'.e($device->gpsBatch ? $device->gpsBatch->name : 'N/A').'</span>',
                'reviewer_html' => $reviewerHtml,
                'date_html' => '<span class="text-xs font-black text-gray-400 uppercase">'.format_date($device->updated_at).'</span>',
            ];
        });

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function unknown(Request $request): JsonResponse
    {
        $query = DistributionReturn::where('type', 'gps')
            ->where('item_id', 1)
            ->whereNotNull('confirmed_at')
            ->whereNull('resolved_at')
            ->with('drop');

        // Búsqueda
        $search = $request->input('search.value');
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%");
            });
        }

        $totalRecords = DistributionReturn::where('type', 'gps')->where('item_id', 1)->whereNotNull('confirmed_at')->whereNull('resolved_at')->count();
        $recordsFiltered = $query->count();

        // Ordenamiento
        $sortableColumns = [
            0 => 'notes',
            1 => 'distribution_drop_id',
            3 => 'confirmed_at',
        ];

        $orderColumnIndex = (int) $request->input('order.0.column', 3);
        $orderDir = $request->input('order.0.dir', 'desc');

        if (isset($sortableColumns[$orderColumnIndex])) {
            $query->orderBy($sortableColumns[$orderColumnIndex], $orderDir);
        }

        // Paginación
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);
        $returns = $query->skip($start)->take($length)->get();

        $data = $returns->map(function ($ret) {
            $detailHtml = '<div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                                <span class="material-symbols-outlined">help</span>
                            </div>
                            <span class="font-mono font-bold text-gray-900 dark:text-gray-100 italic">'.e($ret->notes ?? 'N/A').'</span>
                        </div>';

            $originHtml = '<div class="flex flex-col">
                                <span class="font-bold">'.e($ret->drop->location_name ?? 'N/A').'</span>
                                <span class="text-[10px] text-gray-400 uppercase tracking-tight">Vía Distribución</span>
                            </div>';

            $actionsHtml = '<div class="flex items-center justify-end gap-2">';
            if ($ret->drop && $ret->drop->distribution_id) {
                $actionsHtml .= '<a href="'.route('inventory.distributions.show', $ret->drop->distribution_id).'" 
                                    target="_blank"
                                    class="inline-flex items-center gap-2 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 dark:text-gray-300 px-3 py-2 text-[10px] font-black uppercase tracking-widest transition-all shadow-sm">
                                    <span class="material-symbols-outlined text-[16px]">visibility</span>
                                    Guía
                                </a>';
            }
            $actionsHtml .= '<a href="'.route('gps-devices.review.register-unknown-view', $ret->id).'" 
                                class="inline-flex items-center gap-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-600 dark:bg-amber-500/10 dark:hover:bg-amber-500/20 dark:text-amber-400 px-3 py-2 text-[10px] font-black uppercase tracking-widest transition-all shadow-sm">
                                <span class="material-symbols-outlined text-[16px]">add_task</span>
                                Registrar Manual
                            </a>
                        </div>';

            return [
                'detail_html' => $detailHtml,
                'origin_html' => $originHtml,
                'reason_html' => '<span class="inline-flex items-center rounded-lg bg-amber-50 dark:bg-amber-500/10 px-2.5 py-1 text-[10px] font-black uppercase tracking-tight text-amber-700 dark:text-amber-400 border border-amber-100 dark:border-amber-900/30">REVISIÓN (S.I.)</span>',
                'date_html' => '<span class="text-xs font-black text-gray-400 uppercase">'.($ret->confirmed_at ? format_date($ret->confirmed_at) : '--').'</span>',
                'actions_html' => $actionsHtml,
            ];
        });

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $query = GpsReview::with(['gpsDevice', 'user']);

        // Búsqueda
        $search = $request->input('search.value');
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('status', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhere('observations', 'like', "%{$search}%")
                    ->orWhereHas('gpsDevice', function ($qb) use ($search) {
                        $qb->where('imei', 'like', "%{$search}%");
                    })
                    ->orWhereHas('user', function ($qb) use ($search) {
                        $qb->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $totalRecords = GpsReview::count();
        $recordsFiltered = $query->count();

        // Ordenamiento
        $sortableColumns = [
            0 => 'created_at',
            1 => 'gps_device_id',
            2 => 'user_id',
            3 => 'status',
        ];

        $orderColumnIndex = (int) $request->input('order.0.column', 0);
        $orderDir = $request->input('order.0.dir', 'desc');

        if (isset($sortableColumns[$orderColumnIndex])) {
            $query->orderBy($sortableColumns[$orderColumnIndex], $orderDir);
        }

        // Paginación
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);
        $reviews = $query->skip($start)->take($length)->get();

        $data = $reviews->map(function ($review) {
            $statusHtml = $review->status === 'checked'
                ? '<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] font-black uppercase tracking-tighter bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-400">OPERATIVO</span>'
                : '<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] font-black uppercase tracking-tighter bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20 dark:bg-red-500/10 dark:text-red-400">DAÑADO</span>';

            return [
                'date_html' => '<span class="text-xs font-black text-gray-400 uppercase">'.format_date($review->created_at).'</span>',
                'imei' => $review->gpsDevice ? $review->gpsDevice->imei : 'N/A',
                'reviewer' => $review->user ? $review->user->name : 'Sistema',
                'status_html' => $statusHtml,
                'observations' => e($review->reason).' - '.e($review->observations),
            ];
        });

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }
}
