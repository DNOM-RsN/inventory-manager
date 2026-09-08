@extends('layouts.app')



@section('content')
    <div class="space-y-6 w-full">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Inventario Global de GPS" />
            <div class="flex items-center gap-3">
                <x-ui.button variant="secondary" size="md" href="{{ route('reports.installations.index') }}">
                    <span class="material-symbols-outlined">analytics</span>
                    Historial Instalaciones
                </x-ui.button>
                @can('gps_devices.sync')
                <x-ui.button variant="primary" size="md" href="{{ route('gps-devices.sync.index') }}">
                    <span class="material-symbols-outlined">sync</span>
                    Pulse Sync
                </x-ui.button>
                @endcan
                <x-ui.button variant="outline" size="md" href="{{ route('gps-batches.index') }}">
                    <span class="material-symbols-outlined">inventory_2</span>
                    Ver por Lotes
                </x-ui.button>
            </div>
        </div>

        <div class="space-y-6">
            <div x-data="{
                search: '',
                filtersOpen: false,
                columns: [
                    { id: 0, name: 'Lote / Ref', visible: true },
                    { id: 1, name: 'Marca', visible: true },
                    { id: 2, name: 'Modelo', visible: true },
                    { id: 3, name: 'IMEI / Serie', visible: true },
                    { id: 4, name: 'Punto de Dist.', visible: true },
                    { id: 5, name: 'ICCID (SIM)', visible: true },
                    { id: 6, name: 'Almacén', visible: true },
                    { id: 7, name: 'Caja', visible: true },
                    { id: 8, name: 'Estado', visible: true },
                    { id: 9, name: 'Acciones', visible: true }
                ],
                toggleColumn(col) {
                    const dt = $('#gps-devices-table').DataTable();
                    dt.column(col.id).visible(col.visible);
                }
            }"
                class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-brand-500">grid_view</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Listado Maestro de Dispositivos</h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                            <input type="text" x-model="search"
                                @input="let dt = $('#gps-devices-table').DataTable(); if(dt) dt.search(search).draw();"
                                placeholder="Buscar dispositivos..."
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
                                class="absolute right-0 mt-2 w-64 max-h-75 overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                                <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Columnas
                                    Visibles</p>
                                <div class="space-y-1">
                                    <template x-for="col in columns" :key="col.id">
                                        <label
                                            class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                            <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                                class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300"
                                                x-text="col.name"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="header-separator"></div>

                <div class="max-w-full overflow-x-auto rounded-b-2xl">
                    <table id="gps-devices-table" class="w-full text-left display text-sm">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th class="px-4 py-3 text-left">Lote / Referencia</th>
                                <th class="px-4 py-3 text-left">Marca</th>
                                <th class="px-4 py-3 text-left">Modelo</th>
                                <th class="px-4 py-3 text-left">IMEI / Serie</th>
                                <th class="px-4 py-3 text-left">Punto de Dist.</th>
                                <th class="px-4 py-3 text-left">ICCID (SIM)</th>
                                <th class="px-4 py-3 text-left">Almacén</th>
                                <th class="px-4 py-3 text-left">Caja</th>
                                <th class="px-4 py-3 text-center">Estado</th>
                                <th class="px-4 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            {{-- Data loaded via AJAX --}}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.pageConfig = {
            routes: {
                gpsBatches: "{{ url('/gps-batches') }}/"
            }
        };
    </script>
    @vite(['resources/js/pages/gps-devices/index.js'])
    <x-datatable 
        id="gps-devices-table" 
        ajaxUrl="{{ route('api.gps-devices.data', request()->only(['point_id', 'status'])) }}"
        order="[[3, 'asc']]"
    >
        <x-slot name="columns">
            {
                data: 'batch_name',
                render: function(data) {
                    if (!data)
                        return '<span class="text-[10px] font-bold text-gray-300 uppercase italic">N/A</span>';
                    return `
                        <div class="flex items-center gap-2">
                            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                                <span class="material-symbols-outlined text-[16px]">inventory_2</span>
                            </div>
                            <span class="text-[11px] font-black text-gray-900 dark:text-gray-100 uppercase tracking-tight">
                                ${data}
                            </span>
                        </div>`;
                }
            },
            {
                data: 'brand',
                render: data =>
                    `<span class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter">${data}</span>`
            },
            {
                data: 'model',
                render: data =>
                    `<span class="text-sm font-black text-gray-900 dark:text-gray-100">${data}</span>`
            },
            {
                data: 'imei',
                render: data => `
                    <div class="flex items-center gap-2 font-mono text-xs font-black tracking-widest text-gray-800 dark:text-gray-300">
                        <span class="material-symbols-outlined text-gray-400 text-sm">barcode_scanner</span>
                        ${data}
                    </div>`
            },
            {
                data: 'distribution_point',
                render: data => `
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-black text-gray-700 dark:text-gray-300 uppercase tracking-tighter">${data}</span>
                    </div>`
            },
            {
                data: 'iccid',
                render: data => data ?
                    `<span class="text-[9px] font-bold text-gray-400 uppercase">${data}</span>` :
                    '<span class="text-[10px] font-bold text-gray-300 uppercase italic">N/A</span>'
            },
            {
                data: 'warehouse_name',
                render: data =>
                    `<span class="text-xs font-black ${data ? 'text-gray-800 dark:text-gray-200' : 'text-gray-300'}">${data || 'N/A'}</span>`
            },
            {
                data: 'box_code',
                render: data => data ? `
                    <div class="flex items-center gap-1 text-[10px] font-black text-blue-500 uppercase">
                        <span class="material-symbols-outlined text-[12px]">package_2</span>
                        ${data}
                    </div>` : '<span class="text-[10px] font-bold text-gray-300 uppercase underline decoration-gray-200">SIN CAJA</span>'
            },
            {
                data: 'status',
                className: 'text-center',
                render: data => window.getGpsStatusBadge ? window.getGpsStatusBadge(data) : data
            },
            {
                data: null,
                orderable: false,
                className: 'text-right no-export',
                render: function(data) {
                    return `
                        <div class="flex justify-end gap-2">
                            <a href="${window.pageConfig.routes.gpsBatches}${data.batch_id}" class="text-gray-400 hover:text-brand-500 transition-colors" title="Ver Lote Original">
                                <span class="material-symbols-outlined text-[20px]">visibility</span>
                            </a>
                        </div>`;
                }
            }
        </x-slot>
    </x-datatable>
@endpush
