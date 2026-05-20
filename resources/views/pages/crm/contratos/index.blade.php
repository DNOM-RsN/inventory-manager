@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Gestión de Contratos" />
            <a href="{{ route('crm.contratos.create') }}"
                class="inline-flex items-center gap-2 rounded-2xl bg-brand-600 px-5 py-2.5 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                <span class="material-symbols-outlined text-sm">add</span>
                Nuevo Contrato
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                    <p class="text-sm font-bold text-emerald-900 dark:text-emerald-100">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm" id="contratos-table">
                    <thead class="bg-gray-50 dark:bg-gray-900/50 text-[10px] uppercase tracking-widest text-gray-400 font-black">
                        <tr>
                            <th class="px-6 py-4">Cliente</th>
                            <th class="px-6 py-4">Plan (Tipo)</th>
                            <th class="px-6 py-4">Monto Mensual</th>
                            <th class="px-6 py-4">Fecha Inicio / Próximo Pago</th>
                            <th class="px-6 py-4">Estado</th>
                            <th class="px-6 py-4 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($contracts as $contrato)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-bold text-gray-900 dark:text-white">{{ $contrato->client->name }}</div>
                                </td>
                                <td class="px-6 py-4 font-medium text-gray-700 dark:text-gray-300">
                                    {{ $contrato->contractType->name }}
                                </td>
                                <td class="px-6 py-4 text-brand-600 dark:text-brand-400 font-bold">
                                    {{ app_setting('currency_symbol', 'L.') }} {{ number_format($contrato->amount, 2) }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-gray-900 dark:text-white">{{ $contrato->start_date->format('d M, Y') }}</div>
                                    <div class="text-xs {{ $contrato->next_payment_date->isPast() ? 'text-red-500 font-bold' : 'text-gray-400' }}">
                                        Cobro: {{ $contrato->next_payment_date->format('d M, Y') }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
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
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-wide {{ $color }}">
                                        {{ $labels[$contrato->status] ?? $contrato->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('crm.contratos.show', $contrato) }}"
                                            class="inline-flex items-center gap-1 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-[10px] font-black uppercase tracking-wide text-gray-700 hover:bg-gray-50 transition-colors dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                                            <span class="material-symbols-outlined text-sm">visibility</span>
                                            Ver
                                        </a>
                                        <a href="{{ route('crm.contratos.edit', $contrato) }}"
                                            class="inline-flex items-center gap-1 rounded-xl border border-brand-200 bg-brand-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-wide text-brand-700 hover:bg-brand-100 transition-colors dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-400">
                                            <span class="material-symbols-outlined text-sm">edit</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-center">
                                    <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600">contract</span>
                                    <p class="mt-2 text-sm text-gray-400">No hay contratos registrados aún.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($contracts->hasPages())
                <div class="p-5 border-t border-gray-100 dark:border-gray-700">
                    {{ $contracts->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
