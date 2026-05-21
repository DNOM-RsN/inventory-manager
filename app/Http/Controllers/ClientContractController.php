<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientContract;
use App\Models\ContractType;
use Illuminate\Http\Request;

class ClientContractController extends Controller
{
    public function index()
    {
        $contracts = ClientContract::with(['client', 'contractType'])->latest()->paginate(15);

        return view('pages.crm.contratos.index', compact('contracts') + ['title' => 'Gestión de Contratos']);
    }

    public function create()
    {
        $clients = Client::orderBy('name')->get();
        $plans = ContractType::where('is_active', true)->get();

        return view('pages.crm.contratos.create', compact('clients', 'plans') + ['title' => 'Nuevo Contrato']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'contract_type_id' => 'required|exists:contract_types,id',
            'start_date' => 'required|date',
            'amount' => 'required|numeric|min:0',
            'status' => 'required|string',
            'notes' => 'nullable|string',
        ]);

        // Calcular próxima fecha de pago basada en el plan
        $plan = ContractType::find($validated['contract_type_id']);
        $validated['next_payment_date'] = \Carbon\Carbon::parse($validated['start_date'])->addMonths($plan->billing_period_months);

        ClientContract::create($validated);

        return redirect()->route('crm.contratos.index')->with('success', 'Contrato registrado correctamente.');
    }

    public function show(ClientContract $contrato)
    {
        $contrato->load(['client', 'contractType', 'gpsDevice']);

        return view('pages.crm.contratos.show', compact('contrato') + ['title' => 'Detalle de Contrato']);
    }

    public function edit(ClientContract $contrato)
    {
        $clients = Client::orderBy('name')->get();
        $plans = ContractType::all();

        return view('pages.crm.contratos.edit', compact('contrato', 'clients', 'plans') + ['title' => 'Editar Contrato']);
    }

    public function update(Request $request, ClientContract $contrato)
    {
        $validated = $request->validate([
            'status' => 'required|string',
            'amount' => 'required|numeric|min:0',
            'next_payment_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $contrato->update($validated);

        return redirect()->route('crm.contratos.index')->with('success', 'Contrato actualizado.');
    }

    public function destroy(ClientContract $contrato)
    {
        $contrato->delete();

        return redirect()->route('crm.contratos.index')->with('success', 'Contrato eliminado.');
    }
}
