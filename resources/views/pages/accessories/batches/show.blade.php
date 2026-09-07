@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h4 class="text-xl font-semibold text-gray-800 dark:text-white/90">Detalles del Lote: {{ $batch->name }}</h4>
        <a href="{{ route('accessory-batches.index') }}" class="flex items-center gap-2 text-sm font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 transition-colors">
            <span class="material-symbols-outlined">arrow_back</span> Volver
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="col-span-1 rounded-3xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-700 dark:bg-gray-800">
            <h5 class="text-lg font-bold text-gray-800 dark:text-white mb-4">Información</h5>
            <dl class="space-y-3">
                <div>
                    <dt class="text-sm font-medium text-gray-500">Tipo de Accesorio</dt>
                    <dd class="text-base text-gray-900 dark:text-gray-200">{{ $batch->accessoryType ? $batch->accessoryType->name : 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Almacén</dt>
                    <dd class="text-base text-gray-900 dark:text-gray-200">{{ $batch->warehouse ? $batch->warehouse->name : 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Cantidad Total</dt>
                    <dd class="text-base text-gray-900 dark:text-gray-200">{{ $batch->quantity }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Fecha de Recepción</dt>
                    <dd class="text-base text-gray-900 dark:text-gray-200">{{ $batch->received_at->format('d/m/Y') }}</dd>
                </div>
            </dl>
        </div>

        <div class="col-span-1 md:col-span-2 rounded-3xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-700 dark:bg-gray-800">
            <h5 class="text-lg font-bold text-gray-800 dark:text-white mb-4">Accesorios en este Lote</h5>
            <div class="max-h-100 overflow-y-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700 text-xs uppercase tracking-wider text-gray-500">
                            <th class="py-2 px-3">Código Único</th>
                            <th class="py-2 px-3">Estado</th>
                            <th class="py-2 px-3">Fecha Registro</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($batch->accessories as $accessory)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="py-2 px-3 font-medium text-gray-900 dark:text-gray-200">{{ $accessory->unique_code }}</td>
                            <td class="py-2 px-3">
                                @if($accessory->status === 'available')
                                    <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2 py-1 text-xs font-semibold text-green-600 dark:bg-green-500/10 dark:text-green-400">Disponible</span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-50 px-2 py-1 text-xs font-semibold text-gray-600 dark:bg-gray-500/10 dark:text-gray-400">{{ ucfirst($accessory->status) }}</span>
                                @endif
                            </td>
                            <td class="py-2 px-3 text-sm text-gray-500">{{ $accessory->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
