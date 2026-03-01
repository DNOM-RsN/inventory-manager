<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MaterialBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MaterialBatchController extends Controller
{
    public function index()
    {
        $batches = MaterialBatch::with('material')->latest()->get();
        return view('pages.materials.batches.index', compact('batches'));
    }

    public function create()
    {
        $materials = Material::orderBy('name')->get();
        return view('pages.materials.batches.create', compact('materials'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'material_id' => 'required|exists:materials,id',
            'name' => 'required|string|max:255',
            'quantity' => 'required|integer|min:1|max:999999999',
            'cost' => 'nullable|numeric|min:0|max:99999999.99',
            'received_at' => 'required|date',
        ]);

        try {
            DB::beginTransaction();

            // Create Batch
            $batch = MaterialBatch::create($validated);

            // Update Material Stock
            $material = Material::findOrFail($validated['material_id']);
            $material->increment('quantity', $validated['quantity']);

            DB::commit();

            return redirect()->route('material-batches.index')->with('success', 'Lote recibido exitosamente.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors(['error' => 'Error al registrar lote: ' . $e->getMessage()]);
        }
    }

    public function edit(MaterialBatch $materialBatch)
    {
        // Parameter binding name defaults to model name in camelCase
        $materials = Material::orderBy('name')->get();
        return view('pages.materials.batches.edit', compact('materialBatch', 'materials'));
    }

    public function update(Request $request, MaterialBatch $materialBatch)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'quantity' => 'required|integer|min:1|max:999999999',
            'cost' => 'nullable|numeric|min:0|max:99999999.99',
            'received_at' => 'required|date',
        ]);

        try {
            DB::beginTransaction();

            $oldQuantity = $materialBatch->quantity;
            $newQuantity = $validated['quantity'];
            $difference = $newQuantity - $oldQuantity;

            // Update Batch
            $materialBatch->update($validated);

            // Update Material Stock
            $material = $materialBatch->material;

            // Check if reducing stock would go below zero (optional safety, though difficult to enforce if stock was adjusted manually too)
            if ($difference < 0 && ($material->quantity + $difference) < 0) {
                throw new \Exception("No se puede reducir el lote porque el inventario actual sería negativo.");
            }

            if ($difference != 0) {
                if ($difference > 0) {
                    $material->increment('quantity', $difference);
                } else {
                    $material->decrement('quantity', abs($difference));
                }
            }

            DB::commit();

            return redirect()->route('material-batches.index')->with('success', 'Lote actualizado exitosamente.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(MaterialBatch $materialBatch)
    {
        try {
            DB::beginTransaction();

            $material = $materialBatch->material;

            // Safety Check: Can we remove this stock?
            if ($material->quantity < $materialBatch->quantity) {
                throw new \Exception("No se puede eliminar este lote porque parte de sus materiales ya han sido utilizados o distribuidos. (Stock actual: {$material->quantity}, Lote: {$materialBatch->quantity})");
            }

            // Decrement Stock
            $material->decrement('quantity', $materialBatch->quantity);

            // Delete Batch
            $materialBatch->delete();

            DB::commit();

            return redirect()->route('material-batches.index')->with('success', 'Lote eliminado y stock ajustado exitosamente.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
