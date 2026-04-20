<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MaterialController extends Controller
{
    public function index()
    {
        $materials = Material::latest()->get();

        return view('pages.materials.index', compact('materials') + ['title' => 'Inventario de Materiales']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'image' => 'nullable|image|max:10240', // 10MB Max
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('materials', 'public');
            $validated['image_path'] = $path;
        }

        Material::create($validated);

        return redirect()->route('materials.index')->with('success', 'Material created successfully.');
    }

    public function update(Request $request, Material $material)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'image' => 'nullable|image|max:10240',
        ]);

        if ($request->hasFile('image')) {
            // Delete old image
            if (! empty($material->image_path)) {
                Storage::disk('public')->delete($material->image_path);
            }

            $path = $request->file('image')->store('materials', 'public');
            $validated['image_path'] = $path;
        }

        $material->update($validated);

        return redirect()->route('materials.index')->with('success', 'Material updated successfully.');
    }

    public function destroy(Material $material)
    {
        //DB QUE NO SE ELIMINE SI HAY DISTRIBUCIONES
        $hasDistributed = \App\Models\DistributionItem::where('itemable_type', \App\Models\Material::class)
            ->where('itemable_id', $material->id)
            ->exists();

        if ($hasDistributed) {
            return redirect()->route('materials.index')->with('error', 'No se puede eliminar el material porque ya ha sido asignado a una distribución activa u obsoleta.');
        }

        if (! empty($material->image_path)) {
            Storage::disk('public')->delete($material->image_path);
        }

        $material->delete();

        return redirect()->route('materials.index')->with('success', 'Material deleted successfully.');
    }
}
