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
                { id: 0, name: 'Guía', visible: true },
                { id: 1, name: 'Fecha / Hora', visible: true },
                { id: 2, name: 'Receptor', visible: true },
                { id: 3, name: 'Punto de Entrega', visible: true },
                { id: 4, name: 'Artículos', visible: true },
                { id: 5, name: 'Autorizado por', visible: true },
                { id: 6, name: 'Estado', visible: true }
            ],
            toggleColumn(col) {
                const table = $('#distributions-table').DataTable();
                const column = table.column(col.id);
                column.visible(col.visible);
            }
        }"
            class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                        <span class="material-symbols-outlined text-lg">history</span>
                    </div>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">
                        Registros de Distribución</h3>
                </div>

                <div class="flex items-center gap-3">
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" x-model="search"
                            @input="$('#distributions-table').DataTable().search(search).draw()"
                            placeholder="Buscar despachos..."
                            class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                    </div>

                    <div class="relative" @click.away="filtersOpen = false">
                        <button @click="filtersOpen = !filtersOpen"
                            class="inline-flex h-10 items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                            <span class="material-symbols-outlined text-base">filter_list</span>
                            <span class="hidden sm:inline">Filtros</span>
                        </button>

                        <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                            class="absolute right-0 mt-2 w-64 max-h-75 overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50"
                            style="display: none;">
                            <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Columnas Visibles</p>
                            <div class="space-y-1">
                                <template x-for="col in columns" :key="col.id">
                                    <label class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                        <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                            class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                        <span class="text-xs font-bold text-gray-700 dark:text-gray-300" x-text="col.name"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="header-separator"></div>

            <div class="max-w-full overflow-x-auto rounded-b-2xl">
                <table id="distributions-table" class="w-full text-left display text-sm">
                    <thead>
                        <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                            <th class="px-4 py-3 text-left">Guía</th>
                            <th class="px-4 py-3 text-left">Fecha / Hora</th>
                            <th class="px-4 py-3 text-left">Receptor (Técnico)</th>
                            <th class="px-4 py-3 text-left">Punto de Entrega</th>
                            <th class="px-4 py-3 text-left">Artículos</th>
                            <th class="px-4 py-3 text-left">Autorizado por</th>
                            <th class="px-4 py-3 text-left">Estado / Proceso</th>
                            @can('distributions.view')
                                <th class="px-4 py-3 text-right">Acciones</th>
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
    <x-datatable 
        id="distributions-table" 
        ajaxUrl="{{ route('inventory.distributions.index') }}"
        order="[[1, 'desc']]"
        pageLength="10"
    >
        <x-slot name="columns">
            { data: 'guide_number', name: 'id' },
            { data: 'created_at_fmt', name: 'created_at' },
            { data: 'recipient', name: 'recipient.name' },
            { data: 'dest', name: 'destination' },
            { data: 'items_html', name: 'items_count', searchable: false },
            { data: 'issuer', name: 'issuer.name' },
            { data: 'progress_html', name: 'progress', orderable: false, searchable: false },
            @can('distributions.view')
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right no-export whitespace-nowrap' }
            @endcan
        </x-slot>
    </x-datatable>
@endpush
