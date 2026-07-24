@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <!-- Breadcrumb & Button -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Cobros y Contratos de Monitoreo" />
            <a href="{{ route('crm.contratos.create') }}"
                class="inline-flex items-center gap-2 rounded-2xl bg-brand-600 px-5 py-2.5 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                <span class="material-symbols-outlined text-sm">add</span>
                Nuevo Contrato
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                    <p class="text-sm font-bold text-emerald-900 dark:text-emerald-100">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        <div x-data="{ tab: 'overdue' }" class="space-y-6">
            <!-- Tabs Navigation (Identical to gps-devices/review) -->
            <div class="border-b border-gray-200 dark:border-gray-700">
                <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                    <button @click="tab = 'overdue'"
                        :class="tab === 'overdue' ? 'border-red-500 text-red-600' :
                            'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                        class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium flex items-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[20px]">warning</span>
                        Facturas Vencidas ({{ $overdueContracts->count() }})
                    </button>
                    <button @click="tab = 'today'"
                        :class="tab === 'today' ? 'border-amber-500 text-amber-600' :
                            'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                        class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium flex items-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[20px]">event_upcoming</span>
                        Vence Hoy ({{ $todayContracts->count() }})
                    </button>
                    <button @click="tab = 'up_to_date'"
                        :class="tab === 'up_to_date' ? 'border-emerald-500 text-emerald-600' :
                            'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                        class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium flex items-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[20px]">verified</span>
                        Al Día ({{ $upToDateContracts->count() }})
                    </button>
                    <button @click="tab = 'all'"
                        :class="tab === 'all' ? 'border-brand-500 text-brand-600' :
                            'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                        class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium flex items-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[20px]">history</span>
                        Historial Completo ({{ $allContracts->count() }})
                    </button>
                    <button @click="tab = 'payments'"
                        :class="tab === 'payments' ? 'border-indigo-500 text-indigo-600' :
                            'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                        class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium flex items-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[20px]">payments</span>
                        Historial de Pagos ({{ $payments->count() }})
                    </button>
                </nav>
            </div>

            <!-- Tab Content: Overdue -->
            <div x-show="tab === 'overdue'" x-transition x-cloak x-data="{
                search: '',
                filtersOpen: false,
                columns: [
                    { id: 0, name: 'Vehículo / Placa', visible: true },
                    { id: 1, name: 'Cliente / Contacto', visible: true },
                    { id: 2, name: 'Plan / Ciclo', visible: true },
                    { id: 3, name: 'Monto Mensual', visible: true },
                    { id: 4, name: 'Fecha Inicio / Cobro', visible: true },
                    { id: 5, name: 'Estado', visible: true }
                ],
                toggleColumn(col) {
                    const dt = $('#table-overdue').DataTable();
                    dt.column(col.id).visible(col.visible);
                }
            }"
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-red-500">warning</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Facturas Vencidas</h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                            <input type="text" x-model="search"
                                @input="$('#table-overdue').DataTable().search(search).draw()"
                                placeholder="Buscar cobro..."
                                class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                        </div>

                        <div class="relative" @click.away="filtersOpen = false">
                            <button @click="filtersOpen = !filtersOpen"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                                <span class="material-symbols-outlined text-base">filter_list</span>
                                Filtros
                            </button>

                            <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                                <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Columnas Visibles</p>
                                <div class="space-y-1">
                                    <template x-for="col in columns" :key="col.id">
                                        <label class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                            <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                                class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300" x-text="col.name"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="header-separator"></div>

                <div class="max-w-full overflow-x-auto rounded-b-2xl">
                    <table class="w-full text-left display" id="table-overdue">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th>Vehículo / Placa</th>
                                <th>Cliente / Contacto</th>
                                <th>Plan / Ciclo</th>
                                <th>Monto Mensual</th>
                                <th>Fecha Inicio / Cobro</th>
                                <th>Estado</th>
                                <th class="text-right no-export">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($overdueContracts as $contrato)
                                @include('pages.crm.contratos._table_row', ['contrato' => $contrato])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Content: Today -->
            <div x-show="tab === 'today'" x-transition x-cloak x-data="{
                search: '',
                filtersOpen: false,
                columns: [
                    { id: 0, name: 'Vehículo / Placa', visible: true },
                    { id: 1, name: 'Cliente / Contacto', visible: true },
                    { id: 2, name: 'Plan / Ciclo', visible: true },
                    { id: 3, name: 'Monto Mensual', visible: true },
                    { id: 4, name: 'Fecha Inicio / Cobro', visible: true },
                    { id: 5, name: 'Estado', visible: true }
                ],
                toggleColumn(col) {
                    const dt = $('#table-today').DataTable();
                    dt.column(col.id).visible(col.visible);
                }
            }"
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-amber-500">event_upcoming</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Facturas que Vencen Hoy</h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                            <input type="text" x-model="search"
                                @input="$('#table-today').DataTable().search(search).draw()"
                                placeholder="Buscar cobro..."
                                class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                        </div>

                        <div class="relative" @click.away="filtersOpen = false">
                            <button @click="filtersOpen = !filtersOpen"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                                <span class="material-symbols-outlined text-base">filter_list</span>
                                Filtros
                            </button>

                            <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                                <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Columnas Visibles</p>
                                <div class="space-y-1">
                                    <template x-for="col in columns" :key="col.id">
                                        <label class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                            <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                                class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300" x-text="col.name"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="header-separator"></div>

                <div class="max-w-full overflow-x-auto rounded-b-2xl">
                    <table class="w-full text-left display" id="table-today">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th>Vehículo / Placa</th>
                                <th>Cliente / Contacto</th>
                                <th>Plan / Ciclo</th>
                                <th>Monto Mensual</th>
                                <th>Fecha Inicio / Cobro</th>
                                <th>Estado</th>
                                <th class="text-right no-export">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($todayContracts as $contrato)
                                @include('pages.crm.contratos._table_row', ['contrato' => $contrato])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Content: Up to Date -->
            <div x-show="tab === 'up_to_date'" x-transition x-cloak x-data="{
                search: '',
                filtersOpen: false,
                columns: [
                    { id: 0, name: 'Vehículo / Placa', visible: true },
                    { id: 1, name: 'Cliente / Contacto', visible: true },
                    { id: 2, name: 'Plan / Ciclo', visible: true },
                    { id: 3, name: 'Monto Mensual', visible: true },
                    { id: 4, name: 'Fecha Inicio / Cobro', visible: true },
                    { id: 5, name: 'Estado', visible: true }
                ],
                toggleColumn(col) {
                    const dt = $('#table-up-to-date').DataTable();
                    dt.column(col.id).visible(col.visible);
                }
            }"
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-emerald-500">verified</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Cobros Al Día</h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                            <input type="text" x-model="search"
                                @input="$('#table-up-to-date').DataTable().search(search).draw()"
                                placeholder="Buscar cobro..."
                                class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                        </div>

                        <div class="relative" @click.away="filtersOpen = false">
                            <button @click="filtersOpen = !filtersOpen"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                                <span class="material-symbols-outlined text-base">filter_list</span>
                                Filtros
                            </button>

                            <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                                <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Columnas Visibles</p>
                                <div class="space-y-1">
                                    <template x-for="col in columns" :key="col.id">
                                        <label class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                            <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                                class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300" x-text="col.name"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="header-separator"></div>

                <div class="max-w-full overflow-x-auto rounded-b-2xl">
                    <table class="w-full text-left display" id="table-up-to-date">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th>Vehículo / Placa</th>
                                <th>Cliente / Contacto</th>
                                <th>Plan / Ciclo</th>
                                <th>Monto Mensual</th>
                                <th>Fecha Inicio / Cobro</th>
                                <th>Estado</th>
                                <th class="text-right no-export">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($upToDateContracts as $contrato)
                                @include('pages.crm.contratos._table_row', ['contrato' => $contrato])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Content: All -->
            <div x-show="tab === 'all'" x-transition x-cloak x-data="{
                search: '',
                filtersOpen: false,
                columns: [
                    { id: 0, name: 'Vehículo / Placa', visible: true },
                    { id: 1, name: 'Cliente / Contacto', visible: true },
                    { id: 2, name: 'Plan / Ciclo', visible: true },
                    { id: 3, name: 'Monto Mensual', visible: true },
                    { id: 4, name: 'Fecha Inicio / Cobro', visible: true },
                    { id: 5, name: 'Estado', visible: true }
                ],
                toggleColumn(col) {
                    const dt = $('#table-all').DataTable();
                    dt.column(col.id).visible(col.visible);
                }
            }"
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-brand-500">history</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Historial Completo</h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                            <input type="text" x-model="search"
                                @input="$('#table-all').DataTable().search(search).draw()"
                                placeholder="Buscar cobro..."
                                class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                        </div>

                        <div class="relative" @click.away="filtersOpen = false">
                            <button @click="filtersOpen = !filtersOpen"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                                <span class="material-symbols-outlined text-base">filter_list</span>
                                Filtros
                            </button>

                            <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                                <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Columnas Visibles</p>
                                <div class="space-y-1">
                                    <template x-for="col in columns" :key="col.id">
                                        <label class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                            <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                                class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300" x-text="col.name"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="header-separator"></div>

                <div class="max-w-full overflow-x-auto rounded-b-2xl">
                    <table class="w-full text-left display" id="table-all">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th>Vehículo / Placa</th>
                                <th>Cliente / Contacto</th>
                                <th>Plan / Ciclo</th>
                                <th>Monto Mensual</th>
                                <th>Fecha Inicio / Cobro</th>
                                <th>Estado</th>
                                <th class="text-right no-export">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($allContracts as $contrato)
                                @include('pages.crm.contratos._table_row', ['contrato' => $contrato])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Content: Payments History -->
            <div x-show="tab === 'payments'" x-transition x-cloak>
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="overflow-x-auto rounded-2xl border border-gray-100 dark:border-gray-700">
                        <table class="w-full text-left display" id="table-payments-history">
                            <thead class="bg-gray-50 dark:bg-gray-900/50 uppercase tracking-wider text-gray-400 font-bold text-[10px]">
                                <tr>
                                    <th>Cliente</th>
                                    <th>Placa</th>
                                    <th>Plan / Servicio</th>
                                    <th>Fecha Venc. / Pago</th>
                                    <th>Concepto / Periodo</th>
                                    <th>Monto</th>
                                    <th>Factura</th>
                                    <th>Estado</th>
                                    <th class="text-right no-export">Archivos</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($payments as $pago)
                                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                                        <td class="px-4 py-3 font-bold text-gray-900 dark:text-white">
                                            @if($pago->client)
                                                <a href="{{ route('crm.show', $pago->client) }}" class="hover:underline text-brand-600 font-black">
                                                    {{ $pago->client_name ?: $pago->client->name }}
                                                </a>
                                            @else
                                                <span class="font-bold text-gray-700 dark:text-gray-300">
                                                    {{ $pago->client_name ?: 'Cliente Eliminado' }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 font-semibold text-gray-800 dark:text-gray-200">
                                            {{ $pago->vehicle_plate ?: 'N/A' }}
                                        </td>
                                        <td class="px-4 py-3 font-medium text-gray-500 dark:text-gray-400">
                                            {{ $pago->plan_name ?: 'N/A' }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="font-bold text-gray-800 dark:text-gray-200">
                                                {{ $pago->due_date ? $pago->due_date->format('d/m/Y') : 'N/A' }}
                                            </div>
                                            @if($pago->validated_at)
                                                <div class="text-[10px] text-emerald-500 font-medium">
                                                    Pagado: {{ $pago->validated_at->format('d/m/Y') }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-gray-700 dark:text-gray-300">
                                                {{ $pago->period ?: 'Pago de servicio' }}
                                            </div>
                                            @if($pago->payment_method)
                                                <div class="text-[10px] text-gray-400 capitalize">
                                                    Método: {{ $pago->payment_method }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 font-bold text-brand-600 dark:text-brand-400 whitespace-nowrap">
                                            {{ app_setting('currency_symbol', 'L.') }} {{ number_format($pago->amount, 2) }}
                                        </td>
                                        <td class="px-4 py-3">
                                            @if($pago->invoice_number)
                                                <span class="inline-flex items-center gap-1 bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-400 px-2 py-0.5 rounded text-[10px] font-bold">
                                                    <span class="material-symbols-outlined text-[10px]">receipt</span>
                                                    {{ $pago->invoice_number }}
                                                </span>
                                            @else
                                                <span class="text-gray-400 italic text-[10px]">Sin Factura</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            @php
                                                $statusColors = [
                                                    'validated' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400',
                                                    'pendiente' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400',
                                                    'comprobante_recibido' => 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-400',
                                                    'rechazado' => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400',
                                                ];
                                                $statusLabels = [
                                                    'validated' => 'Validado',
                                                    'pendiente' => 'Pendiente',
                                                    'comprobante_recibido' => 'Recibido',
                                                    'rechazado' => 'Rechazado',
                                                ];
                                            @endphp
                                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold {{ $statusColors[$pago->status] ?? 'bg-gray-100 text-gray-800' }}">
                                                {{ $statusLabels[$pago->status] ?? $pago->status }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <div class="flex flex-wrap items-center justify-end gap-1.5">
                                                @if($pago->voucher_path)
                                                    <a href="{{ Storage::url($pago->voucher_path) }}" target="_blank"
                                                       class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600"
                                                       title="Ver Comprobante">
                                                        <span class="material-symbols-outlined text-sm">receipt_long</span>
                                                    </a>
                                                @endif
                                                @if($pago->invoice_path)
                                                    <a href="{{ Storage::url($pago->invoice_path) }}" target="_blank"
                                                       class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20"
                                                       title="Ver Factura PDF">
                                                        <span class="material-symbols-outlined text-sm">picture_as_pdf</span>
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-8 text-center text-gray-400 italic">
                                            No hay registros de pago en el sistema.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Script de Notificación de Cobro por WhatsApp -->
    <script>
        function cobrarContrato(clientId, clientName, amount) {
            Swal.fire({
                title: '¿Enviar Recordatorio de Cobro?',
                html: `Se enviará un recordatorio de cobro por WhatsApp a:<br><b>${clientName}</b> por un monto de <b>L. ${amount}</b>.`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#4f46e5',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sí, enviar cobro',
                cancelButtonText: 'Cancelar',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return fetch(`/crm/${clientId}/send-payment-notification`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        }
                    })
                    .then(response => {
                        if (!response.ok) {
                            return response.json().then(err => { 
                                throw new Error(err.message || 'Error en el envío del mensaje');
                            });
                        }
                        return response.json();
                    })
                    .catch(error => {
                        Swal.showValidationMessage(`Fallo: ${error.message}`);
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    Swal.fire({
                        title: '¡Enviado!',
                        text: result.value.message || 'El cobro y recordatorio ha sido enviado con éxito.',
                        icon: 'success',
                        timer: 3500,
                        showConfirmButton: false
                    });
                }
            });
        }
    </script>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            const commonButtons = [
                { extend: 'csv', text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV', exportOptions: { columns: ':visible:not(.no-export)', format: window.getExportFormatter() } },
                { extend: 'excel', text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel', exportOptions: { columns: ':visible:not(.no-export)', format: window.getExportFormatter() } },
                { extend: 'pdf', text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF', orientation: 'landscape', exportOptions: { columns: ':visible:not(.no-export)', format: window.getExportFormatter() } },
                { extend: 'print', text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir', exportOptions: { columns: ':visible:not(.no-export)', format: window.getExportFormatter() } }
            ];

            const datatableConfig = (tableId, orderCol = 4, orderDir = 'asc') => ({
                disableAutoIndex: true,
                buttons: commonButtons,
                pageLength: 25,
                language: {
                    emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                    <span class="material-symbols-outlined text-4xl text-gray-300">verified</span>
                                    <p class="font-bold text-gray-400 uppercase tracking-tighter">Sin cobros en esta sección</p>
                                </div>`
                },
                order: [
                    [orderCol, orderDir]
                ]
            });

            initTailwindDataTable('#table-overdue', datatableConfig('#table-overdue', 4, 'asc'));
            initTailwindDataTable('#table-today', datatableConfig('#table-today', 4, 'asc'));
            initTailwindDataTable('#table-up-to-date', datatableConfig('#table-up-to-date', 4, 'asc'));
            initTailwindDataTable('#table-all', datatableConfig('#table-all', 4, 'desc'));
            initTailwindDataTable('#table-payments-history', datatableConfig('#table-payments-history', 3, 'desc'));
        });
    </script>
@endpush
