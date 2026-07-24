@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <x-common.page-breadcrumb pageTitle="Mis Referidos y Comisiones" />
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Revisa el estado de pago de tus comisiones por referidos.</p>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between mb-3">
                <div class="h-10 w-10 rounded-xl bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center text-blue-600 dark:text-blue-400">
                    <span class="material-symbols-outlined">payments</span>
                </div>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">{{ app_setting('currency_symbol', 'L.') }} {{ number_format($stats['total_amount'], 2) }}</p>
            <p class="text-xs font-bold uppercase tracking-wider text-gray-400 mt-1">Total Generado</p>
        </div>
        
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between mb-3">
                <div class="h-10 w-10 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                    <span class="material-symbols-outlined">check_circle</span>
                </div>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">{{ app_setting('currency_symbol', 'L.') }} {{ number_format($stats['paid_amount'], 2) }}</p>
            <p class="text-xs font-bold uppercase tracking-wider text-gray-400 mt-1">Pagado por Clientes</p>
        </div>
        
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between mb-3">
                <div class="h-10 w-10 rounded-xl bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center text-amber-600 dark:text-amber-400">
                    <span class="material-symbols-outlined">pending_actions</span>
                </div>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">{{ app_setting('currency_symbol', 'L.') }} {{ number_format($stats['pending_amount'], 2) }}</p>
            <p class="text-xs font-bold uppercase tracking-wider text-gray-400 mt-1">Pendiente de Pago</p>
        </div>
    </div>

    {{-- Tabla de Comisiones --}}
    <x-common.component-card title="Historial de Comisiones" desc="Lista detallada de todas tus comisiones por instalaciones y referidos.">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-500 dark:text-gray-400">
                <thead class="bg-gray-50 text-xs font-black uppercase text-gray-700 dark:bg-gray-700 dark:text-gray-400">
                    <tr>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Fecha</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Cliente</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Placa</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Concepto</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 text-right whitespace-nowrap">Monto</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 text-center whitespace-nowrap">Estado del Cliente</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 text-center whitespace-nowrap">Estado de Pago a Ti</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($commissions as $comm)
                        <tr class="bg-white hover:bg-gray-50 dark:bg-gray-800 dark:hover:bg-gray-700">
                            <td class="px-4 py-3 sm:px-6 sm:py-4 font-medium text-gray-900 dark:text-white whitespace-nowrap">
                                {{ $comm->created_at->format('d/m/Y') }}
                                <div class="text-[10px] text-gray-400">{{ $comm->created_at->format('H:i') }}</div>
                            </td>
                            <td class="px-4 py-3 sm:px-6 sm:py-4 font-bold text-gray-800 dark:text-gray-200 whitespace-nowrap">
                                {{ $comm->sale->client->name ?? 'N/A' }}
                                <div class="text-xs font-normal text-gray-500">{{ $comm->sale->client->phone ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3 sm:px-6 sm:py-4 font-bold text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                <span class="bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 px-2 py-1 rounded-md text-xs uppercase tracking-widest font-mono">
                                    {{ $comm->sale->vehicle_plate }}
                                </span>
                            </td>
                            <td class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">
                                <span class="bg-gray-100 text-gray-800 text-xs font-medium px-2.5 py-0.5 rounded dark:bg-gray-700 dark:text-gray-300">
                                    {{ $comm->concept }}
                                </span>
                            </td>
                            <td class="px-4 py-3 sm:px-6 sm:py-4 text-right font-black text-brand-600 dark:text-brand-400 whitespace-nowrap">
                                {{ app_setting('currency_symbol', 'L.') }} {{ number_format($comm->amount, 2) }}
                            </td>
                            <td class="px-4 py-3 sm:px-6 sm:py-4 text-center whitespace-nowrap">
                                @if($comm->client_paid)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-black text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                        <span class="material-symbols-outlined text-[12px]">verified</span> Pagado
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-[10px] font-black text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                                        <span class="material-symbols-outlined text-[12px]">schedule</span> Pendiente
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 sm:px-6 sm:py-4 text-center whitespace-nowrap">
                                @if($comm->status === 'paid_to_technician')
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-black text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                        <span class="material-symbols-outlined text-[12px]">done_all</span> Desembolsado
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-0.5 text-[10px] font-black text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                                        <span class="material-symbols-outlined text-[12px]">hourglass_empty</span> Pendiente
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                <div class="flex flex-col items-center gap-2">
                                    <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600">money_off</span>
                                    <p class="font-bold">No tienes comisiones registradas aún.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-common.component-card>
</div>
@endsection
