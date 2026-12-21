@extends('layouts.app')

@php
    $currencySymbol = app_setting('currency_symbol', 'L.');
    $plateName = $contrato->gpsDevice?->vehicle_plate ?? ($contrato->externalDevice?->vehicle_plate ?? 'Sin Placa');
    $nextPendingPayment = $contrato->payments()
        ->where('status', 'pendiente')
        ->orderBy('due_date', 'asc')
        ->first();
    $defaultPeriod = $nextPendingPayment ? $nextPendingPayment->period : now()->format('m/Y');
    $defaultAmount = $nextPendingPayment ? (float) $nextPendingPayment->amount : (float) $contrato->amount;
    $pendingCount = $contrato->payments()->where('status', 'pendiente')->count();
    $maxMonths = $pendingCount > 0 ? $pendingCount : 1;

    $badgeColors = [
        'active' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400',
        'suspended' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400',
        'cancelled' => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400',
    ];
    $statusLabels = [
        'active' => 'Activo',
        'suspended' => 'Suspendido',
        'cancelled' => 'Cancelado',
    ];
    $statusColor = $badgeColors[$contrato->status] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300';
@endphp

@section('content')
    <div class="space-y-6">
        <!-- Encabezado -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Detalles del Contrato" />
            <div class="flex flex-wrap items-center gap-3">
                @if (in_array($contrato->status, ['active', 'suspended'], true))
                    <form action="{{ route('crm.contratos.cancel', $contrato) }}" method="POST"
                        onsubmit="return confirm('¿Está seguro de dar de baja este contrato? Esto liberará el GPS y la SIM y cancelará los cobros pendientes.');"
                        class="inline-block">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700 shadow-theme-xs transition-colors hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20">
                            <span class="material-symbols-outlined text-[18px]!">cancel</span>
                            Dar de Baja
                        </button>
                    </form>
                @endif

                <a href="{{ route('crm.contratos.certificate', $contrato) }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-medium text-indigo-700 shadow-theme-xs transition-colors hover:bg-indigo-100 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20">
                    <span class="material-symbols-outlined text-[18px]!">workspace_premium</span>
                    Constancia GPS
                </a>

                <a href="{{ route('crm.contratos.renew', $contrato) }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-700 shadow-theme-xs transition-colors hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-400 dark:hover:bg-emerald-500/20">
                    <span class="material-symbols-outlined text-[18px]!">autorenew</span>
                    Renovar / Cambiar Plan
                </a>

                <a href="{{ route('crm.contratos.edit', $contrato) }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                    <span class="material-symbols-outlined text-[18px]!">edit</span>
                    Editar
                </a>

                <a href="{{ route('crm.show', $contrato->client) }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                    <span class="material-symbols-outlined text-[18px]!">person</span>
                    Ficha Cliente
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                <div class="flex items-center gap-3 text-emerald-900 dark:text-emerald-100">
                    <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400">check_circle</span>
                    <p class="text-sm font-semibold">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if (session('warning'))
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-500/30 dark:bg-amber-500/10">
                <div class="flex items-center gap-3 text-amber-900 dark:text-amber-100">
                    <span class="material-symbols-outlined text-amber-600 dark:text-amber-400">warning</span>
                    <p class="text-sm font-semibold">{{ session('warning') }}</p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 items-start">
            <!-- Columna Principal -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Tarjeta de Info Principal -->
                <x-common.component-card title="Resumen del Servicio" desc="Información del cliente, plan contratado, tarifa y próxima fecha de cobro.">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-100 pb-5 dark:border-gray-800">
                        <div class="flex items-center gap-4">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                                <span class="material-symbols-outlined text-2xl">person</span>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ $contrato->client->name }}</h2>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $contrato->client->email ?? 'Sin email registrado' }}</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider {{ $statusColor }}">
                            {{ $statusLabels[$contrato->status] ?? $contrato->status }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                            <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Plan de Servicio</span>
                            <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $contrato->contractType?->name ?? 'Sin Plan' }}</span>
                        </div>
                        <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                            <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Ciclo de Facturación</span>
                            <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $contrato->contractType?->billing_period_months ?: 1 }} Mes(es)</span>
                        </div>
                        <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                            <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total del Plan</span>
                            <span class="text-xl font-bold text-brand-600 dark:text-brand-400">
                                {{ $currencySymbol }} {{ number_format($contrato->total_plan_amount, 2) }}
                            </span>
                            @if (($contrato->contractType?->billing_period_months ?: 1) > 1)
                                <span class="mt-1 block text-xs font-medium text-gray-500 dark:text-gray-400">
                                    {{ $currencySymbol }} {{ number_format($contrato->monthly_amount, 2) }} / mes
                                </span>
                            @endif
                        </div>
                        <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                            <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Próximo Pago</span>
                            @if ($contrato->next_payment_date)
                                @php
                                    $isPaymentOverdue = $contrato->next_payment_date->isPast() && $contrato->status !== 'cancelled';
                                @endphp
                                <span class="text-sm font-semibold {{ $isPaymentOverdue ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">
                                    {{ $contrato->next_payment_date->format('d/m/Y') }}
                                    @if ($isPaymentOverdue)
                                        <span class="ml-1 text-xs font-bold">(Vencido)</span>
                                    @endif
                                </span>
                            @else
                                <span class="text-sm text-gray-500 dark:text-gray-400">Sin fecha</span>
                            @endif
                        </div>
                    </div>
                </x-common.component-card>

                <!-- Tarjeta de GPS / Placa Vinculada -->
                @if ($contrato->gpsDevice)
                    <x-common.component-card title="Vehículo / GPS Vinculado (Stock)" desc="Unidad asignada desde inventario.">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                                <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Placa del Vehículo</span>
                                <span class="font-bold uppercase text-gray-900 dark:text-white">{{ $contrato->gpsDevice->vehicle_plate ?? 'Sin Placa' }}</span>
                            </div>
                            @if (! empty($contrato->gpsDevice->vehicle_alias))
                                <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Alias del Vehículo</span>
                                    <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ $contrato->gpsDevice->vehicle_alias }}</span>
                                </div>
                            @endif
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                                <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Modelo / Referencia</span>
                                <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $contrato->gpsDevice->vehicle_model ?? 'No Especificado' }}</span>
                            </div>
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                                <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">IMEI del Dispositivo GPS</span>
                                <span class="font-mono text-sm font-bold text-gray-900 dark:text-white">{{ $contrato->gpsDevice->imei ?? 'Sin IMEI' }}</span>
                            </div>
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                                <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Chasis / VIN</span>
                                <span class="font-mono text-sm font-bold uppercase text-gray-900 dark:text-white">{{ $contrato->vehicle_vin ?: 'No registrado' }}</span>
                            </div>
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                                <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Estado del Activo</span>
                                <span class="mt-1 inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold uppercase tracking-wide text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400">
                                    {{ $contrato->gpsDevice->status === 'installed' ? 'Instalado / Activo' : ($contrato->gpsDevice->status ?? 'Stock') }}
                                </span>
                            </div>
                        </div>
                    </x-common.component-card>
                @elseif ($contrato->externalDevice)
                    <x-common.component-card title="Vehículo / GPS Vinculado (Externo)" desc="Equipo registrado fuera de stock interno.">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                                <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Placa del Vehículo</span>
                                <span class="font-bold uppercase text-gray-900 dark:text-white">{{ $contrato->externalDevice->vehicle_plate ?? 'Sin Placa' }}</span>
                            </div>
                            @if (! empty($contrato->externalDevice->vehicle_alias))
                                <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Alias del Vehículo</span>
                                    <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ $contrato->externalDevice->vehicle_alias }}</span>
                                </div>
                            @endif
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                                <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Modelo / Referencia</span>
                                <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $contrato->externalDevice->vehicle_model ?? 'No Especificado' }}</span>
                            </div>
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                                <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">IMEI del Dispositivo GPS</span>
                                <span class="font-mono text-sm font-bold text-gray-900 dark:text-white">{{ $contrato->externalDevice->gps_imei ?? 'Sin IMEI' }}</span>
                            </div>
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                                <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Chasis / VIN</span>
                                <span class="font-mono text-sm font-bold uppercase text-gray-900 dark:text-white">{{ $contrato->vehicle_vin ?: 'No registrado' }}</span>
                            </div>
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50 sm:col-span-2">
                                <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">SIM ICCID (Externo)</span>
                                <span class="font-mono text-sm font-bold text-gray-900 dark:text-white">{{ $contrato->externalDevice->sim_iccid ?? 'No Especificado' }}</span>
                            </div>
                        </div>
                    </x-common.component-card>
                @else
                    <x-common.component-card title="Vehículo / Dispositivo GPS" desc="Vinculación de unidad de monitoreo.">
                        <div class="flex items-center gap-3 text-gray-500 dark:text-gray-400">
                            <span class="material-symbols-outlined">warning</span>
                            <span class="text-sm font-medium">Este contrato no tiene ningún dispositivo GPS o vehículo vinculado actualmente.</span>
                        </div>
                    </x-common.component-card>
                @endif

                @if ($contrato->notes)
                    <x-common.component-card title="Notas / Detalles" desc="Observaciones asociadas al contrato.">
                        <p class="whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ str_replace(['\\r\\n', '\\n'], "\n", $contrato->notes) }}</p>
                    </x-common.component-card>
                @endif

                <!-- Tarjeta de Historial de Pagos -->
                <x-common.component-card title="Historial de Pagos" desc="Pagos validados y cuotas pendientes asociadas al cliente.">
                    <div class="flex justify-end">
                        <button type="button" @click="$dispatch('open-modal', 'paymentModal')"
                            class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs transition-colors hover:bg-brand-600 focus:outline-hidden focus:ring-3 focus:ring-brand-500/20">
                            <span class="material-symbols-outlined text-[18px]!">add_card</span>
                            Registrar Pago
                        </button>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-gray-200 bg-gray-50 font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400">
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
                                    <tr class="transition-colors hover:bg-gray-50 dark:hover:bg-white/[0.02]">
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="font-semibold text-gray-800 dark:text-gray-200">
                                                {{ $pago->due_date ? $pago->due_date->format('d/m/Y') : 'N/A' }}
                                            </div>
                                            @if ($pago->validated_at)
                                                <div class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">
                                                    Pagado: {{ $pago->validated_at->format('d/m/Y') }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-gray-700 dark:text-gray-300">
                                                {{ $pago->period ?: 'Pago de servicio' }}
                                            </div>
                                            @if ($pago->notes)
                                                <div class="mt-1 flex items-start gap-1 rounded border border-gray-200 bg-gray-50 p-1.5 text-[11px] text-gray-600 dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-400">
                                                    <span class="material-symbols-outlined mt-0.5 shrink-0 text-[13px]! text-amber-500">sticky_note_2</span>
                                                    <span class="break-words">{{ $pago->notes }}</span>
                                                </div>
                                            @endif
                                            @if ($pago->payment_method)
                                                <div class="text-[11px] capitalize text-gray-500 dark:text-gray-400">
                                                    Método: {{ $pago->payment_method }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap font-bold text-brand-600 dark:text-brand-400">
                                            {{ $currencySymbol }} {{ number_format($pago->amount, 2) }}
                                        </td>
                                        <td class="px-4 py-3">
                                            @if ($pago->invoice_number)
                                                <span class="inline-flex items-center gap-1 rounded bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-400">
                                                    <span class="material-symbols-outlined text-[12px]!">receipt</span>
                                                    {{ $pago->invoice_number }}
                                                </span>
                                            @else
                                                <span class="text-[11px] italic text-gray-400">Sin Factura</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            @php
                                                $paymentColors = [
                                                    'validated' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400',
                                                    'pendiente' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400',
                                                    'comprobante_recibido' => 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-400',
                                                    'rechazado' => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400',
                                                ];
                                                $paymentLabels = [
                                                    'validated' => 'Validado',
                                                    'pendiente' => 'Pendiente',
                                                    'comprobante_recibido' => 'Recibido',
                                                    'rechazado' => 'Rechazado',
                                                ];
                                            @endphp
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $paymentColors[$pago->status] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300' }}">
                                                {{ $paymentLabels[$pago->status] ?? $pago->status }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-1.5">
                                                @if ($pago->voucher_path)
                                                    <a href="{{ media_url($pago->voucher_path) }}" target="_blank"
                                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 transition-colors hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                                                        title="Ver Comprobante">
                                                        <span class="material-symbols-outlined text-[16px]!">receipt_long</span>
                                                    </a>
                                                @endif
                                                @if ($pago->invoice_path)
                                                    <a href="{{ media_url($pago->invoice_path) }}" target="_blank"
                                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-600 transition-colors hover:bg-indigo-100 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20"
                                                        title="Ver Factura PDF">
                                                        <span class="material-symbols-outlined text-[16px]!">picture_as_pdf</span>
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-8 text-center italic text-gray-400 dark:text-gray-500">
                                            No hay registros de pago para este cliente.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-common.component-card>
            </div>

            <!-- Columna Secundaria -->
            <div class="space-y-6">
                <x-common.component-card title="Registro del Contrato" desc="Fechas clave de inicio y creación.">
                    <div class="space-y-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400">
                                <span class="material-symbols-outlined text-[18px]!">play_circle</span>
                            </div>
                            <div>
                                <span class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Inicio de Contrato</span>
                                <span class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $contrato->start_date ? $contrato->start_date->format('d M Y') : 'N/D' }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                <span class="material-symbols-outlined text-[18px]!">history</span>
                            </div>
                            <div>
                                <span class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Creado el</span>
                                <span class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $contrato->created_at ? $contrato->created_at->format('d M Y, h:i a') : 'N/D' }}
                                </span>
                            </div>
                        </div>

                        @if ($contrato->last_invoiced_at)
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                                    <span class="material-symbols-outlined text-[18px]!">receipt_long</span>
                                </div>
                                <div>
                                    <span class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Última Facturación</span>
                                    <span class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $contrato->last_invoiced_at->format('d M Y') }}
                                    </span>
                                </div>
                            </div>
                        @endif
                    </div>
                </x-common.component-card>
            </div>
        </div>

        <!-- Modal Registrar Pago (unificado con Ficha de Cliente y CRM) -->
        <x-ui.modal id="paymentModal" size="md">
            <div class="p-6 sm:p-8" x-data="{
                months: 1,
                baseAmount: {{ $defaultAmount }},
                isSubmitting: false,
                separateInvoice: false,
                periodStart: '{{ $contrato->next_payment_date ? \Carbon\Carbon::parse($contrato->next_payment_date)->format('Y-m-d') : now()->format('Y-m-d') }}',
                periodEnd: '{{ $contrato->next_payment_date ? \Carbon\Carbon::parse($contrato->next_payment_date)->addMonth()->format('Y-m-d') : now()->addMonth()->format('Y-m-d') }}',
                updatePeriodEnd() {
                    if (!this.periodStart) return;
                    const d = new Date(this.periodStart + 'T00:00:00');
                    d.setMonth(d.getMonth() + parseInt(this.months || 1, 10));
                    const y = d.getFullYear();
                    const m = String(d.getMonth() + 1).padStart(2, '0');
                    const day = String(d.getDate()).padStart(2, '0');
                    this.periodEnd = `${y}-${m}-${day}`;
                }
            }">
                <x-ui.modal-header title="Registrar Pago de Servicio" description="Cliente y Plan: {{ $plateName }} | {{ $contrato->contractType?->name ?: 'N/A' }}" icon="add_card" iconVariant="primary" />

                <x-ui.modal-body>
                    <form action="{{ route('crm.contratos.payment.store', $contrato) }}" method="POST" enctype="multipart/form-data" class="space-y-4"
                        @submit="if (isSubmitting) { $event.preventDefault(); return false; } isSubmitting = true;">
                        @csrf
                        <input type="hidden" name="period" :value="months == 1 ? '{{ $defaultPeriod }}' : 'Pago de ' + months + ' cuotas'">

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Monto del Pago ({{ $currencySymbol }})</label>
                                <input type="number" name="amount" required step="0.01" min="0" readonly :value="(months * baseAmount).toFixed(2)"
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full cursor-not-allowed rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm text-gray-500 placeholder:text-gray-400 focus:outline-hidden dark:border-gray-700 dark:text-gray-400">
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Período a Pagar</label>
                                <div class="relative z-20 bg-transparent">
                                    <input type="number" x-model.number="months" @input="updatePeriodEnd()" min="1" max="{{ $maxMonths }}" required
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:text-white/90"
                                        placeholder="Ej: 1">
                                    @if ($pendingCount > 0)
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Debe {{ $pendingCount }} mes(es).</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Método de Pago</label>
                                <div class="relative z-20 bg-transparent">
                                    <select name="payment_method" required
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                        <option value="transferencia" class="bg-white text-gray-800 dark:bg-gray-900 dark:text-white">Transferencia Bancaria</option>
                                        <option value="efectivo" class="bg-white text-gray-800 dark:bg-gray-900 dark:text-white">Efectivo</option>
                                        <option value="tarjeta" class="bg-white text-gray-800 dark:bg-gray-900 dark:text-white">Tarjeta de Crédito/Débito</option>
                                        <option value="cheque" class="bg-white text-gray-800 dark:bg-gray-900 dark:text-white">Cheque</option>
                                    </select>
                                    <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-700 dark:text-gray-400">
                                        <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                            <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </span>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">N° Factura (Opcional)</label>
                                <input type="text" name="invoice_number" placeholder="000-001-01-xxxx"
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Periodo Desde</label>
                                <input type="date" name="period_start" x-model="periodStart" @change="updatePeriodEnd()"
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Periodo Hasta (Próximo Cobro)</label>
                                <input type="date" name="period_end" x-model="periodEnd"
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto / Comprobante de Pago o Factura</label>
                                <input type="file" name="voucher" accept="image/*,application/pdf"
                                    class="w-full text-xs text-gray-500 file:mr-2 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/10 dark:file:text-brand-400">
                                <p class="mt-1 text-[10px] text-gray-400">Sube el comprobante bancario o foto/PDF de la factura.</p>
                            </div>
                            <div>
                                <div class="mb-1.5 flex items-center justify-between">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Factura Independiente</label>
                                    <label class="flex cursor-pointer items-center gap-1 text-[10px] font-semibold text-brand-600 dark:text-brand-400">
                                        <input type="checkbox" x-model="separateInvoice" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                        <span>¿Archivo por separado?</span>
                                    </label>
                                </div>
                                <div x-show="separateInvoice" x-transition>
                                    <input type="file" name="invoice_file" accept="image/*,application/pdf"
                                        class="w-full text-xs text-gray-500 file:mr-2 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/10 dark:file:text-brand-400">
                                </div>
                                <div x-show="!separateInvoice" class="flex items-center gap-2 rounded-lg border border-dashed border-gray-200 bg-gray-50 p-2.5 text-[11px] text-gray-500 dark:border-gray-700 dark:bg-gray-800/40 dark:text-gray-400">
                                    <span class="material-symbols-outlined text-sm text-brand-500">check_circle</span>
                                    <span>Se usará el mismo comprobante/foto adjunto como respaldo.</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Notas / Observaciones</label>
                            <textarea name="notes" placeholder="Detalles o anotaciones sobre la validación del pago..." rows="2"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full resize-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"></textarea>
                        </div>

                        <x-ui.modal-footer>
                            <x-ui.button variant="outline" @click="$dispatch('close-modal', 'paymentModal')" ::disabled="isSubmitting">
                                Cancelar
                            </x-ui.button>
                            <x-ui.button variant="primary" type="submit" ::disabled="isSubmitting" ::class="isSubmitting ? 'opacity-60 cursor-not-allowed pointer-events-none' : ''">
                                <span x-show="!isSubmitting">Guardar Pago</span>
                                <span x-show="isSubmitting" class="inline-flex items-center gap-2" x-cloak>
                                    <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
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
