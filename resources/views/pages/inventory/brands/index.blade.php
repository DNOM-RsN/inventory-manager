@extends('layouts.app')


@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Gestión de Marcas" />
            <button onclick="openCreateModal()"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white transition-all hover:bg-blue-700 shadow-lg shadow-blue-200 dark:shadow-none">
                <span class="material-symbols-outlined text-sm">add</span>
                Nueva Marca
            </button>
        </div>

        <div x-data="{ search: '', filtersOpen: false }"
             class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 transition-all">

            <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-blue-500">branding_watermark</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Catálogo de Fabricantes</h3>
                </div>

                <div class="flex items-center gap-3">
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" x-model="search"
                            @input="$('#brands-table').DataTable().search(search).draw()"
                            placeholder="Buscar marca..."
                            class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-blue-300 focus:ring-4 focus:ring-blue-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all w-64">
                    </div>

                    <div class="relative" @click.away="filtersOpen = false">
                        <button @click="filtersOpen = !filtersOpen"
                            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                            <span class="material-symbols-outlined text-base">filter_list</span>
                            Filtros
                        </button>

                        <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                            class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50 shadow-2xl">
                            <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Acciones Rápidas</p>
                            <div class="space-y-1">
                                <button onclick="table.ajax.reload()" class="w-full flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 text-xs font-bold text-gray-700 dark:text-gray-300 transition-colors">
                                    <span class="material-symbols-outlined text-sm">refresh</span>
                                    Recargar Datos
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="header-separator"></div>

            <div class="max-w-full overflow-x-auto rounded-b-2xl">
                <table id="brands-table" class="w-full text-left display">
                    <thead>
                        <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Tipo</th>
                            <th>Descripción</th>
                            <th>Modelos</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal para Crear/Editar -->
    <div id="brandModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
        <div class="flex min-h-screen items-center justify-center p-4">
            <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" onclick="closeModal()"></div>

            <div class="relative w-full max-w-md transform overflow-hidden rounded-3xl bg-white p-8 shadow-2xl transition-all dark:bg-gray-800 border border-white/10">
                <div class="flex items-center justify-between mb-6">
                    <h3 id="modalTitle" class="text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight">Nueva Marca</h3>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form id="brandForm" class="space-y-5">
                    @csrf
                    <input type="hidden" id="brandId" name="brandId">

                    <div class="space-y-1.5">
                        <label class="px-1 text-[10px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Nombre de la Marca</label>
                        <input type="text" name="name" id="brandName" required placeholder="Ej: Queclink"
                            class="w-full h-12 rounded-2xl border border-gray-200 bg-gray-50/50 px-4 text-sm font-semibold shadow-sm focus:border-blue-600 focus:ring-4 focus:ring-blue-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-white outline-none transition-all">
                    </div>

                    <div class="space-y-1.5">
                        <label class="px-1 text-[10px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Tipo de Equipo</label>
                        <select name="type" id="brandType" required
                            class="w-full h-12 rounded-2xl border border-gray-200 bg-gray-50/50 px-4 text-sm font-semibold shadow-sm focus:border-blue-600 focus:ring-4 focus:ring-blue-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-white outline-none transition-all appearance-none cursor-pointer">
                            <option value="gps">GPS / Hardware</option>
                            <option value="sim">SIM Cards / Conectividad</option>
                            <option value="material">Material de Instalación</option>
                            <option value="other">Otro</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="px-1 text-[10px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Descripción (Opcional)</label>
                        <textarea name="description" id="brandDescription" rows="3" placeholder="Detalles adicionales..."
                            class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm font-semibold shadow-sm focus:border-blue-600 focus:ring-4 focus:ring-blue-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-white outline-none transition-all resize-none"></textarea>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="button" onclick="closeModal()"
                            class="flex-1 h-12 rounded-2xl border border-gray-200 bg-white text-xs font-black uppercase text-gray-600 transition-all hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="flex-1 h-12 rounded-2xl bg-blue-600 text-xs font-black uppercase text-white shadow-lg shadow-blue-200 transition-all hover:bg-blue-700 dark:shadow-none">
                            Guardar Marca
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let table;

        $(document).ready(function() {
            table = initTailwindDataTable('#brands-table', {
                processing: true,
                serverSide: true,
                ajax: '{{ route('brands.index') }}',
                buttons: [
                    {
                        extend: 'csv',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                        exportOptions: { columns: [0, 1, 2, 3, 4], format: window.getExportFormatter() }
                    },
                    {
                        extend: 'excel',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                        exportOptions: { columns: [0, 1, 2, 3, 4], format: window.getExportFormatter() }
                    },
                    {
                        extend: 'pdf',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                        orientation: 'portrait',
                        exportOptions: { columns: [0, 1, 2, 3, 4], format: window.getExportFormatter() }
                    }
                ],
                columns: [
                    { data: 'id', name: 'id', render: d => `<span class="text-[10px] font-black text-gray-400">#${d}</span>` },
                    { data: 'name', name: 'name', render: d => `<span class="font-bold text-gray-900 dark:text-white uppercase tracking-tight italic">${d}</span>` },
                    { data: 'type', name: 'type', render: d => {
                        const colors = { gps: 'blue', sim: 'emerald', material: 'amber', other: 'gray' };
                        const color = colors[d] || 'gray';
                        return `<span class="inline-flex items-center rounded-lg bg-${color}-50 dark:bg-${color}-500/10 px-2.5 py-1 text-[10px] font-black uppercase tracking-tight text-${color}-700 dark:text-${color}-400 border border-${color}-100 dark:border-${color}-900/30">${d}</span>`;
                    }},
                    { data: 'description', name: 'description', render: d => d ? `<span class="text-xs text-gray-500 dark:text-gray-400 font-medium">${d}</span>` : '<span class="text-gray-300">---</span>' },
                    { data: 'models_count', name: 'models_count', searchable: false, render: d => `<span class="font-mono text-xs font-bold">${d} refs.</span>` },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, render: function(data, type, row) {
                        return `<div class="flex justify-end gap-2">
                                    <button onclick="editBrand(${row.id}, '${row.name}', '${row.type}', '${row.description}')"
                                            class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-gray-600 shadow-sm transition-all hover:bg-gray-50 hover:border-gray-300 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                                        <span class="material-symbols-outlined text-sm!">edit</span>
                                        Editar
                                    </button>
                                    <button onclick="deleteBrand(${row.id})"
                                            class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-red-600 shadow-sm transition-all hover:bg-red-50 hover:border-red-300 dark:bg-gray-800 dark:border-red-900/30 dark:text-red-400 dark:hover:bg-red-900/20">
                                        <span class="material-symbols-outlined text-sm!">delete</span>
                                        Eliminar
                                    </button>
                                </div>`;
                    }}
                ],
                language: {
                    emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                    <span class="material-symbols-outlined text-4xl text-gray-300 font-light">branding_watermark</span>
                                    <p class="font-bold text-gray-400 uppercase tracking-tighter text-sm">Sin fabricantes registrados</p>
                                    <p class="text-[10px] font-medium text-gray-500 italic">Haz clic en 'Nueva Marca' para comenzar.</p>
                                </div>`
                },
                order: [[1, 'asc']],
                pageLength: 25
            });

            $('#brandForm').on('submit', function(e) {
                e.preventDefault();
                const id = $('#brandId').val();
                const url = id ? `/inventory/brands/${id}` : '/inventory/brands';
                const method = id ? 'PUT' : 'POST';

                $.ajax({
                    url: url,
                    method: method,
                    data: $(this).serialize(),
                    success: function(res) {
                        window.showToast('success', res.success);
                        closeModal();
                        table.ajax.reload();
                    },
                    error: function(err) {
                        const msg = err.responseJSON?.message || 'Error al procesar la solicitud';
                        Swal.fire({ icon: 'error', title: 'Error', text: msg, customClass: { confirmButton: 'rounded-xl font-bold uppercase text-xs px-6 py-3 bg-blue-600 text-white' } });
                    }
                });
            });
        });

        function openCreateModal() {
            $('#brandId').val('');
            $('#brandForm')[0].reset();
            $('#modalTitle').text('Nueva Marca');
            $('#brandModal').removeClass('hidden');
        }

        function closeModal() {
            $('#brandModal').addClass('hidden');
        }

        window.editBrand = function(id, name, type, description) {
            $('#brandId').val(id);
            $('#brandName').val(name);
            $('#brandType').val(type);
            $('#brandDescription').val(description === 'null' ? '' : description);
            $('#modalTitle').text('Editar Marca');
            $('#brandModal').removeClass('hidden');
        }

        window.deleteBrand = function(id) {
            Swal.fire({
                title: '¿ELIMINAR MARCA?',
                text: "Esta acción no se puede deshacer y podría afectar el stock.",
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
                        url: `/inventory/brands/${id}`,
                        method: 'DELETE',
                        data: { _token: '{{ csrf_token() }}' },
                        success: function(res) {
                            window.showToast('success', res.success);
                            table.ajax.reload();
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
