@extends('layouts.app')



@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Detalle de Programación" />
            <div class="flex items-center gap-3">
                <x-ui.button variant="outline" size="md" href="{{ route('inventory.gps-devices.programming-history') }}">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    Regresar al Historial
                </x-ui.button>
            </div>
        </div>

        <!-- Info Header -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div
                class="bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm flex items-center gap-4">
                <div
                    class="h-12 w-12 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 flex items-center justify-center">
                    <span class="material-symbols-outlined">person</span>
                </div>
                <div>
                    <p class="text-[10px] uppercase font-black text-gray-400 tracking-widest">Técnico</p>
                    <p class="text-sm font-black text-gray-800 dark:text-white">
                        {{ $devices->first()->programmer->name ?? 'N/A' }}
                    </p>
                </div>
            </div>

            <div
                class="bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm flex items-center gap-4">
                <div
                    class="h-12 w-12 rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400 flex items-center justify-center">
                    <span class="material-symbols-outlined">calendar_today</span>
                </div>
                <div>
                    <p class="text-[10px] uppercase font-black text-gray-400 tracking-widest">Fecha</p>
                    <p class="text-sm font-black text-gray-800 dark:text-white">
                        {{ \Carbon\Carbon::parse($date)->translatedFormat('d M, Y') }}
                    </p>
                </div>
            </div>

            <div
                class="bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm flex items-center gap-4">
                <div
                    class="h-12 w-12 rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400 flex items-center justify-center">
                    <span class="material-symbols-outlined">check_circle</span>
                </div>
                <div>
                    <p class="text-[10px] uppercase font-black text-gray-400 tracking-widest">Total Programados</p>
                    <p class="text-sm font-black text-gray-800 dark:text-white">
                        {{ $devices->count() }} Dispositivos
                    </p>
                </div>
            </div>
        </div>

        <div x-data="{
            search: '',
            filtersOpen: false,
            columns: [
                { id: 1, name: 'Lote / Ref', visible: true },
                { id: 2, name: 'Marca', visible: true },
                { id: 3, name: 'Modelo', visible: true },
                { id: 4, name: 'IMEI', visible: true },
                { id: 5, name: 'Punto Dist.', visible: true },
                { id: 6, name: 'ICCID', visible: true },
                { id: 7, name: 'Almacén', visible: true },
                { id: 8, name: 'Caja', visible: true },
                { id: 9, name: 'Hora Prog.', visible: true },
                { id: 10, name: 'Estado', visible: true }
            ],
            toggleColumn(col) {
                const dt = $('#history-detail-table').DataTable();
                dt.column(col.id).visible(col.visible);
            }
        }"
            class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">barcode_scanner</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Equipos
                        Programados</h3>
                </div>

                <div class="flex items-center gap-3">
                    <div class="relative">
                        <span
                            class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" x-model="search"
                            @input="$('#history-detail-table').DataTable().search(search).draw()"
                            placeholder="Buscar en historial..."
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
                <table id="history-detail-table" class="w-full text-left display">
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
                            <th class="text-center">Hora Prog.</th>
                            <th class="text-center">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($devices as $device)
                            <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/2 transition-colors">
                                <td class="index-column text-center font-black text-gray-400 text-xs"></td>
                                <td class="px-5 py-4">
                                    @if($device->gpsBatch)
                                        <div class="flex items-center gap-2">
                                            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                                                <span class="material-symbols-outlined text-[16px]">inventory_2</span>
                                            </div>
                                            <span class="text-[11px] font-black text-gray-900 dark:text-gray-100 uppercase tracking-tight">
                                                {{ $device->gpsBatch->name }}
                                            </span>
                                        </div>
                                    @else
                                        <span class="text-[10px] font-bold text-gray-300 uppercase italic">N/A</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter">{{ $device->brand }}</span>
                                </td>
                                <td>
                                    <span class="text-sm font-black text-gray-900 dark:text-gray-100">{{ $device->model }}</span>
                                </td>
                                <td>
                                    <div class="flex items-center gap-2 font-mono text-xs font-black tracking-widest text-gray-800 dark:text-gray-300">
                                        <span class="material-symbols-outlined text-gray-400 text-sm">barcode_scanner</span>
                                        {{ $device->imei }}
                                    </div>
                                </td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-black text-gray-700 dark:text-gray-300 uppercase tracking-tighter">{{ $device->distributionPoint->name ?? 'N/A' }}</span>
                                    </div>
                                </td>
                                <td>
                                    @if ($device->simCard)
                                        <span class="text-[9px] font-bold text-gray-400 uppercase">{{ $device->simCard->iccid }}</span>
                                    @else
                                        <span class="text-[10px] font-bold text-gray-300 uppercase italic">N/A</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-xs font-black {{ $device->warehouse ? 'text-gray-800 dark:text-gray-200' : 'text-gray-300' }}">{{ $device->warehouse->name ?? 'N/A' }}</span>
                                </td>
                                <td>
                                    @if ($device->box_code)
                                        <div class="flex items-center gap-1 text-[10px] font-black text-blue-500 uppercase">
                                            <span class="material-symbols-outlined text-[12px]">package_2</span>
                                            {{ $device->box_code }}
                                        </div>
                                    @else
                                        <span class="text-[10px] font-bold text-gray-300 uppercase underline decoration-gray-200">SIN CAJA</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="inline-flex items-center rounded-lg bg-gray-100 px-2 py-1 text-[10px] font-black uppercase text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                        {{ \Carbon\Carbon::parse($device->programmed_at)->format('H:i:s') }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    {!! \App\Helpers\StatusBadge::render($device->status) !!}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            initTailwindDataTable('#history-detail-table', {
                pdfOrientation: 'landscape',
                columns: [
                    { data: 'lote' },
                    { data: 'marca' },
                    { data: 'modelo' },
                    { data: 'imei' },
                    { data: 'punto' },
                    { data: 'iccid' },
                    { data: 'almacen' },
                    { data: 'caja' },
                    { data: 'hora' },
                    { data: 'estado' }
                ],
                buttons: [{
                        extend: 'csv',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                        exportOptions: {
                            columns: ':visible',
                            format: window.getExportFormatter()
                        }
                    },
                    {
                        extend: 'excel',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                        exportOptions: {
                            columns: ':visible',
                            format: window.getExportFormatter()
                        }
                    },
                    {
                        extend: 'pdf',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                        orientation: 'landscape',
                        exportOptions: {
                            columns: ':visible',
                            format: window.getExportFormatter()
                        }
                    },
                    {
                        extend: 'print',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                        exportOptions: {
                            columns: ':visible',
                            format: window.getExportFormatter()
                        }
                    }
                ],
                pageLength: 25,
                order: [
                    [9, 'desc'] // Order by Time column (index 9 now because index 0 is '#')
                ]
            });
        });
    </script>
@endpush
