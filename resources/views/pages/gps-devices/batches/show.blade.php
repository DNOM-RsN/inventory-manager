@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Detalle de Lote: {{ $batch->name }}" />
            <div class="flex items-center gap-4">
                <a href="{{ route('gps-batches.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 transition-all hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700 dark:hover:bg-gray-700">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    Volver al listado
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-4">
            <!-- Info Card -->
            <div class="space-y-6 lg:col-span-1">
                <div
                    class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="p-6 border-b border-gray-100 dark:border-gray-800">
                        <h3 class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">Datos del
                            Lote</h3>
                    </div>
                    <div class="p-6 space-y-6">
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 ring-1 ring-blue-100 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-500/20">
                                <span class="material-symbols-outlined text-2xl">inventory_2</span>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase text-gray-400">Referencia Lote</p>
                                <p class="text-sm font-black text-gray-900 dark:text-gray-100 uppercase">{{ $batch->name }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gray-50 text-gray-600 ring-1 ring-gray-100 dark:bg-gray-500/10 dark:text-gray-400 dark:ring-gray-500/20">
                                <span class="material-symbols-outlined text-2xl">branding_watermark</span>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase text-gray-400">Marca</p>
                                <p class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase">{{ $batch->brand }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-400 dark:ring-indigo-500/20">
                                <span class="material-symbols-outlined text-2xl">precision_manufacturing</span>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase text-gray-400">Modelo</p>
                                <p class="text-sm font-bold text-gray-800 dark:text-gray-200">{{ $batch->model }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20">
                                <span class="material-symbols-outlined text-2xl">pin</span>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase text-gray-400">Volumen Total</p>
                                <p class="text-sm font-bold text-gray-800 dark:text-gray-200">{{ $batch->devices->count() }}
                                    Equipos</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-amber-50 text-amber-600 ring-1 ring-amber-100 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/20">
                                <span class="material-symbols-outlined text-2xl">package_2</span>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase text-gray-400">Cajas Totales</p>
                                <p class="text-sm font-bold text-gray-800 dark:text-gray-200">{{ $uniqueBoxesCount }} Cajas
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gray-50 text-gray-500 ring-1 ring-gray-200 dark:bg-gray-700/50 dark:text-gray-400 dark:ring-gray-700">
                                <span class="material-symbols-outlined text-2xl">event</span>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase text-gray-400">Fecha Reciba</p>
                                <p class="text-sm font-bold text-gray-800 dark:text-gray-200">
                                    {{ $batch->created_at->format('d/m/Y H:i') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Analysis Dashboard -->
            <div class="lg:col-span-3 space-y-6">
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <!-- Stock -->
                    <div class="rounded-2xl border border-gray-100 bg-emerald-50/30 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/5">
                        <div class="flex items-center justify-between">
                            <span class="material-symbols-outlined text-emerald-600">warehouse</span>
                            <span class="text-[10px] font-black uppercase text-emerald-600 tracking-wider">Stock</span>
                        </div>
                        <p class="mt-4 text-2xl font-black text-gray-900 dark:text-white">{{ $stats['stock'] }}</p>
                        <p class="text-[10px] font-bold text-gray-500 mt-1 uppercase">Disponibles</p>
                    </div>

                    <!-- Distributed -->
                    <div class="rounded-2xl border border-gray-100 bg-blue-50/30 p-4 dark:border-blue-500/20 dark:bg-blue-500/5">
                        <div class="flex items-center justify-between">
                            <span class="material-symbols-outlined text-blue-600">local_shipping</span>
                            <span class="text-[10px] font-black uppercase text-blue-600 tracking-wider">Ruta</span>
                        </div>
                        <p class="mt-4 text-2xl font-black text-gray-900 dark:text-white">{{ $stats['distributed'] }}</p>
                        <p class="text-[10px] font-bold text-gray-500 mt-1 uppercase">En posesión</p>
                    </div>

                    <!-- Installed -->
                    <div class="rounded-2xl border border-gray-100 bg-brand-50/30 p-4 dark:border-brand-500/20 dark:bg-brand-500/5">
                        <div class="flex items-center justify-between">
                            <span class="material-symbols-outlined text-brand-600">verified</span>
                            <span class="text-[10px] font-black uppercase text-brand-600 tracking-wider">Final</span>
                        </div>
                        <p class="mt-4 text-2xl font-black text-gray-900 dark:text-white">{{ $stats['installed'] }}</p>
                        <p class="text-[10px] font-bold text-gray-500 mt-1 uppercase">Instalados</p>
                    </div>

                    <!-- Review -->
                    <div class="rounded-2xl border border-gray-100 bg-red-50/30 p-4 dark:border-red-500/20 dark:bg-red-500/5">
                        <div class="flex items-center justify-between">
                            <span class="material-symbols-outlined text-red-600">error</span>
                            <span class="text-[10px] font-black uppercase text-red-600 tracking-wider">Fallas</span>
                        </div>
                        <p class="mt-4 text-2xl font-black text-gray-900 dark:text-white">{{ $stats['review'] }}</p>
                        <p class="text-[10px] font-bold text-gray-500 mt-1 uppercase">En Revisión</p>
                    </div>
                </div>
                <div
                    class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between p-6 border-b border-gray-100 dark:border-gray-800">
                        <h3 class="text-lg font-black text-gray-900 dark:text-white">Dispositivos en Lote</h3>
                        <span
                            class="rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-bold text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                            Total: {{ $devicesCount }}
                        </span>
                    </div>
                    <div class="max-w-full overflow-x-auto">
                        <table id="devices-table" class="w-full text-left display">
                            <thead>
                                <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                    <th>#</th>
                                    <th>IMEI / Serie</th>
                                    <th>Almacén</th>
                                    <th>Caja</th>
                                    <th class="text-center">Estado</th>

                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @push('scripts')
        <script>
            $(document).ready(function() {
                var table = initTailwindDataTable('#devices-table', {
                    processing: true,
                    serverSide: true,
                    ajax: '{{ route('gps-batches.show', $batch->id) }}',
                    dom: '<"flex flex-wrap justify-between items-center mb-4"Bf>rt<"flex justify-between items-center mt-4"ip>',
                    buttons: [{
                            extend: 'csv',
                            text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4],
                                format: window.getExportFormatter()
                            }
                        },
                        {
                            extend: 'excel',
                            text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4],
                                format: window.getExportFormatter()
                            }
                        },
                        {
                            extend: 'pdf',
                            text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                            orientation: 'portrait',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4],
                                format: window.getExportFormatter()
                            }
                        },
                        {
                            extend: 'print',
                            text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4],
                                format: window.getExportFormatter()
                            }
                        }
                    ],
                    columns: [
                        { 
                            data: 'index', 
                            name: 'index', 
                            orderable: false, 
                            searchable: false,
                            render: function (data, type, row, meta) {
                                return '<span class="px-6 py-4 text-xs font-bold text-gray-300 dark:text-gray-600">' + String(meta.row + meta.settings._iDisplayStart + 1).padStart(3, '0') + '</span>';
                            }
                        },
                        { data: 'imei_html', name: 'imei' },
                        { data: 'warehouse_html', name: 'warehouse.name' },
                        { data: 'box_html', name: 'box_code' },
                        { data: 'status_html', name: 'status' }
                    ],
                    pageLength: 25,
                    order: [
                        [0, 'asc']
                    ],
                    columnDefs: [{
                        targets: [0, 4],
                        orderable: true
                    }]
                });
            });
        </script>
    @endpush
@endsection
