@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="{{ $title ?? 'Inventario Global' }}" />
        </div>

        <div class="space-y-6">
            <!-- Table Card -->
            <div x-data="{
                search: '',
                filtersOpen: false,
                columns: [
                    { id: 0, name: '# ID', visible: true },
                    { id: 1, name: 'Foto', visible: true },
                    { id: 2, name: 'Nombre / Modelo / Carrier', visible: true },
                    { id: 3, name: 'Categoría', visible: true },
                    { id: 4, name: 'Cantidad Disponible', visible: true },
                    { id: 5, name: 'Acciones', visible: true }
                ],
                toggleColumn(col) {
                    const dt = $('#global-inventory-table').DataTable();
                    dt.column(col.id).visible(col.visible);
                }
            }"
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-brand-500">inventory_2</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Stock Disponible</h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                            <input type="text" x-model="search"
                                @input="$('#global-inventory-table').DataTable().search(search).draw()"
                                placeholder="Buscar en inventario..."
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
                    <table id="global-inventory-table" class="w-full text-left display">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th class="text-center text-gray-400" style="width: 40px !important"># ID</th>
                                <th>Foto</th>
                                <th>Nombre / Modelo / Carrier</th>
                                <th>Categoría</th>
                                <th class="text-center">Cantidad Disponible</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($inventory as $index => $item)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="text-center text-gray-500">{{ $item->id ?? $index + 1 }}</td>
                                    <td>
                                        @if($item->photo)
                                            <div class="h-10 w-10 flex-shrink-0">
                                                <img class="h-10 w-10 rounded object-cover border border-gray-200 dark:border-gray-700 shadow-sm" 
                                                     src="{{ asset($item->photo) }}" 
                                                     alt="{{ $item->name }}"
                                                     onerror="this.onerror=null; this.src='data:image/svg+xml;charset=UTF-8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2240%22%20height%3D%2240%22%20viewBox%3D%220%200%2024%2024%22%20fill%3D%22none%22%20stroke%3D%22%239ca3af%22%20stroke-width%3D%222%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22%3E%3Crect%20x%3D%223%22%20y%3D%223%22%20width%3D%2218%22%20height%3D%2218%22%20rx%3D%222%22%20ry%3D%222%22%3E%3C%2Frect%3E%3Ccircle%20cx%3D%228.5%22%20cy%3D%228.5%22%20r%3D%221.5%22%3E%3C%2Fcircle%3E%3Cpolyline%20points%3D%2221%2015%2016%2010%205%2021%22%3E%3C%2Fpolyline%3E%3C%2Fsvg%3E';">
                                            </div>
                                        @else
                                            <div class="flex h-10 w-10 items-center justify-center rounded bg-gray-100 text-gray-400 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm">
                                                @if($item->category === 'Simcard')
                                                    <i class="fa-solid fa-sim-card text-xl"></i>
                                                @else
                                                    <i class="fa-solid fa-image text-xl"></i>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-gray-900 dark:text-gray-100 font-medium">
                                        {{ $item->name }}
                                    </td>
                                    <td>
                                        @php
                                            $badges = [
                                                'Material' => 'bg-blue-100 text-blue-800',
                                                'Dispositivo GPS' => 'bg-purple-100 text-purple-800',
                                                'Simcard' => 'bg-green-100 text-green-800',
                                                'Accesorio' => 'bg-orange-100 text-orange-800'
                                            ];
                                            $badgeClass = $badges[$item->category] ?? 'bg-gray-100 text-gray-800';
                                        @endphp
                                        <span class="badge {{ $badgeClass }} px-2 py-1 rounded text-xs font-semibold">
                                            {{ $item->category }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="inline-flex items-center justify-center rounded-full bg-blue-50 dark:bg-blue-900/30 px-2.5 py-0.5 text-sm font-semibold text-blue-600 dark:text-blue-400">
                                            {{ $item->stock }}
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        @if($item->route_name)
                                            <a href="{{ route($item->route_name) }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600 transition-colors">
                                                Ver Módulo
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-gray-500">No hay inventario disponible en el almacén.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            if (typeof $.fn.DataTable !== 'undefined') {
                $('#global-inventory-table').DataTable({
                    language: {
                        url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
                    },
                    order: [[ 3, "asc" ], [ 2, "asc" ]],
                    columnDefs: [
                        { orderable: false, targets: [1, 5] }
                    ],
                    // Use DOM setting to hide default search/length since we have custom alpine ones
                    dom: 't<"flex flex-col sm:flex-row justify-between items-center p-4"ip>'
                });
            }
        });
    </script>
@endpush
