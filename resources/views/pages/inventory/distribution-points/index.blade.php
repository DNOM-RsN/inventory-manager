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
    </style>
@endpush

@section('content')
    <div x-data="{
        showForm: {{ $errors->any() ? 'true' : 'false' }},
        editMode: {{ old('_method') === 'PUT' ? 'true' : 'false' }},
        form: {
            id: {{ Js::from(old('id')) }},
            name: {{ Js::from(old('name', '')) }},
            type: {{ Js::from(old('type', '')) }},
            address: {{ Js::from(old('address', '')) }},
            contact_name: {{ Js::from(old('contact_name', '')) }},
            contact_phone: {{ Js::from(old('contact_phone', '')) }}
        },

        openCreateForm() {
            this.resetForm();
            this.editMode = false;
            this.showForm = true;
        },

        openEditForm(point) {
            this.form.id = point.id;
            this.form.name = point.name;
            this.form.type = point.type;
            this.form.address = point.address;
            this.form.contact_name = point.contact_name;
            this.form.contact_phone = point.contact_phone;
            this.editMode = true;
            this.showForm = true;
        },

        closeForm() {
            this.showForm = false;
            this.resetForm();
        },

        resetForm() {
            this.form = {
                id: null,
                name: '',
                type: '',
                address: '',
                contact_name: '',
                contact_phone: ''
            };
        },

        confirmDelete(url) {
            Swal.fire({
                title: '¿Eliminar Punto?',
                text: 'Se eliminará esta ubicación. Esta acción es irreversible.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
                color: document.documentElement.classList.contains('dark') ? '#f3f4f6' : '#111827',
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = url;

                    const csrfToken = document.querySelector('meta[name=\'csrf-token\']').getAttribute('content');
                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = '_token';
                    csrfInput.value = csrfToken;
                    form.appendChild(csrfInput);

                    const methodInput = document.createElement('input');
                    methodInput.type = 'hidden';
                    methodInput.name = '_method';
                    methodInput.value = 'DELETE';
                    form.appendChild(methodInput);

                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
    }">
        <x-common.page-breadcrumb pageTitle="Gestión de Puntos de Entrega" />

        <div class="space-y-6" x-show="!showForm">
            <!-- Header -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <x-ui.button variant="outline" size="sm" href="{{ route('inventory.distributions.create') }}">
                        <span class="material-symbols-outlined !text-sm">arrow_back</span>
                        Regresar a Nueva Distribución
                    </x-ui.button>
                </div>
                <div class="flex items-center gap-3">
                    @can('distribution_points.create')
                        <x-ui.button variant="grad-primary" size="md" @click="openCreateForm()">
                            <span class="material-symbols-outlined">add_location_alt</span>
                            Nueva Ubicación
                        </x-ui.button>
                    @endcan
                </div>
            </div>

            <!-- Table Card -->
            <div x-data="{
                search: '',
                filtersOpen: false,
                columns: [
                    { id: 0, name: 'Nombre', visible: true },
                    { id: 1, name: 'Tipo', visible: true },
                    { id: 2, name: 'Stock GPS', visible: true },
                    @can('distribution_points.view_materials')
                    { id: 3, name: 'Stock Materiales', visible: true },
                    @endcan
                    { id: 4, name: 'Dirección', visible: true },
                    { id: 5, name: 'Contacto', visible: true },
                    { id: 6, name: 'Acciones', visible: true }
                ],
                toggleColumn(col) {
                    const dt = $('#points-table').DataTable();
                    dt.column(col.id).visible(col.visible);
                }
            }"
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-brand-500">store</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Catálogo de
                            Ubicaciones</h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                            <input type="text" x-model="search"
                                @input="$('#points-table').DataTable().search(search).draw()"
                                placeholder="Buscar ubicación..."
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
                    <table id="points-table" class="w-full text-left display">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th>Nombre</th>
                                <th>Tipo</th>
                                <th>Stock GPS</th>
                                @can('distribution_points.view_materials')
                                <th>Stock Materiales</th>
                                @endcan
                                <th>Dirección</th>
                                <th>Contacto</th>
                                @canany(['distribution_points.view', 'distribution_points.edit', 'distribution_points.delete'])
                                <th class="text-right">Acciones</th>
                                @endcanany
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($points as $point)
                                <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/2 transition-colors">
                                    <td class="px-5 py-4">
                                        <span
                                            class="text-sm font-black text-gray-900 dark:text-white">{{ $point->name }}</span>
                                    </td>
                                    <td>
                                        <span
                                            class="inline-flex rounded-full bg-brand-50 px-2.5 py-1 text-xs font-bold text-brand-700 dark:bg-brand-900/30 dark:text-brand-400">
                                            {{ $point->type }}
                                        </span>
                                    </td>
                                    <td>
                                        @php
                                            $gpsCount = $point->active_gps->count();
                                        @endphp
                                        @if ($gpsCount > 0)
                                            <span
                                                class="inline-flex items-center gap-1 rounded-md bg-green-50 px-2 py-1 text-xs font-bold text-green-700 ring-1 ring-inset ring-green-600/20 dark:bg-green-500/10 dark:text-green-400 dark:ring-green-500/20">
                                                <span class="material-symbols-outlined text-[14px]">router</span>
                                                {{ $gpsCount }} Activos
                                            </span>
                                        @else
                                            <span class="text-[10px] font-bold text-gray-400 uppercase">Sin Equipos</span>
                                        @endif
                                    </td>
                                    @can('distribution_points.view_materials')
                                    <td>
                                        @if ($point->active_materials->count() > 0)
                                            <div class="flex flex-wrap gap-1">
                                                @foreach ($point->active_materials as $matName => $qty)
                                                    <span
                                                        class="inline-flex items-center gap-1 rounded-md bg-blue-50 px-2 py-1 text-[10px] font-bold text-blue-700 ring-1 ring-inset ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-500/20">
                                                        {{ $qty }}x {{ $matName }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-[10px] font-bold text-gray-400 uppercase">Sin Material</span>
                                        @endif
                                    </td>
                                    @endcan
                                    <td>
                                        <span
                                            class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ Str::limit($point->address, 50) }}</span>
                                    </td>
                                    <td>
                                        <div class="flex flex-col">
                                            <span
                                                class="text-xs font-bold text-gray-800 dark:text-gray-200">{{ $point->contact_name }}</span>
                                            <span class="text-[10px] text-gray-500">{{ $point->contact_phone }}</span>
                                        </div>
                                    </td>
                                    @canany(['distribution_points.view', 'distribution_points.edit', 'distribution_points.delete'])
                                    <td class="text-right">
                                        <div class="flex justify-end gap-2 text-nowrap">
                                            @can('distribution_points.view')
                                            <a href="{{ route('distribution-points.show', $point) }}"
                                                class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-blue-600 shadow-sm transition-all hover:bg-blue-50 hover:border-blue-300 dark:bg-gray-800 dark:border-blue-900/30 dark:text-blue-400 dark:hover:bg-blue-900/20">
                                                <span class="material-symbols-outlined text-sm!">visibility</span>
                                                Visualizar
                                            </a>
                                            @endcan
                                            @can('distribution_points.edit')
                                                <button @click="openEditForm({{ $point }})"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-gray-600 shadow-sm transition-all hover:bg-gray-50 hover:border-gray-300 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                                                    <span class="material-symbols-outlined text-sm!">edit</span>
                                                    Editar
                                                </button>
                                            @endcan
                                            @can('distribution_points.delete')
                                                <button type="button"
                                                    @click="confirmDelete('{{ route('distribution-points.destroy', $point) }}')"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-red-600 shadow-sm transition-all hover:bg-red-50 hover:border-red-300 dark:bg-gray-800 dark:border-red-900/30 dark:text-red-400 dark:hover:bg-red-900/20">
                                                    <span class="material-symbols-outlined text-sm!">delete</span>
                                                    Eliminar
                                                </button>
                                            @endcan
                                        </div>
                                    </td>
                                    @endcanany
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create/Edit Form -->
        <div x-show="showForm" style="display: none;" x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
            class="rounded-3xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-700 dark:bg-gray-800 lg:p-10">

            <div class="mb-8 flex items-center justify-between">
                <h4 class="text-xl font-semibold text-gray-800 dark:text-white/90"
                    x-text="editMode ? 'Editar Ubicación' : 'Nueva Ubicación'"></h4>
                <x-ui.button type="button" variant="outline" size="sm" @click="closeForm()">
                    <span class="material-symbols-outlined !text-sm">arrow_back</span>
                    Volver a la lista
                </x-ui.button>
            </div>

            <form :action="editMode ? '/inventory/distribution-points/' + form.id : '{{ route('distribution-points.store') }}'"
                method="POST">
                @csrf
                <template x-if="editMode">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="id" x-model="form.id">

                <div class="grid grid-cols-1 gap-x-6 gap-y-6 sm:grid-cols-2">
                    <div class="col-span-1">
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nombre</label>
                        <input type="text" name="name" x-model="form.name" required
                            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                    </div>

                    <div class="col-span-1">
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipo (Ej.
                            Financiera, Dealer)</label>
                        <input type="text" name="type" x-model="form.type" required
                            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                    </div>

                    <div class="col-span-1 sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Dirección
                            Completa</label>
                        <textarea name="address" x-model="form.address" rows="3"
                            class="dark:bg-dark-900 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"></textarea>
                    </div>

                    <div class="col-span-1">
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nombre de
                            Contacto</label>
                        <input type="text" name="contact_name" x-model="form.contact_name"
                            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                    </div>

                    <div class="col-span-1">
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Teléfono</label>
                        <input type="text" name="contact_phone" x-model="form.contact_phone"
                            class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
                    </div>

                    <div class="col-span-1 sm:col-span-2 flex items-center justify-end w-full gap-3 mt-4">
                        <button @click="closeForm()" type="button"
                            class="flex w-full justify-center rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] dark:hover:text-gray-200 sm:w-auto">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="flex justify-center w-full px-4 py-3 text-sm font-medium text-white rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600 sm:w-auto">
                            <span x-text="editMode ? 'Actualizar' : 'Crear'"></span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    {{-- Dependencies --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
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

            var table = $('#points-table').DataTable({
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
                columnDefs: [{
                    targets: @can('distribution_points.view_materials') 6 @else 5 @endcan,
                    orderable: false
                }],
                order: [
                    [0, 'asc']
                ]
            });
        });

        // Flash Message Handling using SweetAlert2
        document.addEventListener('DOMContentLoaded', function() {

            @if ($errors->any())
                Swal.fire({
                    icon: 'error',
                    title: 'Errores Detectados',
                    html: `
                        <ul class="text-left text-sm">
                            @foreach ($errors->all() as $error)
                                <li>• {{ $error }}</li>
                            @endforeach
                        </ul>
                    `,
                    background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
                    color: document.documentElement.classList.contains('dark') ? '#f3f4f6' : '#111827',
                });
            @endif
        });
    </script>
@endpush
