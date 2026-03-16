@extends('layouts.app')

@push('styles')
    {{-- DataTables Core --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    {{-- Buttons Extension --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">

    <style>
        /* UIS DataTables Styling */
        .dataTables_wrapper {
            padding: 1.5rem !important;
            padding-top: 0.5rem !important;
        }

        /* Gradient Separator Line */
        .header-separator {
            height: 1px;
            width: 100%;
            background: linear-gradient(to right, transparent, #e5e7eb, transparent);
        }

        .dark .header-separator {
            background: linear-gradient(to right, transparent, #374151, transparent);
        }

        .dataTables_filter {
            color: #4b5563 !important;
            font-size: 0.875rem !important;
            font-weight: 500 !important;
            margin-bottom: 1rem !important;
        }

        .dark .dataTables_filter {
            color: #9ca3af !important;
        }

        .dataTables_filter input {
            border-radius: 0.75rem !important;
            border: 1px solid #e5e7eb !important;
            padding: 0.5rem 1rem !important;
            background: #f9fafb !important;
            font-weight: 600 !important;
            font-size: 0.875rem !important;
            outline: none !important;
            margin-left: 0.5rem !important;
        }

        .dark .dataTables_filter input {
            background: #111827 !important;
            border-color: #374151 !important;
            color: #fff !important;
        }

        table.dataTable {
            border-bottom: none !important;
            border-collapse: collapse !important;
        }

        table.dataTable thead th {
            border-bottom: 1px solid #f3f4f6 !important;
            padding: 1rem 1.5rem !important;
            background: #f9fafb !important;
            color: #4b5563 !important;
            /* Standard Header Gray */
        }

        .dark table.dataTable thead th {
            background: rgba(17, 24, 39, 0.4) !important;
            border-color: #1f2937 !important;
            color: #9ca3af !important;
            /* Lighter Header Gray for Dark Mode */
        }

        table.dataTable tbody td {
            padding: 1rem 1.5rem !important;
            border-bottom: 1px solid #f3f4f6 !important;
        }

        .dark table.dataTable tbody td {
            border-color: #374151 !important;
            color: #9ca3af !important;
        }

        .dt-buttons {
            display: flex !important;
            gap: 0.5rem !important;
            margin-bottom: 1.5rem !important;
        }

        .dt-button {
            border-radius: 0.75rem !important;
            border: 1px solid #e5e7eb !important;
            background: #fff !important;
            padding: 0.5rem 1rem !important;
            font-size: 0.75rem !important;
            font-weight: 800 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.05em !important;
            color: #4b5563 !important;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
            transition: all 0.2s !important;
        }

        .dark .dt-button {
            background: #1f2937 !important;
            border-color: #374151 !important;
            color: #d1d5db !important;
        }

        .dt-button:hover {
            background: #f3f4f6 !important;
            border-color: #d1d5db !important;
        }

        .dark .dt-button:hover {
            background: #374151 !important;
            border-color: #4b5563 !important;
        }

        .dataTables_info {
            color: #6b7280 !important;
            font-size: 0.875rem !important;
            font-weight: 500 !important;
            margin-top: 1rem !important;
        }

        .dark .dataTables_info {
            color: #9ca3af !important;
        }

        .dataTables_paginate {
            margin-top: 1rem !important;
        }

        .dataTables_paginate .paginate_button {
            border-radius: 0.5rem !important;
            font-weight: 600 !important;
            padding: 0.4rem 0.8rem !important;
        }

        .dark .dataTables_paginate .paginate_button {
            color: #9ca3af !important;
        }

        .dataTables_paginate .paginate_button.current {
            background: #3b82f6 !important;
            border-color: #3b82f6 !important;
            color: #fff !important;
        }

        /* Custom Scrollbar for Dropdowns */
        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(107, 114, 128, 0.2);
            border-radius: 20px;
        }

        .dark .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(156, 163, 175, 0.2);
        }

        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: rgba(107, 114, 128, 0.4);
        }

        [x-cloak] { display: none !important; }
    </style>
@endpush

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Inventario Global de GPS" />
            <div class="flex items-center gap-3">
                <x-ui.button variant="outline" size="md" href="{{ route('gps-devices.mass-install.index') }}">
                    <span class="material-symbols-outlined">upload_file</span>
                    Carga Masiva (Instalado)
                </x-ui.button>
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
                { id: 0, name: 'Lote / Ref', visible: true },
                { id: 1, name: 'Marca', visible: true },
                { id: 2, name: 'Modelo', visible: true },
                { id: 3, name: 'IMEI / Serie', visible: true },
                { id: 4, name: 'MSISDN', visible: true },
                { id: 5, name: 'ICCID', visible: true },
                { id: 6, name: 'Almacén', visible: true },
                { id: 7, name: 'Caja', visible: true },
                { id: 8, name: 'Estado', visible: true }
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
                            <th>MSISDN (SIM)</th>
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
    {{-- Dependencies --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>

    {{-- Extensions --}}
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

    <script>
        $(document).ready(function() {
            var exportFormatter = {
                body: function(data, row, column, node) {
                    var $node = $(node);
                    var $clone = $node.clone();
                    $clone.find('.material-symbols-outlined, .material-icons').remove();
                    return $clone.text().replace(/\s+/g, ' ').trim();
                }
            };

            $('#gps-devices-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('api.gps-devices.data') }}",
                    type: "GET"
                },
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
                        data: 'msisdn',
                        render: data => data ?
                            `<span class="text-xs font-black text-brand-600 tracking-tight">${data}</span>` :
                            '<span class="text-[10px] font-bold text-gray-300 uppercase italic">N/A</span>'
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
                dom: '<"flex justify-start mb-4"B>rt<"flex justify-between items-center mt-4"ip>',
                buttons: [{
                        extend: 'csv',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                        exportOptions: {
                            columns: [0, 1, 2, 3, 4, 5, 6, 7, 8],
                            format: exportFormatter
                        }
                    },
                    {
                        extend: 'excel',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                        exportOptions: {
                            columns: [0, 1, 2, 3, 4, 5, 6, 7, 8],
                            format: exportFormatter
                        }
                    },
                    {
                        extend: 'pdf',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                        orientation: 'landscape',
                        pageSize: 'A4',
                        exportOptions: {
                            columns: [0, 1, 2, 3, 4, 5, 6, 7, 8],
                            format: exportFormatter
                        }
                    },
                    {
                        extend: 'print',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                        exportOptions: {
                            columns: [0, 1, 2, 3, 4, 5, 6, 7, 8],
                            format: exportFormatter
                        }
                    }

                ],
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
                },
                pageLength: 25,
                order: [
                    [2, 'asc']
                ],
                columnDefs: [{
                    targets: 9,
                    orderable: false
                }]

            });
        });
    </script>
@endpush
