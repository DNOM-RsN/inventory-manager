@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Gestion de Modelos" />
            <div class="flex items-center gap-3">
                <a href="{{ route('crm.catalog.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-bold text-indigo-700 transition-all hover:bg-indigo-100 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-400">
                    <span class="material-symbols-outlined text-sm">storefront</span>
                    Ver Catalogo
                </a>
                <a href="{{ route('equipment-models.create') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-bold text-white transition-all hover:bg-indigo-700 shadow-lg shadow-indigo-200 dark:shadow-none">
                    <span class="material-symbols-outlined text-sm">add</span>
                    Nuevo Modelo
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10 flex items-center gap-3 text-emerald-700 dark:text-emerald-400">
                <span class="material-symbols-outlined">check_circle</span>
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        <div x-data="{ search: '', filtersOpen: false }"
             class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 transition-all">

            <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-indigo-500">precision_manufacturing</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Modelos de Equipos</h3>
                </div>

                <div class="flex items-center gap-3">
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" x-model="search"
                            @input="$('#models-table').DataTable().search(search).draw()"
                            placeholder="Buscar modelo..."
                            class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-indigo-300 focus:ring-4 focus:ring-indigo-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all w-64">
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
                            <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Acciones</p>
                            <button onclick="modelTable.ajax.reload()" class="w-full flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 text-xs font-bold text-gray-700 dark:text-gray-300 transition-colors">
                                <span class="material-symbols-outlined text-sm">refresh</span>
                                Actualizar Lista
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="header-separator"></div>

            <div class="max-w-full overflow-x-auto rounded-b-2xl">
                <table id="models-table" class="w-full text-left display">
                    <thead>
                        <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                            <th class="w-16">Foto</th>
                            <th>Modelo</th>
                            <th>Marca</th>
                            <th>Precio Venta</th>
                            <th>Stock Activo</th>
                            <th class="text-right">Acciones</th>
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
        let modelTable;

        $(document).ready(function() {
            modelTable = initTailwindDataTable('#models-table', {
                processing: true,
                serverSide: true,
                stateSave: true, // Persistencia de filtros y pagina
                ajax: '{{ route('equipment-models.index') }}',
                buttons: [
                    {
                        extend: 'csv',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                        exportOptions: { columns: [1, 2, 3, 4], format: window.getExportFormatter() }
                    },
                    {
                        extend: 'excel',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                        exportOptions: { columns: [1, 2, 3, 4], format: window.getExportFormatter() }
                    }
                ],
                columns: [
                    { 
                        data: 'image_url', 
                        name: 'image_path', 
                        orderable: false, 
                        searchable: false,
                        render: (data) => {
                            if (data) {
                                return `<div class="h-10 w-10 overflow-hidden rounded-xl border border-gray-100 bg-gray-50 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                                            <img src="${data}" class="h-full w-full object-cover" alt="Model">
                                        </div>`;
                            }
                            return `<div class="flex h-10 w-10 items-center justify-center rounded-xl border border-dashed border-gray-200 bg-gray-50 text-gray-400 dark:border-gray-700 dark:bg-gray-900">
                                        <span class="material-symbols-outlined text-sm">image</span>
                                    </div>`;
                        }
                    },
                    { data: 'name', name: 'name', render: (d) => {
                        return `<span class="font-bold text-gray-900 dark:text-white uppercase tracking-tight italic">${d}</span>`;
                    }},
                    { data: 'brand_name', name: 'brand.name', render: d => `<span class="inline-flex items-center rounded-lg bg-gray-100 dark:bg-gray-700 px-2.5 py-1 text-[10px] font-black uppercase tracking-tight text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-600/30">${d}</span>` },
                    { data: 'sale_price_formatted', name: 'sale_price', searchable: false, render: d => `<span class="font-black text-emerald-600 dark:text-emerald-400 text-sm">${d}</span>` },
                    { data: 'gps_devices_count', name: 'gps_devices_count', searchable: false, render: d => `<span class="font-mono text-xs font-bold">${d} uds.</span>` },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, render: function(data, type, row) {
                        const editUrl = `{{ url('inventory/equipment-models') }}/${row.id}/edit`;
                        return `<div class="flex justify-end gap-2">
                                    <a href="${editUrl}"
                                            class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-gray-600 shadow-sm transition-all hover:bg-gray-50 hover:border-gray-300 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                                        <span class="material-symbols-outlined text-sm!">edit</span>
                                        Editar
                                    </a>
                                    <button onclick="deleteModel(${row.id})"
                                            class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-red-600 shadow-sm transition-all hover:bg-red-50 hover:border-red-300 dark:bg-gray-800 dark:border-red-900/30 dark:text-red-400 dark:hover:bg-red-900/20">
                                        <span class="material-symbols-outlined text-sm!">delete</span>
                                        Eliminar
                                    </button>
                                </div>`;
                    }}
                ],
                language: {
                    emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                    <span class="material-symbols-outlined text-4xl text-gray-300 font-light">precision_manufacturing</span>
                                    <p class="font-bold text-gray-400 uppercase tracking-tighter text-sm">Sin modelos registrados</p>
                                    <p class="text-[10px] font-medium text-gray-500 italic">Haz clic en 'Nuevo Modelo' para comenzar.</p>
                                </div>`
                },
                order: [[2, 'asc'], [1, 'asc']],
                pageLength: 25
            });
        });

        window.deleteModel = function(id) {
            Swal.fire({
                title: 'ELIMINAR MODELO?',
                text: "Esta accion no se puede deshacer.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'SI, ELIMINAR',
                cancelButtonText: 'CANCELAR',
                customClass: {
                    container: 'rounded-3xl',
                    popup: 'rounded-3xl',
                    confirmButton: 'rounded-xl font-bold uppercase text-xs px-6 py-3',
                    cancelButton: 'rounded-xl font-bold uppercase text-xs px-6 py-3'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/inventory/equipment-models/${id}`,
                        method: 'DELETE',
                        data: { _token: '{{ csrf_token() }}' },
                        success: function(res) {
                            window.showToast('success', res.success);
                            modelTable.ajax.reload();
                        },
                        error: function(err) {
                            const msg = err.responseJSON?.error || 'Error al eliminar';
                            Swal.fire({ icon: 'error', title: 'Error', text: msg });
                        }
                    });
                }
            });
        }
    </script>
@endpush
