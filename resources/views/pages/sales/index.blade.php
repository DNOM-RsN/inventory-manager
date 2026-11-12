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
                            <th class="px-6 py-4">Tipo</th>
                            <th class="px-6 py-4">Placa</th>
                            <th class="px-6 py-4">Cliente</th>
                            <th class="px-6 py-4">Técnico</th>
                            <th class="px-6 py-4">Plan / Servicio</th>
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
                                        if (!empty($item->itemable->vehicle_plate)) {
                                            $placas[] = $item->itemable->vehicle_plate;
                                        }

                                        if (method_exists($item->itemable, 'contracts') && $item->itemable->contracts) {
                                            $contract = $item->itemable->contracts->first();
                                            if ($contract && $contract->contractType) {
                                                $servicios[] = $contract->contractType->name;
                                            }
                                        } elseif (class_basename($item->itemable_type) === 'ClientContract' && $item->itemable->contractType) {
                                            $servicios[] = $item->itemable->contractType->name;
                                        }
                                    }
                                }

                                $planNombre = !empty($servicios) ? implode(', ', array_unique($servicios)) : $sale->plan_name;
                                $placaTexto = !empty($placas) ? implode(', ', array_unique($placas)) : ($sale->vehicle_plate !== 'N/A' ? $sale->vehicle_plate : 'Sin Placa');
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                <td class="px-6 py-4 font-bold text-gray-500 dark:text-gray-400 row-number text-center"></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $sale->sale_type_badge_classes }}">
                                        {{ $sale->sale_type_label }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-medium text-gray-900 dark:text-white">
                                    <span class="inline-flex items-center gap-1 font-mono text-xs font-bold bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded border border-gray-200 dark:border-gray-700">
                                        <span class="material-symbols-outlined text-xs text-gray-400">directions_car</span>
                                        {{ $placaTexto }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-medium">{{ $sale->client->name ?? 'N/D' }}</td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $sale->client->referrer->name ?? 'No asignado' }}</td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-300">
                                    <div class="font-semibold text-gray-900 dark:text-white text-xs">
                                        {{ $planNombre }}
                                    </div>
                                    @if($sale->notes)
                                        <div class="text-[10px] text-gray-400 truncate max-w-xs mt-0.5" title="{{ $sale->notes }}">
                                            {{ Str::limit($sale->notes, 40) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $sale->user->name ?? 'N/D' }}</td>
                                <td class="px-6 py-4 font-bold text-gray-900 dark:text-white">{{ format_currency($sale->total_amount) }}</td>
                                <td class="px-6 py-4">
                                    @if($sale->status === 'completed' || $sale->status === 'active')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400"></span>
                                            {{ ucfirst($sale->status) }}
                                        </span>
                                    @elseif($sale->status === 'voided')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-800 dark:bg-red-500/20 dark:text-red-400">
                                            <span class="h-1.5 w-1.5 rounded-full bg-red-600 dark:bg-red-400"></span>
                                            Anulada
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-bold text-gray-800 dark:bg-gray-500/20 dark:text-gray-400">
                                            {{ ucfirst($sale->status) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ format_date($sale->created_at) }}</td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('sales.show', $sale) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-bold text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20 transition-colors">
                                            <span class="material-symbols-outlined text-[16px]">receipt_long</span>
                                            Factura
                                        </a>
                                        @can('sales.void')
                                            @if(!$sale->isVoided())
                                                <button type="button"
                                                    onclick="openVoidModal('{{ $sale->id }}', '{{ addslashes($sale->client->name ?? 'N/D') }}', '{{ addslashes($planNombre) }}')"
                                                    class="inline-flex items-center gap-1 rounded-lg bg-red-50 px-2.5 py-1.5 text-xs font-bold text-red-700 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20 transition-colors"
                                                    title="Anular venta">
                                                    <span class="material-symbols-outlined text-[16px]">block</span>
                                                    Anular
                                                </button>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal de Anulacion de Venta desde Listado --}}
    @can('sales.void')
        <div id="modal-void-sale-index"
            class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl w-full max-w-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-full bg-red-100 dark:bg-red-900/30">
                            <span class="material-symbols-outlined text-red-600 dark:text-red-400">warning</span>
                        </span>
                        <div>
                            <h3 class="font-bold text-gray-900 dark:text-white">Confirmar Anulacion de Venta</h3>
                            <p id="modal-void-sale-subtitle" class="text-xs text-gray-500 dark:text-gray-400"></p>
                        </div>
                    </div>

                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-3">
                        Esta accion <strong class="text-red-600">no se puede deshacer</strong>. Al anular:
                    </p>
                    <ul class="text-xs text-gray-600 dark:text-gray-400 space-y-1 mb-5 pl-4 list-disc">
                        <li>Los equipos regresaran a stock o quedaran inactivos.</li>
                        <li>Las comisiones pendientes seran eliminadas.</li>
                        <li>Los cobros pendientes asociados seran cancelados.</li>
                    </ul>

                    <form id="form-void-sale-index" action="" method="POST">
                        @csrf
                        <div class="mb-5">
                            <label for="void_reason_index"
                                class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                Motivo de anulacion <span class="text-red-500">*</span>
                            </label>
                            <textarea id="void_reason_index" name="void_reason" rows="3" required minlength="5"
                                placeholder="Explica brevemente por que se anula esta venta..."
                                class="w-full px-4 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none resize-none"></textarea>
                        </div>
                        <div class="flex items-center justify-end gap-3">
                            <button type="button"
                                onclick="closeVoidModal()"
                                class="px-5 py-2.5 text-sm font-bold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-800 rounded-xl hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="flex items-center gap-2 px-5 py-2.5 text-sm font-bold text-white bg-red-600 hover:bg-red-700 rounded-xl transition-colors">
                                <span class="material-symbols-outlined text-[16px]">block</span>
                                Confirmar Anulacion
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection

@push('scripts')
    <script>
        function openVoidModal(saleId, clientName, planName) {
            const modal = document.getElementById('modal-void-sale-index');
            const form = document.getElementById('form-void-sale-index');
            const subtitle = document.getElementById('modal-void-sale-subtitle');
            const textarea = document.getElementById('void_reason_index');

            if (!modal || !form) return;

            form.action = '{{ url('/sales') }}/' + saleId + '/void';
            subtitle.textContent = 'Venta #' + String(saleId).padStart(3, '0') + ' - ' + clientName + (planName ? ' (' + planName + ')' : '');
            textarea.value = '';
            modal.classList.remove('hidden');
        }

        function closeVoidModal() {
            const modal = document.getElementById('modal-void-sale-index');
            if (modal) {
                modal.classList.add('hidden');
            }
        }
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof window.initTailwindDataTable === 'function') {
                const table = window.initTailwindDataTable('#table-sales', {
                    disableAutoIndex: true,
                    pageLength: 25,
                    columnDefs: [{
                        searchable: false,
                        orderable: false,
                        targets: [0, 10]
                    }],
                    order: [[9, 'desc']], // Ordenar por fecha por defecto (columna 9)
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
