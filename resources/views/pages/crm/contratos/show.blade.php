@extends('layouts.app')

@section('content')
    <div class="space-y-6" x-data="{ showPaymentModal: false, hasInvoice: false }">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Detalles del Contrato" />
            <div class="flex items-center gap-3">
                @if($contrato->status === 'active')
                    <form action="{{ route('crm.contratos.cancel', $contrato) }}" method="POST"
                          onsubmit="return confirm('¿Está seguro de dar de baja este contrato? Esto liberará el GPS y la SIM y cancelará los cobros pendientes.');"
                          class="inline-block">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-2xl bg-red-50 border border-red-200 px-5 py-2.5 text-xs font-black uppercase tracking-widest text-red-600 hover:bg-red-100 transition-colors dark:border-red-800/30 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20">
                            <span class="material-symbols-outlined text-sm">cancel</span>
                            Dar de Baja
                        </button>
                    </form>
                @endif

                <a href="{{ route('crm.contratos.edit', $contrato) }}"
                    class="inline-flex items-center gap-2 rounded-2xl bg-white border border-gray-200 px-5 py-2.5 text-xs font-black uppercase tracking-widest text-gray-700 hover:bg-gray-50 transition-colors dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                    <span class="material-symbols-outlined text-sm">edit</span>
                    Editar
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Columna Principal -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Tarjeta de Info Principal -->
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-4">
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/20 dark:text-brand-400">
                                <span class="material-symbols-outlined text-2xl">person</span>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ $contrato->client->name }}</h2>
                                <p class="text-sm text-gray-500">{{ $contrato->client->email ?? 'Sin email registrado' }}</p>
                            </div>
                        </div>
                        @php
                            $badgeColors = [
                                'active'    => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400',
                                'suspended' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400',
                                'cancelled' => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400',
                            ];
                            $color = $badgeColors[$contrato->status] ?? 'bg-gray-100 text-gray-800';
                            $labels = [
                                'active'    => 'Activo',
                                'suspended' => 'Suspendido',
                                'cancelled' => 'Cancelado',
                            ];
                        @endphp
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-black uppercase tracking-widest {{ $color }}">
                            {{ $labels[$contrato->status] ?? $contrato->status }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Plan de Servicio</span>
                            <span class="font-medium text-gray-900 dark:text-white">{{ $contrato->contractType->name }}</span>
                        </div>
                        <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Ciclo de Facturación</span>
                            <span class="font-medium text-gray-900 dark:text-white">{{ $contrato->contractType->billing_period_months }} Mes(es)</span>
                        </div>
                        <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Total del Plan</span>
                            <span class="text-xl font-black text-brand-600 dark:text-brand-400">
                                {{ app_setting('currency_symbol', 'L.') }} {{ number_format($contrato->total_plan_amount, 2) }}
                            </span>
                            @if(($contrato->contractType?->billing_period_months ?: 1) > 1)
                                <span class="block text-[11px] font-semibold text-gray-400 mt-1">
                                    {{ app_setting('currency_symbol', 'L.') }} {{ number_format($contrato->monthly_amount, 2) }} / mes
                                </span>
                            @endif
                        </div>
                        <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Próximo Pago</span>
                            <span class="font-medium {{ $contrato->next_payment_date->isPast() ? 'text-red-500 font-bold' : 'text-gray-900 dark:text-white' }}">
                                {{ $contrato->next_payment_date->format('d/m/Y') }}
                                @if($contrato->next_payment_date->isPast())
                                    <span class="text-xs text-red-500 ml-1">(Vencido)</span>
                                @endif
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Tarjeta de GPS / Placa Vinculada -->
                <!-- Tarjeta de GPS / Placa Vinculada -->
                @if($contrato->gpsDevice)
                    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                            <span class="material-symbols-outlined text-gray-400">directions_car</span>
                            Vehículo / GPS Vinculado (Stock)
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Placa del Vehículo</span>
                                <span class="font-black text-gray-900 dark:text-white uppercase">{{ $contrato->gpsDevice->vehicle_plate ?? 'Sin Placa' }}</span>
                            </div>
                            @if (!empty($contrato->gpsDevice->vehicle_alias))
                            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Alias del Vehículo</span>
                                <span class="font-black text-indigo-600 dark:text-indigo-400">{{ $contrato->gpsDevice->vehicle_alias }}</span>
                            </div>
                            @endif
                            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Modelo / Referencia</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ $contrato->gpsDevice->vehicle_model ?? 'No Especificado' }}</span>
                            </div>
                            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">IMEI del Dispositivo GPS</span>
                                <span class="font-mono text-sm text-gray-900 dark:text-white font-bold">{{ $contrato->gpsDevice->imei ?? 'Sin IMEI' }}</span>
                            </div>
                            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Estado del Activo</span>
                                <div>
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-wide bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400 mt-1">
                                        {{ $contrato->gpsDevice->status === 'installed' ? 'Instalado / Activo' : ($contrato->gpsDevice->status ?? 'Stock') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                @elseif($contrato->externalDevice)
                    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                            <span class="material-symbols-outlined text-gray-400">directions_car</span>
                            Vehículo / GPS Vinculado (Externo)
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Placa del Vehículo</span>
                                <span class="font-black text-gray-900 dark:text-white uppercase">{{ $contrato->externalDevice->vehicle_plate ?? 'Sin Placa' }}</span>
                            </div>
                            @if (!empty($contrato->externalDevice->vehicle_alias))
                            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Alias del Vehículo</span>
                                <span class="font-black text-indigo-600 dark:text-indigo-400">{{ $contrato->externalDevice->vehicle_alias }}</span>
                            </div>
                            @endif
                            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Modelo / Referencia</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ $contrato->externalDevice->vehicle_model ?? 'No Especificado' }}</span>
                            </div>
                            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">IMEI del Dispositivo GPS</span>
                                <span class="font-mono text-sm text-gray-900 dark:text-white font-bold">{{ $contrato->externalDevice->gps_imei ?? 'Sin IMEI' }}</span>
                            </div>
                            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">SIM ICCID (Externo)</span>
                                <span class="font-mono text-sm text-gray-900 dark:text-white font-bold">{{ $contrato->externalDevice->sim_iccid ?? 'No Especificado' }}</span>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div class="flex items-center gap-3 text-gray-400">
                            <span class="material-symbols-outlined">warning</span>
                            <span class="text-sm font-medium">Este contrato no tiene ningún dispositivo GPS o vehículo vinculado actualmente.</span>
                        </div>
                    </div>
                @endif

                @if($contrato->notes)
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-gray-400">notes</span>
                        Notas / Detalles
                    </h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-line">{{ $contrato->notes }}</p>
                </div>
                @endif

                <!-- Tarjeta de Historial de Pagos -->
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <span class="material-symbols-outlined text-gray-400">payments</span>
                            Historial de Pagos
                        </h3>
                        <button type="button" @click="showPaymentModal = true"
                            class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2 text-xs font-black uppercase tracking-widest text-white shadow-md hover:bg-brand-700 transition-colors">
                            <span class="material-symbols-outlined text-sm">add_card</span>
                            Registrar Pago
                        </button>
                    </div>

                    <div class="overflow-x-auto rounded-2xl border border-gray-100 dark:border-gray-700">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-gray-50 dark:bg-gray-900/50 uppercase tracking-wider text-gray-400 font-bold">
                                <tr>
                                    <th class="px-4 py-3">Fecha Venc. / Pago</th>
                                    <th class="px-4 py-3">Concepto / Periodo</th>
                                    <th class="px-4 py-3">Monto</th>
                                    <th class="px-4 py-3">Factura</th>
                                    <th class="px-4 py-3">Estado</th>
                                    <th class="px-4 py-3 text-right">Archivos</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($contrato->client->payments()->orderBy('due_date', 'desc')->get() as $pago)
                                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="font-bold text-gray-800 dark:text-gray-200">
                                                {{ $pago->due_date ? $pago->due_date->format('d/m/Y') : 'N/A' }}
                                            </div>
                                            @if($pago->validated_at)
                                                <div class="text-[10px] text-emerald-500 font-medium">
                                                    Pagado: {{ $pago->validated_at->format('d/m/Y') }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-gray-700 dark:text-gray-300">
                                                {{ $pago->period ?: 'Pago de servicio' }}
                                            </div>
                                            @if($pago->notes)
                                                <div class="mt-1 flex items-start gap-1 text-[11px] text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 p-1.5 rounded border border-gray-150 dark:border-gray-700">
                                                    <span class="material-symbols-outlined text-[13px] text-amber-500 shrink-0 mt-0.5">sticky_note_2</span>
                                                    <span class="break-words">{{ $pago->notes }}</span>
                                                </div>
                                            @endif
                                            @if($pago->payment_method)
                                                <div class="text-[10px] text-gray-400 capitalize">
                                                    Método: {{ $pago->payment_method }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 font-bold text-brand-600 dark:text-brand-400 whitespace-nowrap">
                                            {{ app_setting('currency_symbol', 'L.') }} {{ number_format($pago->amount, 2) }}
                                        </td>
                                        <td class="px-4 py-3">
                                            @if($pago->invoice_number)
                                                <span class="inline-flex items-center gap-1 bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-400 px-2 py-0.5 rounded text-[10px] font-bold">
                                                    <span class="material-symbols-outlined text-[10px]">receipt</span>
                                                    {{ $pago->invoice_number }}
                                                </span>
                                            @else
                                                <span class="text-gray-400 italic text-[10px]">Sin Factura</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            @php
                                                $statusColors = [
                                                    'validated' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400',
                                                    'pendiente' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400',
                                                    'comprobante_recibido' => 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-400',
                                                    'rechazado' => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400',
                                                ];
                                                $statusLabels = [
                                                    'validated' => 'Validado',
                                                    'pendiente' => 'Pendiente',
                                                    'comprobante_recibido' => 'Recibido',
                                                    'rechazado' => 'Rechazado',
                                                ];
                                            @endphp
                                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold {{ $statusColors[$pago->status] ?? 'bg-gray-100 text-gray-800' }}">
                                                {{ $statusLabels[$pago->status] ?? $pago->status }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-1.5">
                                                @if($pago->voucher_path)
                                                    <a href="{{ Storage::url($pago->voucher_path) }}" target="_blank"
                                                       class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600"
                                                       title="Ver Comprobante">
                                                        <span class="material-symbols-outlined text-sm">receipt_long</span>
                                                    </a>
                                                @endif
                                                @if($pago->invoice_path)
                                                    <a href="{{ Storage::url($pago->invoice_path) }}" target="_blank"
                                                       class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20"
                                                       title="Ver Factura PDF">
                                                        <span class="material-symbols-outlined text-sm">picture_as_pdf</span>
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-8 text-center text-gray-400 italic">
                                            No hay registros de pago para este cliente.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Columna Secundaria -->
            <div class="space-y-6">
                <!-- Fechas importantes -->
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Registro</h3>
                    
                    <div class="space-y-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-50 text-blue-600 dark:bg-blue-500/20 dark:text-blue-400">
                                <span class="material-symbols-outlined text-[16px]">play_circle</span>
                            </div>
                            <div>
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Inicio de Contrato</span>
                                <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $contrato->start_date->format('d M Y') }}</span>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-3">
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-50 text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                                <span class="material-symbols-outlined text-[16px]">history</span>
                            </div>
                            <div>
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Creado el</span>
                                <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $contrato->created_at->format('d M Y, h:i a') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Modal Registrar Pago -->
        <x-ui.modal id="paymentModal" x-model="showPaymentModal" size="md">
            <div class="p-6 sm:p-8" x-data="{ months: 1, baseAmount: {{ $contrato->amount ?? 0 }}, isSubmitting: false }">
                <x-ui.modal-header title="Registrar Pago de Servicio" description="Cliente y Plan: {{ $contrato->client?->name ?: 'N/A' }} | {{ $contrato->contractType?->name ?: 'N/A' }}" icon="add_card" iconVariant="primary" />
                
                <x-ui.modal-body>
                    <form action="{{ route('crm.contratos.payment.store', $contrato) }}" method="POST" enctype="multipart/form-data" class="space-y-4"
                          @submit="if (isSubmitting) { $event.preventDefault(); return false; } isSubmitting = true;">
                        @csrf
                        <input type="hidden" name="period" :value="months == 1 ? '{{ now()->format('m/Y') }}' : 'Pago de ' + months + ' cuotas'">
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Monto del Pago ({{ app_setting('currency_symbol', 'L.') }})</label>
                                <input type="number" name="amount" required step="0.01" min="0" readonly :value="(months * baseAmount).toFixed(2)"
                                       class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm text-gray-500 placeholder:text-gray-400 focus:outline-hidden dark:border-gray-700 dark:text-gray-400 cursor-not-allowed">
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Período a Pagar</label>
                                <div class="relative z-20 bg-transparent">
                                    <select x-model="months" required
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                        @php
                                            $paidCount = \App\Models\Payment::where('client_contract_id', $contrato->id)
                                                        ->where('status', 'validated')
                                                        ->count();
                                            $totalMonths = $contrato->billing_period_months ?: 1;
                                            $remaining = max(1, $totalMonths - $paidCount);
                                        @endphp
                                        @for($i = 1; $i <= $remaining; $i++)
                                            <option value="{{ $i }}" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">{{ $i }} mes(es)</option>
                                        @endfor
                                    </select>
                                    <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-700 dark:text-gray-400">
                                        <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Método de Pago</label>
                                <div class="relative z-20 bg-transparent">
                                    <select name="payment_method" required
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                        <option value="transferencia" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Transferencia Bancaria</option>
                                        <option value="efectivo" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Efectivo</option>
                                        <option value="tarjeta" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Tarjeta de Crédito/Débito</option>
                                        <option value="cheque" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Cheque</option>
                                    </select>
                                    <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-700 dark:text-gray-400">
                                        <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </span>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">N° Factura</label>
                                <input type="text" name="invoice_number" required placeholder="000-001-01-xxxx"
                                       class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Comprobante (Opcional)</label>
                            <input type="file" name="voucher" accept="image/*,application/pdf"
                                   class="w-full text-sm text-gray-500 file:mr-4 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/10 dark:file:text-brand-400 dark:hover:file:bg-brand-500/20">
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Notas / Observaciones</label>
                            <textarea name="notes" placeholder="Detalles o anotaciones sobre la validación del pago..." rows="2"
                                      class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 resize-none"></textarea>
                        </div>

                        <x-ui.modal-footer>
                            <x-ui.button variant="outline" @click="showPaymentModal = false" ::disabled="isSubmitting">
                                Cancelar
                            </x-ui.button>
                            <x-ui.button variant="primary" type="submit" ::disabled="isSubmitting" ::class="isSubmitting ? 'opacity-60 cursor-not-allowed pointer-events-none' : ''">
                                <span x-show="!isSubmitting">Guardar Pago</span>
                                <span x-show="isSubmitting" class="inline-flex items-center gap-2" x-cloak>
                                    <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                    Guardando...
                                </span>
                            </x-ui.button>
                        </x-ui.modal-footer>
                    </form>
                </x-ui.modal-body>
            </div>
        </x-ui.modal>
    </div>
@endsection
