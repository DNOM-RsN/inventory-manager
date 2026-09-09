@extends('layouts.app')

@section('content')
    <div
        class="main-content group-data-[sidebar-size=lg]:xl:ml-75 group-data-[sidebar-size=lg]:ltr:ml-75 group-data-[sidebar-size=lg]:rtl:mr-75 group-data-[sidebar-size=sm]:xl:ml-20 group-data-[sidebar-size=sm]:ltr:ml-20 group-data-[sidebar-size=sm]:rtl:mr-20 group-data-[sidebar-size=hidden]:xl:ml-0 transition-all duration-300">
        <div class="p-6">
            <h1 class="text-xl font-bold text-gray-800 dark:text-white mb-6">Historial de Ventas</h1>

            <div
                class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <table id="table-sales" class="w-full text-left text-sm display">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-900 dark:bg-gray-800 dark:text-gray-200 border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="px-6 py-4">N°</th>
                            <th class="px-6 py-4">Placa</th>
                            <th class="px-6 py-4">Cliente</th>
                            <th class="px-6 py-4">Técnico</th>
                            <th class="px-6 py-4">Servicio</th>
                            <th class="px-6 py-4">Registrado Por</th>
                            <th class="px-6 py-4">Monto</th>
                            <th class="px-6 py-4 text-left whitespace-nowrap">Estado</th>
                            <th class="px-6 py-4 text-left whitespace-nowrap">Fecha</th>
                            <th class="px-6 py-4 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($sales as $sale)
                            @php
                                $placas = [];
                                $servicios = [];
                                foreach($sale->items as $item) {
                                    if ($item->itemable) {
                                        $placas[] = $item->itemable->vehicle_plate ?: 'Sin Placa';
                                        
                                        if (class_basename($item->itemable) === 'GpsDevice' && $item->itemable->contracts) {
                                            $contract = $item->itemable->contracts->first();
                                            if ($contract && $contract->contractType) {
                                                $servicios[] = $contract->contractType->name;
                                            }
                                        }
                                    }
                                }
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                <td class="px-6 py-4 font-bold text-gray-500 dark:text-gray-400 row-number text-center"></td>
                                <td class="px-6 py-4 font-medium text-gray-900 dark:text-white">
                                    {{ empty($placas) ? 'N/D' : implode(', ', array_unique($placas)) }}
                                </td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $sale->client->name ?? 'N/D' }}</td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $sale->client->referrer->name ?? 'No asignado' }}</td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-300">
                                    {{ empty($servicios) ? 'N/D' : implode(', ', array_unique($servicios)) }}
                                </td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $sale->user->name ?? 'N/D' }}</td>
                                <td class="px-6 py-4 font-bold text-gray-900 dark:text-white">{{ format_currency($sale->total_amount) }}</td>
                                <td class="px-6 py-4">
                                    @if($sale->status === 'completed' || $sale->status === 'active')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                                            {{ ucfirst($sale->status) }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-bold text-gray-800 dark:bg-gray-500/20 dark:text-gray-400">
                                            {{ ucfirst($sale->status) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ format_date($sale->created_at) }}</td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('sales.show', $sale) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-bold text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20 transition-colors">
                                        <span class="material-symbols-outlined text-[16px]">receipt_long</span>
                                        Factura
                                    </a>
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
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof window.initTailwindDataTable === 'function') {
                const table = window.initTailwindDataTable('#table-sales', {
                    disableAutoIndex: true,
                    pageLength: 25,
                    columnDefs: [{
                        searchable: false,
                        orderable: false,
                        targets: 0
                    }],
                    order: [[8, 'desc']], // Ordenar por fecha por defecto (columna 8)
                    language: {
                        emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                        <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600">info</span>
                                        <p class="font-bold text-gray-400 dark:text-gray-500 uppercase tracking-tighter">No hay ventas registradas</p>
                                     </div>`
                    }
                });

                if (table) {
                    table.on('order.dt search.dt', function () {
                        let i = 1;
                        table.cells(null, 0, { search: 'applied', order: 'applied' }).every(function (cell) {
                            this.data(i++);
                        });
                    }).draw();
                }
            }
        });
    </script>
@endpush
