<?php

namespace App\Http\Controllers\Crm;

use App\CrmStatus;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientContract;
use App\Models\ContractType;
use App\Models\GpsDevice;
use App\Models\Payment;
use App\Models\SimCard;
use App\Services\MediaService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContractController extends Controller
{
    /**
     * Display a listing of the contracts.
     */
    public function index(Request $request)
    {
        return redirect()->route('crm.index');
    }

    /**
     * Show the form for creating a new contract.
     */
    public function create()
    {
        $clients = Client::orderBy('name')->get(['id', 'name']);
        $types = ContractType::orderBy('name')->get(['id', 'name', 'price', 'billing_period_months']);
        $gps = GpsDevice::orderBy('imei')->get(['id', 'imei']);

        return view('pages.crm.contratos.create', [
            'title' => 'Nuevo Contrato',
            'clients' => $clients,
            'types' => $types,
            'plans' => $types,
            'gpsDevices' => $gps,
        ]);
    }

    /**
     * Store a newly created contract in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'contract_type_id' => ['required', 'exists:contract_types,id'],
            'gps_device_id' => ['nullable', 'exists:gps_devices,id'],
            // 'amount' will be calculated for recurring plans
            'start_date' => ['required', 'date'],
            'next_payment_date' => ['required', 'date'],
            'status' => ['required', 'string'],
        ]);

        // Retrieve the selected contract type
        $contractType = ContractType::findOrFail($validated['contract_type_id']);

        // Determine if the plan is a one‑time payment or recurring
        if ($contractType->payment_type !== 'unico') {
            // Calculate monthly amount based on total price and installment count
            $installments = $contractType->installments_count ?: 1;
            $monthlyAmount = $contractType->price / $installments;
            $validated['amount'] = $monthlyAmount;

            // Set the next payment date according to the billing period (months per cycle)
            $validated['next_payment_date'] = Carbon::parse($validated['start_date'])
                ->addMonths((int) $contractType->billing_period_months)
                ->format('Y-m-d');
        }

        ClientContract::create($validated);

        return redirect()->route('crm.contratos.index')
            ->with('success', 'Contrato creado correctamente.');
    }

    /**
     * Display the specified contract.
     */
    public function show(ClientContract $contrato)
    {
        $contrato->load(['client', 'contractType', 'gpsDevice']);

        return view('pages.crm.contratos.show', [
            'title' => 'Detalle de Contrato',
            'contrato' => $contrato,
        ]);
    }

    /**
     * Show the form for editing the specified contract.
     */
    public function edit(ClientContract $contrato)
    {
        $clients = Client::orderBy('name')->get(['id', 'name']);
        $types = ContractType::orderBy('name')->get(['id', 'name']);
        $gps = GpsDevice::orderBy('imei')->get(['id', 'imei']);

        return view('pages.crm.contratos.edit', [
            'title' => 'Editar Contrato',
            'contrato' => $contrato,
            'clients' => $clients,
            'types' => $types,
            'gpsDevices' => $gps,
        ]);
    }

    /**
     * Update the specified contract in storage.
     */
    public function update(Request $request, ClientContract $contrato): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'exists:clients,id'],
            'contract_type_id' => ['nullable', 'exists:contract_types,id'],
            'gps_device_id' => ['nullable', 'exists:gps_devices,id'],
            'crm_external_device_id' => ['nullable', 'exists:crm_external_devices,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'next_payment_date' => ['required', 'date'],
            'status' => ['required', 'string', 'in:active,suspended,cancelled'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['client_id'] = $validated['client_id'] ?? $contrato->client_id;
        $validated['contract_type_id'] = $validated['contract_type_id'] ?? $contrato->contract_type_id;
        $validated['start_date'] = $validated['start_date'] ?? $contrato->start_date;

        $contrato->update($validated);

        return redirect()->route('crm.contratos.show', $contrato)
            ->with('success', 'Contrato actualizado correctamente.');
    }

    /**
     * Remove the specified contract from storage.
     */
    public function destroy(ClientContract $contrato): RedirectResponse
    {
        $contrato->delete();

        return redirect()->route('crm.contratos.index')
            ->with('success', 'Contrato eliminado.');
    }

    /**
     * Show the contract renewal form.
     */
    public function renew(ClientContract $contrato)
    {
        $types = ContractType::orderBy('name')->get(['id', 'name', 'price', 'billing_period_months']);

        return view('pages.crm.contratos.renew', [
            'title' => 'Renovar Contrato',
            'contrato' => $contrato,
            'types' => $types,
        ]);
    }

    /**
     * Process the contract renewal.
     */
    public function postRenew(Request $request, ClientContract $contrato): RedirectResponse
    {
        $validated = $request->validate([
            'contract_type_id' => ['required', 'exists:contract_types,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'next_payment_date' => ['nullable', 'date'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date'],

            // Pago inmediato
            'immediate_payment' => ['nullable', 'string'],
            'payment_method' => ['nullable', 'string', 'max:255'],
            'voucher' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'invoice_number' => ['nullable', 'string', 'max:255'],
            'invoice_date' => ['nullable', 'date'],
            'invoice_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'payment_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $contractType = ContractType::findOrFail($validated['contract_type_id']);
        $months = (int) ($contractType->billing_period_months ?: 1);
        $startDate = Carbon::parse($validated['start_date']);
        $periodStart = ! empty($validated['period_start']) ? Carbon::parse($validated['period_start']) : $startDate;
        $periodEnd = ! empty($validated['period_end']) ? Carbon::parse($validated['period_end']) : (! empty($validated['next_payment_date']) ? Carbon::parse($validated['next_payment_date']) : $startDate->copy()->addMonths($months));
        $newPaymentDate = $periodEnd->format('Y-m-d');

        $isPaidImmediately = $request->boolean('immediate_payment');

        // Determinar fecha de próximo cobro en el contrato
        $contractNextPaymentDate = $isPaidImmediately ? $newPaymentDate : $validated['start_date'];

        $contractUpdates = [
            'contract_type_id' => $validated['contract_type_id'],
            'amount' => $validated['amount'],
            'start_date' => $validated['start_date'],
            'next_payment_date' => $contractNextPaymentDate,
            'status' => 'active',
        ];

        if ($isPaidImmediately && ! empty($validated['invoice_number'])) {
            $contractUpdates['last_invoiced_at'] = $validated['invoice_date'] ? Carbon::parse($validated['invoice_date']) : now();
        }

        $contrato->update($contractUpdates);

        $client = $contrato->client;
        $plate = $contrato->gpsDevice?->vehicle_plate ?: ($contrato->externalDevice?->vehicle_plate ?: 'N/A');

        // Registrar el pago
        if ($isPaidImmediately) {
            $mediaService = app(MediaService::class);
            $voucherPath = null;
            if ($request->hasFile('voucher')) {
                $voucherPath = $mediaService->savePublicly($request->file('voucher'), 'vouchers');
            }

            $invoicePath = null;
            if ($request->hasFile('invoice_file')) {
                $invoicePath = $mediaService->savePublicly($request->file('invoice_file'), 'invoices');
            }

            if (! $invoicePath && $voucherPath && ! empty($validated['invoice_number'])) {
                $invoicePath = $voucherPath;
            } elseif (! $voucherPath && $invoicePath) {
                $voucherPath = $invoicePath;
            }

            $totalAmount = (float) $validated['amount'];
            $subtotal = ! empty($validated['invoice_number']) ? round($totalAmount / 1.15, 2) : $totalAmount;
            $taxAmount = ! empty($validated['invoice_number']) ? round($totalAmount - $subtotal, 2) : 0;

            Payment::create([
                'client_id' => $client->id,
                'client_contract_id' => $contrato->id,
                'client_name' => $client->name,
                'vehicle_plate' => $plate,
                'plan_name' => $contractType->name,
                'validated_by' => Auth::id(),
                'amount' => $totalAmount,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'status' => 'validated',
                'voucher_path' => $voucherPath,
                'payment_method' => $request->payment_method ?: 'transferencia',
                'invoice_number' => $request->invoice_number,
                'invoice_path' => $invoicePath,
                'invoice_date' => $validated['invoice_date'] ?? ($request->filled('invoice_number') ? now() : null),
                'notes' => $request->payment_notes,
                'period' => 'Renovación '.$startDate->format('m/Y'),
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'due_date' => $validated['start_date'],
                'validated_at' => now(),
            ]);

            $notes = 'Contrato RENOVADO y PAGADO de un solo con plan '.$contractType->name.' (Monto: '.app_setting('currency_symbol', 'L.').' '.number_format($validated['amount'], 2).').';
            if ($request->payment_method) {
                $notes .= ' Método: '.ucfirst($request->payment_method).'.';
            }
            if ($request->invoice_number) {
                $notes .= ' Factura N° '.$request->invoice_number.'.';
                if (! empty($validated['invoice_date'])) {
                    $notes .= ' [Emisión: '.Carbon::parse($validated['invoice_date'])->format('d/m/Y').'].';
                }
            }
            $notes .= ' Cobertura: '.$periodStart->format('d/m/Y').' al '.$periodEnd->format('d/m/Y').'.';
            $notes .= ' Próximo cobro: '.$periodEnd->format('d/m/Y').'.';
        } else {
            // Generar pago pendiente
            Payment::create([
                'client_id' => $client->id,
                'client_contract_id' => $contrato->id,
                'client_name' => $client->name,
                'vehicle_plate' => $plate,
                'plan_name' => $contractType->name,
                'amount' => $validated['amount'],
                'status' => 'pendiente',
                'period' => 'Renovación '.Carbon::parse($validated['start_date'])->format('m/Y'),
                'due_date' => $validated['start_date'],
            ]);

            $notes = 'Contrato RENOVADO (Pago Pendiente) con plan '.$contractType->name.' (Monto: '.app_setting('currency_symbol', 'L.').' '.number_format($validated['amount'], 2).'). Próximo cobro: '.Carbon::parse($validated['start_date'])->format('d/m/Y').'.';
        }

        // Log renewal in bitacora
        $client->statusHistories()->create([
            'client_contract_id' => $contrato->id,
            'changed_by' => Auth::id(),
            'old_status' => $client->crm_status?->value,
            'new_status' => CrmStatus::Entregado->value,
            'notes' => $notes,
        ]);

        $client->update(['crm_status' => CrmStatus::Entregado]);

        return redirect()->route('crm.contratos.index')
            ->with('success', 'Contrato renovado correctamente.');
    }

    /**
     * Cancel the contract (Dar de baja).
     */
    public function cancel(Request $request, ClientContract $contrato): RedirectResponse
    {
        $contrato->update([
            'status' => 'cancelled',
        ]);

        $client = $contrato->client;

        // Verificar si el cliente tiene otros contratos activos antes de cambiar su estatus a No Interesado
        $hasActiveContracts = $client->contracts()->where('status', 'active')->exists();
        if (! $hasActiveContracts) {
            $client->update([
                'crm_status' => CrmStatus::NoInteresado,
                'platform_username' => null,
                'platform_password' => null,
            ]);
        }

        $gpsInfo = '';
        // Liberar el GPS
        if ($contrato->gps_device_id) {
            $gps = GpsDevice::find($contrato->gps_device_id);
            if ($gps) {
                $gpsInfo = " (GPS IMEI: {$gps->imei})";
                $gps->update([
                    'status' => 'stock',
                ]);

                // Si el GPS tiene una SIM vinculada, liberarla también
                if ($gps->sim_card_id) {
                    $sim = SimCard::find($gps->sim_card_id);
                    if ($sim) {
                        $sim->update([
                            'sim_status' => 'stock',
                        ]);
                    }
                }
            }
        }

        // Registrar la baja en la bitácora
        $client->statusHistories()->create([
            'client_contract_id' => $contrato->id,
            'changed_by' => Auth::id(),
            'old_status' => $client->crm_status?->value,
            'new_status' => $hasActiveContracts ? $client->crm_status->value : CrmStatus::NoInteresado->value,
            'notes' => 'Contrato cancelado (DADO DE BAJA) voluntariamente por el cliente'.$gpsInfo.'.',
        ]);

        // Cancelar cobros pendientes futuros SÓLO de este contrato
        $contrato->payments()->where('status', 'pendiente')->update([
            'status' => 'rechazado',
            'notes' => 'Cancelado por baja de servicio.',
        ]);

        return redirect()->back()
            ->with('success', 'El contrato ha sido cancelado (dado de baja) correctamente y se han liberado los equipos.');
    }
}
