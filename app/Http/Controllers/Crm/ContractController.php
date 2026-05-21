<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ClientContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContractController extends Controller
{
    /**
     * Display a listing of the contracts.
     */
    public function index()
    {
        $contracts = ClientContract::with(['client', 'contractType', 'gpsDevice'])->paginate(20);
        return view('pages.crm.contratos.index', [
            'title' => 'Contratos',
            'contracts' => $contracts,
        ]);
    }

    /**
     * Show the form for creating a new contract.
     */
    public function create()
    {
        $clients = \App\Models\Client::orderBy('name')->get(['id', 'name']);
        $types = \App\Models\ContractType::orderBy('name')->get(['id', 'name']);
        $gps = \App\Models\GpsDevice::orderBy('imei')->get(['id', 'imei']);
        return view('pages.crm.contratos.create', [
            'title' => 'Nuevo Contrato',
            'clients' => $clients,
            'types' => $types,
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
        $contractType = \App\Models\ContractType::findOrFail($validated['contract_type_id']);

        // Determine if the plan is a one‑time payment or recurring
        if ($contractType->payment_type !== 'unico') {
            // Calculate monthly amount based on total price and installment count
            $installments = $contractType->installments_count ?: 1;
            $monthlyAmount = $contractType->price / $installments;
            $validated['amount'] = $monthlyAmount;

            // Set the next payment date according to the billing period (months per cycle)
            $validated['next_payment_date'] = \Carbon\Carbon::parse($validated['start_date'])
                ->addMonths($contractType->billing_period_months)
                ->format('Y-m-d');
        }

        ClientContract::create($validated);
        return redirect()->route('crm.contratos.index')
            ->with('success', 'Contrato creado correctamente.');
    }

    /**
     * Display the specified contract.
     */
    public function show(ClientContract $contract)
    {
        $contract->load(['client', 'contractType', 'gpsDevice']);
        return view('pages.crm.contratos.show', [
            'title' => 'Detalle de Contrato',
            'contract' => $contract,
        ]);
    }

    /**
     * Show the form for editing the specified contract.
     */
    public function edit(ClientContract $contract)
    {
        $clients = \App\Models\Client::orderBy('name')->get(['id', 'name']);
        $types = \App\Models\ContractType::orderBy('name')->get(['id', 'name']);
        $gps = \App\Models\GpsDevice::orderBy('imei')->get(['id', 'imei']);
        return view('pages.crm.contratos.edit', [
            'title' => 'Editar Contrato',
            'contract' => $contract,
            'clients' => $clients,
            'types' => $types,
            'gpsDevices' => $gps,
        ]);
    }

    /**
     * Update the specified contract in storage.
     */
    public function update(Request $request, ClientContract $contract): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'contract_type_id' => ['required', 'exists:contract_types,id'],
            'gps_device_id' => ['nullable', 'exists:gps_devices,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'next_payment_date' => ['required', 'date'],
            'status' => ['required', 'string'],
        ]);
        $contract->update($validated);
        return redirect()->route('crm.contratos.show', $contract)
            ->with('success', 'Contrato actualizado correctamente.');
    }

    /**
     * Remove the specified contract from storage.
     */
    public function destroy(ClientContract $contract): RedirectResponse
    {
        $contract->delete();
        return redirect()->route('crm.contratos.index')
            ->with('success', 'Contrato eliminado.');
    }
}
