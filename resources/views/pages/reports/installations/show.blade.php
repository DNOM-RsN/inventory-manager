@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between px-2">
        <div class="flex items-center gap-4">
            <a href="{{ route('reports.installations.index') }}" class="flex h-10 w-10 items-center justify-center rounded-xl bg-white shadow-sm border border-gray-100 text-gray-500 hover:text-indigo-600 hover:border-indigo-200 transition-all dark:bg-gray-800 dark:border-gray-700 dark:hover:border-indigo-500 dark:hover:text-indigo-400">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Detalles del Historial</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">Desglose de la importación masiva de Pulse</p>
            </div>
        </div>
    </div>

    <!-- Progress Bar for Background Jobs -->
    @if(($massLog->summary['status'] ?? '') === 'processing')
        <div class="rounded-2xl border border-blue-100 bg-blue-50/50 p-4 dark:border-blue-900/30 dark:bg-blue-900/10">
            <div class="flex items-center gap-4">
                <div class="flex-1">
                    <div class="flex items-center justify-between mb-1">
                        <div class="flex items-center gap-2">
                            <span class="relative flex h-3 w-3">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-3 w-3 bg-blue-500"></span>
                            </span>
                            <span class="text-sm font-bold text-blue-900 dark:text-blue-200">Sincronizando registros con la vista diaria (Segundo Plano)...</span>
                        </div>
                        <span class="text-sm font-black text-blue-900 dark:text-blue-200">{{ $massLog->summary['progress'] ?? 0 }}%</span>
                    </div>
                    <div class="h-2 w-full rounded-full bg-blue-200 dark:bg-blue-800 overflow-hidden">
                        <div class="h-full rounded-full bg-blue-600 transition-all duration-500" style="width: {{ $massLog->summary['progress'] ?? 0 }}%"></div>
                    </div>
                </div>
                <button onclick="window.location.reload()" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-100 text-blue-600 hover:bg-blue-200 dark:bg-blue-900/40 dark:text-blue-300" title="Actualizar">
                    <span class="material-symbols-outlined !text-xl">refresh</span>
                </button>
            </div>
        </div>
    @endif

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900/50">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-900/20 dark:text-indigo-400">
                    <span class="material-symbols-outlined">description</span>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Archivo Procesado</p>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white truncate" title="{{ $massLog->filename }}">{{ $massLog->filename }}</h3>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900/50">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400">
                    <span class="material-symbols-outlined">analytics</span>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Filas</p>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($massLog->row_count) }}</h3>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900/50">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400">
                    <span class="material-symbols-outlined">check_circle</span>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Nuevos a Vista Diaria</p>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($massLog->summary['new_logs_count'] ?? 0) }}</h3>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900/50">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-900/20 dark:text-amber-400">
                    <span class="material-symbols-outlined">schedule</span>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Fecha de Subida</p>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">{{ $massLog->created_at->format('d/m/Y H:i') }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900/50 overflow-hidden">
        <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Transacciones Guardadas en el Reporte</h2>
        </div>
        
        <div class="overflow-x-auto">
            <table id="historyTable" class="w-full text-left text-sm">
                <thead class="bg-gray-50/50 dark:bg-gray-800/20">
                    <tr>
                        <th class="px-6 py-4 font-bold text-gray-900 dark:text-white">Localizador</th>
                        <th class="px-6 py-4 font-bold text-gray-900 dark:text-white">IMEI</th>
                        <th class="px-6 py-4 font-bold text-gray-900 dark:text-white">Grupo</th>
                        <th class="px-6 py-4 font-bold text-gray-900 dark:text-white">Modelo</th>
                        <th class="px-6 py-4 font-bold text-gray-900 dark:text-white">Fecha Creado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <!-- Data is loaded via Server-Side Ajax DataTables -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<x-datatable 
    id="historyTable" 
    ajaxUrl="{{ route('reports.installations.mass_logs.data', $massLog->id) }}"
    columns="
        { data: 'localizador', orderable: false, className: 'px-6 py-4 text-gray-900 dark:text-white font-medium' },
        { data: 'imei', orderable: false, className: 'px-6 py-4 text-gray-500 dark:text-gray-400 font-mono' },
        { data: 'grupo', orderable: false, className: 'px-6 py-4 text-gray-500 dark:text-gray-400' },
        { data: 'modelo', orderable: false, className: 'px-6 py-4 text-gray-500 dark:text-gray-400' },
        { data: 'fecha', orderable: false, className: 'px-6 py-4 text-gray-500 dark:text-gray-400' }
    "
    pageLength="50"
/>

@endsection
