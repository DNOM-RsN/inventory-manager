<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TicketApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Ticket::with(['user', 'assignedTo']);

        // ── Filtros ──────────────────────────────────────────────────
        $query->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->priority, fn ($q) => $q->where('priority', $request->priority))
            ->when($request->assigned_to, fn ($q) => $q->where('assigned_to', $request->assigned_to))
            ->when($request->vehicle_plate, fn ($q) => $q->where('vehicle_plate', 'like', '%'.trim($request->vehicle_plate).'%'))
            ->when($request->from_date, fn ($q) => $q->whereDate('created_at', '>=', $request->from_date))
            ->when($request->to_date, fn ($q) => $q->whereDate('created_at', '<=', $request->to_date));

        // ── Búsqueda global ──────────────────────────────────────────
        $search = $request->input('search.value');
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhere('vehicle_plate', 'like', "%{$search}%")
                    ->orWhere('uuid', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($sub) => $sub->where('name', 'like', "%{$search}%"));
            });
        }

        $totalRecords = Ticket::count();
        $recordsFiltered = $query->count();

        // ── Ordenamiento ─────────────────────────────────────────────
        // 0: # auto
        // 1: Asunto (subject)
        // 2: Placa (vehicle_plate)
        // 3: Solicitante (No ordenable o por user.name)
        // 4: Técnico
        // 5: Tipo Revisión
        // 6: Prioridad
        // 7: Estado
        // 8: Fecha (created_at)
        // 9: Acciones
        $sortableColumns = [
            1 => 'subject',
            2 => 'vehicle_plate',
            8 => 'created_at',
        ];

        $orderColumnIndex = (int) $request->input('order.0.column', 8);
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
            $tickets = $query->skip($start)->take($length)->get();
        } else {
            $tickets = $query->get();
        }

        // ── Transformación ───────────────────────────────────────────
        $user = auth()->user();

        $data = $tickets->map(function ($t) use ($user) {
            $idHash = '<span class="font-mono text-xs font-bold text-gray-400">#'.substr($t->uuid, 0, 8).'</span>';

            $reqByName = e($t->user?->name ?? 'N/A');
            $requestedBy = '<div class="flex flex-col"><span class="text-sm font-bold text-gray-900 dark:text-white">'.$reqByName.'</span></div>';

            $vehiclePlateFmt = '<span class="text-xs text-gray-400">—</span>';
            if ($t->vehicle_plate) {
                $plate = strtoupper(trim($t->vehicle_plate));
                $historyCount = Ticket::where('vehicle_plate', $plate)->where('id', '!=', $t->id)->count();

                $html = '<div class="flex flex-col items-start gap-1">';
                $html .= '<span class="font-bold text-gray-800 dark:text-gray-200">'.e($plate).'</span>';

                if ($historyCount > 0) {
                    $html .= '<a href="'.route('tickets.index', ['vehicle_plate' => $plate]).'" title="Ver Historial ('.$historyCount.' previos)" class="inline-flex items-center justify-center bg-yellow-100 text-yellow-700 dark:bg-yellow-500/20 dark:text-yellow-400 rounded-lg py-0.5 px-2 text-[10px] font-black hover:bg-yellow-200 transition-colors cursor-pointer border border-yellow-200 dark:border-yellow-700/50">';
                    $html .= '<span class="material-symbols-outlined !text-[11px] mr-1">history</span>'.$historyCount.' Previos';
                    $html .= '</a>';
                }
                $html .= '</div>';
                $vehiclePlateFmt = $html;
            }

            $subjectFmt = '<a href="'.route('tickets.show', $t).'" class="text-sm font-semibold text-brand-600 hover:underline">'.e(Str::limit($t->subject, 55)).'</a>';

            $colors = ['urgent' => 'red', 'high' => 'orange', 'medium' => 'yellow', 'low' => 'gray'];
            $labels = Ticket::PRIORITIES;
            $c = $colors[$t->priority] ?? 'gray';
            $priorityBadge = '<span class="inline-flex items-center rounded-full bg-'.$c.'-50 dark:bg-'.$c.'-500/10 px-2.5 py-1 text-[10px] font-black uppercase text-'.$c.'-600 dark:text-'.$c.'-400">'.($labels[$t->priority] ?? $t->priority).'</span>';

            $statusBadge = \App\Helpers\StatusBadge::render($t->status);

            $revisionTypeBadge = '<span class="text-xs text-gray-400">—</span>';
            if ($t->asset_type) {
                $color = $t->asset_type === 'Domicilio' ? 'blue' : 'purple';
                $revisionTypeBadge = '<span class="inline-flex items-center rounded-md bg-'.$color.'-50 dark:bg-'.$color.'-500/10 px-2.5 py-1 text-[10px] font-black uppercase text-'.$color.'-600 dark:text-'.$color.'-400 border border-'.$color.'-200 dark:border-'.$color.'-800"><span class="material-symbols-outlined !text-[12px] mr-1">'.($t->asset_type === 'Domicilio' ? 'home' : 'account_balance').'</span>'.$t->asset_type.'</span>';
            }

            $assignedFmt = '<span class="text-sm text-gray-500">'.e($t->assignedTo?->name ?? '—').'</span>';
            $createdAtFmt = '<span class="text-xs text-gray-400">'.format_date($t->created_at).'</span>';

            $viewRoute = ($user->role && $user->role->name === 'Técnico')
                ? route('tecnico-portal.show', $t)
                : route('tickets.show', $t);

            $actionsHtml = '<div class="flex gap-2 items-center text-nowrap">
                <a href="'.$viewRoute.'" class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-blue-600 shadow-sm transition-all hover:bg-blue-50 hover:border-blue-300 dark:bg-gray-800 dark:border-blue-900/30 dark:text-blue-400 dark:hover:bg-blue-900/20">
                    <span class="material-symbols-outlined !text-sm">visibility</span> Ver
                </a>
                <a href="'.route('tickets.pdf', $t).'" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-gray-100 dark:bg-gray-700 px-3 py-1.5 text-xs font-black text-gray-600 dark:text-gray-300 hover:bg-gray-200">
                    <span class="material-symbols-outlined !text-sm">picture_as_pdf</span> PDF
                </a>';

            if ($user->isAdmin()) {
                $actionsHtml .= '<button type="button" title="Eliminar Ticket" onclick="deleteTicket('.$t->id.')" class="inline-flex items-center justify-center p-1.5 rounded-lg bg-red-100 text-red-600 hover:bg-red-200 dark:bg-red-500/20 dark:text-red-400 dark:hover:bg-red-500/30 transition-all">
                        <span class="material-symbols-outlined !text-sm">delete</span>
                    </button>';
            }
            $actionsHtml .= '</div>';

            return [
                'id' => $t->id,
                'id_hash' => $idHash,
                'subject_fmt' => $subjectFmt,
                'vehicle_plate_fmt' => $vehiclePlateFmt,
                'requested_by' => $requestedBy,
                'assigned_fmt' => $assignedFmt,
                'revision_type_badge' => $revisionTypeBadge,
                'priority_badge' => $priorityBadge,
                'status_badge' => $statusBadge,
                'created_at_fmt' => $createdAtFmt,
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
}
