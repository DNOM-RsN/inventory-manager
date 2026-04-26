@extends('layouts.app')



@section('content')
    <div class="space-y-6">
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

        <div x-data="{
            search: '',
            filtersOpen: false,
            columns: [
                { id: 1, name: 'Lote / Ref', visible: true },
                { id: 2, name: 'Marca', visible: true },
                { id: 3, name: 'Modelo', visible: true },
                { id: 4, name: 'IMEI / Serie', visible: true },
                { id: 5, name: 'Punto de Dist.', visible: true },
                { id: 6, name: 'ICCID', visible: true },
                { id: 7, name: 'Almacén', visible: true },
                { id: 8, name: 'Caja', visible: true },
                { id: 9, name: 'Estado', visible: true }
            ],
            toggleColumn(col) {
                const table = $('#gps-devices-table').DataTable();
                const column = table.column(col.id);
                column.visible(col.visible);
            }
        }"
            class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">grid_view</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Listado Maestro de
                        Dispositivos</h3>
                </div>

                <div class="flex items-center gap-3">
                    <div class="relative">
                        <span
                            class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" x-model="search"
                            @input="$('#gps-devices-table').DataTable().search(search).draw()"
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
                            class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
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
                <table id="gps-devices-table" class="w-full text-left display">
                    <thead>
                        <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                            <th>Lote / Referencia</th>
                            <th>Marca</th>
                            <th>Modelo</th>
                            <th>IMEI / Serie</th>
                            <th>Punto de Dist.</th>
                            <th>ICCID (SIM)</th>
                            <th>Almacén</th>
                            <th>Caja</th>
                            <th class="text-center">Estado</th>
                            <th class="text-right">Acciones</th>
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
        $(document).ready(function() {
            var table = initTailwindDataTable('#gps-devices-table', {
                processing: true,
                serverSide: true,
                pdfOrientation: 'landscape',
                ajax: {
                    url: "{{ route('api.gps-devices.data') }}",
                    type: "GET",
                    data: function(d) {
                        const urlParams = new URLSearchParams(window.location.search);
                        if (urlParams.has('point_id')) {
                            d.point_id = urlParams.get('point_id');
                        }
                        if (urlParams.has('status')) {
                            d.status = urlParams.get('status');
                        }
                    }
                },
                buttons: [{
                        extend: 'csv',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                        exportOptions: {
                            columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
                            format: window.getExportFormatter()
                        }
                    },
                    {
                        extend: 'excel',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                        exportOptions: {
                            columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
                            format: window.getExportFormatter()
                        }
                    },
                    {
                        extend: 'pdf',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                        orientation: 'landscape',
                        exportOptions: {
                            columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
                            format: window.getExportFormatter()
                        }
                    },
                    {
                        extend: 'print',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                        exportOptions: {
                            columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
                            format: window.getExportFormatter()
                        }
                    }
                ],
                columns: [{
                        data: 'batch_name',
                        render: function(data, type, row) {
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
                        render: function(data) {
                            const statusMap = {
                                'stock': {
                                    class: 'bg-blue-50 text-blue-600 ring-1 ring-blue-600/10 dark:bg-blue-500/10 dark:text-blue-400',
                                    label: 'En Stock'
                                },
                                'checked': {
                                    class: 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-600/10 dark:bg-emerald-500/10 dark:text-emerald-400',
                                    label: 'Revisado'
                                },
                                'programmed': {
                                    class: 'bg-indigo-50 text-indigo-600 ring-1 ring-indigo-600/10 dark:bg-indigo-500/10 dark:text-indigo-400',
                                    label: 'Programado'
                                },
                                'installed': {
                                    class: 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-600/10 dark:bg-emerald-500/10 dark:text-emerald-400',
                                    label: 'Instalado'
                                },
                                'distributed': {
                                    class: 'bg-purple-50 text-purple-600 ring-1 ring-purple-600/10 dark:bg-purple-500/10 dark:text-purple-400',
                                    label: 'Distribuido'
                                },
                                'damaged': {
                                    class: 'bg-rose-50 text-rose-600 ring-1 ring-rose-600/10 dark:bg-rose-500/10 dark:text-rose-400',
                                    label: 'Dañado'
                                },
                                'pending_check': {
                                    class: 'bg-amber-50 text-amber-600 ring-1 ring-amber-600/10 dark:bg-amber-500/10 dark:text-amber-400',
                                    label: 'Pendiente Revisión'
                                },
                                'pending_reception': {
                                    class: 'bg-amber-50 text-amber-600 ring-1 ring-amber-600/10 dark:bg-amber-500/10 dark:text-amber-400',
                                    label: 'Pendiente Recepción'
                                },
                                'desinstalado': {
                                    class: 'bg-orange-50 text-orange-600 ring-1 ring-orange-600/10 dark:bg-orange-500/10 dark:text-orange-400',
                                    label: 'Desinstalado'
                                }
                            };
                            const status = statusMap[data] || {
                                class: 'bg-gray-50 text-gray-600 ring-1 ring-gray-600/10',
                                label: data
                            };
                            return `<span class="inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-black uppercase tracking-tighter ${status.class}">${status.label}</span>`;
                        }
                    },
                    {
                        data: null,
                        orderable: false,
                        className: 'text-right',
                        render: function(data) {
                            return `
                                <div class="flex justify-end">
                                    <a href="/gps-batches/${data.batch_id}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] dark:hover:text-gray-200" title="Ver Lote Original">
                                        <span class="material-symbols-outlined !text-sm">visibility</span>
                                        Ver
                                    </a>
                                </div>`;
                        }
                    }
                ],
                order: [
                    [3, 'asc']
                ],
                columnDefs: [{
                    targets: 10,
                    orderable: false
                }],
                pageLength: 25
            });
        });
    </script>
@endpush
