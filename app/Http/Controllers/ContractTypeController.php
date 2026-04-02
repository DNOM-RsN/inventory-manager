<?php

namespace App\Http\Controllers;

use App\Models\ContractType;
use Illuminate\Http\Request;

class ContractTypeController extends Controller
{
    public function index()
    {
        $contractTypes = ContractType::latest()->paginate(10);

        return view('pages.contract-types.index', compact('contractTypes') + ['title' => 'Tipos de Contrato']);
    }

    public function create()
    {
        return view('pages.contract-types.create', ['title' => 'Nuevo Tipo de Contrato']);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'billing_period_months' => 'required|integer|min:1',
        ]);

        ContractType::create($request->all());

        return redirect()->route('contract-types.index')->with('success', 'Tipo de contrato creado.');
    }

    public function edit(string $id)
    {
        $contractType = ContractType::findOrFail($id);

        return view('pages.contract-types.edit', compact('contractType') + ['title' => 'Editar Tipo de Contrato']);
    }

    public function update(Request $request, string $id)
    {
        $contractType = ContractType::findOrFail($id);
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'billing_period_months' => 'required|integer|min:1',
        ]);

        $contractType->update($request->all());

        return redirect()->route('contract-types.index')->with('success', 'Actualizado correctamente.');
    }

    public function destroy(string $id)
    {
        $contractType = ContractType::findOrFail($id);
        $contractType->delete();

        return redirect()->route('contract-types.index')->with('success', 'Eliminado correctamente.');
    }
}
