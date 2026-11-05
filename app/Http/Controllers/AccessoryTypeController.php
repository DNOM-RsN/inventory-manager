<?php

namespace App\Http\Controllers;

use App\Models\AccessoryType;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AccessoryTypeController extends Controller
{
    public function index()
    {
        return view('pages.accessories.types.index', ['title' => 'Maestro de Accesorios']);
    }

    public function create()
    {
        return view('pages.accessories.types.create', ['title' => 'Crear Tipo de Accesorio']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:accessory_types,name',
            'description' => 'nullable|string',
            'image' => 'nullable|image|max:10240', // 10MB Max
        ]);

        if ($request->hasFile('image')) {
            $extension = $request->file('image')->getClientOriginalExtension() ?: 'jpg';
            $filename = Str::slug($request->input('name')).'.'.$extension;
            $validated['image_path'] = app(MediaService::class)->savePublicly(
                $request->file('image'),
                'images/accessory_types',
                $filename
            );
        }

        AccessoryType::create($validated);

        return redirect()->route('accessory-types.index')->with('success', 'Tipo de accesorio creado exitosamente.');
    }

    public function edit(AccessoryType $accessoryType)
    {
        return view('pages.accessories.types.edit', [
            'title' => 'Editar Tipo de Accesorio',
            'accessoryType' => $accessoryType,
        ]);
    }

    public function update(Request $request, AccessoryType $accessoryType)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:accessory_types,name,'.$accessoryType->id,
            'description' => 'nullable|string',
            'image' => 'nullable|image|max:10240',
        ]);

        if ($request->hasFile('image')) {
            if (! empty($accessoryType->image_path)) {
                app(MediaService::class)->deleteIfExists($accessoryType->image_path);
            }

            $extension = $request->file('image')->getClientOriginalExtension() ?: 'jpg';
            $filename = Str::slug($request->input('name')).'.'.$extension;
            $validated['image_path'] = app(MediaService::class)->savePublicly(
                $request->file('image'),
                'images/accessory_types',
                $filename
            );
        }

        $accessoryType->update($validated);

        return redirect()->route('accessory-types.index')->with('success', 'Tipo de accesorio actualizado exitosamente.');
    }

    public function destroy(AccessoryType $accessoryType)
    {
        if ($accessoryType->batches()->exists() || $accessoryType->accessories()->exists()) {
            return redirect()->route('accessory-types.index')->with('error', 'No se puede eliminar porque existen lotes o accesorios vinculados a este tipo.');
        }

        if (! empty($accessoryType->image_path)) {
            app(MediaService::class)->deleteIfExists($accessoryType->image_path);
        }

        $accessoryType->delete();

        return redirect()->route('accessory-types.index')->with('success', 'Tipo de accesorio eliminado exitosamente.');
    }
}
