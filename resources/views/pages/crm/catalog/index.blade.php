@extends('layouts.app')

@section('content')
    <div class="space-y-8">

        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <x-common.page-breadcrumb pageTitle="Catálogo de Equipos" />
                <p class="mt-1.5 text-sm text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base">info</span>
                    Precios de venta oficiales expresados en <strong>{{ $currencySymbol }}</strong>. Solo el administrador puede modificarlos.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('crm.ventas.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-brand-600/30 transition-all hover:bg-brand-700 hover:shadow-xl">
                    <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                    Nueva Venta
                </a>
                <a href="{{ route('crm.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-bold text-gray-500 hover:text-brand-600 transition-all shadow-sm dark:bg-gray-900 dark:border-gray-800">
                    <span class="material-symbols-outlined text-base">arrow_back</span>
                    Tablero CRM
                </a>
            </div>
        </div>

        {{-- Banner de Moneda --}}
        <div class="rounded-2xl border border-amber-200 bg-gradient-to-r from-amber-50 to-orange-50 p-4 flex items-center gap-4 dark:border-amber-500/20 dark:from-amber-500/5 dark:to-orange-500/5">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-amber-500 text-white shadow-lg shadow-amber-500/20">
                <span class="material-symbols-outlined text-2xl">currency_exchange</span>
            </div>
            <div>
                <p class="text-xs font-black uppercase tracking-widest text-amber-700 dark:text-amber-400">Moneda Configurada</p>
                <p class="text-2xl font-black text-amber-900 dark:text-amber-300">{{ $currencySymbol }} <span class="text-sm font-medium text-amber-600">— Todos los precios están en esta moneda</span></p>
            </div>
            <div class="ml-auto hidden sm:flex items-center gap-2 text-xs text-amber-600 dark:text-amber-400 font-bold">
                <span class="material-symbols-outlined text-base">storefront</span>
                {{ $models->count() }} {{ Str::plural('modelo', $models->count()) }} disponibles
            </div>
        </div>

        {{-- Todos los Modelos --}}
        <div>
            <div class="flex items-center gap-3 mb-5">
                <span class="material-symbols-outlined text-indigo-500 text-2xl">precision_manufacturing</span>
                <h2 class="text-base font-black uppercase tracking-widest text-gray-900 dark:text-white">
                    Catálogo de Equipos
                </h2>
                <span class="rounded-full bg-indigo-100 dark:bg-indigo-500/20 px-3 py-1 text-xs font-black text-indigo-700 dark:text-indigo-400">{{ $models->count() }}</span>
            </div>

            @if($models->isEmpty())
                <div class="rounded-3xl border-2 border-dashed border-gray-200 dark:border-gray-700 p-16 text-center">
                    <span class="material-symbols-outlined text-6xl text-gray-300 dark:text-gray-600 mb-4 block">inventory_2</span>
                    <h3 class="text-lg font-black text-gray-400 dark:text-gray-500 uppercase tracking-tight mb-2">Sin Equipos en Catálogo</h3>
                    <p class="text-sm text-gray-400 dark:text-gray-600 max-w-sm mx-auto">
                        Agrega precios de venta a los modelos de equipos desde <strong>Inventario > Modelos</strong> para que aparezcan aquí.
                    </p>
                    <a href="{{ route('equipment-models.index') }}"
                        class="mt-6 inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg transition-all hover:bg-indigo-700">
                        <span class="material-symbols-outlined text-sm">add</span>
                        Ir a Gestión de Modelos
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    @foreach($models as $model)
                        <x-crm.equipment-card :model="$model" :currencySymbol="$currencySymbol" :featured="false" />
                    @endforeach
                </div>
            @endif
        </div>

    </div>
@endsection
