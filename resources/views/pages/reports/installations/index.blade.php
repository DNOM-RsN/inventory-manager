@extends('layouts.app')

@php
    use Carbon\Carbon;
    $daysInMonth = $startDate->daysInMonth;
@endphp

@section('content')
<div class="space-y-6" 
    x-data="{ 
        activeTab: '{{ session('mass_load') || session('success') || session('error') ? (session('success') && str_contains(session('success'), 'diaria') ? 'mass_logs' : (session('success') ? 'mass_logs' : 'daily')) : 'daily' }}', 
        showModal: false, 
        selectedLog: null 
    }"
    x-init="$watch('activeTab', value => {
        if (value === 'mass_logs') {
            setTimeout(() => { if(window.recalculateMassLogsTable) window.recalculateMassLogsTable() }, 100);
        }
    })"
>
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
            @can('reports.export')
            <div class="flex items-center gap-2">
                <a href="{{ route('reports.installations.export', request()->query()) }}" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500 transition-all" title="Descargar reporte mensual de facturación">
                    <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                    Facturación
                </a>
                <a href="{{ route('reports.installations.export_daily', request()->query()) }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 transition-all" title="Descargar matriz de instalaciones diarias">
                    <span class="material-symbols-outlined text-[20px]">calendar_view_month</span>
                    Descargar Diarias
                </a>
            </div>
            @endcan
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
                    @can('reports.installations')
                    <button 
                        @click="activeTab = 'mass_logs'"
                        :class="activeTab === 'mass_logs' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                        class="rounded-lg px-4 py-2 text-sm font-semibold transition-colors">
                        Cargas Masivas
                    </button>
                    @endcan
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
                        <th class="px-6 py-4 text-right text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 border-l border-gray-100 dark:border-gray-800">TOTAL</th>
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
                            <td class="px-6 py-4 text-right text-sm font-black text-gray-900 bg-gray-50 dark:bg-gray-800 dark:text-white border-l border-gray-100 dark:border-gray-800">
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
                    <tr class="bg-gray-50 dark:bg-gray-800">
                        <td class="sticky left-0 bg-gray-50 dark:bg-gray-800 z-10 px-6 py-4 text-sm font-black text-gray-900 dark:text-white border-r border-gray-100 dark:border-gray-800">TOTAL DIARIO</td>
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
                            <td class="px-3 py-4 text-center text-sm font-black text-gray-900 dark:text-white border-r border-gray-100 dark:border-gray-800 last:border-r-0">
                                {{ $totalDay ?: '-' }}
                            </td>
                        @endfor
                        <td class="px-6 py-4 text-right text-sm font-black text-white bg-gray-900 dark:bg-gray-700">{{ $monthGrandTotal }}</td>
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
                        <th class="px-6 py-4 text-right text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 border-l border-gray-100 dark:border-gray-800">TOTAL MES</th>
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
                            <td class="px-6 py-4 text-right text-sm font-black text-gray-900 bg-gray-50 dark:bg-gray-800 dark:text-white border-l border-gray-100 dark:border-gray-800">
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
                    <tr class="bg-gray-50 dark:bg-gray-800">
                        <td class="sticky left-0 bg-gray-50 dark:bg-gray-800 z-10 px-6 py-4 text-sm font-black text-gray-900 dark:text-white border-r border-gray-100 dark:border-gray-800">TOTALES POR SEMANA</td>
                        @php $superTotal = 0; @endphp
                        @foreach($weeksOptions as $wKey => $wInfo)
                            @php
                                $weekTotal = 0;
                                foreach($weeklyData as $g => $wVals) {
                                    $weekTotal += $wVals[$wKey] ?? 0;
                                }
                                $superTotal += $weekTotal;
                            @endphp
                            <td class="px-6 py-4 text-center text-sm font-black text-gray-900 dark:text-white border-r border-gray-100 dark:border-gray-800">
                                {{ $weekTotal ?: '-' }}
                            </td>
                        @endforeach
                        <td class="px-6 py-4 text-right text-sm font-black text-white bg-gray-900 dark:bg-gray-700">{{ $superTotal }}</td>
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
                        <th class="px-6 py-4 text-right text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 border-l border-gray-100 dark:border-gray-800">TOTAL AÑO</th>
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
                            <td class="px-6 py-4 text-right text-sm font-black text-gray-900 bg-gray-50 dark:bg-gray-800 dark:text-white border-l border-gray-100 dark:border-gray-800">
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
                    <tr class="bg-gray-50 dark:bg-gray-800">
                        <td class="sticky left-0 bg-gray-50 dark:bg-gray-800 z-10 px-6 py-4 text-sm font-black text-gray-900 dark:text-white border-r border-gray-100 dark:border-gray-800">TOTALES POR MES</td>
                        @php $superTotal = 0; @endphp
                        @foreach(range(1, 12) as $m)
                            @php
                                $monthTotal = 0;
                                foreach($monthlyData as $g => $mVals) {
                                    $monthTotal += $mVals[$m] ?? 0;
                                }
                                $superTotal += $monthTotal;
                            @endphp
                            <td class="px-6 py-4 text-center text-sm font-black text-gray-900 dark:text-white border-r border-gray-100 dark:border-gray-800">
                                {{ $monthTotal ?: '-' }}
                            </td>
                        @endforeach
                        <td class="px-6 py-4 text-right text-sm font-black text-white bg-gray-900 dark:bg-gray-700">{{ $superTotal }}</td>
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
        @can('reports.installations')
        <div x-show="activeTab === 'mass_logs'" class="p-6">
            <div class="flex flex-col lg:flex-row gap-6">
                <!-- Upload Form -->
                <div class="w-full lg:w-1/3">
                    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div class="mb-4 flex items-center gap-3">
                            <div class="rounded-full bg-indigo-100 p-2 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-400">
                                <span class="material-symbols-outlined">upload_file</span>
                            </div>
                            <h3 class="font-black text-gray-900 dark:text-white uppercase tracking-tight text-sm">Importar Historial (20k+)</h3>
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-300 mb-6">
                            Sube el reporte completo de Pulse para guardarlo como respaldo histórico en texto.
                        </p>
                        
                        <form action="{{ route('reports.installations.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4"
                              @submit="Swal.fire({
                                  title: 'Procesando Historial',
                                  text: 'Estamos analizando y guardando más de 20,000 registros. Por favor, no cierres esta ventana.',
                                  icon: 'info',
                                  allowOutsideClick: false,
                                  allowEscapeKey: false,
                                  showConfirmButton: false,
                                  didOpen: () => {
                                      Swal.showLoading();
                                  }
                              })">
                            @csrf
                            <div class="relative group" x-data="{ fileName: null }">
                                <input type="file" name="report_file" required
                                       class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                       @change="fileName = $event.target.files[0] ? $event.target.files[0].name : null"
                                >
                                <div :class="fileName ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-500/5' : 'border-gray-200 dark:border-gray-700 group-hover:border-gray-300 dark:group-hover:border-gray-600'" 
                                     class="border-2 border-dashed rounded-2xl p-8 flex flex-col items-center justify-center gap-4 transition-all">
                                    <div :class="fileName ? 'bg-emerald-500 text-white' : 'bg-gray-50 text-gray-400 dark:bg-gray-800'"
                                         class="flex h-14 w-14 items-center justify-center rounded-2xl transition-colors">
                                        <template x-if="!fileName">
                                            <span class="material-symbols-outlined text-3xl">cloud_upload</span>
                                        </template>
                                        <template x-if="fileName">
                                            <span class="material-symbols-outlined text-3xl">table_view</span>
                                        </template>
                                    </div>
                                    <div class="text-center">
                                        <p class="text-sm font-black uppercase tracking-tight" 
                                           :class="fileName ? 'text-emerald-700 dark:text-emerald-400' : 'text-gray-700 dark:text-gray-300'"
                                           x-text="fileName ? fileName : 'Haz clic o arrastra tu reporte'"></p>
                                        <p class="text-xs font-medium text-gray-400 mt-1" x-show="!fileName">Formatos: .xlsx, .xls o .csv</p>
                                        <p class="text-xs font-black text-emerald-600 dark:text-emerald-500 mt-1 uppercase tracking-widest" x-show="fileName">¡Archivo listo!</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Toggle / Checkbox for replacing last month's data -->
                            <div class="rounded-3xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800" x-data="{ updateLastMonth: false }">
                                <div class="mb-4 flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="rounded-full bg-yellow-100 p-2 text-yellow-600 dark:bg-yellow-500/20 dark:text-yellow-400">
                                            <span class="material-symbols-outlined text-lg">lightbulb</span>
                                        </div>
                                        <h3 class="font-black text-gray-900 dark:text-white uppercase tracking-tight text-sm">Actualizar Mes Pasado</h3>
                                    </div>
                                </div>
                                <p class="mb-4 text-xs leading-relaxed text-gray-600 dark:text-gray-300">
                                    Reemplazo total (Purga y Recarga) de todos los datos del mes anterior.
                                </p>
                                <label class="flex cursor-pointer select-none items-center justify-center gap-4 p-3 border border-gray-200 rounded-2xl dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <span class="text-sm font-bold uppercase transition-colors" :class="!updateLastMonth ? 'text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-600'">No</span>
                                    <div class="relative">
                                        <input type="checkbox" name="update_last_month" value="1" class="sr-only" x-model="updateLastMonth" />
                                        <div class="block h-6 w-11 rounded-full"
                                            :class="updateLastMonth ? 'bg-yellow-500' : 'bg-gray-200 dark:bg-white/10'">
                                        </div>
                                        <div :class="updateLastMonth ? 'translate-x-full' : 'translate-x-0'"
                                            class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-100 ease-in-out">
                                        </div>
                                    </div>
                                    <span class="text-sm font-bold uppercase transition-colors" :class="updateLastMonth ? 'text-yellow-600 dark:text-yellow-400' : 'text-gray-400 dark:text-gray-600'">Sí</span>
                                </label>
                            </div>

                            
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-indigo-500 transition-all">
                                <span class="material-symbols-outlined">sync_alt</span>
                                Procesar e Importar
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Logs Table -->
                <div class="w-full lg:w-2/3 space-y-4" x-data="{ logSearch: '' }">
                    <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <span class="material-symbols-outlined text-indigo-500">history</span>
                                <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Historial de Importaciones</h3>
                            </div>

                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">search</span>
                                <input type="text" x-model="logSearch" 
                                    @input="$('#mass-logs-table').DataTable().search(logSearch).draw()"
                                    placeholder="Buscar por archivo o usuario..."
                                    class="h-9 w-full sm:w-64 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-indigo-300 focus:ring-4 focus:ring-indigo-500/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 outline-none transition-all">
                            </div>
                        </div>

                        <div class="header-separator"></div>

                        <div class="overflow-x-auto custom-scrollbar">
                            <table id="mass-logs-table" class="w-full text-left display" style="width: 100%">
                                <thead class="bg-gray-50 dark:bg-gray-800/50">
                                    <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400 whitespace-nowrap">
                                        <th class="px-4 py-3">Fecha Carga</th>
                                        <th class="px-4 py-3">Archivo / Usuario</th>
                                        <th class="px-4 py-3 text-right">Registros</th>
                                        <th class="px-4 py-3 text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    {{-- Loaded via AJAX --}}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endcan

        @push('scripts')
        <script>
            $(document).ready(function() {
                const table = initTailwindDataTable('#mass-logs-table', {
                    processing: true,
                    serverSide: true,
                    autoWidth: false,
                    ajax: {
                        url: "{{ route('reports.installations.mass_logs.data_index') }}",
                        type: "GET"
                    },
                    columns: [
                        { 
                            data: 'created_at',
                            width: '150px',
                            render: data => `<span class="text-xs font-bold text-gray-600 dark:text-gray-400">${data}</span>`
                        },
                        { 
                            data: 'filename',
                            render: (data, type, row) => `
                                <div class="flex flex-col">
                                    <span class="text-sm font-bold text-gray-900 dark:text-white">${data}</span>
                                    <span class="text-[10px] uppercase font-black text-gray-400 tracking-tight">${row.user_name}</span>
                                </div>`
                        },
                        { 
                            data: 'row_count',
                            width: '100px',
                            className: 'text-right',
                            render: data => `<span class="text-sm font-black text-indigo-600 dark:text-indigo-400">${data}</span>`
                        },
                        {
                            data: null,
                            width: '100px',
                            orderable: false,
                            className: 'text-center',
                            render: function(data) {
                                const isReprocessed = data.summary && (data.summary.reprocessed_at || data.summary.new_logs_count !== undefined);
                                
                                let reprocessBtn = '';
                                if (!isReprocessed) {
                                    reprocessBtn = `
                                        <form action="${data.reprocess_url}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="text-emerald-500 hover:text-emerald-400 transition-all hover:scale-110" title="Reflejar en Vista Diaria">
                                                <span class="material-symbols-outlined">sync</span>
                                            </button>
                                        </form>`;
                                } else {
                                    reprocessBtn = `
                                        <span class="text-emerald-500" title="Datos ya reflejados en vista diaria">
                                            <span class="material-symbols-outlined">check_circle</span>
                                        </span>`;
                                }

                                return `
                                    <div class="flex items-center justify-center gap-4">
                                        <a href="${data.view_url}" class="text-gray-400 hover:text-indigo-600 transition-all hover:scale-110" title="Abrir Módulo de Detalles">
                                            <span class="material-symbols-outlined">visibility</span>
                                        </a>
                                        ${reprocessBtn}
                                    </div>`;
                            }
                        }
                    ],
                    order: [[0, 'desc']],
                    pageLength: 10
                });

                // Función global para que Alpine pueda llamarla
                window.recalculateMassLogsTable = function() {
                    table.columns.adjust().draw();
                };
            });
        </script>
        @endpush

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
