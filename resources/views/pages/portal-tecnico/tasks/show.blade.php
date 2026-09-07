@extends('layouts.app')

@section('header')
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-black uppercase tracking-tighter text-gray-800 dark:text-gray-200">
                Detalle de Tarea #{{ $task->id }}
            </h2>
            <a href="{{ route('tecnico-portal.tasks.index') }}" class="btn btn-outline btn-sm">Volver</a>
        </div>
@endsection

@section('content')

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
            
            <x-common.component-card title="Información General">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-gray-500 font-medium">Título</dt>
                        <dd class="text-gray-900 dark:text-white font-bold">{{ $task->title }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 font-medium">Tipo</dt>
                        <dd class="text-gray-900 dark:text-white uppercase">{{ str_replace('_', ' ', $task->type) }}</dd>
                    </div>
                    @if($task->description)
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500 font-medium">Instrucciones</dt>
                        <dd class="text-gray-900 dark:text-white">{{ $task->description }}</dd>
                    </div>
                    @endif
                </dl>
            </x-common.component-card>

            <x-common.component-card title="Reporte de Uso de Inventario">
                @if($task->status === 'completed')
                    <div class="bg-green-50 border-l-4 border-green-400 p-4 mb-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fa-solid fa-check-circle text-green-400"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-green-700 font-medium">
                                    Esta tarea ya ha sido marcada como completada y el uso reportado.
                                </p>
                            </div>
                        </div>
                    </div>
                @endif
                
                <form action="{{ route('tecnico-portal.tasks.report', $task) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="overflow-x-auto mb-4">
                        <table class="w-full text-left text-sm text-gray-500 dark:text-gray-400">
                            <thead class="bg-gray-50 text-xs uppercase text-gray-700 dark:bg-gray-800/50 dark:text-gray-400">
                                <tr>
                                    <th class="px-4 py-2">Ítem Asignado</th>
                                    <th class="px-4 py-2 text-center w-24">Cant. Asignada</th>
                                    <th class="px-4 py-2 text-center w-32">Cant. Usada</th>
                                    <th class="px-4 py-2">Foto Evidencia</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($task->items as $item)
                                    <tr class="border-b dark:border-gray-700">
                                        <td class="px-4 py-2">
                                            @if(class_basename($item->itemable_type) === 'Material')
                                                <span class="font-bold">Material:</span> {{ $item->itemable->name ?? 'N/A' }}
                                            @elseif(class_basename($item->itemable_type) === 'GpsDevice')
                                                <span class="font-bold">GPS:</span> {{ $item->itemable->equipmentModel->name ?? 'N/A' }} 
                                                <br><small class="text-gray-400">IMEI: {{ $item->itemable->imei ?? 'N/A' }}</small>
                                            @elseif(class_basename($item->itemable_type) === 'SimCard')
                                                <span class="font-bold">SIM:</span> {{ $item->itemable->batch->brand ?? 'N/A' }} 
                                                <br><small class="text-gray-400">ICCID: {{ $item->itemable->iccid ?? 'N/A' }}</small>
                                            @elseif(class_basename($item->itemable_type) === 'Accessory')
                                                <span class="font-bold">Accesorio:</span> {{ $item->itemable->accessoryType->name ?? 'N/A' }}
                                                <br><small class="text-gray-400">Código: {{ $item->itemable->unique_code ?? 'N/A' }}</small>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-center font-bold text-lg">
                                            {{ $item->assigned_quantity }}
                                        </td>
                                        <td class="px-4 py-2">
                                            <input type="number" 
                                                   name="usages[{{ $item->id }}][used_quantity]" 
                                                   value="{{ $item->used_quantity }}" 
                                                   min="0" 
                                                   max="{{ $item->assigned_quantity }}" 
                                                   class="w-full rounded border-gray-300 py-1 px-2 text-center"
                                                   {{ $task->status === 'completed' ? 'disabled' : '' }}>
                                        </td>
                                        <td class="px-4 py-2">
                                            @if($item->evidence_photo_path)
                                                <a href="{{ asset('storage/' . $item->evidence_photo_path) }}" target="_blank" class="text-blue-500 hover:underline text-xs block mb-1">Ver foto actual</a>
                                            @endif
                                            @if($task->status !== 'completed')
                                                <input type="file" name="usages[{{ $item->id }}][evidence_photo]" accept="image/*" class="text-xs w-full text-gray-500">
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    
                    @if($task->status !== 'completed' && $task->status !== 'cancelled')
                        <div class="flex justify-end gap-3 mt-6">
                            <button type="submit" class="btn btn-primary">
                                Reportar Uso y Finalizar Tarea
                            </button>
                        </div>
                    @endif
                </form>
            </x-common.component-card>
            
        </div>
    </div>
@endsection
