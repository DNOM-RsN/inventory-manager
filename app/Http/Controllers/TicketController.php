<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ticket;

class TicketController extends Controller
{
    public function index()
    {
        $tickets = Ticket::with(['user', 'assignedTo', 'asset'])->latest()->paginate(10);

        $totalTickets = Ticket::count();
        $pendingTickets = Ticket::whereIn('status', ['open', 'in_progress'])->count();
        $solvedTickets = Ticket::whereIn('status', ['resolved', 'closed'])->count();
        $users = \App\Models\User::all();

        return view('pages.tickets.index', [
            'tickets' => $tickets,
            'users' => $users,
            'totalTickets' => $totalTickets,
            'pendingTickets' => $pendingTickets,
            'solvedTickets' => $solvedTickets,
            'title' => 'Soporte y Tickets',
        ]);
    }
    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'required|in:low,medium,high,critical',
            'status' => 'required|in:open,in_process,resolved,closed',
            'assigned_to' => 'nullable|exists:users,id',
            'license_plate' => 'nullable|string|max:255',
            'imei' => 'nullable|string|max:255',
            'vehicle_info' => 'nullable|string|max:255',
            'cut_type' => 'nullable|in:bomba,ignicion,star,pedal,modulo,pulso_negativo',
            'image_path' => 'nullable|image|max:2048', // 2MB Max
        ]);

        if ($request->hasFile('image_path')) {
            $validated['image_path'] = $request->file('image_path')->store('tickets', 'public');
        }

        $validated['user_id'] = \Illuminate\Support\Facades\Auth::id() ?? 1;
        $validated['uuid'] = (string) \Illuminate\Support\Str::uuid();
        // Force status to "in_process" if assigned? Or just use input.
        // User said "where it will be in process for follow up".
        // "When generated be with status open".
        // I'll stick to validating what's passed, but update the validation rule to include 'in_process'.

        Ticket::create($validated);

        return redirect()->route('tickets.index')->with('success', 'Ticket creado exitosamente.');
    }

    public function update(Request $request, Ticket $ticket)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'required|in:low,medium,high,critical',
            'status' => 'required|in:open,in_process,resolved,closed',
            'assigned_to' => 'nullable|exists:users,id',
            'license_plate' => 'nullable|string|max:255',
            'imei' => 'nullable|string|max:255',
            'vehicle_info' => 'nullable|string|max:255',
            'cut_type' => 'nullable|in:bomba,ignicion,star,pedal,modulo,pulso_negativo',
            'image_path' => 'nullable|image|max:2048', // 2MB Max
        ]);

        if ($request->hasFile('image_path')) {
            $validated['image_path'] = $request->file('image_path')->store('tickets', 'public');
        }

        $ticket->update($validated);

        return redirect()->route('tickets.index')->with('success', 'Ticket updated successfully.');
    }

    public function destroy(Ticket $ticket)
    {
        $ticket->delete();

        return redirect()->route('tickets.index')->with('success', 'Ticket deleted successfully.');
    }
}
