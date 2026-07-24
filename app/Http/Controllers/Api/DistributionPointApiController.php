<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DistributionPoint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DistributionPointApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = DistributionPoint::authorized()->withCount('activeGpsDevices');

        // ── Búsqueda global ──────────────────────────────────────────
        $search = $request->input('search.value');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('contact_name', 'like', "%{$search}%")
                    ->orWhere('contact_phone', 'like', "%{$search}%");
            });
        }

        // ── Conteos ──────────────────────────────────────────────────
        $totalRecords = DistributionPoint::authorized()->count();
        $recordsFiltered = $query->count();

        // ── Ordenamiento ─────────────────────────────────────────────
        $sortableColumns = [
            1 => 'name',
            2 => 'type',
            // Indices shifted because index 0 is "#" injected by JS
            5 => 'address', // Adjust based on permissions dynamically below
            6 => 'contact_name',
        ];

        // Permissions affect column indexes
        $canViewMaterials = Auth::user()->can('distribution_points.view_materials');
        if ($canViewMaterials) {
            $sortableColumns = [
                1 => 'name',
                2 => 'type',
                5 => 'address',
                6 => 'contact_name',
            ];
        } else {
            $sortableColumns = [
                1 => 'name',
                2 => 'type',
                4 => 'address',
                5 => 'contact_name',
            ];
        }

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
            $points = $query->skip($start)->take($length)->get();
        } else {
            $points = $query->get();
        }

        if ($canViewMaterials) {
            $points->loadMissing(['drops.dropItems.distributionItem.itemable', 'drops.returns']);
        }

        // ── Transformación ───────────────────────────────────────────
        $user = Auth::user();

        $data = $points->map(function (DistributionPoint $point) use ($user, $canViewMaterials) {

            // Name
            $nameHtml = '<span class="text-sm font-black text-gray-900 dark:text-white">'.e($point->name).'</span>';

            // Type
            $typeHtml = '<span class="inline-flex rounded-full bg-brand-50 px-2.5 py-1 text-xs font-bold text-brand-700 dark:bg-brand-900/30 dark:text-brand-400">'.e($point->type).'</span>';

            $gpsCount = $point->active_gps_devices_count ?? 0;

            // GPS Stock
            if ($gpsCount > 0) {
                $gpsHtml = '<span class="inline-flex items-center gap-1 rounded-md bg-green-50 px-2 py-1 text-xs font-bold text-green-700 ring-1 ring-inset ring-green-600/20 dark:bg-green-500/10 dark:text-green-400 dark:ring-green-500/20">
                                <span class="material-symbols-outlined text-[14px]">router</span>
                                '.$gpsCount.' Activos
                            </span>';
            } else {
                $gpsHtml = '<span class="text-[10px] font-bold text-gray-400 uppercase">Sin Equipos</span>';
            }

            $result = [
                'id' => $point->id,
                'name_html' => $nameHtml,
                'type_html' => $typeHtml,
                'gps_html' => $gpsHtml,
            ];

            // Materials Stock
            if ($canViewMaterials) {
                $inventory = $point->getInventory();
                $activeMaterials = $inventory['materials'];
                if ($activeMaterials->count() > 0) {
                    $matHtml = '<div class="flex flex-wrap gap-1">';
                    foreach ($activeMaterials as $matName => $qty) {
                        $matHtml .= '<span class="inline-flex items-center gap-1 rounded-md bg-blue-50 px-2 py-1 text-[10px] font-bold text-blue-700 ring-1 ring-inset ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-500/20">
                                        '.$qty.'x '.e($matName).'
                                     </span>';
                    }
                    $matHtml .= '</div>';
                } else {
                    $matHtml = '<span class="text-[10px] font-bold text-gray-400 uppercase">Sin Material</span>';
                }
                $result['materials_html'] = $matHtml;
            }

            // Address
            $result['address_html'] = '<span class="text-xs font-medium text-gray-500 dark:text-gray-400">'.e(Str::limit($point->address, 50)).'</span>';

            // Contact
            $result['contact_html'] = '<div class="flex flex-col">
                                          <span class="text-xs font-bold text-gray-800 dark:text-gray-200">'.e($point->contact_name).'</span>
                                          <span class="text-[10px] text-gray-500">'.e($point->contact_phone).'</span>
                                       </div>';

            // Actions
            $actionsHtml = '';
            if ($user->can('distribution_points.view') || $user->can('distribution_points.edit') || $user->can('distribution_points.delete')) {
                $actionsHtml .= '<div class="flex justify-end gap-2 text-nowrap">';

                if ($user->can('distribution_points.view')) {
                    $actionsHtml .= '<a href="'.route('distribution-points.show', $point).'"
                                        class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-blue-600 shadow-sm transition-all hover:bg-blue-50 hover:border-blue-300 dark:bg-gray-800 dark:border-blue-900/30 dark:text-blue-400 dark:hover:bg-blue-900/20">
                                        <span class="material-symbols-outlined text-sm!">visibility</span>
                                        Visualizar
                                    </a>';

                    $actionsHtml .= '<a href="'.route('gps-devices.index', ['point_id' => $point->id, 'status' => 'installed']).'"
                                        class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-emerald-600 shadow-sm transition-all hover:bg-emerald-50 hover:border-emerald-300 dark:bg-gray-800 dark:border-emerald-900/30 dark:text-emerald-400 dark:hover:bg-emerald-900/20">
                                        <span class="material-symbols-outlined text-sm!">router</span>
                                        GPS Instalados
                                    </a>';
                }

                if ($user->can('distribution_points.edit')) {
                    $actionsHtml .= '<button @click="openEditForm('.e(json_encode($point)).')"
                                        class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-gray-600 shadow-sm transition-all hover:bg-gray-50 hover:border-gray-300 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                                        <span class="material-symbols-outlined text-sm!">edit</span>
                                        Editar
                                    </button>';
                }

                if ($user->can('distribution_points.delete')) {
                    $actionsHtml .= '<button type="button"
                                        @click="confirmDelete(\''.route('distribution-points.destroy', $point).'\')"
                                        class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-red-600 shadow-sm transition-all hover:bg-red-50 hover:border-red-300 dark:bg-gray-800 dark:border-red-900/30 dark:text-red-400 dark:hover:bg-red-900/20">
                                        <span class="material-symbols-outlined text-sm!">delete</span>
                                        Eliminar
                                    </button>';
                }

                $actionsHtml .= '</div>';
            }
            $result['actions'] = $actionsHtml;

            return $result;
        });

        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function history(Request $request, DistributionPoint $distributionPoint): JsonResponse
    {
        $query = $distributionPoint->drops()->with(['dropItems.distributionItem.itemable', 'returns']);

        // ── Búsqueda global ──────────────────────────────────────────
        $search = $request->input('search.value');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                    ->orWhere('verification_code', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%");
            });
        }

        // ── Conteos ──────────────────────────────────────────────────
        $totalRecords = $distributionPoint->drops()->count();
        $recordsFiltered = $query->count();

        // ── Ordenamiento ─────────────────────────────────────────────
        $sortableColumns = [
            0 => 'id',
            1 => 'verification_code',
            2 => 'created_at',
            4 => 'status',
        ];

        $orderColumnIndex = (int) $request->input('order.0.column', 2);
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
        $length = (int) $request->input('length', 10);

        if ($length > 0) {
            $drops = $query->skip($start)->take($length)->get();
        } else {
            $drops = $query->get();
        }

        // ── Transformación ───────────────────────────────────────────
        $canViewMaterials = Auth::user()->can('distribution_points.view_materials');

        $data = $drops->map(function ($drop) use ($canViewMaterials) {
            // Guide ID
            $guideHtml = str_pad($drop->id, 6, '0', STR_PAD_LEFT);

            // Verification Code
            $verificationHtml = '<span class="font-mono font-bold text-brand-600 dark:text-brand-400 text-sm">'.e($drop->verification_code).'</span>';

            // Date
            $dateHtml = '<span class="text-xs font-black text-gray-400 uppercase">'.format_date($drop->created_at, false).'</span>';

            // Content
            $visibleItems = $drop->dropItems->filter(fn ($item) => $item->distributionItem !== null);

            if (! $canViewMaterials) {
                $visibleItems = $visibleItems->filter(function ($item) {
                    $type = $item->distributionItem->itemable_type;

                    return $type === \App\Models\GpsDevice::class || $type === 'gps_devices';
                });
            }

            $contentHtml = '<div class="flex flex-wrap gap-1 max-w-62.5">';
            foreach ($visibleItems->take(3) as $item) {
                $itemName = $item->distributionItem->itemable?->imei
                    ?? $item->distributionItem->itemable?->name
                    ?? $item->distributionItem->item_name_snapshot
                    ?? 'Item Desconocido';

                $contentHtml .= '<span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700/50 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-600">
                                     '.$item->quantity.'x '.e($itemName).'
                                 </span>';
            }
            if ($visibleItems->count() > 3) {
                $contentHtml .= '<span class="text-[9px] font-black text-brand-500 uppercase">+'.($visibleItems->count() - 3).' más</span>';
            }
            $contentHtml .= '</div>';

            // Status
            if ($drop->status === 'delivered') {
                $statusHtml = '<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] font-black uppercase tracking-tighter bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-400">
                                   Confirmado
                               </span>';
            } else {
                $statusHtml = '<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] font-black uppercase tracking-tighter bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-400">
                                   Pendiente
                               </span>';
            }

            // Actions
            $actionsHtml = '<a href="'.route('inventory.distributions.show', $drop->distribution_id).'"
                               class="inline-flex items-center gap-2 rounded-xl bg-gray-100 hover:bg-brand-50 hover:text-brand-600 dark:bg-gray-700 dark:hover:bg-brand-500/10 dark:text-gray-300 px-3 py-1.5 text-[10px] font-black uppercase tracking-widest transition-all shadow-sm">
                               <span class="material-symbols-outlined text-[16px]">visibility</span>
                               Guía
                           </a>';

            return [
                'guide_html' => $guideHtml,
                'verification_html' => $verificationHtml,
                'date_html' => $dateHtml,
                'content_html' => $contentHtml,
                'status_html' => $statusHtml,
                'actions_html' => $actionsHtml,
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
