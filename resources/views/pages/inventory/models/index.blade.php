@extends('layouts.app')

@push('styles')
    {{-- DataTables Core --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    {{-- Buttons Extension --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">

    <style>
        /* UIS DataTables Styling - Matching GpsReview Style */
        .dataTables_wrapper {
            padding: 1.5rem !important;
            padding-top: 0.5rem !important;
        }

        .header-separator {
            height: 1px;
            width: 100%;
            background: linear-gradient(to right, transparent, #e5e7eb, transparent);
        }

        .dark .header-separator {
            background: linear-gradient(to right, transparent, #374151, transparent);
        }

        .dataTables_filter {
            display: none !important;
        }

        table.dataTable {
            border-bottom: none !important;
            border-collapse: collapse !important;
            width: 100% !important;
        }

        table.dataTable thead th {
            border-bottom: 1px solid #f3f4f6 !important;
            padding: 1rem 1.5rem !important;
            background: #f9fafb !important;
            color: #4b5563 !important;
            font-size: 10px !important;
            font-weight: 900 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.1em !important;
        }

        .dark table.dataTable thead th {
            background: rgba(17, 24, 39, 0.4) !important;
            border-color: #1f2937 !important;
            color: #9ca3af !important;
        }

        table.dataTable tbody td {
            padding: 1rem 1.5rem !important;
            border-bottom: 1px solid #f3f4f6 !important;
        }

        .dark table.dataTable tbody td {
            border-color: #374151 !important;
            color: #9ca3af !important;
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

        .dataTables_paginate .paginate_button.current {
            background: #6366f1 !important; /* Indigo for models */
            border-color: #6366f1 !important;
            color: #fff !important;
        }
    </style>
@endpush

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Gestión de Modelos" />
            <button onclick="openCreateModelModal()"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-bold text-white transition-all hover:bg-indigo-700 shadow-lg shadow-indigo-200 dark:shadow-none">
                <span class="material-symbols-outlined text-sm">add</span>
                Nuevo Modelo
            </button>
        </div>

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
                            <th>ID</th>
                            <th>Modelo</th>
                            <th>Marca</th>
                            <th>Stock Activo</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal para Crear/Editar -->
    <div id="modelModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
        <div class="flex min-h-screen items-center justify-center p-4">
            <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" onclick="closeModelModal()"></div>

            <div class="relative w-full max-w-md transform overflow-hidden rounded-3xl bg-white p-8 shadow-2xl transition-all dark:bg-gray-800 border border-white/10">
                <div class="flex items-center justify-between mb-6">
                    <h3 id="modelModalTitle" class="text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight">Nuevo Modelo</h3>
                    <button onclick="closeModelModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form id="modelForm" class="space-y-5">
                    @csrf
                    <input type="hidden" id="modelId" name="modelId">

                    <div class="space-y-1.5">
                        <label class="px-1 text-[10px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Marca Asociada</label>
                        <select name="brand_id" id="modelBrandId" required
                            class="w-full h-12 rounded-2xl border border-gray-200 bg-gray-50/50 px-4 text-sm font-semibold shadow-sm focus:border-indigo-600 focus:ring-4 focus:ring-indigo-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-white outline-none transition-all appearance-none cursor-pointer">
                            <option value="">Selecciona una marca</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}">{{ $brand->name }} ({{ strtoupper($brand->type) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="px-1 text-[10px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Nombre del Modelo</label>
                        <input type="text" name="name" id="modelName" required placeholder="Ej: GV300W"
                            class="w-full h-12 rounded-2xl border border-gray-200 bg-gray-50/50 px-4 text-sm font-semibold shadow-sm focus:border-indigo-600 focus:ring-4 focus:ring-indigo-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-white outline-none transition-all">
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="button" onclick="closeModelModal()"
                            class="flex-1 h-12 rounded-2xl border border-gray-200 bg-white text-xs font-black uppercase text-gray-600 transition-all hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="flex-1 h-12 rounded-2xl bg-indigo-600 text-xs font-black uppercase text-white shadow-lg shadow-indigo-200 transition-all hover:bg-indigo-700 dark:shadow-none">
                            Guardar Modelo
                        </button>
                    </div>
                </form>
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
        let modelTable;

        $(document).ready(function() {
            var exportFormatter = {
                body: function(data, row, column, node) {
                    var $node = $(node);
                    var $clone = $node.clone();
                    $clone.find('.material-symbols-outlined, .material-icons').remove();
                    return $clone.text().replace(/\s+/g, ' ').trim();
                }
            };

            modelTable = $('#models-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('equipment-models.index') }}',
                dom: '<"flex justify-start mb-4"B>rt<"flex justify-between items-center mt-4"ip>',
                buttons: [
                    {
                        extend: 'csv',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                        className: 'dt-button',
                        exportOptions: { columns: [0, 1, 2, 3], format: exportFormatter }
                    },
                    {
                        extend: 'excel',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                        className: 'dt-button',
                        exportOptions: { columns: [0, 1, 2, 3], format: exportFormatter }
                    }
                ],
                columns: [
                    { data: 'id', name: 'id', render: d => `<span class="text-[10px] font-black text-gray-400">#${d}</span>` },
                    { data: 'name', name: 'name', render: d => `<span class="font-bold text-gray-900 dark:text-white uppercase tracking-tight italic">${d}</span>` },
                    { data: 'brand_name', name: 'brand.name', render: d => `<span class="inline-flex items-center rounded-lg bg-gray-100 dark:bg-gray-700 px-2.5 py-1 text-[10px] font-black uppercase tracking-tight text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-600/30">${d}</span>` },
                    { data: 'gps_devices_count', name: 'gps_devices_count', searchable: false, render: d => `<span class="font-mono text-xs font-bold">${d} uds.</span>` },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, render: function(data, type, row) {
                        return `<div class="flex justify-end gap-2">
                                    <button onclick="editModel(${row.id}, '${row.name}', ${row.brand_id})"
                                            class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-gray-600 shadow-sm transition-all hover:bg-gray-50 hover:border-gray-300 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                                        <span class="material-symbols-outlined text-sm!">edit</span>
                                        Editar
                                    </button>
                                    <button onclick="deleteModel(${row.id})"
                                            class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-red-600 shadow-sm transition-all hover:bg-red-50 hover:border-red-300 dark:bg-gray-800 dark:border-red-900/30 dark:text-red-400 dark:hover:bg-red-900/20">
                                        <span class="material-symbols-outlined text-sm!">delete</span>
                                        Eliminar
                                    </button>
                                </div>`;
                    }}
                ],
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json',
                    emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                    <span class="material-symbols-outlined text-4xl text-gray-300 font-light">precision_manufacturing</span>
                                    <p class="font-bold text-gray-400 uppercase tracking-tighter text-sm">Sin modelos registrados</p>
                                    <p class="text-[10px] font-medium text-gray-500 italic">Asocia modelos a tus marcas para el inventario.</p>
                                </div>`
                },
                order: [[2, 'asc'], [1, 'asc']],
                pageLength: 25
            });

            $('#modelForm').on('submit', function(e) {
                e.preventDefault();
                const id = $('#modelId').val();
                const url = id ? `/inventory/equipment-models/${id}` : '/inventory/equipment-models';
                const method = id ? 'PUT' : 'POST';

                $.ajax({
                    url: url,
                    method: method,
                    data: $(this).serialize(),
                    success: function(res) {
                        window.showToast('success', res.success);
                        closeModelModal();
                        modelTable.ajax.reload();
                    },
                    error: function(err) {
                        const msg = err.responseJSON?.message || 'Error al procesar la solicitud';
                        Swal.fire({ icon: 'error', title: 'Error', text: msg });
                    }
                });
            });
        });

        function openCreateModelModal() {
            $('#modelId').val('');
            $('#modelForm')[0].reset();
            $('#modelModalTitle').text('Nuevo Modelo');
            $('#modelModal').removeClass('hidden');
        }

        function closeModelModal() {
            $('#modelModal').addClass('hidden');
        }

        window.editModel = function(id, name, brandId) {
            $('#modelId').val(id);
            $('#modelName').val(name);
            $('#modelBrandId').val(brandId);
            $('#modelModalTitle').text('Editar Modelo');
            $('#modelModal').removeClass('hidden');
        }

        window.deleteModel = function(id) {
            Swal.fire({
                title: '¿ELIMINAR MODELO?',
                text: "Esta acción no se puede deshacer.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'SÍ, ELIMINAR',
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
