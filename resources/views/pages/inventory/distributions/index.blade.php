@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Historial de Distribución" />
            @if (auth()->user()->can('distributions.create') ||
                    auth()->user()->can('distributions.create_from_warehouse') ||
                    auth()->user()->can('distributions.create_from_point'))
                <a href="{{ route('inventory.distributions.create') }}"
                    class="inline-flex h-10 sm:h-11 items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 sm:px-5 text-sm font-bold text-white shadow-lg shadow-brand-200 transition-all hover:bg-brand-700 hover:shadow-brand-300 dark:shadow-none">
                    <span class="material-symbols-outlined text-sm">local_shipping</span>
                    <span class="hidden xs:inline">Nueva Distribución</span>
                    <span class="inline xs:hidden">Asignar</span>
                </a>
            @endif
        </div>

        <div x-data="{
            search: '',
            filtersOpen: false,
            columns: [
                { id: 1, name: 'Guía', visible: true },
                { id: 2, name: 'Fecha / Hora', visible: true },
                { id: 3, name: 'Receptor', visible: true },
                { id: 4, name: 'Punto de Entrega', visible: true },
                { id: 5, name: 'Artículos', visible: true },
                { id: 6, name: 'Autorizado por', visible: true },
                { id: 7, name: 'Estado', visible: true }
            ],
            toggleColumn(col) {
                const table = $('#distributions-table').DataTable();
                const column = table.column(col.id);
                column.visible(col.visible);
            }
        }"
            class="overflow-hidden rounded-2xl border border-gray-200 bg-white pt-4 dark:border-white/[0.05] dark:bg-gray-800">
            <div
                class="flex flex-col gap-4 px-4 sm:px-6 mb-4 sm:flex-row sm:items-center sm:justify-between border-b border-gray-50 dark:border-gray-700/50 pb-4">
                <div class="flex items-center gap-3">
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                        <span class="material-symbols-outlined text-lg">history</span>
                    </div>
                    <h3 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">
                        Registros de Distribución</h3>
                </div>

                <div class="flex items-center gap-3 w-full sm:w-auto">
                    <div class="relative w-full sm:w-64">
                        <span
                            class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" x-model="search"
                            @input="$('#distributions-table').DataTable().search(search).draw()"
                            placeholder="Buscar despachos..."
                            class="h-10 w-full rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                    </div>

                    <div class="relative" @click.away="filtersOpen = false">
                        <button @click="filtersOpen = !filtersOpen"
                            class="inline-flex h-10 items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                            <span class="material-symbols-outlined text-base">filter_list</span>
                            <span class="hidden sm:inline">Columnas</span>
                        </button>

                        <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                            class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50"
                            style="display: none;">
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

            <div class="max-w-full overflow-x-auto rounded-b-2xl">
                <table id="distributions-table" class="w-full text-center display">
                    <thead>
                        <tr>
                            <th>Guía</th>
                            <th>Fecha / Hora</th>
                            <th>Receptor (Técnico)</th>
                            <th>Punto de Entrega</th>
                            <th>Artículos</th>
                            <th>Autorizado por</th>
                            <th>Estado / Proceso</th>
                            @can('distributions.view')
                                <th>Acciones</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800"></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            var table = initTailwindDataTable('#distributions-table', {
                processing: true,
                serverSide: true,
                responsive: true,
                ajax: '{{ route('inventory.distributions.index') }}',
                pdfOrientation: 'landscape',
                buttons: [{
                        extend: 'csv',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                        exportOptions: {
                            format: window.getExportFormatter()
                        }
                    },
                    {
                        extend: 'excel',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                        exportOptions: {
                            format: window.getExportFormatter()
                        }
                    },
                    {
                        extend: 'pdf',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                        orientation: 'landscape',
                        exportOptions: {
                            format: window.getExportFormatter()
                        }
                    },
                    {
                        extend: 'print',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                        exportOptions: {
                            format: window.getExportFormatter()
                        }
                    }
                ],
                columns: [{
                        data: 'guide_number',
                        name: 'id'
                    },
                    {
                        data: 'created_at_fmt',
                        name: 'created_at'
                    },
                    {
                        data: 'recipient',
                        name: 'recipient.name'
                    },
                    {
                        data: 'dest',
                        name: 'destination'
                    },
                    {
                        data: 'items_html',
                        name: 'items_count',
                        searchable: false
                    },
                    {
                        data: 'issuer',
                        name: 'issuer.name'
                    },
                    {
                        data: 'progress_html',
                        name: 'progress',
                        orderable: false,
                        searchable: false
                    },
                    @can('distributions.view')
                        {
                            data: 'action',
                            name: 'action',
                            orderable: false,
                            searchable: false
                        }
                    @endcan
                ],
                createdRow: function(row, data, dataIndex) {
                    $(row).addClass(
                        'group hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors');
                    $(row).find('td').addClass('text-center whitespace-nowrap align-middle');
                },
                pageLength: 10,
                order: [
                    [0, 'desc']
                ]
            });
        });
    </script>
@endpush
