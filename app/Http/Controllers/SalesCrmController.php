<?php

namespace App\Http\Controllers;

use App\CrmStatus;
use App\Models\Client;
use App\Models\GpsDevice;
use App\Models\InstallationLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalesCrmController extends Controller
{
    /**
     * Vista principal de "Nueva Venta": búsqueda por placa y formulario de captura.
     */
    public function create(): \Illuminate\View\View
    {
        $technicians = User::whereHas('role', fn ($q) => $q->where('name', 'Tecnico'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('pages.crm.sales.create', [
            'title' => 'Nueva Venta',
            'technicians' => $technicians,
        ]);
    }

    /**
     * Busca el historial de instalación por número de placa.
     * Retorna datos del vehículo y, si existe, el GPS instalado con su SIM.
     */
    public function searchPlate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plate' => ['required', 'string', 'min:3', 'max:20'],
        ]);

        $plate = strtoupper(trim($validated['plate']));

        // Buscar en installation_logs
        $log = InstallationLog::where('vehicle_plate', $plate)
            ->latest('installed_at')
            ->first();

        // Buscar GPS activo con esa placa en dispositivos
        $gps = GpsDevice::with('simCard')
            ->where('vehicle_plate', $plate)
            ->first();

        if (! $log && ! $gps) {
            return response()->json([
                'found' => false,
                'message' => 'No se encontró historial de instalación para la placa '.$plate.'.',
            ]);
        }

        $simWarning = null;

        if ($gps && ! $gps->simCard) {
            $simWarning = '⚠️ El GPS de esta placa NO tiene SIM Card asignada. Debes asignar una antes de proceder con la venta.';
        }

        return response()->json([
            'found' => true,
            'plate' => $plate,
            'log' => $log ? [
                'imei' => $log->imei,
                'vehicle_model' => $log->vehicle_model,
                'installed_at' => $log->installed_at?->format('d/m/Y'),
                'group' => $log->unified_group ?? $log->original_group,
            ] : null,
            'gps' => $gps ? [
                'id' => $gps->id,
                'imei' => $gps->imei,
                'brand' => $gps->brand,
                'model' => $gps->model,
                'status' => $gps->status,
                'iccid' => $gps->simCard?->iccid,
            ] : null,
            'sim_warning' => $simWarning,
        ]);
    }

    /**
     * Busca un GPS disponible por IMEI (stock o programado).
     * Rechaza si no tiene SIM Card asignada.
     */
    public function searchGps(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'imei' => ['required', 'string'],
        ]);

        $gps = GpsDevice::with('simCard')
            ->where('imei', strtoupper(trim($validated['imei'])))
            ->first();

        if (! $gps) {
            return response()->json(['status' => 'error', 'message' => 'GPS no encontrado.'], 404);
        }

        // Bloqueo estricto: no se puede vender sin ICCID
        if (! $gps->simCard) {
            return response()->json([
                'status' => 'error',
                'message' => 'Este GPS no tiene SIM Card asignada. Debes programarlo antes de venderlo.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $gps->id,
                'imei' => $gps->imei,
                'brand' => $gps->brand,
                'model' => $gps->model,
                'status' => $gps->status,
                'iccid' => $gps->simCard->iccid,
            ],
        ]);
    }

    /**
     * Autocomplete de IMEIs de GPS disponibles (con SIM asignada).
     */
    public function autocompleteGps(Request $request): JsonResponse
    {
        $q = $request->get('q', '');

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        // Solo GPS que tengan SIM asignada (requisito obligatorio de venta)
        $results = GpsDevice::whereNotNull('sim_card_id')
            ->where('imei', 'LIKE', '%'.$q.'%')
            ->limit(10)
            ->get(['id', 'imei', 'brand', 'model'])
            ->map(fn ($g) => [
                'value' => $g->imei,
                'text' => $g->imei.' ('.($g->brand ?? 'N/A').' '.($g->model ?? 'N/A').')',
            ]);

        return response()->json($results);
    }

    /**
     * Guarda la nueva venta y crea el cliente en el CRM.
     */
    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'tax_id' => ['nullable', 'string', 'max:30'],
            'referred_by' => ['nullable', 'integer', 'exists:users,id'],
            'vehicle_plate' => ['nullable', 'string', 'max:20'],
            'gps_device_id' => ['nullable', 'integer', 'exists:gps_devices,id'],
            'payment_promise_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'initial_status' => ['required', 'string'],
        ]);

        // Validar ICCID obligatorio si hay GPS seleccionado
        if (! empty($validated['gps_device_id'])) {
            $gps = GpsDevice::with('simCard')->findOrFail($validated['gps_device_id']);
            if (! $gps->simCard) {
                return back()->withErrors(['gps_device_id' => 'El GPS seleccionado no tiene SIM Card. Asigna una antes de proceder.'])->withInput();
            }
        }

        DB::beginTransaction();
        try {
            $client = Client::create([
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'whatsapp_number' => $validated['whatsapp_number'] ?? null,
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'] ?? null,
                'tax_id' => $validated['tax_id'] ?? null,
                'referred_by' => $validated['referred_by'] ?? null,
                'crm_status' => CrmStatus::from($validated['initial_status']),
                'payment_promise_date' => $validated['payment_promise_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'is_active' => true,
            ]);

            // Registrar el estado inicial en el historial
            $client->statusHistories()->create([
                'changed_by' => Auth::id(),
                'old_status' => null,
                'new_status' => $validated['initial_status'],
                'notes' => 'Creación de venta/prospecto.',
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()
                ->withErrors(['general' => 'Error al guardar: '.$e->getMessage()])
                ->withInput();
        }

        return redirect()
            ->route('crm.show', $client)
            ->with('success', 'Cliente creado en el CRM correctamente.');
    }
}
