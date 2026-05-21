<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Brand;
use App\Models\EquipmentModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class EquipmentModelController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $models = EquipmentModel::with('brand')->withCount('gpsDevices');

            return DataTables::of($models)
                ->addColumn('brand_name', fn ($m) => $m->brand?->name ?? 'N/A')
                ->addColumn('sale_price_formatted', fn ($m) => $m->sale_price
                    ? $this->currencySymbol().' '.number_format($m->sale_price, 2)
                    : '—'
                )
                ->addColumn('image_url', fn ($m) => $m->image_path ? url($m->image_path) : null)
                ->make(true);
        }

        $brands = Brand::orderBy('name')->get();
        $settings = Cache::remember('app_settings', 3600, fn () => AppSetting::pluck('value', 'key')->toArray());

        return view('pages.inventory.models.index', [
            'title' => 'Gestion de Modelos',
            'brands' => $brands,
            'currencySymbol' => $settings['currency_symbol'] ?? '$',
        ]);
    }

    public function create()
    {
        $brands = Brand::orderBy('name')->get();
        $settings = Cache::remember('app_settings', 3600, fn () => AppSetting::pluck('value', 'key')->toArray());

        return view('pages.inventory.models.create', [
            'title' => 'Nuevo Modelo de Equipo',
            'brands' => $brands,
            'currencySymbol' => $settings['currency_symbol'] ?? '$',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'brand_id' => 'required|exists:brands,id',
            'name' => 'required|string|max:255',
            'specifications' => 'nullable|array',
            'sale_price' => 'nullable|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:1000',
            'image' => 'nullable|image|max:4096',
        ]);

        if ($request->hasFile('image')) {
            $brand = Brand::findOrFail($validated['brand_id']);
            $brandSlug = Str::slug($brand->name);
            $modelSlug = Str::slug($validated['name']);
            $extension = $request->file('image')->getClientOriginalExtension();

            $relativeDir = "equipos/{$brandSlug}";
            $filename = "{$modelSlug}.{$extension}";

            $targetDir = public_path($relativeDir);
            if (! file_exists($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $request->file('image')->move($targetDir, $filename);
            $validated['image_path'] = "{$relativeDir}/{$filename}";
        }

        unset($validated['image']);

        EquipmentModel::create($validated);

        return redirect()->route('equipment-models.index')
            ->with('success', 'Modelo creado correctamente.');
    }

    public function edit(EquipmentModel $equipmentModel)
    {
        $brands = Brand::orderBy('name')->get();
        $settings = Cache::remember('app_settings', 3600, fn () => AppSetting::pluck('value', 'key')->toArray());

        return view('pages.inventory.models.edit', [
            'title' => 'Editar Modelo: '.$equipmentModel->name,
            'model' => $equipmentModel,
            'brands' => $brands,
            'currencySymbol' => $settings['currency_symbol'] ?? '$',
        ]);
    }

    public function update(Request $request, EquipmentModel $equipmentModel)
    {
        $validated = $request->validate([
            'brand_id' => 'required|exists:brands,id',
            'name' => 'required|string|max:255',
            'specifications' => 'nullable|array',
            'sale_price' => 'nullable|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:1000',
            'image' => 'nullable|image|max:4096',
        ]);

        $brand = Brand::findOrFail($validated['brand_id']);
        $brandSlug = Str::slug($brand->name);
        $modelSlug = Str::slug($validated['name']);

        if ($request->hasFile('image')) {
            if ($equipmentModel->image_path && file_exists(public_path($equipmentModel->image_path))) {
                unlink(public_path($equipmentModel->image_path));
            }

            $extension = $request->file('image')->getClientOriginalExtension();
            $relativeDir = "equipos/{$brandSlug}";
            $filename = "{$modelSlug}.{$extension}";

            $targetDir = public_path($relativeDir);
            if (! file_exists($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $request->file('image')->move($targetDir, $filename);
            $validated['image_path'] = "{$relativeDir}/{$filename}";
        } elseif ($equipmentModel->image_path && ($equipmentModel->name !== $validated['name'] || $equipmentModel->brand_id !== (int) $validated['brand_id'])) {
            $oldPath = public_path($equipmentModel->image_path);
            if (file_exists($oldPath)) {
                $extension = pathinfo($oldPath, PATHINFO_EXTENSION);
                $relativeDir = "equipos/{$brandSlug}";
                $newPath = public_path("{$relativeDir}/{$modelSlug}.{$extension}");

                if (! file_exists(public_path($relativeDir))) {
                    mkdir(public_path($relativeDir), 0755, true);
                }

                rename($oldPath, $newPath);
                $validated['image_path'] = "{$relativeDir}/{$modelSlug}.{$extension}";
            }
        }

        unset($validated['image']);

        $equipmentModel->update($validated);

        return redirect()->route('equipment-models.index')
            ->with('success', 'Modelo "'.$equipmentModel->name.'" actualizado correctamente.');
    }

    public function destroy(EquipmentModel $equipmentModel)
    {
        if ($equipmentModel->gpsDevices()->count() > 0 || $equipmentModel->gpsBatches()->count() > 0) {
            return response()->json(['error' => 'No se puede eliminar el modelo porque tiene dispositivos o lotes asociados.'], 422);
        }

        if ($equipmentModel->image_path && file_exists(public_path($equipmentModel->image_path))) {
            unlink(public_path($equipmentModel->image_path));
        }

        $equipmentModel->delete();

        return response()->json(['success' => 'Modelo eliminado correctamente.']);
    }

    /**
     * Vista del catalogo de precios para el equipo de ventas.
     */
    public function catalog()
    {
        $settings = Cache::remember('app_settings', 3600, fn () => AppSetting::pluck('value', 'key')->toArray());

        $models = EquipmentModel::with('brand')
            ->withCount('gpsDevices')
            ->whereNotNull('sale_price')
            ->orderBy('brand_id')
            ->orderBy('name')
            ->get();

        return view('pages.crm.catalog.index', [
            'title' => 'Catalogo de Equipos',
            'models' => $models,
            'currencySymbol' => $settings['currency_symbol'] ?? '$',
        ]);
    }

    private function currencySymbol(): string
    {
        return Cache::remember('app_settings', 3600, fn () => AppSetting::pluck('value', 'key')->toArray())['currency_symbol'] ?? '$';
    }
}
