<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\Client;
use App\Models\ClientInventory;
use App\Models\GpsDevice;
use App\Models\Material;
use App\Models\SimCard;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $tasks = Task::with(['creator', 'technicians', 'items'])->latest();

            return DataTables::of($tasks)
                ->addColumn('technicians_names', function ($task) {
                    return $task->technicians->pluck('name')->join(', ');
                })
                ->addColumn('items_count', function ($task) {
                    return $task->items->count();
                })
                ->addColumn('actions', function ($task) {
                    return '<a href="'.route('tasks.show', $task).'" class="btn btn-sm btn-primary">Ver</a>';
                })
                ->rawColumns(['actions'])
                ->make(true);
        }

        return view('pages.tasks.index', ['title' => 'Gestión de Tareas']);
    }

    public function create()
    {
        $technicians = User::where('is_active', true)->select('id', 'name')->orderBy('name', 'asc')->get();
        $clients = Client::where('is_active', true)->select('id', 'name')->orderBy('name', 'asc')->get();

        $materials = Material::select('id', 'name')->orderBy('name', 'asc')->get();

        $equipmentModels = GpsDevice::with(['equipmentModel' => function ($query) {
            $query->select('id', 'name');
        }])
            ->select('id', 'imei', 'equipment_model_id')
            ->where('status', 'stock')
            ->get();

        $accessoryTypes = Accessory::with(['accessoryType' => function ($query) {
            $query->select('id', 'name');
        }])
            ->select('id', 'unique_code', 'accessory_type_id')
            ->where('status', 'available')
            ->get();

        // Simcards disponibles con su lote (para mostrar el carrier/brand)
        $simcards = SimCard::with(['batch' => function ($query) {
            $query->select('id', 'brand');
        }])
            ->select('id', 'iccid', 'batch_id')
            ->where('sim_status', 'stock')
            ->get();

        return view('pages.tasks.create', compact('technicians', 'clients', 'materials', 'equipmentModels', 'accessoryTypes', 'simcards'), ['title' => 'Nueva Tarea']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|string|in:nueva_instalacion,migracion,revision',
            'description' => 'nullable|string',
            'technicians' => 'required|array',
            'technicians.*' => 'exists:users,id',
            'items' => 'nullable|array', // We will parse items from JSON or standard inputs
        ]);

        DB::beginTransaction();
        try {
            $task = Task::create([
                'title' => $validated['title'],
                'type' => $validated['type'],
                'description' => $validated['description'],
                'status' => 'pending',
                'client_id' => $request->input('client_id'),
                'created_by' => Auth::id(),
            ]);

            $task->technicians()->sync($validated['technicians']);

            if (isset($validated['items']) && is_array($validated['items'])) {
                $items = $validated['items'];

                // Procesar Materiales
                if (isset($items['material']) && is_array($items['material'])) {
                    foreach ($items['material'] as $materialId => $qty) {
                        if ($qty > 0) {
                            $material = Material::findOrFail($materialId);
                            if ($material->quantity < $qty) {
                                throw new \Exception("Stock insuficiente para material: {$material->name}");
                            }
                            $material->decrement('quantity', $qty);

                            $task->items()->create([
                                'itemable_type' => Material::class,
                                'itemable_id' => $material->id,
                                'assigned_quantity' => $qty,
                            ]);
                        }
                    }
                }

                // Procesar Dispositivos GPS Específicos
                if (isset($items['gps_device']) && is_array($items['gps_device'])) {
                    foreach ($items['gps_device'] as $deviceId) {
                        $device = GpsDevice::where('id', $deviceId)->where('status', 'stock')->first();
                        if (! $device) {
                            throw new \Exception("GPS Device no encontrado o no disponible en stock (ID: {$deviceId})");
                        }

                        $device->update(['status' => 'distributed']);
                        $task->items()->create([
                            'itemable_type' => GpsDevice::class,
                            'itemable_id' => $device->id,
                            'assigned_quantity' => 1,
                        ]);
                    }
                }

                // Procesar Simcards Específicas
                if (isset($items['simcard']) && is_array($items['simcard'])) {
                    foreach ($items['simcard'] as $simId) {
                        $sim = SimCard::where('id', $simId)->where('sim_status', 'stock')->first();
                        if (! $sim) {
                            throw new \Exception("Simcard no encontrada o no disponible en stock (ID: {$simId})");
                        }

                        $sim->update(['sim_status' => 'pending_installation']);
                        $task->items()->create([
                            'itemable_type' => SimCard::class,
                            'itemable_id' => $sim->id,
                            'assigned_quantity' => 1,
                        ]);
                    }
                }

                // Procesar Accesorios Específicos
                if (isset($items['accessory']) && is_array($items['accessory'])) {
                    foreach ($items['accessory'] as $accId) {
                        $acc = Accessory::where('id', $accId)->where('status', 'available')->first();
                        if (! $acc) {
                            throw new \Exception("Accesorio no encontrado o no disponible (ID: {$accId})");
                        }

                        $acc->update(['status' => 'distributed']);
                        $task->items()->create([
                            'itemable_type' => Accessory::class,
                            'itemable_id' => $acc->id,
                            'assigned_quantity' => 1,
                        ]);
                    }
                }

                // Procesar Inventario del Cliente
                if (isset($items['client_inventory']) && is_array($items['client_inventory'])) {
                    foreach ($items['client_inventory'] as $invId) {
                        $inv = ClientInventory::findOrFail($invId);

                        // Los items del cliente ya están asignados a él (status 'stock' u 'consumed'),
                        // así que para el task solo los vinculamos como parte de la tarea.
                        $task->items()->create([
                            'itemable_type' => $inv->itemable_type,
                            'itemable_id' => $inv->itemable_id,
                            'assigned_quantity' => 1, // Equipos normalmente son 1
                        ]);
                    }
                }
            }

            DB::commit();

            return redirect()->route('tasks.index')->with('success', 'Tarea creada exitosamente.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Error al crear la tarea: '.$e->getMessage());
        }
    }

    public function show(Task $task)
    {
        $task->load(['creator', 'technicians', 'items.itemable']);

        return view('pages.tasks.show', compact('task'), ['title' => 'Detalle de Tarea']);
    }

    public function returnLeftovers(Request $request, Task $task)
    {
        if ($task->status !== 'completed') {
            return back()->with('error', 'La tarea debe estar completada por el técnico antes de retornar sobrantes.');
        }

        DB::beginTransaction();
        try {
            foreach ($task->items as $item) {
                // Cantidad que sobra es la asignada menos la que el técnico reportó como usada
                $leftover = $item->assigned_quantity - $item->used_quantity;

                if ($leftover > 0 && $item->returned_quantity == 0) {
                    $item->returned_quantity = $leftover;
                    $item->status = 'returned';
                    $item->save();

                    // Devolver al stock según el tipo
                    if (class_basename($item->itemable_type) === 'Material') {
                        $material = Material::find($item->itemable_id);
                        if ($material) {
                            $material->increment('quantity', $leftover);
                        }
                    } elseif (class_basename($item->itemable_type) === 'GpsDevice') {
                        $device = GpsDevice::find($item->itemable_id);
                        if ($device) {
                            $device->update(['status' => 'stock']);
                        }
                    } elseif (class_basename($item->itemable_type) === 'SimCard') {
                        $sim = SimCard::find($item->itemable_id);
                        if ($sim) {
                            $sim->update(['sim_status' => 'stock']);
                        }
                    } elseif (class_basename($item->itemable_type) === 'Accessory') {
                        $acc = Accessory::find($item->itemable_id);
                        if ($acc) {
                            $acc->update(['status' => 'available']);
                        }
                    }
                }
            }

            // Marcar la tarea como finalizada o archivar (podemos dejarla como completed pero con sobrantes retornados)
            $task->update(['status' => 'archived']);

            DB::commit();

            return back()->with('success', 'Sobrantes retornados al almacén central exitosamente.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Error al retornar: '.$e->getMessage());
        }
    }

    public function getClientInventory(Client $client)
    {
        $inventory = $client->inventories()->with('itemable')->where('status', 'stock')->get();

        $items = $inventory->map(function ($inv) {
            $name = 'Desconocido';
            if (class_basename($inv->itemable_type) === 'GpsDevice') {
                $name = $inv->itemable->imei.' - '.($inv->itemable->equipmentModel->name ?? '');
            } elseif (class_basename($inv->itemable_type) === 'SimCard') {
                $name = $inv->itemable->iccid.' - '.($inv->itemable->batch->brand ?? '');
            } elseif (class_basename($inv->itemable_type) === 'Accessory') {
                $name = $inv->itemable->unique_code.' - '.($inv->itemable->accessoryType->name ?? '');
            }

            return [
                'id' => $inv->id,
                'type' => class_basename($inv->itemable_type),
                'name' => $name,
            ];
        });

        return response()->json($items);
    }
}
