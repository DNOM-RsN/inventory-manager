@extends('layouts.app')

@php
    use Carbon\Carbon;
    $daysInMonth = $startDate->daysInMonth;
@endphp

@section('content')
<div class="space-y-6" x-data="{ 
    activeTab: '{{ session('mass_load') || session('success') || session('error') ? (session('success') && str_contains(session('success'), 'diaria') ? 'mass_logs' : (session('success') ? 'mass_logs' : 'daily')) : 'daily' }}', 
    showModal: false, 
    selectedLog: null 
}">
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
            
            <select name="week" class="rounded-xl border-gray-200 bg-white px-4 py-2 text-sm font-medium shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                <option value="all" {{ $week === 'all' ? 'selected' : '' }}>Mes Completo</option>
                @foreach($weeksOptions as $key => $option)
                    <option value="{{ $key }}" {{ $week === strval($key) ? 'selected' : '' }}>{{ $option['label'] }}</option>
                @endforeach
            </select>
            
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition-all">
                <span class="material-symbols-outlined text-[20px]">filter_list</span>
                Filtrar
            </button>
            <a href="{{ route('reports.installations.export', request()->query()) }}" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500 transition-all" title="Descargar reporte mensual de facturación">
                <span class="material-symbols-outlined text-[20px]">file_download</span>
                Facturación
            </a>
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
                        @click="activeTab = 'weekly'"
                        :class="activeTab === 'weekly' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                        class="rounded-lg px-4 py-2 text-sm font-semibold transition-colors">
                        Resumen Semanal
                    </button>
                    <button 
                        @click="activeTab = 'monthly'"
                        :class="activeTab === 'monthly' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                        class="rounded-lg px-4 py-2 text-sm font-semibold transition-colors">
                        Resumen Anual (Por Meses)
                    </button>
                    <button 
                        @click="activeTab = 'summary'"
                        :class="activeTab === 'summary' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                        class="rounded-lg px-4 py-2 text-sm font-semibold transition-colors">
                        Rankings Generales
                    </button>
                    <button 
                        @click="activeTab = 'mass_logs'"
                        :class="activeTab === 'mass_logs' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                        class="rounded-lg px-4 py-2 text-sm font-semibold transition-colors">
                        Cargas Masivas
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
                        @for($d = $startDay; $d <= $endDay; $d++)
                            <th class="px-3 py-4 text-center border-r border-gray-100 dark:border-gray-800 last:border-r-0">
                                <div class="flex flex-col items-center gap-1 text-gray-500 dark:text-gray-400">
                                    <span class="text-[10px] font-bold uppercase tracking-wider">{{ Carbon::create($year, $month, $d)->locale('es')->minDayName }}</span>
                                    <span class="text-sm font-black text-gray-900 dark:text-white">{{ $d }}</span>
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
                            @for($d = $startDay; $d <= $endDay; $d++)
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
                        @for($d = $startDay; $d <= $endDay; $d++)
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

        </div>

        <!-- Weekly Summary View -->
        <div x-show="activeTab === 'weekly'" class="p-0 overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-gray-50/50 dark:bg-gray-800/30">
                        <th class="sticky left-0 bg-white dark:bg-gray-900 z-10 px-6 py-4 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-r border-gray-100 dark:border-gray-800">Punto de Distribución</th>
                        @foreach($weeksOptions as $wKey => $wInfo)
                            <th class="px-6 py-4 text-center text-xs font-bold uppercase border-r border-gray-100 dark:border-gray-800 text-gray-500 dark:text-gray-400">
                                {{ $wInfo['label'] }}
                            </th>
                        @endforeach
                        <th class="px-6 py-4 text-right text-xs font-bold uppercase tracking-wider text-indigo-600 bg-indigo-50/30 dark:bg-indigo-900/10">TOTAL MES</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($weeklyData as $group => $weeks)
                        @php $gTotal = 0; @endphp
                        <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-800/40 transition-colors">
                            <td class="sticky left-0 bg-white dark:bg-gray-900 z-10 px-6 py-4 text-sm font-bold text-gray-900 dark:text-white border-r border-gray-100 dark:border-gray-800">
                                {{ $group }}
                            </td>
                            @foreach($weeksOptions as $wKey => $wInfo)
                                @php
                                    $count = $weeks[$wKey] ?? 0;
                                    $gTotal += $count;
                                @endphp
                                <td class="px-6 py-4 text-center border-r border-gray-100 dark:border-gray-800">
                                    @if($count > 0)
                                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-indigo-100 text-sm font-black text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300">
                                            {{ $count }}
                                        </span>
                                    @else
                                        <span class="text-gray-300 dark:text-gray-700 text-xs">-</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-6 py-4 text-right text-sm font-black text-indigo-600 bg-indigo-50/10 dark:text-indigo-400">
                                {{ $gTotal }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($weeksOptions) + 2 }}" class="px-6 py-12 text-center text-gray-500">
                                <p>No se encontraron instalaciones</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($weeklyData) > 0)
                <tfoot class="border-t-2 border-gray-200 dark:border-gray-700">
                    <tr class="bg-indigo-50/50 dark:bg-indigo-900/20">
                        <td class="sticky left-0 bg-transparent z-10 px-6 py-4 text-sm font-black text-indigo-700 dark:text-indigo-400 border-r border-gray-100 dark:border-gray-800">TOTALES POR SEMANA</td>
                        @php $superTotal = 0; @endphp
                        @foreach($weeksOptions as $wKey => $wInfo)
                            @php
                                $weekTotal = 0;
                                foreach($weeklyData as $g => $wVals) {
                                    $weekTotal += $wVals[$wKey] ?? 0;
                                }
                                $superTotal += $weekTotal;
                            @endphp
                            <td class="px-6 py-4 text-center text-base font-black text-indigo-700 dark:text-indigo-400 border-r border-gray-100 dark:border-gray-800">
                                {{ $weekTotal ?: '-' }}
                            </td>
                        @endforeach
                        <td class="px-6 py-4 text-right text-base font-black text-white bg-indigo-600">{{ $superTotal }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        <!-- Monthly (Annual) Summary View -->
        <div x-show="activeTab === 'monthly'" class="p-0 overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-gray-50/50 dark:bg-gray-800/30">
                        <th class="sticky left-0 bg-white dark:bg-gray-900 z-10 px-6 py-4 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-r border-gray-100 dark:border-gray-800">Punto de Distribución</th>
                        @foreach(range(1, 12) as $m)
                            <th class="px-6 py-4 text-center text-xs font-bold uppercase border-r border-gray-100 dark:border-gray-800 text-gray-500 dark:text-gray-400">
                                {{ Carbon::create(null, $m)->locale('es')->shortMonthName }}
                            </th>
                        @endforeach
                        <th class="px-6 py-4 text-right text-xs font-bold uppercase tracking-wider text-indigo-600 bg-indigo-50/30 dark:bg-indigo-900/10">TOTAL AÑO</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($monthlyData as $group => $months)
                        <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-800/40 transition-colors">
                            <td class="sticky left-0 bg-white dark:bg-gray-900 z-10 px-6 py-4 text-sm font-bold text-gray-900 dark:text-white border-r border-gray-100 dark:border-gray-800">
                                {{ $group }}
                            </td>
                            @foreach(range(1, 12) as $m)
                                @php
                                    $count = $months[$m] ?? 0;
                                @endphp
                                <td class="px-6 py-4 text-center border-r border-gray-100 dark:border-gray-800">
                                    @if($count > 0)
                                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-indigo-100 text-sm font-black text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300">
                                            {{ $count }}
                                        </span>
                                    @else
                                        <span class="text-gray-300 dark:text-gray-700 text-xs">-</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-6 py-4 text-right text-sm font-black text-indigo-600 bg-indigo-50/10 dark:text-indigo-400">
                                {{ $months['total'] }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="14" class="px-6 py-12 text-center text-gray-500">
                                <p>No se encontraron instalaciones en este año</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($monthlyData) > 0)
                <tfoot class="border-t-2 border-gray-200 dark:border-gray-700">
                    <tr class="bg-indigo-50/50 dark:bg-indigo-900/20">
                        <td class="sticky left-0 bg-transparent z-10 px-6 py-4 text-sm font-black text-indigo-700 dark:text-indigo-400 border-r border-gray-100 dark:border-gray-800">TOTALES POR MES</td>
                        @php $superTotal = 0; @endphp
                        @foreach(range(1, 12) as $m)
                            @php
                                $monthTotal = 0;
                                foreach($monthlyData as $g => $mVals) {
                                    $monthTotal += $mVals[$m] ?? 0;
                                }
                                $superTotal += $monthTotal;
                            @endphp
                            <td class="px-6 py-4 text-center text-base font-black text-indigo-700 dark:text-indigo-400 border-r border-gray-100 dark:border-gray-800">
                                {{ $monthTotal ?: '-' }}
                            </td>
                        @endforeach
                        <td class="px-6 py-4 text-right text-base font-black text-white bg-indigo-600">{{ $superTotal }}</td>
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
                                    <th class="px-4 py-3 text-right text-xs font-bold uppercase text-gray-500">Promedio Diario</th>
                                    <th class="px-4 py-3 text-right text-xs font-bold uppercase text-gray-500">%</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach($totalsByGroup as $item)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30 transition-all">
                                        <td class="px-4 py-3 text-sm font-medium text-gray-700 dark:text-gray-300">{{ $item->unified_group }}</td>
                                        <td class="px-4 py-3 text-right text-sm font-bold text-gray-900 dark:text-white">{{ $item->total }}</td>
                                        <td class="px-4 py-3 text-right text-sm font-bold text-indigo-600 dark:text-indigo-400">
                                            {{ $daysInReport > 0 ? number_format($item->total / $daysInReport, 1) : 0 }} / día
                                        </td>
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
                                <span class="text-xl font-bold text-indigo-600 dark:text-indigo-400">{{ $dailyAverage ? number_format($dailyAverage, 2) : 0 }}</span>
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

        <!-- Mass Logs View -->
        <div x-show="activeTab === 'mass_logs'" class="p-6">
            <div class="flex flex-col lg:flex-row gap-6">
                <!-- Upload Form -->
                <div class="w-full lg:w-1/3">
                    <div class="rounded-2xl border border-dashed border-gray-300 dark:border-gray-700 p-6 bg-gray-50/50 dark:bg-gray-800/20">
                        <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                            <span class="material-symbols-outlined text-indigo-600">upload_file</span>
                            Importar Historial (20k+ filas)
                        </h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">
                            Sube el reporte completo de Pulse para guardarlo como respaldo histórico en texto.
                        </p>
                        
                        <form action="{{ route('reports.installations.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div class="space-y-2">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Archivo de Reporte (.xlsx, .csv)</label>
                                <input type="file" name="report_file" required
                                    class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 dark:file:bg-indigo-900/30 dark:file:text-indigo-400">
                            </div>
                            
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-indigo-500 transition-all">
                                <span class="material-symbols-outlined">sync_alt</span>
                                Procesar e Importar
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Logs Table -->
                <div class="w-full lg:w-2/3">
                    <div class="overflow-hidden rounded-xl border border-gray-100 dark:border-gray-800">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50 dark:bg-gray-800/50">
                                <tr>
                                    <th class="px-4 py-3 text-xs font-bold uppercase text-gray-500">Fecha Carga</th>
                                    <th class="px-4 py-3 text-xs font-bold uppercase text-gray-500">Archivo / Usuario</th>
                                    <th class="px-4 py-3 text-right text-xs font-bold uppercase text-gray-500">Registros</th>
                                    <th class="px-4 py-3 text-center text-xs font-bold uppercase text-gray-500">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse($massLogs as $log)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30 transition-all">
                                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                            {{ $log->created_at->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-col">
                                                <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $log->filename }}</span>
                                                <span class="text-xs text-gray-500">{{ $log->user->name }}</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-right text-sm font-black text-indigo-600 dark:text-indigo-400">
                                            {{ number_format($log->row_count) }}
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <div class="flex items-center justify-center gap-3">
                                                <a href="{{ route('reports.installations.mass_logs.show', $log) }}" class="text-gray-400 hover:text-indigo-600 transition-colors" title="Abrir Módulo de Detalles">
                                                    <span class="material-symbols-outlined">visibility</span>
                                                </a>
                                                
                                                @if(!isset($log->summary['reprocessed_at']) && !isset($log->summary['new_logs_count']))
                                                    <form action="{{ route('reports.installations.reprocess', $log) }}" method="POST" class="inline">
                                                        @csrf
                                                        <button type="submit" class="text-emerald-500 hover:text-emerald-400 transition-colors" title="Reflejar en Vista Diaria">
                                                            <span class="material-symbols-outlined">sync</span>
                                                        </button>
                                                    </form>
                                                @elseif(isset($log->summary['reprocessed_at']) || isset($log->summary['new_logs_count']))
                                                    <span class="text-emerald-500" title="Datos ya reflejados en vista diaria">
                                                        <span class="material-symbols-outlined">check_circle</span>
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-gray-500 italic">No hay cargas registradas</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">
                        {{ $massLogs->links() }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Detalles -->
        <div x-show="showModal" class="relative z-50" aria-labelledby="modal-title" role="dialog" aria-modal="true" style="display: none;">
            <div x-show="showModal" x-transition.opacity class="fixed inset-0 bg-gray-500/75 dark:bg-gray-900/80 transition-opacity"></div>

            <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
                <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                    <div x-show="showModal" 
                         x-transition:enter="ease-out duration-300" 
                         x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                         x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                         x-transition:leave="ease-in duration-200" 
                         x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
                         x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                         @click.away="showModal = false"
                         class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-gray-900 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-gray-100 dark:border-gray-800">
                        
                        <div class="bg-white dark:bg-gray-900 px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                            <div class="sm:flex sm:items-start">
                                <div class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-indigo-100 dark:bg-indigo-900/50 sm:mx-0 sm:h-10 sm:w-10">
                                    <span class="material-symbols-outlined text-indigo-600 dark:text-indigo-400">info</span>
                                </div>
                                <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left w-full">
                                    <h3 class="text-lg font-bold leading-6 text-gray-900 dark:text-white" id="modal-title">Detalles de Importación</h3>
                                    <div class="mt-4 space-y-3">
                                        <div class="rounded-xl border border-gray-100 dark:border-gray-800 p-4 bg-gray-50 dark:bg-gray-800/40">
                                            <template x-if="selectedLog">
                                                <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-300">
                                                    <li class="flex justify-between border-b border-gray-200 dark:border-gray-700 pb-1">
                                                        <span class="font-bold">Estado:</span>
                                                        <span x-text="selectedLog.status === 'completed' ? 'Completado' : selectedLog.status" class="uppercase text-indigo-600 dark:text-indigo-400"></span>
                                                    </li>
                                                    <li class="flex justify-between border-b border-gray-200 dark:border-gray-700 pb-1">
                                                        <span class="font-bold">Nuevos Ingresados (Vista Diaria):</span>
                                                        <span x-text="selectedLog.new_logs_count !== undefined ? selectedLog.new_logs_count : '0'" class="font-bold text-gray-900 dark:text-white"></span>
                                                    </li>
                                                    <li class="flex justify-between pb-1">
                                                        <span class="font-bold">Fecha de Procesamiento:</span>
                                                        <span x-text="selectedLog.processed_at || selectedLog.reprocessed_at || 'Pendiente'"></span>
                                                    </li>
                                                </ul>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                            <button @click="showModal = false" type="button" class="mt-3 inline-flex w-full justify-center rounded-xl bg-white dark:bg-gray-800 px-3 py-2 text-sm font-bold text-gray-900 dark:text-gray-300 shadow-sm ring-1 ring-inset ring-gray-300 dark:ring-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 sm:mt-0 sm:w-auto transition-colors">
                                Cerrar
                            </button>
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
