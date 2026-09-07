@extends('layouts.app')

@section('header')
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-black uppercase tracking-tighter text-gray-800 dark:text-gray-200">
                Detalle de Tarea #{{ $task->id }}
            </h2>
            <a href="{{ route('tasks.index') }}" class="btn btn-outline btn-sm">Volver</a>
        </div>
@endsection

@section('content')

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
            
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-1 space-y-6">
                    <x-common.component-card title="Información General">
                        <dl class="space-y-4 text-sm">
                            <div>
                                <dt class="text-gray-500 font-medium">Título</dt>
                                <dd class="text-gray-900 dark:text-white font-bold">{{ $task->title }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-500 font-medium">Tipo</dt>
                                <dd class="text-gray-900 dark:text-white uppercase">{{ str_replace('_', ' ', $task->type) }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-500 font-medium">Estado</dt>
                                <dd>
                                    @php
                                        $badges = [
                                            'pending' => 'bg-yellow-100 text-yellow-800',
                                            'in_progress' => 'bg-blue-100 text-blue-800',
                                            'completed' => 'bg-green-100 text-green-800',
                                            'cancelled' => 'bg-red-100 text-red-800'
                                        ];
                                        $labels = [
                                            'pending' => 'Pendiente',
                                            'in_progress' => 'En Progreso',
                                            'completed' => 'Completada',
                                            'cancelled' => 'Cancelada'
                                        ];
                                    @endphp
                                    <span class="badge {{ $badges[$task->status] ?? 'bg-gray-100 text-gray-800' }} px-2 py-1 rounded text-xs font-bold">
                                        {{ $labels[$task->status] ?? $task->status }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-gray-500 font-medium">Técnicos Asignados</dt>
                                <dd class="text-gray-900 dark:text-white">
                                    <ul class="list-disc list-inside">
                                        @foreach($task->technicians as $tech)
                                            <li>{{ $tech->name }}</li>
                                        @endforeach
                                    </ul>
                                </dd>
                            </div>
                            @if($task->description)
                            <div>
                                <dt class="text-gray-500 font-medium">Descripción</dt>
                                <dd class="text-gray-900 dark:text-white">{{ $task->description }}</dd>
                            </div>
                            @endif
                        </dl>
                    </x-common.component-card>
                </div>

                <div class="lg:col-span-2 space-y-6">
                    <x-common.component-card title="Inventario Asignado (Salidas)">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm text-gray-500 dark:text-gray-400">
                                <thead class="bg-gray-50 text-xs uppercase text-gray-700 dark:bg-gray-800/50 dark:text-gray-400">
                                    <tr>
                                        <th class="px-4 py-2">Tipo / Ítem</th>
                                        <th class="px-4 py-2 text-center">Asignado</th>
                                        <th class="px-4 py-2 text-center">Usado</th>
                                        <th class="px-4 py-2 text-center">Retornado</th>
                                        <th class="px-4 py-2 text-center">Evidencia</th>
                                        <th class="px-4 py-2">Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($task->items as $item)
                                        <tr class="border-b dark:border-gray-700">
                                            <td class="px-4 py-2">
                                                @if(class_basename($item->itemable_type) === 'Material')
                                                    <span class="badge bg-blue-100 text-blue-800 text-xs mr-2">Material</span>
                                                    {{ $item->itemable->name ?? 'N/A' }}
                                                @elseif(class_basename($item->itemable_type) === 'GpsDevice')
                                                    <span class="badge bg-purple-100 text-purple-800 text-xs mr-2">GPS</span>
                                                    {{ $item->itemable->equipmentModel->name ?? 'N/A' }} 
                                                    <br><small class="text-gray-400">IMEI: {{ $item->itemable->imei ?? 'N/A' }}</small>
                                                @elseif(class_basename($item->itemable_type) === 'SimCard')
                                                    <span class="badge bg-green-100 text-green-800 text-xs mr-2">SIM</span>
                                                    {{ $item->itemable->batch->brand ?? 'N/A' }} 
                                                    <br><small class="text-gray-400">ICCID: {{ $item->itemable->iccid ?? 'N/A' }}</small>
                                                @elseif(class_basename($item->itemable_type) === 'Accessory')
                                                    <span class="badge bg-orange-100 text-orange-800 text-xs mr-2">Accesorio</span>
                                                    {{ $item->itemable->accessoryType->name ?? 'N/A' }}
                                                    <br><small class="text-gray-400">Código: {{ $item->itemable->unique_code ?? 'N/A' }}</small>
                                                @endif
                                            </td>
                                            <td class="px-4 py-2 text-center font-bold">{{ $item->assigned_quantity }}</td>
                                            <td class="px-4 py-2 text-center text-blue-600 font-bold">{{ $item->used_quantity }}</td>
                                            <td class="px-4 py-2 text-center text-green-600 font-bold">{{ $item->returned_quantity }}</td>
                                            <td class="px-4 py-2 text-center">
                                                @if($item->evidence_photo_path)
                                                    <a href="{{ asset('storage/' . $item->evidence_photo_path) }}" target="_blank" class="text-blue-500 hover:underline">
                                                        <i class="fa-solid fa-image"></i> Ver Foto
                                                    </a>
                                                @else
                                                    <span class="text-gray-400">-</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-2">
                                                {{ $item->status }}
                                            </td>
                                        </tr>
                                    @endforeach
                                    @if($task->items->isEmpty())
                                        <tr>
                                            <td colspan="6" class="px-4 py-4 text-center">No hay inventario asignado a esta tarea.</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                        
                        @if($task->status === 'completed')
                        <div class="mt-6 flex justify-end">
                            <form action="{{ route('tasks.return-leftovers', $task) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-primary">
                                    Cerrar Tarea y Retornar Sobrantes
                                </button>
                            </form>
                        </div>
                        @elseif($task->status === 'archived')
                        <div class="mt-6">
                            <p class="text-sm text-gray-500 font-bold">Tarea cerrada y sobrantes retornados.</p>
                        </div>
                        @endif
                    </x-common.component-card>
                </div>
            </div>
            
        </div>
    </div>
@endsection
