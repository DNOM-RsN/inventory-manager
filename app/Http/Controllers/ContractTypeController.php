<?php

namespace App\Http\Controllers;

use App\Models\ContractType;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ContractTypeController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:contract_types.view', only: ['index', 'show']),
            new Middleware('can:contract_types.create', only: ['create', 'store']),
            new Middleware('can:contract_types.edit', only: ['edit', 'update']),
            new Middleware('can:contract_types.delete', only: ['destroy']),
        ];
    }

    public function index()
    {
        $contractTypes = ContractType::latest()->paginate(10);

        return view('pages.crm.planes.index', compact('contractTypes') + ['title' => 'Planes de Servicio']);
    }

    public function create()
    {
        return view('pages.crm.planes.create', ['title' => 'Nuevo Plan de Servicio']);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'billing_period_months' => 'required|integer|min:1',
        ]);

        ContractType::create($request->all());

        return redirect()->route('crm.planes.index')->with('success', 'Plan de servicio creado.');
    }

    public function edit(string $id)
    {
        $contractType = ContractType::findOrFail($id);

        return view('pages.crm.planes.edit', compact('contractType') + ['title' => 'Editar Plan de Servicio']);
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

        return redirect()->route('crm.planes.index')->with('success', 'Plan actualizado correctamente.');
    }

    public function destroy(string $id)
    {
        $contractType = ContractType::findOrFail($id);
        $contractType->delete();

        return redirect()->route('crm.planes.index')->with('success', 'Plan eliminado correctamente.');
    }
}
