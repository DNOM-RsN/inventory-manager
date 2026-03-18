<?php

namespace App\Http\Controllers;

use App\Models\GpsDevice;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\SimCard;
use App\Models\TechnicianAssignment;
use App\Models\TechnicianAssignmentItem;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TechnicianController extends Controller
{
    /**
     * Lista todos los técnicos (usuarios activos) con contadores de asignaciones.
     */
    public function index(Request $request)
    {
        // Only allow users with proper permissions to view the technician list
        if (!Auth::user()->hasPermission('users.view') && !Auth::user()->hasPermission('tecnicos.lista')) {
            abort(403, 'No tienes permiso para ver esta sección.');
        }

        $search = $request->get('search', '');

        $technicians = User::with(['role'])
            ->where('is_active', true)
            ->when($search, fn($q) => $q->where('name', 'like', "%$search%")
                ->orWhere('email', 'like', "%$search%"))
            ->withCount([
                'technicianAssignmentItems as active_gps_count' => fn($q) =>
                    $q->where('technician_assignment_items.item_type', 'gps')
                      ->where('technician_assignment_items.status', 'assigned'),
                'technicianAssignmentItems as active_sim_count' => fn($q) =>
                    $q->where('technician_assignment_items.item_type', 'sim')
                      ->where('technician_assignment_items.status', 'assigned'),
                'technicianAssignmentItems as active_material_count' => fn($q) =>
                    $q->where('technician_assignment_items.item_type', 'material')
                      ->where('technician_assignment_items.status', 'assigned'),
            ])
            ->paginate(12);

        return view('pages.tecnicos.index', compact('technicians', 'search'));
    }

    /**
     * Perfil de un técnico: sus asignaciones activas agrupadas por tipo.
     */
    public function show(User $user)
    {
        $currentUser = Auth::user();

        // A user can always see their own profile.
        // If they are trying to see someone else's profile, they need users.view or tecnicos.lista
        if ($currentUser->id !== $user->id && !$currentUser->hasPermission('users.view') && !$currentUser->hasPermission('tecnicos.lista')) {
            abort(403, 'No puedes visualizar perfiles ajenos.');
        }

        $activeItems = TechnicianAssignmentItem::with(['assignment', 'assignment.assignedByUser'])
            ->whereHas('assignment', fn($q) => $q->where('user_id', $user->id))
            ->where('status', 'assigned')
            ->orderByDesc('created_at')
            ->get();

        $gpsItems = $activeItems->where('item_type', 'gps')
            ->map(function ($item) {
                $item->resolved = GpsDevice::find($item->item_id);
                return $item;
            });

        $simItems = $activeItems->where('item_type', 'sim')
            ->map(function ($item) {
                $item->resolved = SimCard::find($item->item_id);
                return $item;
            });

        $materialItems = $activeItems->where('item_type', 'material')
            ->map(function ($item) {
                $item->resolved = Material::find($item->item_id);
                return $item;
            });

        $history = TechnicianAssignment::with(['items', 'assignedByUser'])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->take(10)
            ->get();

        $assignedTickets = Ticket::where('assigned_to', $user->id)
            ->whereNotIn('status', ['resolved', 'closed'])
            ->orderByDesc('created_at')
            ->get();

        return view('pages.tecnicos.show', compact('user', 'gpsItems', 'simItems', 'materialItems', 'history', 'assignedTickets'));
    }

    /**
     * Formulario para asignar equipos.
     */
    public function assignForm(User $user)
    {
        if (!Auth::user()->hasPermission('users.view') && !Auth::user()->hasPermission('tecnicos.asignar')) {
            abort(403, 'No tienes permiso para asignar equipos a técnicos.');
        }

        $materials = Material::orderBy('name')->get();
        return view('pages.tecnicos.assign', compact('user', 'materials'));
    }

    /**
     * Procesar la asignación de equipos al técnico.
     */
    public function assignStore(Request $request, User $user)
    {
        if (!Auth::user()->hasPermission('users.view') && !Auth::user()->hasPermission('tecnicos.asignar')) {
            abort(403, 'No tienes permiso para asignar equipos a técnicos.');
        }

        $request->validate([
            'notes'       => 'nullable|string|max:500',
            'gps_imeis'   => 'nullable|string',
            'sim_iccids'  => 'nullable|string',
            'materials'   => 'nullable|array',
            'materials.*.id'       => 'nullable|exists:materials,id',
            'materials.*.quantity' => 'nullable|integer|min:1',
        ]);

        $gpsImeis   = $this->parseList($request->gps_imeis ?? '');
        $simIccids  = $this->parseList($request->sim_iccids ?? '');
        $materials  = collect($request->materials ?? [])->filter(fn($m) => !empty($m['id']));

        if ($gpsImeis->isEmpty() && $simIccids->isEmpty() && $materials->isEmpty()) {
            return back()->withErrors(['msg' => 'Debes seleccionar al menos un equipo o material.']);
        }

        DB::transaction(function () use ($user, $request, $gpsImeis, $simIccids, $materials) {
            $assignment = TechnicianAssignment::create([
                'user_id'     => $user->id,
                'assigned_by' => Auth::id(),
                'status'      => 'active',
                'notes'       => $request->notes,
            ]);

            // GPS
            $gpsDevices = GpsDevice::whereIn('imei', $gpsImeis)->get();
            foreach ($gpsDevices as $gps) {
                TechnicianAssignmentItem::create([
                    'technician_assignment_id' => $assignment->id,
                    'item_type' => 'gps',
                    'item_id'   => $gps->id,
                    'quantity'  => 1,
                    'status'    => 'assigned',
                ]);
                // Marcar GPS como "en campo"
                $gps->update(['status' => 'campo']);
            }

            // SIM
            $simCards = SimCard::whereIn('iccid', $simIccids)->get();
            foreach ($simCards as $sim) {
                TechnicianAssignmentItem::create([
                    'technician_assignment_id' => $assignment->id,
                    'item_type' => 'sim',
                    'item_id'   => $sim->id,
                    'quantity'  => 1,
                    'status'    => 'assigned',
                ]);
            }

            // Materiales
            foreach ($materials as $mat) {
                TechnicianAssignmentItem::create([
                    'technician_assignment_id' => $assignment->id,
                    'item_type' => 'material',
                    'item_id'   => $mat['id'],
                    'quantity'  => $mat['quantity'] ?? 1,
                    'status'    => 'assigned',
                ]);
            }
        });

        return redirect()->route('tecnicos.show', $user)
            ->with('success', 'Asignación registrada exitosamente.');
    }

    /**
     * Devolver un ítem asignado.
     */
    public function returnItem(Request $request, TechnicianAssignmentItem $item)
    {
        if (!Auth::user()->hasPermission('users.view') && !Auth::user()->hasPermission('tecnicos.asignar')) {
            abort(403, 'No tienes permiso para devolver equipos de técnicos.');
        }

        $item->update([
            'status'      => 'returned',
            'returned_at' => now(),
        ]);

        // Si era GPS, restaurar a stock
        if ($item->item_type === 'gps') {
            GpsDevice::find($item->item_id)?->update(['status' => 'stock']);
        }

        // Verificar si la asignación padre quedó completamente devuelta
        $assignment = $item->assignment;
        if ($assignment && $assignment->items()->where('status', 'assigned')->count() === 0) {
            $assignment->update(['status' => 'returned', 'returned_at' => now()]);
        }

        $user = $item->assignment->user;
        return redirect()->route('tecnicos.show', $user)
            ->with('success', 'Equipo devuelto al inventario.');
    }

    /**
     * Parsea una lista de imeis/iccids separados por saltos de línea o comas.
     */
    private function parseList(string $raw): \Illuminate\Support\Collection
    {
        return collect(preg_split('/[\r\n,]+/', $raw))
            ->map(fn($v) => trim($v))
            ->filter()
            ->values();
    }
}
