<?php

namespace App\Http\Controllers;

use App\CrmStatus;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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

        // Clientes recientes con sus técnicos referidores y contratos/GPS para la placa
        $clients = Client::with(['referrer', 'contracts.gpsDevice'])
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
        // Garantizar que tenga credenciales generadas
        $client->generatePlatformCredentials();

        $client->load(['referrer', 'statusHistories.changer', 'payments.validator']);

        return view('pages.crm.show', [
            'title' => 'Seguimiento: '.$client->name,
            'client' => $client,
            'statuses' => CrmStatus::cases(),
        ]);
    }

    /**
     * Actualiza las credenciales de plataforma desde la vista de seguimiento.
     */
    public function updateCredentials(Request $request, Client $client): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'platform_username' => ['required', 'string', 'max:255'],
            'platform_password' => ['required', 'string', 'max:255'],
            'platform_company' => ['nullable', 'string', 'max:255'],
            'platform_code' => ['nullable', 'string', 'max:255'],
            'platform_url' => ['nullable', 'string', 'max:255'],
            'platform_pc_url' => ['nullable', 'string', 'max:255'],
            'platform_mobile_url' => ['nullable', 'string', 'max:255'],
        ]);

        $client->update($validated);

        return redirect()
            ->route('crm.show', $client)
            ->with('success', 'Credenciales de plataforma actualizadas correctamente.');
    }

    /**
     * Cambia el estado de un cliente en el embudo CRM.
     */
    public function changeStatus(Request $request, Client $client): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'crm_status' => ['required', 'string'],
            'payment_promise_date' => ['nullable', 'date'],
        ]);

        $newStatus = CrmStatus::from($validated['crm_status']);

        if (! empty($validated['payment_promise_date'])) {
            $client->payment_promise_date = $validated['payment_promise_date'];
        }

        $client->changeStatus($newStatus, Auth::id(), 'Cambio de estado desde la vista de seguimiento.');

        return redirect()
            ->route('crm.show', $client)
            ->with('success', 'Estado actualizado a: '.$newStatus->label());
    }

    /**
     * Registra una nueva observación en la bitácora del cliente.
     */
    public function addLog(Request $request, Client $client): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        $client->statusHistories()->create([
            'changed_by' => Auth::id(),
            'old_status' => $client->crm_status?->value,
            'new_status' => $client->crm_status?->value,
            'notes' => $validated['notes'],
        ]);

        return redirect()
            ->route('crm.show', $client)
            ->with('success', 'Observación registrada correctamente.');
    }

    /**
     * Devuelve los conteos actuales por estado (para el polling AJAX cada 5s).
     */
    public function counts(): \Illuminate\Http\JsonResponse
    {
        return response()->json($this->getStatusCounts());
    }

    /**
     * Envía una notificación de cobro / pago al cliente vía WhatsApp (Sin credenciales).
     */
    public function sendPaymentNotification(Client $client): \Illuminate\Http\JsonResponse
    {
        if (empty($client->whatsapp_number)) {
            return response()->json(['status' => 'error', 'message' => 'El cliente no tiene un número de WhatsApp registrado.'], 422);
        }

        // Buscar contrato activo
        $contract = $client->contracts()->where('status', 'active')->first();
        $today = now()->startOfDay();
        $amountFormat = $contract ? format_currency($contract->amount) : format_currency(0);

        if ($contract && $contract->next_payment_date) {
            $template = \App\Models\CrmTemplate::getRotative('contract_renewal')
                ?? \App\Models\CrmTemplate::where('category', 'contract_renewal')->first();

            $paymentDate = Carbon::parse($contract->next_payment_date)->startOfDay();

            if ($paymentDate->isSameDay($today)) {
                $contextPrefix = "⚠️ *RECORDATORIO DE PAGO HOY*\n\n";
            } elseif ($paymentDate->isPast()) {
                $contextPrefix = "🚨 *AVISO DE PAGO VENCIDO*\n\n";
            } else {
                $contextPrefix = "📅 *PRÓXIMO VENCIMIENTO DE CONTRATO*\n\n";
            }

            $baseMessage = $template ? $template->parse([
                'nombre' => $client->name,
                'monto' => $amountFormat,
                'fecha' => $contract->next_payment_date->format('d/m/Y'),
                'vehiculo' => $contract->gpsDevice?->vehicle_plate ?? 'tu unidad',
            ]) : "Hola {$client->name}, te recordamos que el pago de tu contrato por un monto de {$amountFormat} tiene como fecha límite el ".$contract->next_payment_date->format('d/m/Y').'.';

            $message = $contextPrefix.$baseMessage;
        } elseif ($client->crm_status === CrmStatus::PromesaPago && $client->payment_promise_date) {
            $template = \App\Models\CrmTemplate::getRotative('promise_followup')
                ?? \App\Models\CrmTemplate::where('category', 'promise_followup')->first();

            $baseMessage = $template ? $template->parse([
                'nombre' => $client->name,
                'monto' => $amountFormat,
                'fecha' => $client->payment_promise_date->format('d/m/Y'),
            ]) : "Hola {$client->name}, te recordamos el acuerdo de promesa de pago programado por un monto de {$amountFormat} para el ".$client->payment_promise_date->format('d/m/Y').'.';

            $message = "⚠️ *RECORDATORIO DE PROMESA DE PAGO*\n\n".$baseMessage;
        } else {
            $template = \App\Models\CrmTemplate::getRotative('payment_reminder')
                ?? \App\Models\CrmTemplate::where('category', 'payment_reminder')->first();

            $baseMessage = $template ? $template->parse([
                'nombre' => $client->name,
                'monto' => $amountFormat,
                'fecha' => $client->payment_promise_date?->format('d/m/Y') ?? now()->addDays(3)->format('d/m/Y'),
            ]) : "Hola {$client->name}, te recordamos que tienes un saldo pendiente de {$amountFormat} en tu cuenta. Te invitamos a regularizar tu pago lo antes posible.";

            $message = "🚨 *RECORDATORIO DE PAGO PENDIENTE*\n\n".$baseMessage;
        }

        try {
            // Despachar el Job para enviar el mensaje de WhatsApp inmediatamente
            \App\Jobs\SendWhatsappMessageJob::dispatch($client->whatsapp_number, $message);

            // Actualizar la fecha de último seguimiento
            $client->update(['last_followup_at' => now()]);

            return response()->json([
                'status' => 'success',
                'message' => 'Notificación de pago enviada correctamente a '.$client->whatsapp_number,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error al encolar la notificación: '.$e->getMessage(),
            ], 500);
        }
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
