<?php


namespace App\Http\Controllers;

use App\Models\DistributionPoint;
use App\Models\Distribution;
use App\Models\DistributionItem;
use App\Models\DistributionDrop;
use App\Models\DistributionDropItem;
use App\Models\DistributionReturn;
use App\Models\GpsDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

        // Get authorized distribution points for transfers
        $authorizedPoints = DistributionPoint::authorized()
            ->where('id', '!=', $distributionPoint->id)
            ->get();

        return view('pages.inventory.distribution-points.show', compact('distributionPoint', 'activeGps', 'activeMaterials', 'drops', 'authorizedPoints'));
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

    public function massTransfer(Request $request, DistributionPoint $distributionPoint)
    {
        // Authorization check (Origin)
        // Solo los usuarios autorizados pueden realizar traslados
        if (!auth()->user()->isAdmin() && !auth()->user()->is_all_locations && !$distributionPoint->users->contains(auth()->id())) {
            return response()->json(['error' => 'No tienes permiso sobre la ubicación de origen.'], 403);
        }

        $request->validate([
            'type' => 'required|in:individual,box',
            'target_point_id' => 'required|exists:distribution_points,id',
            'gps_ids' => 'nullable|array',
            'gps_ids.*' => 'exists:gps_devices,id',
            'box_code' => 'nullable|string',
        ]);

        $targetPoint = DistributionPoint::findOrFail($request->target_point_id);

        // Authorization check (Destination)
        if (!auth()->user()->isAdmin() && !auth()->user()->is_all_locations && !$targetPoint->users->contains(auth()->id())) {
            return response()->json(['error' => 'No tienes permiso sobre la ubicación de destino.'], 403);
        }

        try {
            DB::beginTransaction();

            // Find valid GPS devices currently in this distribution point
            $inventory = $distributionPoint->getInventory();
            $activeGps = $inventory['gps'];

            $gpsIdsToMove = [];
            if ($request->type === 'individual') {
                $gpsIdsToMove = $request->gps_ids;
            } else {
                $boxCodeClean = trim(strtoupper($request->box_code));
                $gpsIdsToMove = $activeGps->filter(function($gps) use ($boxCodeClean) {
                    return trim(strtoupper($gps->box_code)) === $boxCodeClean;
                })->pluck('id')->toArray();
            }

            if (empty($gpsIdsToMove)) {
                return response()->json(['error' => 'No se encontraron equipos para trasladar en esta ubicación.'], 404);
            }

            // Create a pseudo-distribution for this transfer
            $distribution = Distribution::create([
                'user_id' => auth()->id(),
                'recipient_id' => auth()->id(),
                'destination' => "Traslado: {$distributionPoint->name} -> {$targetPoint->name}",
                'type' => 'Traslado Interno',
                'notes' => 'Generado por traslado masivo entre ubicaciones.',
                'status' => 'distributed'
            ]);

            // Create a drop for the target point
            $targetDrop = $distribution->drops()->create([
                'distribution_point_id' => $targetPoint->id,
                'location_name' => $targetPoint->name,
                'verification_code' => strtoupper(Str::random(8)),
                'status' => 'delivered',
                'confirmed_at' => now(),
            ]);

            $movedCount = 0;
            foreach ($gpsIdsToMove as $gpsId) {
                // 1. Find the active Drop Item for this GPS at THIS point
                $dropItem = DistributionDropItem::whereHas('drop', function($q) use ($distributionPoint) {
                        $q->where('distribution_point_id', $distributionPoint->id);
                    })
                    ->whereHas('distributionItem', function($q) use ($gpsId) {
                        $q->where('itemable_id', $gpsId)->where('itemable_type', GpsDevice::class);
                    })
                    // Ensure it's not already returned in THAT drop
                    ->whereDoesntHave('drop.returns', function($q) use ($gpsId) {
                        $q->where('item_id', $gpsId)->where('type', 'gps');
                    })
                    ->latest()
                    ->first();

                if (!$dropItem) continue;

                // 2. Register Return from source point
                DistributionReturn::create([
                    'distribution_drop_id' => $dropItem->distribution_drop_id,
                    'type' => 'gps',
                    'item_id' => $gpsId,
                    'quantity' => 1,
                    'reason' => 'traslado',
                    'notes' => 'Traslado masivo a ' . $targetPoint->name,
                    'confirmed_at' => now(),
                ]);

                // 3. Register Drop at target point
                $distItem = $distribution->items()->create([
                    'itemable_id' => $gpsId,
                    'itemable_type' => GpsDevice::class,
                    'quantity' => 1,
                ]);

                $targetDrop->dropItems()->create([
                    'distribution_item_id' => $distItem->id,
                    'quantity' => 1,
                ]);

                $movedCount++;
            }

            DB::commit();

            return response()->json([
                'success' => "Se han trasladado {$movedCount} equipos exitosamente a {$targetPoint->name}."
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al procesar el traslado: ' . $e->getMessage()], 500);
        }
    }
}
