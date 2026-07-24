@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Editar Plan de Servicio" />
        </div>

        <div class="max-w-3xl rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
            <form action="{{ route('crm.planes.update', $plan) }}" method="POST" x-data="{ price: {{ $plan->price }}, months: {{ $plan->billing_period_months }} }">
                @csrf
                @method('PUT')
                <div class="space-y-6">
                    <!-- Name -->
                    <div class="space-y-1.5">
                        <label for="name" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Nombre del Plan</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $plan->name) }}" required
                            class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900"
                            placeholder="Ej: Plan Básico Anual">
                    </div>

                    <!-- Description -->
                    <div class="space-y-1.5">
                        <label for="description" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Descripción (Opcional)</label>
                        <textarea name="description" id="description" rows="3"
                            class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900"
                            placeholder="Características principales del plan..."></textarea>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <!-- Price -->
                        <div class="space-y-1.5">
                            <label for="price" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Precio Base</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">payments</span>
                                <input type="number" name="price" id="price" x-model.number="price" required step="0.01" min="0"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-bold text-gray-900 transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                    placeholder="0.00">
                            </div>
                            <p class="text-[10px] text-gray-500 dark:text-gray-400 px-1 mt-1 font-medium" x-cloak x-show="price > 0 && months > 0">
                                Desglose mensual: <span class="font-bold text-brand-600 dark:text-brand-400" x-text="`{{ app_setting('currency_symbol', 'L.') }} ${(price / months).toFixed(2)} / mes`"></span>
                            </p>
                        </div>

                        <!-- Billing Period -->
                        <div class="space-y-1.5">
                            <label for="billing_period_months" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Ciclo (Meses)</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">calendar_month</span>
                                <input type="number" name="billing_period_months" id="billing_period_months" x-model.number="months" required min="1"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900"
                                    placeholder="Ej: 1, 6, 12">
                            </div>
                            <p class="text-[10px] text-gray-400 px-1 mt-1">1 = Mensual, 12 = Anual</p>
                        </div>
                    </div>

                    <!-- Active Status -->
                    <div class="flex items-center gap-3 rounded-2xl border border-gray-200 bg-gray-50/50 p-4 dark:border-gray-700 dark:bg-gray-900">
                        <label class="relative inline-flex cursor-pointer items-center">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $plan->is_active) ? 'checked' : '' }} class="peer sr-only">
                            <div class="h-6 w-11 rounded-full bg-gray-200 transition-all after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:border after:border-gray-300 after:bg-white after:transition-all after:content-[''] peer-checked:bg-brand-600 peer-checked:after:translate-x-full peer-checked:after:border-white peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-brand-300 dark:bg-gray-700 dark:border-gray-600 dark:peer-focus:ring-brand-800"></div>
                            <span class="ml-3 text-sm font-bold text-gray-900 dark:text-gray-300">Plan Activo</span>
                        </label>
                    </div>
                </div>

                <div class="mt-8 flex justify-end gap-3 pt-6 border-t border-gray-100 dark:border-gray-700">
                    <a href="{{ route('crm.planes.index') }}"
                        class="inline-flex items-center gap-2 rounded-2xl px-5 py-2.5 text-xs font-black uppercase tracking-widest text-gray-500 hover:bg-gray-50 hover:text-gray-900 transition-colors dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white">
                        Cancelar
                    </a>
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-2xl bg-brand-600 px-6 py-2.5 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                        <span class="material-symbols-outlined text-sm">save</span>
                        Guardar Plan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
