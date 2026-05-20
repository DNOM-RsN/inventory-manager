@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Detalles del Contrato" />
            <div class="flex items-center gap-3">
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
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1">Monto Mensual</span>
                            <span class="text-xl font-black text-brand-600 dark:text-brand-400">{{ app_setting('currency_symbol', 'L.') }} {{ number_format($contrato->amount, 2) }}</span>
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

                @if($contrato->notes)
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-gray-400">notes</span>
                        Notas / Detalles
                    </h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-line">{{ $contrato->notes }}</p>
                </div>
                @endif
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
    </div>
@endsection
