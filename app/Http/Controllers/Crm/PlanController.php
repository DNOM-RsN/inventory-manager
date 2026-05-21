<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ContractType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

class PlanController extends Controller
{
    /**
     * Display a listing of the service plans.
     */
    public function index()
    {
        $contractTypes = ContractType::paginate(10);
        return view('pages.crm.planes.index', ['title' => 'Planes de Servicio', 'contractTypes' => $contractTypes]);
    }

    /**
     * Show the form for creating a new plan.
     */
    public function create()
    {
        return view('pages.crm.planes.create', ['title' => 'Crear Plan']);
    }

    /**
     * Store a newly created plan in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            // Add validation rules as needed
        ]);
        ContractType::create($validated);
        return redirect()->route('crm.planes.index')->with('success', 'Plan creado correctamente.');
    }

    /**
     * Display the specified plan.
     */
    public function show(ContractType $plan)
    {
        return view('pages.crm.planes.show', ['title' => 'Detalle del Plan', 'plan' => $plan]);
    }

    /**
     * Show the form for editing the specified plan.
     */
    public function edit(ContractType $plan)
    {
        return view('pages.crm.planes.edit', ['title' => 'Editar Plan', 'plan' => $plan]);
    }

    /**
     * Update the specified plan in storage.
     */
    public function update(Request $request, ContractType $plan)
    {
        $validated = $request->validate([
            // Add validation rules as needed
        ]);
        $plan->update($validated);
        return redirect()->route('crm.planes.show', $plan)->with('success', 'Plan actualizado correctamente.');
    }

    /**
     * Remove the specified plan from storage.
     */
    public function destroy(ContractType $plan)
    {
        $plan->delete();
        return redirect()->route('crm.planes.index')->with('success', 'Plan eliminado.');
    }
}
?>
