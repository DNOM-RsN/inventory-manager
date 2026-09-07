@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Gestión de Tareas" />
            <div class="flex items-center gap-3">
                <x-ui.button variant="grad-primary" size="md" href="{{ route('tasks.create') }}">
                    <span class="material-symbols-outlined">add_task</span>
                    Nueva Tarea
                </x-ui.button>
            </div>
        </div>

        <div class="space-y-6">
            <div x-data="{
                search: '',
                filtersOpen: false,
                columns: [
                    { id: 0, name: 'ID', visible: true },
                    { id: 1, name: 'Título', visible: true },
                    { id: 2, name: 'Tipo', visible: true },
                    { id: 3, name: 'Técnicos', visible: true },
                    { id: 4, name: 'Estado', visible: true },
                    { id: 5, name: 'Ítems Asignados', visible: true },
                    { id: 6, name: 'Acciones', visible: true }
                ],
                toggleColumn(col) {
                    const dt = $('#tasks-table').DataTable();
                    dt.column(col.id).visible(col.visible);
                }
            }"
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-brand-500">task</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Lista de Tareas</h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                            <input type="text" x-model="search"
                                @input="$('#tasks-table').DataTable().search(search).draw()"
                                placeholder="Buscar tareas..."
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
                    <table id="tasks-table" class="w-full text-left display">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th>ID</th>
                                <th>Título</th>
                                <th>Tipo</th>
                                <th>Técnicos</th>
                                <th>Estado</th>
                                <th>Ítems Asignados</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <!-- DataTables -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <x-datatable 
        id="tasks-table" 
        ajaxUrl="{{ route('tasks.index') }}"
    >
        <x-slot name="columns">
            { data: 'id', name: 'id' },
            { data: 'title', name: 'title' },
            { 
                data: 'type', 
                name: 'type',
                render: function(data) {
                    const labels = {
                        'nueva_instalacion': 'Nueva Instalación',
                        'migracion': 'Migración',
                        'revision': 'Revisión'
                    };
                    return `<span class="badge bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300 px-2 py-1 rounded text-xs font-bold">${labels[data] || data}</span>`;
                }
            },
            { data: 'technicians_names', name: 'technicians_names', orderable: false, searchable: false },
            { 
                data: 'status', 
                name: 'status',
                render: function(data) {
                    const badges = {
                        'pending': 'bg-yellow-100 text-yellow-800',
                        'in_progress': 'bg-blue-100 text-blue-800',
                        'completed': 'bg-green-100 text-green-800',
                        'cancelled': 'bg-red-100 text-red-800'
                    };
                    const labels = {
                        'pending': 'Pendiente',
                        'in_progress': 'En Progreso',
                        'completed': 'Completada',
                        'cancelled': 'Cancelada'
                    };
                    return `<span class="badge ${badges[data] || 'bg-gray-100 text-gray-800'} px-2 py-1 rounded text-xs font-bold">${labels[data] || data}</span>`;
                }
            },
            { data: 'items_count', name: 'items_count', orderable: false, searchable: false },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right no-export' }
        </x-slot>
    </x-datatable>
@endsection
