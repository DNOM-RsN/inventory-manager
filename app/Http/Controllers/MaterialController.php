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
            $file = $request->file('image');
            if ($file->isValid()) {
                $filename = $file->hashName();
                $targetDir = storage_path('app/public/materials');

                if (!file_exists($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }

                $file->move($targetDir, $filename);
                $validated['image_path'] = 'materials/' . $filename;
            }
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
            if (!empty($material->image_path)) {
                Storage::disk('public')->delete($material->image_path);
            }

            $file = $request->file('image');
            if ($file->isValid()) {
                $filename = $file->hashName();
                $targetDir = storage_path('app/public/materials');

                if (!file_exists($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }

                $file->move($targetDir, $filename);
                $validated['image_path'] = 'materials/' . $filename;
            }
        }

        $material->update($validated);

        return redirect()->route('materials.index')->with('success', 'Material updated successfully.');
    }

    public function destroy(Material $material)
    {
        if (!empty($material->image_path)) {
            Storage::disk('public')->delete($material->image_path);
        }

        $material->delete();

        return redirect()->route('materials.index')->with('success', 'Material deleted successfully.');
    }
}
