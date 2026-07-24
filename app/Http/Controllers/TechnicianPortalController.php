<?php

namespace App\Http\Controllers;

use App\Models\InstallationLog;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TechnicianPortalController extends Controller
{
    /**
     * The technician's new dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $activeStatuses = ['open', 'reopened', 'in_progress', 'waiting_client', 'planned_review', 'revision_process'];

        // Stats
        $activeTicketsCount = Ticket::where('assigned_to', $user->id)
            ->whereIn('status', $activeStatuses)
            ->count();

        $pendingCommissions = \App\Models\Commission::where('user_id', $user->id)
            ->where('client_paid', false)
            ->sum('amount');

        $gpsProgrammedToday = \App\Models\GpsDevice::where('programmed_by', $user->id)
            ->whereDate('programmed_at', today())
            ->count();

        // Recent activity
        $recentTickets = Ticket::where('assigned_to', $user->id)
            ->whereIn('status', $activeStatuses)
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        return view('pages.portal-tecnico.dashboard', compact(
            'activeTicketsCount',
            'pendingCommissions',
            'gpsProgrammedToday',
            'recentTickets',
            'user'
        ) + ['title' => 'Dashboard Técnico']);
    }

    /**
     * The technician's ticket list — only shows THEIR tickets.
     */
    public function tickets(Request $request)
    {
        $user = Auth::user();

        $query = Ticket::with(['user'])
            ->when($request->vehicle_plate, function ($q) use ($request) {
                // Si filtra por placa, ver todos los tickets de esa placa sin importar técnico
                $q->where(function ($sub) use ($request) {
                    $sub->where('vehicle_plate', $request->vehicle_plate)
                        ->orWhere('license_plate', $request->vehicle_plate);
                });
            }, function ($q) use ($user) {
                // Si no filtra por placa, solo ver sus tickets
                $q->where('assigned_to', $user->id);
            })
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->priority, fn ($q) => $q->where('priority', $request->priority))
            ->orderByRaw("FIELD(priority, 'urgent', 'high', 'medium', 'low')")
            ->orderByDesc('created_at');

        $tickets = $query->get();

        // Separar tickets en activos y completados
        $activeStatuses = ['open', 'reopened', 'in_progress', 'waiting_client', 'planned_review', 'revision_process'];
        $completedStatuses = ['resolved', 'closed'];

        $activeTickets = $tickets->whereIn('status', $activeStatuses);
        $completedTickets = $tickets->whereIn('status', $completedStatuses);

        $stats = [
            'total' => $tickets->count(),
            'active' => $activeTickets->count(),
            'completed' => $completedTickets->count(),
            'open' => $tickets->whereIn('status', ['open', 'reopened'])->count(),
            'in_progress' => $tickets->where('status', 'in_progress')->count(),
            'urgent' => $tickets->where('priority', 'urgent')->whereNotIn('status', ['resolved', 'closed', 'cancelled'])->count(),
        ];

        $ticketsByStatus = $tickets->groupBy('status');
        $statuses = Ticket::STATUSES;
        $priorities = Ticket::PRIORITIES;

        return view('pages.portal-tecnico.index', compact(
            'tickets',
            'activeTickets',
            'completedTickets',
            'stats',
            'ticketsByStatus',
            'statuses',
            'priorities'
        ) + ['title' => 'Mi Panel de Tickets']);
    }

    /**
     * Verifica si una placa existe en el reporte de instalaciones.
     */
    public function checkInstallationPlate(Request $request)
    {
        $plate = strtoupper(trim($request->plate));

        if (! $plate) {
            return response()->json(['exists' => false]);
        }

        $log = InstallationLog::where('vehicle_plate', $plate)->first();

        if (! $log) {
            return response()->json([
                'exists' => false,
                'message' => 'Placa no encontrada en registros de instalación.',
            ]);
        }

        return response()->json([
            'exists' => true,
            'model' => $log->vehicle_model,
            'installed_at' => $log->installed_at ? $log->installed_at->format('d/m/Y') : ($log->created_at ? $log->created_at->format('d/m/Y') : 'N/A'),
            'financiera' => $log->unified_group,
            'imei' => $log->imei,
        ]);
    }

    /**
     * Crea un nuevo ticket desde el portal técnico.
     */
    public function storeTicket(Request $request, TicketService $service)
    {
        $request->validate([
            'plate' => 'required|string',
            'reason' => 'required|string',
            'model' => 'nullable|string',
            'financiera' => 'nullable|string',
            'imei' => 'nullable|string',
            'revision_type' => 'nullable|in:Domicilio,Financiera',
            'priority' => 'nullable|in:medium,urgent',
        ]);

        $ticketData = [
            'subject' => 'REVISIÓN - '.strtoupper($request->plate),
            'description' => $request->reason,
            'vehicle_plate' => strtoupper($request->plate),
            'vehicle_model' => $request->model,
            'client_name' => $request->financiera,
            'imei' => $request->imei,
            'asset_type' => $request->revision_type ?? 'Domicilio',
            'priority' => $request->priority ?? 'urgent',
            'status' => 'open',
            'assigned_to' => Auth::id(),
            'user_id' => Auth::id(),
        ];

        // Buscar punto de distribución basado en la financiera
        if ($request->financiera) {
            $distributionPoint = \App\Models\DistributionPoint::where('name', $request->financiera)
                ->orWhere('type', $request->financiera)
                ->first();

            if ($distributionPoint) {
                $ticketData['distribution_point_id'] = $distributionPoint->id;
            }
        }

        // Usamos el servicio para asegurar consistencia (uuid, etc)
        $ticket = $service->createTicket($ticketData);

        return response()->json([
            'success' => true,
            'redirect' => route('tecnico-portal.show', $ticket),
        ]);
    }

    /**
     * Show a specific ticket assigned to the authenticated technician.
     */
    public function show(Ticket $ticket)
    {
        if ($ticket->assigned_to != Auth::id()) {
            // Check if current user has any active/historical ticket under the same plate
            $plate = $ticket->vehicle_plate ?? $ticket->license_plate;

            $hasAccess = false;
            if (! empty($plate)) {
                $hasAccess = Ticket::where('assigned_to', Auth::id())
                    ->where(function ($q) use ($plate) {
                        $q->where('vehicle_plate', $plate)
                            ->orWhere('license_plate', $plate);
                    })->exists();
            }

            abort_unless($hasAccess, 403, 'No tienes acceso a este ticket.');
        }

        $ticket->load(['user', 'messages.user', 'replacement.requestedBy', 'replacement.approvedBy']);

        return view('pages.portal-tecnico.show', compact('ticket') + [
            'title' => 'Ticket: '.$ticket->subject,
            'statuses' => Ticket::STATUSES,
        ]);
    }

    /**
     * Technician updates the ticket status (limited set).
     */
    public function updateStatus(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->assigned_to == Auth::id(), 403);

        $request->validate([
            'status' => 'required|in:in_progress,waiting_client,planned_review,resolved',
        ]);

        $data = ['status' => $request->status];
        if ($request->status === 'resolved') {
            $data['resolved_at'] = now();
        }

        $ticket->update($data);

        return back()->with('success', 'Estado del ticket actualizado.');
    }

    /**
     * Technician adds a reply message with optional photo evidence.
     */
    public function addMessage(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->assigned_to == Auth::id(), 403);

        $request->validate([
            'message' => 'required|string',
            'attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
            'attachment_descriptions.*' => 'nullable|string|max:255',
        ]);

        $paths = [];
        $descriptions = [];

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $i => $file) {
                $paths[] = $file->store('ticket-evidence', 'public');
                $descriptions[] = $request->input('attachment_descriptions.'.$i, '');
            }
        }

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'message' => $request->message,
            'is_internal' => false,
            'attachment_paths' => $paths ?: null,
            'attachment_descriptions' => $descriptions ?: null,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Respuesta enviada.']);
        }

        return back()->with('success', 'Respuesta enviada.');
    }

    /**
     * Technician views their referrals and commissions.
     */
    public function commissions()
    {
        $commissions = \App\Models\Commission::with('sale.client')
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->get();

        $stats = [
            'total_amount' => $commissions->sum('amount'),
            'paid_amount' => $commissions->where('client_paid', true)->sum('amount'),
            'pending_amount' => $commissions->where('client_paid', false)->sum('amount'),
        ];

        return view('pages.portal-tecnico.commissions', compact('commissions', 'stats') + [
            'title' => 'Mis Referidos y Comisiones',
        ]);
    }
}
