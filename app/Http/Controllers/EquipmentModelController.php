<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\EquipmentModel;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class EquipmentModelController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $models = EquipmentModel::with('brand')->withCount('gpsDevices');

            return DataTables::of($models)
                ->addColumn('brand_name', function ($model) {
                    return $model->brand ? $model->brand->name : 'N/A';
                })
                ->addColumn('actions', function ($model) {
                    return '<div class="flex justify-end gap-2">
                                <button onclick="editModel('.$model->id.', \''.$model->name.'\', '.$model->brand_id.')" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">
                                    <span class="material-symbols-outlined text-sm">edit</span>
                                </button>
                                <button onclick="deleteModel('.$model->id.')" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                                    <span class="material-symbols-outlined text-sm">delete</span>
                                </button>
                            </div>';
                })
                ->rawColumns(['actions'])
                ->make(true);
        }

        $brands = Brand::orderBy('name')->get();

        return view('pages.inventory.models.index', [
            'title' => 'Gestión de Modelos',
            'brands' => $brands,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'brand_id' => 'required|exists:brands,id',
            'name' => 'required|string|max:255',
            'specifications' => 'nullable|array',
        ]);

        EquipmentModel::create($validated);

        return response()->json(['success' => 'Modelo creado correctamente.']);
    }

    public function update(Request $request, EquipmentModel $equipmentModel)
    {
        $validated = $request->validate([
            'brand_id' => 'required|exists:brands,id',
            'name' => 'required|string|max:255',
            'specifications' => 'nullable|array',
        ]);

        $equipmentModel->update($validated);

        return response()->json(['success' => 'Modelo actualizado correctamente.']);
    }

    public function destroy(EquipmentModel $equipmentModel)
    {
        if ($equipmentModel->gpsDevices()->count() > 0 || $equipmentModel->gpsBatches()->count() > 0) {
            return response()->json(['error' => 'No se puede eliminar el modelo porque tiene dispositivos o lotes asociados.'], 422);
        }

        $equipmentModel->delete();

        return response()->json(['success' => 'Modelo eliminado correctamente.']);
    }
}
