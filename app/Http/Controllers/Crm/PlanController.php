<?php

namespace App\Http\Controllers\Crm;

use App\Events\PlanCreated;
use App\Events\PlanDeleted;
use App\Events\PlanUpdated;
use App\Http\Controllers\Controller;
use App\Models\ContractType;
use Illuminate\Http\Request;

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
        $plan = ContractType::create($validated);

        // Fire plan created event
        event(new PlanCreated($plan));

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
        // Get original values for comparison
        $original = $plan->getOriginal();

        $validated = $request->validate([
            // Add validation rules as needed
        ]);
        $plan->update($validated);

        // Determine what changed
        $changes = array_diff_assoc($validated, $original);

        // Fire plan updated event
        event(new PlanUpdated($plan, $changes));

        return redirect()->route('crm.planes.show', $plan)->with('success', 'Plan actualizado correctamente.');
    }

    /**
     * Remove the specified plan from storage.
     */
    public function destroy(ContractType $plan)
    {
        $planName = $plan->name;
        $planId = $plan->id;

        $plan->delete();

        // Fire plan deleted event
        event(new PlanDeleted($planName, $planId));

        return redirect()->route('crm.planes.index')->with('success', 'Plan eliminado.');
    }
}
