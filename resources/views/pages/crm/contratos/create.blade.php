@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Nuevo Contrato" />
        </div>

        <div class="max-w-3xl rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
            <form action="{{ route('crm.contratos.store') }}" method="POST">
                @csrf
                <div class="space-y-6">
                    
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <!-- Cliente -->
                        <div class="space-y-1.5 sm:col-span-2">
                            <label for="client_id" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Cliente</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">person</span>
                                <select name="client_id" id="client_id" required
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                                    <option value="">Seleccione un cliente...</option>
                                    @foreach ($clients as $client)
                                        <option value="{{ $client->id }}">{{ $client->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Plan -->
                        <div class="space-y-1.5">
                            <label for="contract_type_id" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Plan de Servicio</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">list_alt</span>
                                <select name="contract_type_id" id="contract_type_id" required
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900"
                                    onchange="document.getElementById('amount').value = this.options[this.selectedIndex].getAttribute('data-price')">
                                    <option value="" data-price="">Seleccione un plan...</option>
                                    @foreach ($plans as $plan)
                                        <option value="{{ $plan->id }}" data-price="{{ $plan->price }}">{{ $plan->name }} ({{ $plan->billing_period_months }} Meses) — {{ app_setting('currency_symbol', 'L.') }} {{ number_format($plan->price, 2) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Amount -->
                        <div class="space-y-1.5">
                            <label for="amount" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Monto Negociado ({{ app_setting('currency_symbol', 'L.') }})</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">payments</span>
                                <input type="number" name="amount" id="amount" required step="0.01" min="0"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-bold text-gray-900 transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                    placeholder="0.00">
                            </div>
                            <p class="text-[10px] text-gray-400 px-1 mt-1">Suele llenarse automáticamente al elegir un plan.</p>
                        </div>

                        <!-- Start Date -->
                        <div class="space-y-1.5">
                            <label for="start_date" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Fecha de Inicio</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">calendar_today</span>
                                <input type="date" name="start_date" id="start_date" required value="{{ date('Y-m-d') }}"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <!-- Status -->
                        <div class="space-y-1.5">
                            <label for="status" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Estado Inicial</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">toggle_on</span>
                                <select name="status" id="status" required
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                                    <option value="active" selected>Activo</option>
                                    <option value="suspended">Suspendido</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="space-y-1.5">
                        <label for="notes" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Notas / Detalles adicionales</label>
                        <textarea name="notes" id="notes" rows="3"
                            class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900"
                            placeholder="Términos especiales, condiciones de pago, etc..."></textarea>
                    </div>

                </div>

                <div class="mt-8 flex justify-end gap-3 pt-6 border-t border-gray-100 dark:border-gray-700">
                    <a href="{{ route('crm.contratos.index') }}"
                        class="inline-flex items-center gap-2 rounded-2xl px-5 py-2.5 text-xs font-black uppercase tracking-widest text-gray-500 hover:bg-gray-50 hover:text-gray-900 transition-colors dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white">
                        Cancelar
                    </a>
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-2xl bg-brand-600 px-6 py-2.5 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                        <span class="material-symbols-outlined text-sm">save</span>
                        Crear Contrato
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
