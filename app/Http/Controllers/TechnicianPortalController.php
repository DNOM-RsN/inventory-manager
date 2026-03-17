<?php

namespace App\Http\Controllers;

use App\Models\GpsDevice;
use App\Models\Ticket;
use App\Models\TicketDeviceReplacement;
use App\Models\TicketMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TechnicianPortalController extends Controller
{
    /**
     * The technician's personal dashboard — only shows THEIR tickets.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = Ticket::with(['user'])
            ->where('assigned_to', $user->id)
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->priority, fn($q) => $q->where('priority', $request->priority))
            ->orderByRaw("FIELD(priority, 'urgent', 'high', 'medium', 'low')")
            ->orderByDesc('created_at');

        $tickets = $query->get();

        $stats = [
            'total'    => $tickets->count(),
            'open'     => $tickets->whereIn('status', ['open', 'reopened'])->count(),
            'active'   => $tickets->whereIn('status', ['in_progress', 'waiting_client', 'planned_review'])->count(),
            'resolved' => $tickets->whereIn('status', ['resolved', 'closed'])->count(),
        ];

        $ticketsByStatus = $tickets->groupBy('status');
        $statuses   = Ticket::STATUSES;
        $priorities = Ticket::PRIORITIES;

        return view('pages.portal-tecnico.index', compact('tickets', 'stats', 'ticketsByStatus', 'statuses', 'priorities') + ['title' => 'Mi Panel de Tickets']);
    }

    /**
     * Show a specific ticket assigned to the authenticated technician.
     */
    public function show(Ticket $ticket)
    {
        abort_unless($ticket->assigned_to === Auth::id(), 403, 'No tienes acceso a este ticket.');

        $ticket->load(['user', 'messages.user', 'replacement.requestedBy', 'replacement.approvedBy']);

        return view('pages.portal-tecnico.show', compact('ticket') + [
            'title'   => 'Ticket: ' . $ticket->subject,
            'statuses'=> Ticket::STATUSES,
        ]);
    }

    /**
     * Technician updates the ticket status (limited set).
     */
    public function updateStatus(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->assigned_to === Auth::id(), 403);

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
        abort_unless($ticket->assigned_to === Auth::id(), 403);

        $request->validate([
            'message'                   => 'required|string',
            'attachments.*'             => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
            'attachment_descriptions.*' => 'nullable|string|max:255',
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
            'is_internal'             => false,
            'attachment_paths'        => $paths ?: null,
            'attachment_descriptions' => $descriptions ?: null,
        ]);

        return back()->with('success', 'Respuesta enviada.');
    }
}
