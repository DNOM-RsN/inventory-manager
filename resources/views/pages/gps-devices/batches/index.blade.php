@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Explorador Detallado de Lotes" />
            @can('gps_devices.create')
            <div class="flex items-center gap-3">
                <x-ui.button variant="outline" size="md" href="{{ route('gps-batches.create', ['mode' => 'file']) }}">
                    <span class="material-symbols-outlined">table_view</span>
                    Importar Excel
                </x-ui.button>
                <x-ui.button variant="grad-primary" size="md" href="{{ route('gps-batches.create') }}">
                    <span class="material-symbols-outlined">add</span>
                    Recibir Nuevo Lote
                </x-ui.button>
            </div>
            @endcan
        </div>

        <div x-data="{
            search: '',
            filtersOpen: false,
            columns: [
                { id: 0, name: 'Fecha', visible: true },
                { id: 1, name: 'Referencia', visible: true },
                { id: 2, name: 'Marca', visible: true },
                { id: 3, name: 'Modelo', visible: true },
                { id: 4, name: 'Total', visible: true },
                { id: 5, name: 'Recibidos', visible: true },
                { id: 6, name: 'Progreso', visible: true }
            ],
            toggleColumn(col) {
                const dt = $('#batches-table').DataTable();
                dt.column(col.id).visible(col.visible);
            }
        }"
            class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">analytics</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Reporte Maestro de
                        Lotes</h3>
                </div>

                <div class="flex items-center gap-3">
                    <div class="relative">
                        <span
                            class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" x-model="search"
                            @input="$('#batches-table').DataTable().search(search).draw()"
                            placeholder="Buscar lote o marca..."
                            class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                    </div>

                    <div class="relative" @click.away="filtersOpen = false">
                        <button @click="filtersOpen = !filtersOpen"
                            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] transition-all">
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
                <table id="batches-table" class="w-full text-left display">
                    <thead>
                        <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                            <th>Fecha</th>
                            <th>Referencia Lote</th>
                            <th>Marca</th>
                            <th>Modelo</th>
                            <th>Total Uds</th>
                            <th>Recibidos</th>
                            <th>Progreso %</th>
                            @canany(['gps_devices.validate', 'gps_devices.view', 'gps_devices.edit', 'gps_devices.delete'])
                            <th class="text-right">Gestión</th>
                            @endcanany
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    </tbody>
                </table>
            </div>
        </div>
@endsection

@push('scripts')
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

            var table = $('#batches-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('gps-batches.index') }}',
                columns: [
                    { data: 'created_at_fmt', name: 'created_at' },
                    { data: 'name_html', name: 'name' },
                    { data: 'brand_html', name: 'brand' },
                    { data: 'model_html', name: 'model' },
                    { data: 'devices_html', name: 'devices_count', searchable: false },
                    { data: 'received_html', name: 'received_count', searchable: false },
                    { data: 'progress_html', name: 'progress', orderable: false, searchable: false },
                    @canany(['gps_devices.validate', 'gps_devices.view'])
                    { data: 'actions', name: 'actions', orderable: false, searchable: false }
                    @endcanany
                ],
                createdRow: function(row, data, dataIndex) {
                    $(row).addClass('group hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors');
                },
                dom: '<"flex justify-start mb-4"B>rt<"flex justify-between items-center mt-4"ip>',
                buttons: [{
                        extend: 'csv',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                        exportOptions: {
                            columns: ':visible',
                            format: exportFormatter
                        }
                    },
                    {
                        extend: 'excel',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                        exportOptions: {
                            columns: ':visible',
                            format: exportFormatter
                        }
                    },
                    {
                        extend: 'pdf',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                        orientation: 'landscape',
                        pageSize: 'A4',
                        exportOptions: {
                            columns: ':visible',
                            format: exportFormatter
                        }
                    },
                    {
                        extend: 'print',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                        exportOptions: {
                            columns: ':visible',
                            format: exportFormatter
                        }
                    }
                ],
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
                },
                pageLength: 15,
                columnDefs: [
                    @canany(['gps_devices.validate', 'gps_devices.view'])
                    {
                        targets: 7,
                        orderable: false,
                        className: 'text-right'
                    }
                    @endcanany
                ],
                order: [
                    [0, 'desc']
                ]
            });
        });

        // Delete Batch Logic
        window.deleteBatch = function(id) {
            Swal.fire({
                title: '¿Eliminar Lote?',
                text: "Esta acción eliminará el lote y TODOS los dispositivos en estado de recepción afiliados a él. ¡No se puede revertir!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sí, Eliminar Todo',
                cancelButtonText: 'Cancelar',
                customClass: {
                    confirmButton: 'rounded-xl font-black uppercase tracking-widest text-xs px-6 py-3',
                    cancelButton: 'rounded-xl font-black uppercase tracking-widest text-xs px-6 py-3',
                    popup: 'rounded-2xl dark:bg-gray-800 dark:text-gray-100'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`/gps-batches/${id}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            window.showToast('success', data.success);
                            $('#batches-table').DataTable().ajax.reload(null, false);
                        } else {
                            window.showToast('error', data.error || 'Ocurrió un error al eliminar');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        window.showToast('error', 'Error de red o servidor al intentar eliminar.');
                    });
                }
            });
        };
    </script>

@endpush
