@extends('layouts.app')

@php
    $plate = $contrato->gpsDevice?->vehicle_plate ?? ($contrato->externalDevice?->vehicle_plate ?? 'Sin Placa');
@endphp

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Editar Contrato: {{ $contrato->client->name }}" />
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('crm.contratos.renew', $contrato) }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-700 transition-colors hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-400 dark:hover:bg-emerald-500/20">
                    <span class="material-symbols-outlined text-[18px]!">autorenew</span>
                    Renovar / Cambiar Plan
                </a>
                <a href="{{ route('crm.contratos.show', $contrato) }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                    <span class="material-symbols-outlined text-[18px]!">arrow_back</span>
                    Volver al Contrato
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-500/30 dark:bg-red-500/10" role="alert">
                <div class="mb-1 flex items-center gap-2 text-sm font-semibold text-red-700 dark:text-red-400">
                    <span class="material-symbols-outlined text-[18px]!">error</span>
                    Ocurrieron errores al procesar el formulario:
                </div>
                <ul class="list-disc space-y-0.5 pl-5 text-xs text-red-600 dark:text-red-400">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-common.component-card title="Configuración del Contrato"
            desc="Actualice el plan de servicio, las fechas de facturación, la tarifa mensual y el estado operativo.">
            <form action="{{ route('crm.contratos.update', $contrato) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                <input type="hidden" name="client_id" value="{{ $contrato->client_id }}">

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <!-- Cliente (Informativo) -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Cliente</label>
                        <input type="text" disabled value="{{ $contrato->client->name }}"
                            class="h-11 w-full cursor-not-allowed rounded-lg border border-gray-300 bg-gray-100 px-4 py-2.5 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800/70 dark:text-gray-400">
                    </div>

                    <!-- Vehículo / Placa (Informativo) -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Vehículo / Placa</label>
                        <input type="text" disabled value="{{ $plate }}"
                            class="h-11 w-full cursor-not-allowed rounded-lg border border-gray-300 bg-gray-100 px-4 py-2.5 text-sm font-medium uppercase text-gray-500 dark:border-gray-700 dark:bg-gray-800/70 dark:text-gray-400">
                    </div>

                    <!-- Plan de Servicio -->
                    <div class="sm:col-span-2">
                        <label for="contract_type_id" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            Plan de Servicio
                        </label>
                        <div class="relative z-20 bg-transparent">
                            <select name="contract_type_id" id="contract_type_id" required
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                @foreach ($types as $type)
                                    @php
                                        $months = (int) ($type->billing_period_months ?: 1);
                                        $periodText = $months > 1 ? $months . ' Meses' : '1 Mes';
                                    @endphp
                                    <option value="{{ $type->id }}"
                                        class="bg-white text-gray-800 dark:bg-gray-900 dark:text-white"
                                        {{ (int) old('contract_type_id', $contrato->contract_type_id) === (int) $type->id ? 'selected' : '' }}>
                                        {{ $type->name }} ({{ app_setting('currency_symbol', 'L.') }} {{ number_format($type->price, 2) }} / {{ $periodText }})@if (! $type->is_active) [Inactivo]@endif
                                    </option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-700 dark:text-gray-400">
                                <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                        </div>
                    </div>

                    <!-- Fecha de Inicio -->
                    <div>
                        <label for="start_date" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            Fecha de Inicio
                        </label>
                        <input type="date" name="start_date" id="start_date" required
                            value="{{ old('start_date', $contrato->start_date ? $contrato->start_date->format('Y-m-d') : '') }}"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    </div>

                    <!-- Próximo Pago -->
                    <div>
                        <label for="next_payment_date" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            Próximo Pago
                        </label>
                        <input type="date" name="next_payment_date" id="next_payment_date" required
                            value="{{ old('next_payment_date', $contrato->next_payment_date ? $contrato->next_payment_date->format('Y-m-d') : '') }}"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    </div>

                    <!-- Monto Negociado -->
                    <div>
                        <label for="amount" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            Tarifa Mensual ({{ app_setting('currency_symbol', 'L.') }})
                        </label>
                        <input type="number" name="amount" id="amount" required step="0.01" min="0"
                            value="{{ old('amount', $contrato->amount) }}"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm font-semibold text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    </div>

                    <!-- Estado del Contrato -->
                    <div>
                        <label for="status" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            Estado del Contrato
                        </label>
                        <div class="relative z-20 bg-transparent">
                            <select name="status" id="status" required
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                <option value="active" class="bg-white text-gray-800 dark:bg-gray-900 dark:text-white" {{ old('status', $contrato->status) == 'active' ? 'selected' : '' }}>Activo</option>
                                <option value="suspended" class="bg-white text-gray-800 dark:bg-gray-900 dark:text-white" {{ old('status', $contrato->status) == 'suspended' ? 'selected' : '' }}>Suspendido</option>
                                <option value="cancelled" class="bg-white text-gray-800 dark:bg-gray-900 dark:text-white" {{ old('status', $contrato->status) == 'cancelled' ? 'selected' : '' }}>Cancelado</option>
                            </select>
                            <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-700 dark:text-gray-400">
                                <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                        </div>
                    </div>

                    <!-- Notas -->
                    <div class="sm:col-span-2">
                        <label for="notes" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            Notas / Detalles adicionales
                        </label>
                        <textarea name="notes" id="notes" rows="4"
                            placeholder="Anotaciones adicionales sobre el contrato..."
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">{{ old('notes', $contrato->notes) }}</textarea>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-100 pt-6 dark:border-gray-800">
                    <a href="{{ route('crm.contratos.show', $contrato) }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                        Cancelar
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white shadow-theme-xs transition-colors hover:bg-brand-600 focus:outline-hidden focus:ring-3 focus:ring-brand-500/20">
                        <span class="material-symbols-outlined text-[18px]!">save</span>
                        Actualizar Contrato
                    </button>
                </div>
            </form>
        </x-common.component-card>
    </div>
@endsection
