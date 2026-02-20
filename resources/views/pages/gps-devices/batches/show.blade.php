@extends('layouts.app')

@section('content')
    @push('styles')
        {{-- DataTables Core --}}
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
        {{-- Buttons Extension --}}
        <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">

        <style>
            .dataTables_wrapper {
                padding: 1.5rem !important;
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
                font-weight: 500 !important;
                outline: none !important;
                margin-left: 0.5rem !important;
            }

            .dark .dataTables_filter input {
                background: #111827 !important;
                border-color: #374151 !important;
                color: #fff !important;
            }

            .dataTables_info {
                color: #6b7280 !important;
                font-size: 0.875rem !important;
                font-weight: 500 !important;
            }

            .dark .dataTables_info {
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
                color: #4b5563 !important;
                box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
                cursor: pointer !important;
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
        </style>
    @endpush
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

            <!-- Devices Table -->
            <div class="lg:col-span-3">
                <div
                    class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between p-6 border-b border-gray-100 dark:border-gray-800">
                        <h3 class="text-lg font-black text-gray-900 dark:text-white">Dispositivos en Lote</h3>
                        <span
                            class="rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-bold text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                            Total: {{ $batch->devices->count() }}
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
                                @foreach ($batch->devices as $index => $device)
                                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-900/10 transition-colors">
                                        <td class="px-6 py-4 text-xs font-bold text-gray-300 dark:text-gray-600">
                                            {{ str_pad($index + 1, 3, '0', STR_PAD_LEFT) }}</td>
                                        <td class="px-6 py-4">
                                            <div
                                                class="flex items-center gap-3 font-mono text-sm font-bold tracking-widest text-gray-800 dark:text-gray-200">
                                                <span
                                                    class="material-symbols-outlined text-gray-300 dark:text-gray-600 text-[18px]">barcode_scanner</span>
                                                {{ $device->imei }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="text-xs font-black text-gray-700 dark:text-gray-300 uppercase">
                                                {{ $device->warehouse ? $device->warehouse->name : 'N/A' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            @if ($device->box_code)
                                                <div class="flex items-center gap-2 text-sm font-black text-blue-500">
                                                    <span class="material-symbols-outlined text-sm">package_2</span>
                                                    {{ $device->box_code }}
                                                </div>
                                            @else
                                                <span class="text-[10px] font-bold text-gray-300 uppercase">N/A</span>
                                            @endif
                                        </td>

                                        <td class="px-6 py-4">
                                            <div class="flex justify-center">
                                                @php
                                                    $colors = match ($device->status) {
                                                        'stock'
                                                            => 'bg-blue-50 text-blue-600 ring-1 ring-blue-600/10 dark:bg-blue-400/10 dark:text-blue-400 dark:ring-blue-400/20',
                                                        'installed'
                                                            => 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-600/10 dark:bg-emerald-400/10 dark:text-emerald-400 dark:ring-emerald-400/20',
                                                        'damaged'
                                                            => 'bg-rose-50 text-rose-600 ring-1 ring-rose-600/10 dark:bg-rose-400/10 dark:text-rose-400 dark:ring-rose-400/20',
                                                        default
                                                            => 'bg-gray-50 text-gray-600 ring-1 ring-gray-600/10 dark:bg-gray-400/10 dark:text-gray-400 dark:ring-gray-400/20',
                                                    };
                                                @endphp
                                                <span
                                                    class="inline-flex items-center rounded-md px-2.5 py-1 text-[10px] font-black uppercase tracking-tight {{ $colors }}">
                                                    {{ $device->status }}
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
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
            $(document).ready(function() {
                var exportFormatter = {
                    body: function(data, row, column, node) {
                        var $node = $(node);
                        var $clone = $node.clone();
                        $clone.find('.material-symbols-outlined, .material-icons').remove();
                        return $clone.text().replace(/\s+/g, ' ').trim();
                    }
                };

                $('#devices-table').DataTable({
                    dom: '<"flex flex-wrap justify-between items-center mb-4"Bf>rt<"flex justify-between items-center mt-4"ip>',
                    buttons: [{
                            extend: 'csv',
                            text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4],
                                format: exportFormatter
                            }
                        },
                        {
                            extend: 'excel',
                            text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4],
                                format: exportFormatter
                            }
                        },
                        {
                            extend: 'pdf',
                            text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                            orientation: 'portrait',
                            pageSize: 'A4',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4],
                                format: exportFormatter
                            }
                        },
                        {
                            extend: 'print',
                            text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4],
                                format: exportFormatter
                            }
                        }
                    ],
                    language: {
                        url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
                    },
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
