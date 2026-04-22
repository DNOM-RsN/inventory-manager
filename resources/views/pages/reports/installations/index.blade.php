@extends('layouts.app')

@php
    use Carbon\Carbon;
    $daysInMonth = $startDate->daysInMonth;
@endphp

@section('content')
<div class="space-y-6" x-data="{ activeTab: 'daily' }">
    <!-- Header & Info -->
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between px-2">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Historial de Instalaciones</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Conteo histórico basado en reportes de plataforma Pulse</p>
        </div>
        
        <!-- Filters -->
        <form action="{{ route('reports.installations.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
            <select name="month" class="rounded-xl border-gray-200 bg-white px-4 py-2 text-sm font-medium shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                @foreach(range(1, 12) as $m)
                    <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                        {{ Carbon::create()->month($m)->translatedFormat('F') }}
                    </option>
                @endforeach
            </select>
            
            <select name="year" class="rounded-xl border-gray-200 bg-white px-4 py-2 text-sm font-medium shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                @foreach(range(Carbon::now()->year - 2, Carbon::now()->year) as $y)
                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
            
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition-all">
                <span class="material-symbols-outlined text-[20px]">filter_list</span>
                Filtrar
            </button>
        </form>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900/50">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400">
                    <span class="material-symbols-outlined">analytics</span>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Instalaciones</p>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($grandTotal) }}</h3>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900/50">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400">
                    <span class="material-symbols-outlined">calendar_today</span>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Promedio Diario</p>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($dailyAverage, 1) }}</h3>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900/50">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-900/20 dark:text-amber-400">
                    <span class="material-symbols-outlined">event_repeat</span>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Promedio Semanal</p>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($weeklyAverage, 1) }}</h3>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900/50">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-purple-50 text-purple-600 dark:bg-purple-900/20 dark:text-purple-400">
                    <span class="material-symbols-outlined">history</span>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Periodo</p>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">{{ $startDate->translatedFormat('F Y') }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Tabs -->
    <div class="rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900/50 overflow-hidden">
        <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <button 
                        @click="activeTab = 'daily'"
                        :class="activeTab === 'daily' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                        class="rounded-lg px-4 py-2 text-sm font-semibold transition-colors">
                        Vista Diaria
                    </button>
                    <button 
                        @click="activeTab = 'summary'"
                        :class="activeTab === 'summary' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                        class="rounded-lg px-4 py-2 text-sm font-semibold transition-colors">
                        Resumen por Grupo
                    </button>
                </div>
                <div class="hidden sm:block">
                    <span class="text-xs font-medium text-gray-400 uppercase tracking-wider">Visualización de Datos</span>
                </div>
            </div>
        </div>

        <!-- Daily View Table -->
        <div x-show="activeTab === 'daily'" class="p-0 overflow-x-auto custom-scrollbar">
            <table class="w-full text-left border-collapse min-w-[1200px]">
                <thead>
                    <tr class="bg-gray-50/50 dark:bg-gray-800/30">
                        <th class="sticky left-0 bg-white dark:bg-gray-900 z-10 px-6 py-4 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-r border-gray-100 dark:border-gray-800">Punto de Distribución</th>
                        @for($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $date = Carbon::create($year, $month, $d);
                                $isToday = $date->isToday();
                                $isWeekend = $date->isWeekend();
                            @endphp
                            <th class="px-3 py-4 text-center text-xs font-bold border-r border-gray-100 dark:border-gray-800 last:border-r-0 {{ $isToday ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-900/20' : ($isWeekend ? 'bg-gray-100/50 dark:bg-gray-800/50' : '') }}">
                                <div class="flex flex-col items-center">
                                    <span class="text-[10px] opacity-60">{{ $date->translatedFormat('D') }}</span>
                                    <span>{{ $d }}</span>
                                </div>
                            </th>
                        @endfor
                        <th class="px-6 py-4 text-right text-xs font-bold uppercase tracking-wider text-indigo-600 bg-indigo-50/30 dark:bg-indigo-900/10">TOTAL</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($dailyData as $group => $logs)
                        @php $groupTotal = 0; @endphp
                        <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-800/40 transition-colors">
                            <td class="sticky left-0 bg-white dark:bg-gray-900 z-10 px-6 py-4 text-sm font-bold text-gray-900 dark:text-white border-r border-gray-100 dark:border-gray-800">
                                {{ $group }}
                            </td>
                            @for($d = 1; $d <= $daysInMonth; $d++)
                                @php
                                    $currentDateStr = Carbon::create($year, $month, $d)->format('Y-m-d');
                                    $count = $logs->where('date', $currentDateStr)->first()?->count ?? 0;
                                    $groupTotal += $count;
                                @endphp
                                <td class="px-3 py-4 text-center border-r border-gray-100 dark:border-gray-800 last:border-r-0">
                                    @if($count > 0)
                                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-indigo-100 text-xs font-black text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300">
                                            {{ $count }}
                                        </span>
                                    @else
                                        <span class="text-gray-300 dark:text-gray-700 text-xs">-</span>
                                    @endif
                                </td>
                            @endfor
                            <td class="px-6 py-4 text-right text-sm font-black text-indigo-600 bg-indigo-50/10 dark:text-indigo-400">
                                {{ $groupTotal }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $daysInMonth + 2 }}" class="px-6 py-12 text-center text-gray-500">
                                <div class="flex flex-col items-center gap-2">
                                    <span class="material-symbols-outlined text-4xl opacity-20">inventory_2</span>
                                    <p>No se encontraron instalaciones en este periodo</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($dailyData->count() > 0)
                <tfoot class="border-t-2 border-gray-200 dark:border-gray-700">
                    <tr class="bg-indigo-50/50 dark:bg-indigo-900/20">
                        <td class="sticky left-0 bg-transparent z-10 px-6 py-4 text-sm font-black text-indigo-700 dark:text-indigo-400 border-r border-gray-100 dark:border-gray-800">TOTAL DIARIO</td>
                        @php $monthGrandTotal = 0; @endphp
                        @for($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $totalDay = 0;
                                foreach($dailyData as $gData) {
                                    $currentDateStr = Carbon::create($year, $month, $d)->format('Y-m-d');
                                    $totalDay += $gData->where('date', $currentDateStr)->first()?->count ?? 0;
                                }
                                $monthGrandTotal += $totalDay;
                            @endphp
                            <td class="px-3 py-4 text-center text-sm font-black text-indigo-700 dark:text-indigo-400 border-r border-gray-100 dark:border-gray-800 last:border-r-0">
                                {{ $totalDay ?: '-' }}
                            </td>
                        @endfor
                        <td class="px-6 py-4 text-right text-sm font-black text-white bg-indigo-600">{{ $monthGrandTotal }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        <!-- Summary View Table -->
        <div x-show="activeTab === 'summary'" class="p-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <div>
                    <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-4">Rankings de Instalación</h4>
                    <div class="overflow-hidden rounded-xl border border-gray-100 dark:border-gray-800">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-gray-800/50">
                                    <th class="px-4 py-3 text-xs font-bold uppercase text-gray-500">Punto Unificado</th>
                                    <th class="px-4 py-3 text-right text-xs font-bold uppercase text-gray-500">Cantidad</th>
                                    <th class="px-4 py-3 text-right text-xs font-bold uppercase text-gray-500">%</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach($totalsByGroup as $item)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30 transition-all">
                                        <td class="px-4 py-3 text-sm font-medium text-gray-700 dark:text-gray-300">{{ $item->unified_group }}</td>
                                        <td class="px-4 py-3 text-right text-sm font-bold text-gray-900 dark:text-white">{{ $item->total }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <span class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                                                {{ $grandTotal > 0 ? number_format(($item->total / $grandTotal) * 100, 1) : 0 }}%
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-4">
                    <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-4">Métricas del Periodo</h4>
                    <div class="space-y-3">
                        <div class="p-4 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-transparent hover:border-indigo-200 dark:hover:border-indigo-900 transition-all">
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-500 dark:text-gray-400">Instalaciones promedio p/día</span>
                                <span class="text-xl font-bold text-indigo-600 dark:text-indigo-400">{{ number_format($dailyAverage, 2) }}</span>
                            </div>
                            <div class="mt-2 h-2 w-full bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                                <div class="h-full bg-indigo-500" style="width: {{ min(100, $dailyAverage * 10) }}%"></div>
                            </div>
                        </div>
                        
                        <div class="p-4 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-transparent hover:border-emerald-200 dark:hover:border-emerald-900 transition-all">
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-500 dark:text-gray-400">Proyección Mensual</span>
                                <span class="text-xl font-bold text-emerald-600 dark:text-emerald-400">{{ number_format($dailyAverage * $daysInMonth) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    /* Fixed Column Styling */
    .sticky {
        position: sticky !important;
        left: 0;
        box-shadow: 4px 0 6px -4px rgba(0,0,0,0.1);
    }
    .dark .sticky {
        box-shadow: 4px 0 6px -4px rgba(0,0,0,0.5);
    }
</style>
@endpush
@endsection
