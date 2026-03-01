<?php


namespace App\Http\Controllers;

use App\Models\DistributionPoint;
use Illuminate\Http\Request;

class DistributionPointController extends Controller
{
    public function index()
    {
        $points = DistributionPoint::authorized()->latest()->get();

        foreach ($points as $point) {
            $inventory = $point->getInventory();
            $point->active_gps = $inventory['gps'];
            $point->active_materials = $inventory['materials'];
        }

        return view('pages.inventory.distribution-points.index', compact('points'));
    }

    public function create()
    {
        return view('pages.inventory.distribution-points.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'contact_name' => 'nullable|string|max:255',
            'contact_phone' => 'nullable|string|max:20',
        ]);

        DistributionPoint::create($request->all());

        return redirect()->route('distribution-points.index')
            ->with('success', 'Ubicación registrada exitosamente.');
    }

    public function show(DistributionPoint $distributionPoint)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->is_all_locations && !$distributionPoint->users->contains(auth()->id())) {
            abort(403, 'No tienes permiso para ver esta ubicación.');
        }

        $inventory = $distributionPoint->getInventory();
        $activeGps = $inventory['gps'];
        $activeMaterials = $inventory['materials'];

        // Get dispatch history
        $drops = $distributionPoint->drops()->with(['dropItems.distributionItem.itemable', 'returns'])->latest()->get();

        return view('pages.inventory.distribution-points.show', compact('distributionPoint', 'activeGps', 'activeMaterials', 'drops'));
    }

    public function edit(DistributionPoint $distributionPoint)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->is_all_locations && !$distributionPoint->users->contains(auth()->id())) {
            abort(403, 'No tienes permiso para editar esta ubicación.');
        }

        return view('pages.inventory.distribution-points.edit', compact('distributionPoint'));
    }

    public function update(Request $request, DistributionPoint $distributionPoint)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->is_all_locations && !$distributionPoint->users->contains(auth()->id())) {
            abort(403, 'No tienes permiso para actualizar esta ubicación.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
        ]);

        $distributionPoint->update($request->all());

        return redirect()->route('distribution-points.index')
            ->with('success', 'Ubicación actualizada correctamente.');
    }

    public function destroy(DistributionPoint $distributionPoint)
    {
        if (!auth()->user()->isAdmin() && !auth()->user()->is_all_locations && !$distributionPoint->users->contains(auth()->id())) {
            abort(403, 'No tienes permiso para eliminar esta ubicación.');
        }

        // Check for dependencies? Drops.
        if ($distributionPoint->drops()->exists()) {
            return back()->with('error', 'No se puede eliminar porque tiene entregas asociadas.');
        }

        $distributionPoint->delete();
        return redirect()->route('distribution-points.index')
            ->with('success', 'Ubicación eliminada.');
    }
}
