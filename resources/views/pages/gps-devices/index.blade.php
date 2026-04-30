@extends('layouts.app')



@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Inventario Global de GPS" />
            <div class="flex items-center gap-3">
                <x-ui.button variant="secondary" size="md" href="{{ route('reports.installations.index') }}">
                    <span class="material-symbols-outlined">analytics</span>
                    Historial Instalaciones
                </x-ui.button>
                @can('gps_devices.sync')
                <x-ui.button variant="primary" size="md" href="{{ route('gps-devices.sync.index') }}">
                    <span class="material-symbols-outlined">sync</span>
                    Pulse Sync
                </x-ui.button>
                @endcan
                <x-ui.button variant="outline" size="md" href="{{ route('gps-batches.index') }}">
                    <span class="material-symbols-outlined">inventory_2</span>
                    Ver por Lotes
                </x-ui.button>
            </div>
        </div>

        <div x-data="{
            search: '',
            filtersOpen: false,
            columns: [
                { id: 1, name: 'Lote / Ref', visible: true },
                { id: 2, name: 'Marca', visible: true },
                { id: 3, name: 'Modelo', visible: true },
                { id: 4, name: 'IMEI / Serie', visible: true },
                { id: 5, name: 'Punto de Dist.', visible: true },
                { id: 6, name: 'ICCID', visible: true },
                { id: 7, name: 'Almacén', visible: true },
                { id: 8, name: 'Caja', visible: true },
                { id: 9, name: 'Estado', visible: true }
            ],
            toggleColumn(col) {
                const table = $('#gps-devices-table').DataTable();
                const column = table.column(col.id);
                column.visible(col.visible);
            }
        }"
            class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">grid_view</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Listado Maestro de
                        Dispositivos</h3>
                </div>

                <div class="flex items-center gap-3">
                    <div class="relative">
                        <span
                            class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" x-model="search"
                            @input="$('#gps-devices-table').DataTable().search(search).draw()"
                            placeholder="Buscar dispositivos..."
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
                <table id="gps-devices-table" class="w-full text-left display">
                    <thead>
                        <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                            <th>Lote / Referencia</th>
                            <th>Marca</th>
                            <th>Modelo</th>
                            <th>IMEI / Serie</th>
                            <th>Punto de Dist.</th>
                            <th>ICCID (SIM)</th>
                            <th>Almacén</th>
                            <th>Caja</th>
                            <th class="text-center">Estado</th>
                            <th class="text-right">Acciones</th>
                        </tr>

                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        {{-- Data loaded via AJAX --}}
                    </tbody>
                </table>
            </div>
        </div>

    </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.pageConfig = {
            routes: {
                apiData: "{{ route('api.gps-devices.data') }}",
                gpsBatches: "{{ url('/gps-batches') }}/"
            }
        };
    </script>
    @vite(['resources/js/pages/gps-devices/index.js'])
@endpush
