<?php

namespace App\Http\Controllers;

use App\CrmStatus;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CrmController extends Controller
{
    /**
     * Tablero principal del CRM con métricas Kanban.
     */
    public function index(): \Illuminate\View\View
    {
        // Conteos por estado para las tarjetas Kanban
        $counts = $this->getStatusCounts();

        // Clientes recientes con sus técnicos referidores
        $clients = Client::with('referrer')
            ->latest()
            ->paginate(20);

        // Técnicos disponibles para filtro y asignación
        $technicians = User::whereHas('role', fn ($q) => $q->where('name', 'Tecnico'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('pages.crm.index', [
            'title' => 'Tablero CRM',
            'counts' => $counts,
            'clients' => $clients,
            'technicians' => $technicians,
            'statuses' => CrmStatus::cases(),
        ]);
    }

    /**
     * Vista de detalle y seguimiento de un cliente.
     */
    public function show(Client $client): \Illuminate\View\View
    {
        $client->load(['referrer', 'statusHistories.changer', 'payments.validator']);

        return view('pages.crm.show', [
            'title' => 'Seguimiento: '.$client->name,
            'client' => $client,
            'statuses' => CrmStatus::cases(),
        ]);
    }

    /**
     * Cambia el estado de un cliente en el embudo CRM.
     */
    public function changeStatus(Request $request, Client $client): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = CrmStatus::from($validated['status']);
        $client->changeStatus($newStatus, Auth::id(), $validated['notes'] ?? null);

        return redirect()
            ->route('crm.show', $client)
            ->with('success', 'Estado actualizado a: '.$newStatus->label());
    }

    /**
     * Devuelve los conteos actuales por estado (para el polling AJAX cada 5s).
     */
    public function counts(): \Illuminate\Http\JsonResponse
    {
        return response()->json($this->getStatusCounts());
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Calcula los conteos de clientes por cada estado del CRM.
     *
     * @return array<string, int>
     */
    private function getStatusCounts(): array
    {
        $rows = Client::select('crm_status', DB::raw('count(*) as total'))
            ->groupBy('crm_status')
            ->pluck('total', 'crm_status')
            ->toArray();

        // Garantizamos que todos los estados estén presentes aunque sean 0
        $counts = [];
        foreach (CrmStatus::cases() as $status) {
            $counts[$status->value] = $rows[$status->value] ?? 0;
        }

        return $counts;
    }
}
