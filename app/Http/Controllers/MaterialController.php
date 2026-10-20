<?php

namespace App\Http\Controllers;

use App\Models\DistributionItem;
use App\Models\Material;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MaterialController extends Controller
{
    public function index()
    {
        return view('pages.materials.index', ['title' => 'Inventario de Materiales']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:materials,name',
            'description' => 'required|string',
            'image' => 'nullable|image|max:10240', // 10MB Max
        ]);

        if ($request->hasFile('image')) {
            $extension = $request->file('image')->getClientOriginalExtension() ?: 'jpg';
            $filename = Str::slug($request->input('name')).'.'.$extension;
            $validated['image_path'] = app(MediaService::class)->savePublicly(
                $request->file('image'),
                'images/materials',
                $filename
            );
        }

        Material::create($validated);

        return redirect()->route('materials.index')->with('success', 'Material created successfully.');
    }

    public function update(Request $request, Material $material)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:materials,name,'.$material->id,
            'description' => 'required|string',
            'image' => 'nullable|image|max:10240',
        ]);

        if ($request->hasFile('image')) {
            if (! empty($material->image_path)) {
                app(MediaService::class)->deleteIfExists($material->image_path);
            }

            $extension = $request->file('image')->getClientOriginalExtension() ?: 'jpg';
            $filename = Str::slug($request->input('name')).'.'.$extension;
            $validated['image_path'] = app(MediaService::class)->savePublicly(
                $request->file('image'),
                'images/materials',
                $filename
            );
        }

        $material->update($validated);

        return redirect()->route('materials.index')->with('success', 'Material updated successfully.');
    }

    public function destroy(Material $material)
    {
        // DB QUE NO SE ELIMINE SI HAY DISTRIBUCIONES
        $hasDistributed = DistributionItem::where('itemable_type', Material::class)
            ->where('itemable_id', $material->id)
            ->exists();

        if ($hasDistributed) {
            return redirect()->route('materials.index')->with('error', 'No se puede eliminar el material porque ya ha sido asignado a una distribución activa u obsoleta.');
        }

        if (! empty($material->image_path)) {
            app(MediaService::class)->deleteIfExists($material->image_path);
        }

        $material->delete();

        return redirect()->route('materials.index')->with('success', 'Material deleted successfully.');
    }
}
