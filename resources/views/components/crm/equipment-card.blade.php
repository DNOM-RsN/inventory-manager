@props(['model', 'currencySymbol' => '$'])

@php
    $stockCount = $model->gps_devices_count ?? 0;
    $stockColor = $stockCount > 5 ? 'emerald' : ($stockCount > 0 ? 'amber' : 'red');
    $stockLabel = $stockCount > 5 ? 'Disponible' : ($stockCount > 0 ? 'Stock Bajo' : 'Sin Stock');
@endphp

<div class="group relative flex flex-col rounded-3xl border bg-white shadow-sm transition-all duration-300 hover:shadow-xl hover:-translate-y-1 dark:bg-gray-900 border-gray-200 dark:border-gray-700 hover:border-indigo-200 dark:hover:border-indigo-500/30 overflow-hidden">

    {{-- Imagen del Equipo --}}
    <div class="relative h-44 overflow-hidden bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-900">
        @if($model->image_path)
            <img src="{{ asset($model->image_path) }}"
                 alt="{{ $model->name }}"
                 class="h-full w-full object-contain p-4 transition-transform duration-500 group-hover:scale-110">
        @else
            <div class="flex h-full flex-col items-center justify-center gap-2 opacity-30">
                <span class="material-symbols-outlined text-6xl text-gray-400">router</span>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Sin imagen</p>
            </div>
        @endif

        {{-- Overlay de Stock --}}
        <div class="absolute bottom-3 left-3">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/90 backdrop-blur-sm dark:bg-gray-900/90 border border-{{ $stockColor }}-200 dark:border-{{ $stockColor }}-500/30 px-2.5 py-1 text-[10px] font-black text-{{ $stockColor }}-700 dark:text-{{ $stockColor }}-400 shadow-sm">
                <span class="h-1.5 w-1.5 rounded-full bg-{{ $stockColor }}-500 animate-pulse"></span>
                {{ $stockLabel }}
            </span>
        </div>
    </div>

    {{-- Contenido --}}
    <div class="flex flex-1 flex-col p-5">

        {{-- Marca y Modelo --}}
        <div class="mb-3">
            <p class="text-[10px] font-black uppercase tracking-widest text-indigo-500 dark:text-indigo-400 mb-1">
                {{ $model->brand?->name ?? 'Sin Marca' }}
            </p>
            <h3 class="text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight leading-none">
                {{ $model->name }}
            </h3>
        </div>

        {{-- Descripción --}}
        @if($model->description)
            <p class="text-xs text-gray-500 dark:text-gray-400 font-medium leading-relaxed mb-4 flex-1 line-clamp-2">
                {{ $model->description }}
            </p>
        @else
            <div class="flex-1"></div>
        @endif

        {{-- Precio Principal --}}
        <div class="mt-auto pt-4 border-t border-gray-100 dark:border-gray-800">
            @if($model->sale_price)
                <div class="flex items-end justify-between">
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-gray-400 mb-1">Precio de Venta</p>
                        <p class="text-2xl font-black text-emerald-600 dark:text-emerald-400 leading-none">
                            <span class="text-base">{{ $currencySymbol }}</span> {{ number_format($model->sale_price, 2) }}
                        </p>
                    </div>

                    {{-- Margen (solo si hay costo) --}}
                    @if($model->profit_margin !== null)
                        <div class="text-right">
                            <p class="text-[10px] font-black uppercase tracking-widest text-gray-400 mb-1">Margen</p>
                            <p class="text-sm font-black {{ $model->profit_margin >= 20 ? 'text-emerald-600' : 'text-amber-600' }} dark:text-white">
                                {{ $model->profit_margin }}%
                            </p>
                        </div>
                    @endif
                </div>
            @else
                <div class="text-center py-2">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Sin precio definido</p>
                    <a href="{{ route('equipment-models.index') }}" class="text-[10px] text-indigo-500 hover:text-indigo-600 font-black">
                        Configurar precio →
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
