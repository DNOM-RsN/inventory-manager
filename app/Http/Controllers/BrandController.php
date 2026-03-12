<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Brand;
use Yajra\DataTables\Facades\DataTables;

class BrandController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $brands = Brand::withCount('models');
            return DataTables::of($brands)
                ->addColumn('actions', function ($brand) {
                    return '<div class="flex justify-end gap-2">
                                <button onclick="editBrand('.$brand->id.', \''.$brand->name.'\', \''.$brand->type.'\', \''.$brand->description.'\')" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">
                                    <span class="material-symbols-outlined text-sm">edit</span>
                                </button>
                                <button onclick="deleteBrand('.$brand->id.')" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                                    <span class="material-symbols-outlined text-sm">delete</span>
                                </button>
                            </div>';
                })
                ->rawColumns(['actions'])
                ->make(true);
        }

        return view('pages.inventory.brands.index', ['title' => 'Gestión de Marcas']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:brands,name|max:255',
            'type' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        Brand::create($validated);

        return response()->json(['success' => 'Marca creada correctamente.']);
    }

    public function update(Request $request, Brand $brand)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:brands,name,' . $brand->id,
            'type' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $brand->update($validated);

        return response()->json(['success' => 'Marca actualizada correctamente.']);
    }

    public function destroy(Brand $brand)
    {
        if ($brand->models()->count() > 0) {
            return response()->json(['error' => 'No se puede eliminar la marca porque tiene modelos asociados.'], 422);
        }

        $brand->delete();

        return response()->json(['success' => 'Marca eliminada correctamente.']);
    }
}
