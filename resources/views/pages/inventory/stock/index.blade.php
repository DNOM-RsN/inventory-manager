@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Panel de Existencias e Inventario" />
            <a href="{{ route('inventory.distributions.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-blue-200 transition-all hover:bg-blue-700 hover:shadow-blue-300 dark:shadow-none">
                <span class="material-symbols-outlined">local_shipping</span>
                Generar Despacho
            </a>
        </div>

        <!-- GPS Status Overview -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-inventory.stock-card title="En Stock (Nuevos)" :count="$gpsStock" color="blue" icon="inventory_2" />
            <x-inventory.stock-card title="Programados" :count="$gpsProgrammed" color="green" icon="settings_suggest" />
            <x-inventory.stock-card title="Revisados" :count="$gpsChecked" color="indigo" icon="verified" />
            <x-inventory.stock-card title="Pendientes" :count="$gpsPending" color="yellow" icon="pending_actions" />
            <x-inventory.stock-card title="Dañados" :count="$gpsDamaged" color="red" icon="report" />
            <x-inventory.stock-card title="Distribuidos" :count="$gpsDistributed" color="purple" icon="delivery_dining" />
            <x-inventory.stock-card title="Instalados" :count="$gpsInstalled" color="emerald" icon="check_circle" />
            <x-inventory.stock-card title="Total Equipos" :count="$gpsTotal" color="gray" icon="analytics" />
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- SIM Cards Summary -->
            <div
                class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:col-span-1">
                <div class="flex items-center gap-2 mb-6 text-blue-600">
                    <span class="material-symbols-outlined">sim_card</span>
                    <h3 class="text-lg font-bold text-gray-800 dark:text-gray-100">SIM Cards</h3>
                </div>
                <div class="space-y-6">
                    <div
                        class="relative overflow-hidden rounded-2xl bg-blue-600 p-6 text-white shadow-lg shadow-blue-200 dark:shadow-none">
                        <div class="relative z-10">
                            <p class="text-xs font-bold uppercase opacity-80">Disponibles</p>
                            <h4 class="mt-1 text-4xl font-black">{{ $simAvailable }}</h4>
                        </div>
                        <span class="material-symbols-outlined absolute -right-4 -top-4 text-8xl opacity-10">sim_card</span>
                    </div>

                    <div
                        class="flex items-center justify-between rounded-xl border border-gray-100 p-4 dark:border-gray-700">
                        <span class="text-sm font-medium text-gray-500">Total en Sistema</span>
                        <span class="text-lg font-bold text-gray-800 dark:text-gray-200">{{ $simTotal }}</span>
                    </div>
                </div>
            </div>

            <!-- Materials Alerts -->
            <div
                class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:col-span-2">
                <div class="mb-6 flex items-center justify-between">
                    <div class="flex items-center gap-2 text-emerald-600">
                        <span class="material-symbols-outlined">package_2</span>
                        <h3 class="text-lg font-bold text-gray-800 dark:text-gray-100">Materiales y Accesorios</h3>
                    </div>
                    <a href="{{ route('materials.index') }}"
                        class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 hover:underline">
                        Administrar Materiales
                        <span class="material-symbols-outlined text-xs">arrow_forward</span>
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ($materials->take(6) as $material)
                        <div
                            class="flex items-center justify-between rounded-xl border border-gray-100 p-3 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-900/50 transition-colors">
                            <div class="flex items-center gap-3">
                                <div
                                    class="h-10 w-10 shrink-0 overflow-hidden rounded-lg border border-gray-100 dark:border-gray-700">
                                    @if ($material->image_path)
                                        <img src="{{ asset('storage/' . $material->image_path) }}"
                                            class="h-full w-full object-cover" alt="">
                                    @else
                                        <div
                                            class="flex h-full w-full items-center justify-center bg-gray-50 text-gray-400 dark:bg-gray-800">
                                            <span class="material-symbols-outlined">inventory_2</span>
                                        </div>
                                    @endif
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-gray-800 dark:text-gray-200">{{ $material->name }}</p>
                                    <p class="text-[10px] text-gray-400">Stock Actual</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <span
                                    class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-black {{ $material->quantity < 5 ? 'bg-rose-50 text-rose-600 ring-1 ring-rose-600/20' : 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-600/20' }}">
                                    {{ $material->quantity }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
