@extends('layouts.app')

@section('content')
    <div class="space-y-6 w-full">

        {{-- Breadcrumbs y Título Superior --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between print:hidden">
            <x-common.page-breadcrumb pageTitle="Factura" />
        </div>

        {{-- Tarjeta Principal de la Factura --}}
        <div
            class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-800 p-8 sm:p-12 relative overflow-hidden print:shadow-none print:border-none print:p-0">

            {{-- Título interno de la factura --}}
            <div class="flex justify-between items-center pb-6 border-b border-gray-100 dark:border-gray-800 mb-8">
                <h2 class="text-xl font-bold text-gray-800 dark:text-white">Factura</h2>
                <span class="text-base font-medium text-gray-600 dark:text-gray-400">ID :
                    #{{ str_pad($sale->id, 3, '0', STR_PAD_LEFT) }}</span>
            </div>

            {{-- Información de Direcciones (From / To) --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12 mb-12 relative">
                {{-- Línea divisoria vertical en pantallas medianas --}}
                <div
                    class="hidden md:block absolute left-1/2 top-0 bottom-0 w-px bg-gray-100 dark:bg-gray-800 -translate-x-1/2">
                </div>

                {{-- Empresa (De) --}}
                <div class="flex flex-col text-sm text-gray-600 dark:text-gray-400">
                    <span class="font-bold text-gray-900 dark:text-white mb-2 text-base">De:</span>
                    <span
                        class="font-bold text-gray-800 dark:text-gray-200">{{ app_setting('company_name', config('app.name')) }}</span>
                    <span class="mt-1 leading-relaxed max-w-xs">{{ app_setting('company_address', 'N/A') }}</span>
                </div>

                {{-- Cliente (Para) --}}
                <div class="flex flex-col text-sm text-gray-600 dark:text-gray-400 md:items-end md:text-right">
                    <span class="font-bold text-gray-900 dark:text-white mb-2 text-base">Para:</span>
                    <span
                        class="font-bold text-gray-800 dark:text-gray-200">{{ $sale->client->name ?? 'Cliente Desconocido' }}</span>
                    <span class="mt-1 leading-relaxed max-w-xs">{{ $sale->client->address ?? 'N/A' }}</span>
                </div>
            </div>

            {{-- Fechas (Issued On / Due On) --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12 mb-12">
                {{-- Fecha de Emisión --}}
                <div class="flex flex-col text-sm text-gray-600 dark:text-gray-400">
                    <span class="font-bold text-gray-900 dark:text-white mb-1">Fecha de Emisión:</span>
                    <span>{{ $sale->created_at->format('d F, Y') }}</span>
                </div>

                {{-- Fecha de Vencimiento --}}
                <div class="flex flex-col text-sm text-gray-600 dark:text-gray-400 md:items-end md:text-right">
                    <span class="font-bold text-gray-900 dark:text-white mb-1">Fecha de Vencimiento:</span>
                    <span>{{ $sale->created_at->addDays(15)->format('d F, Y') }}</span>
                </div>
            </div>

            {{-- Tabla de Productos --}}
            <div class="overflow-x-auto mb-12">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr
                            class="bg-gray-50/50 dark:bg-gray-800/50 text-xs font-bold text-gray-600 dark:text-gray-400 tracking-wider">
                            <th class="py-4 px-6 rounded-l-xl">No.</th>
                            <th class="py-4 px-6">Producto</th>
                            <th class="py-4 px-6 text-center">Cantidad</th>
                            <th class="py-4 px-6 text-right">Costo Unit.</th>
                            <th class="py-4 px-6 text-center">Descuento</th>
                            <th class="py-4 px-6 text-right rounded-r-xl">Total</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm text-gray-600 dark:text-gray-300">
                        @php
                            $subtotal = 0;
                        @endphp
                        @forelse($sale->items as $index => $item)
                            @php
                                $itemPrice = $item->price ?? 0;
                                $itemTotal = $itemPrice * $item->quantity;
                                $subtotal += $itemTotal;
                            @endphp
                            <tr
                                class="border-b border-gray-100 dark:border-gray-800 last:border-0 hover:bg-gray-50/30 dark:hover:bg-gray-800/30 transition-colors">
                                <td class="py-5 px-6 font-medium text-gray-500">{{ $index + 1 }}</td>
                                <td class="py-5 px-6">
                                    <div class="font-bold text-gray-800 dark:text-gray-200">{{ $item->formatted_name }}
                                    </div>
                                    @if (!empty($item->formatted_details))
                                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                            {{ implode(' • ', $item->formatted_details) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-5 px-6 text-center">{{ $item->quantity }}</td>
                                <td class="py-5 px-6 text-right">
                                    {{ app_setting('currency_symbol', 'L.') }}{{ number_format($itemPrice, 2) }}</td>
                                <td class="py-5 px-6 text-center">0%</td>
                                <td class="py-5 px-6 text-right font-medium">
                                    {{ app_setting('currency_symbol', 'L.') }}{{ number_format($itemTotal, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-gray-400 italic">No hay productos en esta
                                    venta.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Resumen y Totales --}}
            <div class="flex flex-col md:items-end mb-12">
                <div class="w-full md:w-80">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Resumen de Orden</h3>

                    @php
                        // Cálculos base
                        $isvPercentage = 0.15;

                        // Si la venta tiene un total guardado > 0, haremos ingeniería inversa
                        // Si no, usaremos el subtotal de los ítems.
                        if ($sale->total_amount > 0) {
                            $computedTotal = $sale->total_amount;
                            $subtotal = $computedTotal / (1 + $isvPercentage);
                            $vat = $computedTotal - $subtotal;
                        } else {
                            $vat = $subtotal * $isvPercentage;
                            $computedTotal = $subtotal + $vat;
                        }
                    @endphp

                    <div
                        class="flex justify-between items-center py-2 text-sm text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-800">
                        <span>Sub Total</span>
                        <span
                            class="font-medium text-gray-800 dark:text-gray-200">{{ app_setting('currency_symbol', 'L.') }}{{ number_format($subtotal, 2) }}</span>
                    </div>
                    <div
                        class="flex justify-between items-center py-2 text-sm text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-800">
                        <span>ISV (15%):</span>
                        <span
                            class="font-medium text-gray-800 dark:text-gray-200">{{ app_setting('currency_symbol', 'L.') }}{{ number_format($vat, 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center py-4 text-base">
                        <span class="font-bold text-gray-900 dark:text-white">Total</span>
                        <span
                            class="font-black text-gray-900 dark:text-white text-lg">{{ app_setting('currency_symbol', 'L.') }}{{ number_format($computedTotal, 2) }}</span>
                    </div>
                </div>
            </div>

            {{-- Botones de Acción --}}
            <div
                class="flex flex-col sm:flex-row justify-end items-center gap-4 pt-6 border-t border-gray-100 dark:border-gray-800 print:hidden">
                <a href="{{ route('sales.index') }}"
                    class="px-6 py-2.5 text-sm font-bold text-gray-600 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Volver a Ventas
                </a>

                <button type="button" onclick="window.print()"
                    class="flex items-center gap-2 px-6 py-2.5 text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-md shadow-indigo-600/20 transition-all active:scale-95">
                    <span class="material-symbols-outlined text-[18px]">print</span>
                    Imprimir
                </button>
            </div>

        </div>
    </div>

    {{-- Estilos para impresión --}}
    <style>
        @media print {
            body {
                background: white !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .dark\:bg-gray-900 {
                background-color: white !important;
            }

            .dark\:text-white {
                color: black !important;
            }

            .dark\:text-gray-200,
            .dark\:text-gray-300,
            .dark\:text-gray-400 {
                color: #374151 !important;
            }

            .dark\:border-gray-800 {
                border-color: #e5e7eb !important;
            }
        }
    </style>
@endsection
