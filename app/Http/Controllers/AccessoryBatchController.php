<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\AccessoryBatch;
use App\Models\AccessoryType;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class AccessoryBatchController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $batches = AccessoryBatch::with(['accessoryType', 'warehouse'])->select('accessory_batches.*');

            return DataTables::of($batches)
                ->addColumn('type_name', function ($batch) {
                    return $batch->accessoryType ? $batch->accessoryType->name : 'N/A';
                })
                ->addColumn('warehouse_name', function ($batch) {
                    return $batch->warehouse ? $batch->warehouse->name : 'N/A';
                })
                ->addColumn('formatted_date', function ($batch) {
                    return $batch->received_at ? $batch->received_at->format('d/m/Y') : 'N/A';
                })
                ->addColumn('actions', function ($batch) {
                    $html = '<div class="flex justify-end gap-2">';
                    $html .= '<a href="'.route('accessory-batches.show', $batch).'" class="text-blue-500 hover:text-blue-700" title="Ver Detalles"><span class="material-symbols-outlined text-xl">visibility</span></a>';
                    if (auth()->user()->can('accessories.delete')) {
                        $html .= '<form action="'.route('accessory-batches.destroy', $batch).'" method="POST" class="inline-block" onsubmit="return confirm(\'¿Seguro que deseas eliminar este lote? Solo se puede si ningún accesorio se ha usado.\');">';
                        $html .= csrf_field().method_field('DELETE');
                        $html .= '<button type="submit" class="text-red-500 hover:text-red-700" title="Eliminar"><span class="material-symbols-outlined text-xl">delete</span></button>';
                        $html .= '</form>';
                    }
                    $html .= '</div>';

                    return $html;
                })
                ->rawColumns(['actions'])
                ->make(true);
        }

        return view('pages.accessories.batches.index', ['title' => 'Lotes de Accesorios']);
    }

    public function create()
    {
        $types = AccessoryType::all();
        $warehouses = Warehouse::all();

        return view('pages.accessories.batches.create', [
            'title' => 'Crear Lote de Accesorios',
            'types' => $types,
            'warehouses' => $warehouses,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'accessory_type_id' => 'required|exists:accessory_types,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'received_at' => 'required|date',
            'codes_text' => 'nullable|string',
            'codes_file' => 'nullable|file|mimes:txt,csv',
        ]);

        $codes = [];

        // 1. Obtener códigos del área de texto
        if ($request->filled('codes_text')) {
            $textCodes = explode(',', $request->input('codes_text'));
            $textCodes = array_map('trim', $textCodes);
            $textCodes = array_filter($textCodes);
            $codes = array_merge($codes, $textCodes);
        }

        // 2. Obtener códigos del archivo
        if ($request->hasFile('codes_file')) {
            $file = $request->file('codes_file');
            $fileContent = file_get_contents($file->getRealPath());
            $fileCodes = preg_split('/\r\n|\r|\n|,/', $fileContent);
            $fileCodes = array_map('trim', $fileCodes);
            $fileCodes = array_filter($fileCodes);
            $codes = array_merge($codes, $fileCodes);
        }

        $codes = array_unique($codes);

        if (empty($codes)) {
            return back()->withInput()->with('error', 'Debe ingresar al menos un código único (ya sea por texto o archivo).');
        }

        // Verificar códigos duplicados en la base de datos
        $existingCodes = Accessory::whereIn('unique_code', $codes)->pluck('unique_code')->toArray();
        if (count($existingCodes) > 0) {
            $duplicates = implode(', ', array_slice($existingCodes, 0, 5));

            return back()->withInput()->with('error', 'Los siguientes códigos ya existen en el sistema: '.$duplicates.(count($existingCodes) > 5 ? '...' : ''));
        }

        DB::beginTransaction();
        try {
            $batch = AccessoryBatch::create([
                'name' => $request->input('name'),
                'accessory_type_id' => $request->input('accessory_type_id'),
                'warehouse_id' => $request->input('warehouse_id'),
                'quantity' => count($codes),
                'received_at' => $request->input('received_at'),
            ]);

            $insertData = [];
            $now = now();
            foreach ($codes as $code) {
                $insertData[] = [
                    'unique_code' => $code,
                    'accessory_type_id' => $batch->accessory_type_id,
                    'accessory_batch_id' => $batch->id,
                    'warehouse_id' => $batch->warehouse_id,
                    'status' => 'available',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Inserción en bloques (chunks) para eficiencia
            foreach (array_chunk($insertData, 500) as $chunk) {
                Accessory::insert($chunk);
            }

            DB::commit();

            return redirect()->route('accessory-batches.index')->with('success', 'Lote creado con '.count($codes).' accesorios exitosamente.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Ocurrió un error al guardar el lote: '.$e->getMessage());
        }
    }

    public function show(AccessoryBatch $accessoryBatch)
    {
        return view('pages.accessories.batches.show', [
            'title' => 'Detalles del Lote',
            'batch' => $accessoryBatch,
        ]);
    }

    public function destroy(AccessoryBatch $accessoryBatch)
    {
        // Verificar si algún accesorio de este lote ya no está "available"
        $unavailableCount = $accessoryBatch->accessories()->where('status', '!=', 'available')->count();
        if ($unavailableCount > 0) {
            return redirect()->route('accessory-batches.index')->with('error', 'No se puede eliminar el lote porque hay accesorios instalados o no disponibles.');
        }

        DB::transaction(function () use ($accessoryBatch) {
            $accessoryBatch->accessories()->delete();
            $accessoryBatch->delete();
        });

        return redirect()->route('accessory-batches.index')->with('success', 'Lote eliminado exitosamente.');
    }
}
