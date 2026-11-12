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
                <div class="flex items-center gap-3">
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">Factura</h2>
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold border {{ $sale->sale_type_badge_classes }}">
                        {{ $sale->sale_type_label }}
                    </span>
                    @if($sale->isVoided())
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">
                            <span class="material-symbols-outlined text-[14px]">block</span>
                            ANULADA
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                            <span class="material-symbols-outlined text-[14px]">check_circle</span>
                            Completada
                        </span>
                    @endif
                </div>
                <div class="text-right">
                    <span class="text-base font-medium text-gray-600 dark:text-gray-400 block">ID :
                        #{{ str_pad($sale->id, 3, '0', STR_PAD_LEFT) }}</span>
                    <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400">Plan: {{ $sale->plan_name }}</span>
                </div>
            </div>

            {{-- Banner de anulación --}}
            @if($sale->isVoided())
                <div class="mb-8 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl">
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-red-500 mt-0.5">warning</span>
                        <div>
                            <p class="font-bold text-red-700 dark:text-red-400">Esta venta fue anulada</p>
                            <p class="text-sm text-red-600 dark:text-red-500 mt-1">
                                <strong>Motivo:</strong> {{ $sale->void_reason }}
                            </p>
                            <p class="text-xs text-red-500 dark:text-red-500 mt-1">
                                Anulada el {{ $sale->voided_at ? ($sale->voided_at instanceof \Carbon\CarbonInterface ? $sale->voided_at->format('d/m/Y H:i') : \Carbon\Carbon::parse($sale->voided_at)->format('d/m/Y H:i')) : '' }}
                                @if($sale->voidedBy) por {{ $sale->voidedBy->name }} @endif
                            </p>
                        </div>
                    </div>
                </div>
            @endif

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

            {{-- Plan / Concepto de Servicio --}}
            @if($sale->plan_name !== 'N/D' || $sale->notes)
                <div class="mb-8 p-5 bg-gray-50 dark:bg-gray-800/40 border border-gray-200 dark:border-gray-700 rounded-xl grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <span class="block text-[10px] uppercase font-bold tracking-wider text-gray-400 mb-1">Plan / Concepto Contratado</span>
                        <span class="font-bold text-gray-900 dark:text-white text-base">{{ $sale->plan_name }}</span>
                    </div>
                    @if($sale->notes)
                        <div>
                            <span class="block text-[10px] uppercase font-bold tracking-wider text-gray-400 mb-1">Observaciones / Concepto</span>
                            <span class="text-xs text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ $sale->notes }}</span>
                        </div>
                    @endif
                </div>
            @endif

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
                class="flex flex-col sm:flex-row justify-between items-center gap-4 pt-6 border-t border-gray-100 dark:border-gray-800 print:hidden">
                <div>
                    @can('sales.void')
                        @if(!$sale->isVoided())
                            <button type="button" id="btn-void-sale"
                                onclick="document.getElementById('modal-void-sale').classList.remove('hidden')"
                                class="flex items-center gap-2 px-5 py-2.5 text-sm font-bold text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg hover:bg-red-100 dark:hover:bg-red-900/40 transition-colors">
                                <span class="material-symbols-outlined text-[18px]">block</span>
                                Anular Venta
                            </button>
                        @endif
                    @endcan
                </div>

                <div class="flex items-center gap-4">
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

            {{-- Modal: Confirmar Anulación --}}
            @can('sales.void')
                @if(!$sale->isVoided())
                    <div id="modal-void-sale"
                        class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
                        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl w-full max-w-md border border-gray-200 dark:border-gray-700">
                            <div class="p-6">
                                <div class="flex items-center gap-3 mb-4">
                                    <span class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-full bg-red-100 dark:bg-red-900/30">
                                        <span class="material-symbols-outlined text-red-600 dark:text-red-400">warning</span>
                                    </span>
                                    <div>
                                        <h3 class="font-bold text-gray-900 dark:text-white">Confirmar Anulación</h3>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Venta #{{ str_pad($sale->id, 3, '0', STR_PAD_LEFT) }}</p>
                                    </div>
                                </div>

                                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                                    Esta acción <strong class="text-red-600">no se puede deshacer</strong>. Al anular:
                                </p>
                                <ul class="text-sm text-gray-600 dark:text-gray-400 space-y-1 mb-6 pl-4 list-disc">
                                    <li>Los equipos regresarán al inventario principal.</li>
                                    <li>Las comisiones pendientes serán eliminadas.</li>
                                    <li>El contrato de servicio quedará anulado.</li>
                                </ul>

                                @if($errors->has('void_reason'))
                                    <div class="mb-4 p-3 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-sm text-red-600">
                                        {{ $errors->first('void_reason') }}
                                    </div>
                                @endif

                                <form action="{{ route('sales.void', $sale) }}" method="POST">
                                    @csrf
                                    <div class="mb-5">
                                        <label for="void_reason"
                                            class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                            Motivo de anulación <span class="text-red-500">*</span>
                                        </label>
                                        <textarea id="void_reason" name="void_reason" rows="3" required minlength="5"
                                            placeholder="Explica brevemente por qué se anula esta venta..."
                                            class="w-full px-4 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none resize-none">{{ old('void_reason') }}</textarea>
                                    </div>
                                    <div class="flex items-center justify-end gap-3">
                                        <button type="button"
                                            onclick="document.getElementById('modal-void-sale').classList.add('hidden')"
                                            class="px-5 py-2.5 text-sm font-bold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-800 rounded-xl hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">
                                            Cancelar
                                        </button>
                                        <button type="submit"
                                            class="flex items-center gap-2 px-5 py-2.5 text-sm font-bold text-white bg-red-600 hover:bg-red-700 rounded-xl transition-colors">
                                            <span class="material-symbols-outlined text-[16px]">block</span>
                                            Confirmar Anulación
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            @endcan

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

    {{-- Reabrir modal si hubo error de validación --}}
    @if($errors->has('void_reason'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const modal = document.getElementById('modal-void-sale');
                if (modal) modal.classList.remove('hidden');
            });
        </script>
    @endif
@endsection

