@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb pageTitle="Lotes de Accesorios" />
        @can('accessories.create')
        <div class="flex items-center gap-3">
            <a href="{{ route('accessory-batches.create') }}" class="btn inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-600 transition-colors">
                <span class="material-symbols-outlined text-sm">add</span>
                Nuevo Lote
            </a>
        </div>
        @endcan
    </div>

    <div class="space-y-6">
        <div x-data="{
            search: '',
            filtersOpen: false,
            columns: [
                { id: 0, name: 'Lote', visible: true },
                { id: 1, name: 'Tipo', visible: true },
                { id: 2, name: 'Almacén', visible: true },
                { id: 3, name: 'Cantidad', visible: true },
                { id: 4, name: 'Fecha Recepción', visible: true },
                { id: 5, name: 'Acciones', visible: true }
            ],
            toggleColumn(col) {
                const dt = $('#batches-table').DataTable();
                dt.column(col.id).visible(col.visible);
            }
        }" class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            
            <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">inventory_2</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Listado de Lotes</h3>
                </div>

                <div class="flex items-center gap-3">
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" x-model="search"
                            @input="$('#batches-table').DataTable().search(search).draw()"
                            placeholder="Buscar lote..."
                            class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                    </div>

                    <div class="relative" @click.away="filtersOpen = false">
                        <button @click="filtersOpen = !filtersOpen"
                            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                            <span class="material-symbols-outlined text-base">filter_list</span>
                            Filtros
                        </button>
                        <!-- Dropdown -->
                        <div x-show="filtersOpen" x-transition class="absolute right-0 mt-2 w-64 max-h-75 overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl z-50 hidden dark:border-gray-700 dark:bg-gray-800" :class="{'hidden': !filtersOpen}">
                            <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Columnas Visibles</p>
                            <div class="space-y-1">
                                <template x-for="col in columns" :key="col.id">
                                    <label class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                        <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)" class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                        <span class="text-xs font-bold text-gray-700 dark:text-gray-300" x-text="col.name"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="header-separator border-t border-gray-200 dark:border-gray-700"></div>

            <div class="max-w-full overflow-x-auto rounded-b-2xl p-5 pt-0">
                <table id="batches-table" class="w-full text-left display">
                    <thead>
                        <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400 bg-gray-50/50 dark:bg-gray-800/50">
                            <th class="px-5 py-3">Lote</th>
                            <th class="px-5 py-3">Tipo</th>
                            <th class="px-5 py-3">Almacén</th>
                            <th class="px-5 py-3">Cantidad</th>
                            <th class="px-5 py-3">Fecha Recepción</th>
                            <th class="px-5 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<x-datatable 
    id="batches-table" 
    ajaxUrl="{{ route('accessory-batches.index') }}"
    order="[[4, 'desc']]"
>
    <x-slot name="columns">
        {
            data: 'name',
            render: data => `<span class="font-semibold text-gray-800 dark:text-gray-200 ml-2">${data}</span>`
        },
        {
            data: 'type_name',
            render: data => `<span class="text-gray-600 dark:text-gray-400">${data}</span>`
        },
        {
            data: 'warehouse_name',
            render: data => `<span class="text-gray-600 dark:text-gray-400">${data}</span>`
        },
        {
            data: 'quantity',
            render: data => `<span class="font-bold text-gray-800 dark:text-gray-200">${data}</span>`
        },
        {
            data: 'formatted_date',
            render: data => `<span class="text-gray-600 dark:text-gray-400">${data}</span>`
        },
        {
            data: 'actions',
            orderable: false,
            searchable: false
        }
    </x-slot>
</x-datatable>
@endpush
