<?php

namespace App\Http\Controllers;

use App\Models\GpsDevice;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TicketController extends Controller
{
    // ─── Index / DataTable ────────────────────────────────────────────
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $tickets = Ticket::with(['user', 'assignedTo'])
                ->when($request->status, fn($q) => $q->where('status', $request->status))
                ->when($request->priority, fn($q) => $q->where('priority', $request->priority))
                ->when($request->assigned_to, fn($q) => $q->where('assigned_to', $request->assigned_to))
                ->when($request->vehicle_plate, fn($q) => $q->where('vehicle_plate', 'like', '%' . trim($request->vehicle_plate) . '%'))
                ->when($request->from_date, fn($q) => $q->whereDate('created_at', '>=', $request->from_date))
                ->when($request->to_date, fn($q) => $q->whereDate('created_at', '<=', $request->to_date));

            return \Yajra\DataTables\Facades\DataTables::of($tickets)
                ->addColumn('id_hash', fn($t) => '<span class="font-mono text-xs font-bold text-gray-400">#' . substr($t->uuid, 0, 8) . '</span>')
                ->addColumn('requested_by', function ($t) {
                    $name = e($t->user?->name ?? 'N/A');
                    return '<div class="flex flex-col"><span class="text-sm font-bold text-gray-900 dark:text-white">' . $name . '</span></div>';
                })
                ->addColumn('vehicle_plate_fmt', function($t) {
                    if (!$t->vehicle_plate) return '<span class="text-xs text-gray-400">—</span>';
                    
                    $plate = strtoupper(trim($t->vehicle_plate));
                    $historyCount = \App\Models\Ticket::where('vehicle_plate', $plate)
                                        ->where('id', '!=', $t->id)
                                        ->count();
                    
                    $html = '<div class="flex flex-col items-start gap-1">';
                    $html .= '<span class="font-bold text-gray-800 dark:text-gray-200">' . e($plate) . '</span>';
                    
                    if ($historyCount > 0) {
                        $html .= '<a href="' . route('tickets.index', ['vehicle_plate' => $plate]) . '" title="Ver Historial (' . $historyCount . ' previos)" class="inline-flex items-center justify-center bg-yellow-100 text-yellow-700 dark:bg-yellow-500/20 dark:text-yellow-400 rounded-lg py-0.5 px-2 text-[10px] font-black hover:bg-yellow-200 transition-colors cursor-pointer border border-yellow-200 dark:border-yellow-700/50">';
                        $html .= '<span class="material-symbols-outlined !text-[11px] mr-1">history</span>' . $historyCount . ' Previos';
                        $html .= '</a>';
                    }
                    
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('subject_fmt', fn($t) => '<a href="' . route('tickets.show', $t) . '" class="text-sm font-semibold text-brand-600 hover:underline">' . e(Str::limit($t->subject, 55)) . '</a>')
                ->addColumn('priority_badge', function ($t) {
                    $colors = ['urgent' => 'red', 'high' => 'orange', 'medium' => 'yellow', 'low' => 'gray'];
                    $labels = Ticket::PRIORITIES;
                    $c = $colors[$t->priority] ?? 'gray';
                    return '<span class="inline-flex items-center rounded-full bg-' . $c . '-50 dark:bg-' . $c . '-500/10 px-2.5 py-1 text-[10px] font-black uppercase text-' . $c . '-600 dark:text-' . $c . '-400">' . ($labels[$t->priority] ?? $t->priority) . '</span>';
                })
                ->addColumn('status_badge', function ($t) {
                    return \App\Helpers\StatusBadge::render($t->status);
                })
                ->addColumn('assigned_fmt', fn($t) => '<span class="text-sm text-gray-500">' . e($t->assignedTo?->name ?? '—') . '</span>')
                ->addColumn('created_at_fmt', fn($t) => '<span class="text-xs text-gray-400">' . $t->created_at->format('d/m/Y H:i') . '</span>')
                ->addColumn('actions', function ($t) {
                    $viewRoute = auth()->user()->isAdmin() ? route('tickets.show', $t) : route('tecnico-portal.show', $t);
                    return '<div class="flex gap-2">
                        <a href="' . $viewRoute . '" class="inline-flex items-center gap-1 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-black text-white hover:bg-brand-500">
                            <span class="material-symbols-outlined !text-sm">visibility</span> Ver
                        </a>
                        <a href="' . route('tickets.pdf', $t) . '" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-gray-100 dark:bg-gray-700 px-3 py-1.5 text-xs font-black text-gray-600 dark:text-gray-300 hover:bg-gray-200">
                            <span class="material-symbols-outlined !text-sm">picture_as_pdf</span> PDF
                        </a>
                    </div>';
                })
                ->rawColumns(['id_hash', 'requested_by', 'vehicle_plate_fmt', 'subject_fmt', 'priority_badge', 'status_badge', 'assigned_fmt', 'created_at_fmt', 'actions'])
                ->make(true);
        }

        $stats = [
            'total'   => Ticket::count(),
            'open'    => Ticket::whereIn('status', ['open', 'reopened'])->count(),
            'active'  => Ticket::whereIn('status', ['in_progress', 'waiting_client', 'planned_review'])->count(),
            'resolved'=> Ticket::whereIn('status', ['resolved', 'closed'])->count(),
        ];

        $users    = User::where('is_active', true)->orderBy('name')->get();
        $statuses = Ticket::STATUSES;
        $priorities = Ticket::PRIORITIES;

        return view('pages.tickets.index', compact('stats', 'users', 'statuses', 'priorities') + ['title' => 'Gestión de Tickets']);
    }

    // ─── Create / Store ────────────────────────────────────────────────
    public function create()
    {
        $users     = User::where('is_active', true)->orderBy('name')->get();
        $statuses  = Ticket::STATUSES;
        $priorities = Ticket::PRIORITIES;
        $gpsDevices = GpsDevice::where('status', 'campo')->orWhere('status', 'stock')->orderBy('imei')->get(['id', 'imei', 'model']);
        return view('pages.tickets.create', compact('users', 'statuses', 'priorities', 'gpsDevices') + ['title' => 'Nuevo Ticket']);
    }

    public function checkPlateHistory(Request $request)
    {
        $plate = strtoupper(trim($request->plate));
        if (!$plate) return response()->json(['count' => 0]);

        $count = Ticket::where('vehicle_plate', $plate)->count();
        if ($count == 0) return response()->json(['count' => 0]);

        $lastTicket = Ticket::where('vehicle_plate', $plate)->latest()->first();
        $localizedStatus = Ticket::STATUSES[$lastTicket->status] ?? $lastTicket->status;

        return response()->json([
            'count' => $count,
            'last_ticket_id' => $lastTicket->id,
            'last_subject' => Str::limit($lastTicket->subject, 50),
            'last_date' => $lastTicket->created_at->format('d/m/Y'),
            'last_status' => $localizedStatus,
            'history_url' => route('tickets.index', ['vehicle_plate' => $plate])
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject'       => 'required|string|max:255',
            'description'   => 'required|string',
            'priority'      => 'required|in:low,medium,high,urgent',
            'assigned_to'   => 'nullable|exists:users,id',
            'vehicle_plate' => 'nullable|string|max:20',
            'imei'          => 'nullable|string|max:20',
            'cut_type'      => 'nullable|string|max:50',
            'vehicle_info'  => 'nullable|string|max:255',
        ]);

        $validated['user_id'] = Auth::id();
        $validated['uuid']    = (string) Str::uuid();
        $validated['status']  = 'open';

        Ticket::create($validated);

        return redirect()->route('tickets.index')->with('success', 'Ticket creado correctamente.');
    }

    // ─── Show ──────────────────────────────────────────────────────────
    public function show(Ticket $ticket)
    {
        $ticket->load(['user', 'assignedTo', 'messages.user', 'replacement.requestedBy', 'replacement.approvedBy', 'replacement.oldGps', 'replacement.newGps']);
        $users      = User::where('is_active', true)->orderBy('name')->get();
        $statuses   = Ticket::STATUSES;
        $priorities = Ticket::PRIORITIES;
        return view('pages.tickets.show', compact('ticket', 'users', 'statuses', 'priorities') + ['title' => 'Ticket #' . substr($ticket->uuid, 0, 8)]);
    }

    // ─── Update Status / Assignment ────────────────────────────────────
    public function update(Request $request, Ticket $ticket)
    {
        $validated = $request->validate([
            'status'      => 'required|in:open,in_progress,waiting_client,planned_review,resolved,closed,reopened',
            'priority'    => 'required|in:low,medium,high,urgent',
            'assigned_to' => 'nullable|exists:users,id',
            'subject'     => 'required|string|max:255',
        ]);

        // Auto-timestamps
        if ($validated['status'] === 'resolved' && $ticket->status !== 'resolved') {
            $validated['resolved_at'] = now();
        }
        if ($validated['status'] === 'closed' && $ticket->status !== 'closed') {
            $validated['closed_at'] = now();
        }

        $ticket->update($validated);

        return back()->with('success', 'Ticket actualizado.');
    }

    // ─── Add Message / Evidence ────────────────────────────────────────
    public function addMessage(Request $request, Ticket $ticket)
    {
        $request->validate([
            'message'                  => 'required|string',
            'attachments.*'            => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            'attachment_descriptions.*'=> 'nullable|string|max:255',
        ]);

        $paths        = [];
        $descriptions = [];

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $i => $file) {
                $paths[]        = $file->store('ticket-evidence', 'public');
                $descriptions[] = $request->input('attachment_descriptions.' . $i, '');
            }
        }

        TicketMessage::create([
            'ticket_id'               => $ticket->id,
            'user_id'                 => Auth::id(),
            'message'                 => $request->message,
            'is_internal'             => $request->boolean('is_internal'),
            'attachment_paths'        => $paths ?: null,
            'attachment_descriptions' => $descriptions ?: null,
        ]);

        return back()->with('success', 'Respuesta agregada.');
    }

    // ─── Reopen ────────────────────────────────────────────────────────
    public function reopen(Ticket $ticket)
    {
        abort_unless($ticket->canBeReopened(), 403, 'Este ticket no puede reabrirse.');

        $ticket->update([
            'status'      => 'reopened',
            'reopened_at' => now(),
        ]);

        TicketMessage::create([
            'ticket_id'   => $ticket->id,
            'user_id'     => Auth::id(),
            'message'     => 'Ticket reabierto por ' . Auth::user()->name . '.',
            'is_internal' => true,
        ]);

        return back()->with('success', 'Ticket reabierto.');
    }

    // ─── Approve / Reject GPS Replacement ─────────────────────────────
    public function approveReplacement(Ticket $ticket)
    {
        $replacement = $ticket->replacement;
        abort_unless($replacement && $replacement->isPending(), 403);

        DB::beginTransaction();
        try {
            $replacement->update([
                'status'      => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            // If new GPS IMEI provided, look it up and link
            if ($replacement->new_imei) {
                $newGps = GpsDevice::where('imei', $replacement->new_imei)->first();
                if ($newGps) {
                    $replacement->update(['new_gps_id' => $newGps->id]);
                    $newGps->update(['status' => 'campo']);
                }
            }

            // Mark old GPS as replaced/lost if ID available
            if ($replacement->old_gps_id) {
                GpsDevice::find($replacement->old_gps_id)?->update(['status' => 'lost']);
            }

            TicketMessage::create([
                'ticket_id'   => $ticket->id,
                'user_id'     => Auth::id(),
                'message'     => 'Reemplazo de GPS aprobado por ' . Auth::user()->name . '.',
                'is_internal' => true,
            ]);

            DB::commit();
            return back()->with('success', 'Reemplazo de GPS aprobado.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function rejectReplacement(Request $request, Ticket $ticket)
    {
        $request->validate(['rejection_reason' => 'required|string|max:500']);
        $replacement = $ticket->replacement;
        abort_unless($replacement && $replacement->isPending(), 403);

        $replacement->update([
            'status'           => 'rejected',
            'approved_by'      => Auth::id(),
            'rejection_reason' => $request->rejection_reason,
        ]);

        return back()->with('success', 'Solicitud de reemplazo rechazada.');
    }

    // ─── PDF: Individual Ticket ────────────────────────────────────────
    public function generatePdf(Ticket $ticket)
    {
        $ticket->load(['user', 'assignedTo', 'messages.user', 'replacement.requestedBy', 'replacement.approvedBy', 'replacement.oldGps', 'replacement.newGps']);

        $appName = \App\Models\AppSetting::where('key', 'app_name')->value('value') ?? config('app.name');
        $logoPath = \App\Models\AppSetting::where('key', 'login_logo')->value('value') ?? \App\Models\AppSetting::where('key', 'logo_path')->value('value');

        return view('pages.tickets.pdf.ticket', compact('ticket', 'appName', 'logoPath'));
    }

    // ─── PDF: Date Range Report ────────────────────────────────────────
    public function reportPdf(Request $request)
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date'   => 'required|date|after_or_equal:from_date',
        ]);

        $tickets = Ticket::with(['user', 'assignedTo', 'protocol'])
            ->whereDate('created_at', '>=', $request->from_date)
            ->whereDate('created_at', '<=', $request->to_date)
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at')
            ->get();

        $diagnostics = [];
        foreach ($tickets as $t) {
            if ($t->protocol && !empty($t->protocol->diagnostic['causes'])) {
                foreach ($t->protocol->diagnostic['causes'] as $cause) {
                    if (!isset($diagnostics[$cause])) {
                        $diagnostics[$cause] = 0;
                    }
                    $diagnostics[$cause]++;
                }
            }
        }

        $appName = \App\Models\AppSetting::where('key', 'app_name')->value('value') ?? config('app.name');
        $logoPath = \App\Models\AppSetting::where('key', 'login_logo')->value('value') ?? \App\Models\AppSetting::where('key', 'logo_path')->value('value');

        $stats = [
            'status' => $tickets->groupBy('status')->map->count(),
            'priority' => $tickets->groupBy('priority')->map->count(),
            'technicians' => $tickets->groupBy(function($t) { 
                return $t->assignedTo ? $t->assignedTo->name : 'Sin Asignar'; 
            })->map->count(),
            'ranking' => $tickets->whereIn('status', ['resolved', 'closed'])
                            ->groupBy(function($t) { return $t->assignedTo ? $t->assignedTo->name : 'Sin Asignar'; })
                            ->map->count()
                            ->sortDesc(),
            'diagnostics' => $diagnostics,
            'total' => $tickets->count()
        ];

        return view('pages.tickets.pdf.report', compact('tickets', 'appName', 'logoPath', 'request', 'stats'));
    }

    // ─── GPS Validation & Protocol Rejection ───────────────────────────
    public function validateAndClose(Request $request, Ticket $ticket)
    {
        $request->validate([
            'validation_photo' => 'required|image|max:10240',
            'message'          => 'nullable|string',
        ]);

        $photoPath = $request->file('validation_photo')->store('tickets/attachments', 'public');

        // Crea el mensaje visible simulado como el cierre y validación
        $ticket->messages()->create([
            'user_id'              => Auth::id(),
            'message'              => 'TICKET VALIDADO Y CERRADO. ' . ($request->message ?? ''),
            'is_internal'          => false,
            'attachment_paths'       => [$photoPath],
            'attachment_descriptions'=> ['Captura de Validación GPS en Plataforma'],
        ]);

        // Cambia estado a cerrado y marca protocolo como resuelto (si existe)
        $ticket->update(['status' => 'closed']);
        if ($ticket->protocol) {
            // Check if already completed
            if (!$ticket->protocol->completed_at) {
                $ticket->protocol->update(['completed_at' => now()]);
            }
        }

        return back()->with('success', 'El ticket ha sido validado y cerrado correctamente con la foto adjunta.');
    }

    public function rejectProtocol(Request $request, Ticket $ticket)
    {
        $request->validate([
            'step_to_return' => 'required|string',
            'message'        => 'required|string',
        ]);

        if ($ticket->protocol) {
            $ticket->protocol->update(['step_current' => $request->step_to_return]);
        }

        // Crear nota pública para que el técnico sepa qué corregir y salga en el PDF
        $ticket->messages()->create([
            'user_id'     => Auth::id(),
            'message'     => 'CORRECCIÓN SOLICITADA (' . strtoupper($request->step_to_return) . '): ' . $request->message,
            'is_internal' => false,
        ]);

        return back()->with('success', 'Protocolo devuelto al técnico para corrección.');
    }

    // ─── Destroy ──────────────────────────────────────────────────────
    public function destroy(Ticket $ticket)
    {
        $ticket->delete();
        return redirect()->route('tickets.index')->with('success', 'Ticket eliminado.');
    }
}
