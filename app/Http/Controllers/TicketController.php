<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ticket;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $tickets = Ticket::with(['user', 'assignedTo', 'asset']);
            return \Yajra\DataTables\Facades\DataTables::of($tickets)
                ->addColumn('id_hash', function ($t) {
                    return '<span class="text-theme-sm font-medium text-gray-500 dark:text-gray-400">#' . substr($t->uuid, 0, 6) . '</span>';
                })
                ->addColumn('requested_by', function ($t) {
                    $name = $t->user ? htmlspecialchars($t->user->name, ENT_QUOTES) : 'Unknown';
                    $email = $t->user ? htmlspecialchars($t->user->email, ENT_QUOTES) : '';
                    return '<div class="flex flex-col"><span class="text-theme-sm font-medium text-gray-800 dark:text-white/90">' . $name . '</span><span class="text-theme-xs text-gray-500 dark:text-gray-400">' . $email . '</span></div>';
                })
                ->addColumn('subject_fmt', function ($t) {
                    return '<span class="text-theme-sm font-medium text-gray-800 dark:text-white/90">' . htmlspecialchars(\Illuminate\Support\Str::limit($t->subject, 50), ENT_QUOTES) . '</span>';
                })
                ->addColumn('created_at_fmt', function ($t) {
                    return '<span class="text-theme-sm text-gray-500 dark:text-gray-400">' . $t->created_at->format('d M, Y') . '</span>';
                })
                ->addColumn('status_badge', function ($t) {
                    return \App\Helpers\StatusBadge::render($t->status);
                })
                ->addColumn('action', function ($t) {
                    $editBtn = '<button @click=\'openEditForm(' . json_encode($t->toArray()) . ')\' class="text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white"><svg class="fill-current" width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8.99981 8.82135C9.49686 8.82135 9.89981 8.4184 9.89981 7.92135C9.89981 7.4243 9.49686 7.02135 8.99981 7.02135C8.50276 7.02135 8.09981 7.4243 8.09981 7.92135C8.09981 8.4184 8.50276 8.82135 8.99981 8.82135Z" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" /><path d="M12.5998 8.82135C13.0969 8.82135 13.4998 8.4184 13.4998 7.92135C13.4998 7.4243 13.0969 7.02135 12.5998 7.02135C12.1028 7.02135 11.6998 7.4243 11.6998 7.92135C11.6998 8.4184 12.1028 8.82135 12.5998 8.82135Z" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" /><path d="M5.3998 8.82135C5.89686 8.82135 6.2998 8.4184 6.2998 7.92135C6.2998 7.4243 5.89686 7.02135 5.3998 7.02135C4.90275 7.02135 4.4998 7.4243 4.4998 7.92135C4.4998 8.4184 4.90275 8.82135 5.3998 8.82135Z" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" /></svg></button>';
                    
                    $deleteBtn = '<button @click="openDeleteModal(\'' . route('tickets.destroy', $t->id) . '\')" class="text-gray-500 hover:text-red-600 dark:text-gray-400 dark:hover:text-red-500"><svg class="fill-current" width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M13.75 3.75H4.25" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /><path d="M6.5 6.75V11.25" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /><path d="M11.5 6.75V11.25" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /><path d="M12.25 14.75H5.75C5.19772 14.75 4.75 14.3023 4.75 13.75V4.75H13.25V13.75C13.25 14.3023 12.8023 14.75 12.25 14.75Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /><path d="M9 1.75V3.75" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg></button>';
                    
                    return '<div class="flex items-center gap-2">' . $editBtn . $deleteBtn . '</div>';
                })
                ->rawColumns(['id_hash', 'requested_by', 'subject_fmt', 'created_at_fmt', 'status_badge', 'action'])
                ->make(true);
        }

        $totalTickets = Ticket::count();
        $pendingTickets = Ticket::whereIn('status', ['open', 'in_progress'])->count();
        $solvedTickets = Ticket::whereIn('status', ['resolved', 'closed'])->count();
        $users = \App\Models\User::all();

        return view('pages.tickets.index', [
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
