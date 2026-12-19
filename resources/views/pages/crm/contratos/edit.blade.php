@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Editar Contrato: {{ $contrato->client->name }}" />
        </div>

        <div class="max-w-3xl rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
            @if($errors->any())
                <div class="mb-6 rounded-2xl bg-red-50 p-4 border border-red-200 dark:bg-red-900/20 dark:border-red-800">
                    <div class="flex items-center gap-2 text-red-700 dark:text-red-400 font-bold mb-1 text-sm">
                        <span class="material-symbols-outlined text-base">error</span>
                        Ocurrieron errores al procesar el formulario:
                    </div>
                    <ul class="list-disc list-inside text-xs text-red-600 dark:text-red-400 space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('crm.contratos.update', $contrato) }}" method="POST">
                @csrf
                @method('PUT')

                <input type="hidden" name="client_id" value="{{ $contrato->client_id }}">
                <input type="hidden" name="contract_type_id" value="{{ $contrato->contract_type_id }}">

                <div class="space-y-6">
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <!-- Cliente (Informativo) -->
                        <div class="space-y-1.5 sm:col-span-2">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Cliente</label>
                            <input type="text" disabled value="{{ $contrato->client->name }}"
                                class="w-full rounded-2xl border border-gray-200 bg-gray-100 px-4 py-3 text-sm font-medium text-gray-500 dark:border-gray-700 dark:bg-gray-800">
                        </div>

                        <!-- Plan (Informativo) -->
                        <div class="space-y-1.5 sm:col-span-2">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Plan de Servicio</label>
                            <input type="text" disabled value="{{ $contrato->contractType->name ?? 'N/D' }}"
                                class="w-full rounded-2xl border border-gray-200 bg-gray-100 px-4 py-3 text-sm font-medium text-gray-500 dark:border-gray-700 dark:bg-gray-800">
                        </div>

                        <!-- Fecha de Inicio -->
                        <div class="space-y-1.5">
                            <label for="start_date" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Fecha de Inicio</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">calendar_today</span>
                                <input type="date" name="start_date" id="start_date" required
                                    value="{{ old('start_date', $contrato->start_date ? $contrato->start_date->format('Y-m-d') : '') }}"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <!-- Próximo Pago -->
                        <div class="space-y-1.5">
                            <label for="next_payment_date" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Próximo Pago</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">event</span>
                                <input type="date" name="next_payment_date" id="next_payment_date" required
                                    value="{{ old('next_payment_date', $contrato->next_payment_date ? $contrato->next_payment_date->format('Y-m-d') : '') }}"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <!-- Monto Negociado -->
                        <div class="space-y-1.5">
                            <label for="amount" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Monto Negociado ({{ app_setting('currency_symbol', 'L.') }})</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">payments</span>
                                <input type="number" name="amount" id="amount" required step="0.01" min="0"
                                    value="{{ old('amount', $contrato->amount) }}"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-bold text-gray-900 transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                        </div>

                        <!-- Estado del Contrato -->
                        <div class="space-y-1.5">
                            <label for="status" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Estado del Contrato</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">toggle_on</span>
                                <select name="status" id="status" required
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                                    <option value="active" {{ old('status', $contrato->status) == 'active' ? 'selected' : '' }}>Activo</option>
                                    <option value="suspended" {{ old('status', $contrato->status) == 'suspended' ? 'selected' : '' }}>Suspendido</option>
                                    <option value="cancelled" {{ old('status', $contrato->status) == 'cancelled' ? 'selected' : '' }}>Cancelado</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Notas -->
                    <div class="space-y-1.5">
                        <label for="notes" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Notas / Detalles adicionales</label>
                        <textarea name="notes" id="notes" rows="4"
                            class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">{{ old('notes', $contrato->notes) }}</textarea>
                    </div>
                </div>

                <div class="mt-8 flex justify-end gap-3 pt-6 border-t border-gray-100 dark:border-gray-700">
                    <a href="{{ route('crm.contratos.show', $contrato) }}"
                        class="inline-flex items-center gap-2 rounded-2xl px-5 py-2.5 text-xs font-black uppercase tracking-widest text-gray-500 hover:bg-gray-50 hover:text-gray-900 transition-colors dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white">
                        Cancelar
                    </a>
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-2xl bg-brand-600 px-6 py-2.5 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                        <span class="material-symbols-outlined text-sm">save</span>
                        Actualizar Contrato
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
