@extends('layouts.app')

@php
    use Carbon\Carbon;
@endphp

@section('content')
<div class="space-y-6">
    <!-- Header & Info -->
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between px-2">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Instalaciones por Cliente</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Total de actas de instalación completadas por cada cliente</p>
        </div>
        
        <!-- Filters -->
        <form action="{{ route('reports.client-installations.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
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
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900/50">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-900/20 dark:text-blue-400">
                    <span class="material-symbols-outlined">groups</span>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Clientes con Instalaciones</p>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $clients->count() }}</h3>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900/50">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400">
                    <span class="material-symbols-outlined">car_repair</span>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Instalaciones Completadas</p>
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($totalInstallations) }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <!-- Data Table -->
    <div x-data="{ search: '' }" class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-brand-500">grid_view</span>
                <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Listado de Clientes</h3>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-3">
                <button type="button" @click="$dispatch('open-modal', 'exportModal')" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2 text-sm font-bold text-white shadow-lg shadow-brand-200 hover:bg-brand-700 hover:-translate-y-0.5 transition-all dark:shadow-none">
                    <span class="material-symbols-outlined text-sm">download</span>
                    Generar Reporte
                </button>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                    <input type="text" x-model="search"
                        @input="let dt = $('#clientInstallationsTable').DataTable(); if(dt) dt.search(search).draw();"
                        placeholder="Buscar clientes..."
                        class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                </div>
            </div>
        </div>

        <div class="border-t border-gray-100 dark:border-gray-700"></div>

        <div class="max-w-full overflow-x-auto rounded-b-2xl">
            <table class="w-full text-left display text-sm" id="clientInstallationsTable">
                <thead>
                    <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                        <th class="px-4 py-3 text-left">Cliente</th>
                        <th class="px-4 py-3 text-left">Contacto / Correo</th>
                        <th class="px-4 py-3 text-center">Cant. Instalaciones</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($clients as $client)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                            <td></td>
                            <td class="px-4 py-3 text-left">
                                <div class="font-medium text-gray-900 dark:text-white">{{ $client->name }}</div>
                                @if($client->tax_id)
                                    <div class="text-xs text-gray-500">ID: {{ $client->tax_id }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-left">
                                <div>{{ $client->phone ?: 'Sin teléfono' }}</div>
                                <div class="text-xs text-gray-500">{{ $client->email ?: 'Sin correo' }}</div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center justify-center rounded-full bg-emerald-100 px-3 py-1 text-emerald-700 font-bold dark:bg-emerald-900/30 dark:text-emerald-400">
                                    {{ $client->installation_documents_count }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('reports.client-installations.show', ['client' => $client->id, 'month' => $month, 'year' => $year]) }}" class="inline-flex items-center gap-1 text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 font-medium">
                                    <span class="material-symbols-outlined text-[18px]">visibility</span>
                                    Ver Detalle
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-gray-500">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600">inbox</span>
                                    <p>No se encontraron clientes con instalaciones completadas en el periodo seleccionado.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Modal de Reporte (Global Component) -->
        <x-ui.modal id="exportModal" size="lg">
            <div class="p-6 sm:p-10">
                <h3 class="mb-5 text-2xl font-bold text-gray-900 dark:text-white">Descargar Reporte Global</h3>
                
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-8">
                    Selecciona el formato en el que deseas descargar el reporte detallado. Este reporte incluirá todas las instalaciones y sensores del periodo seleccionado.
                </p>

                <div class="flex items-center justify-end gap-3">
                    <x-ui.button type="button" variant="success" faIcon="fa-file-excel" @click="$('#allInstallationsExportTable_wrapper .buttons-excel').click(); open = false;">
                        Excel
                    </x-ui.button>
                    <x-ui.button type="button" variant="primary" faIcon="fa-file-csv" @click="$('#allInstallationsExportTable_wrapper .buttons-csv').click(); open = false;">
                        CSV
                    </x-ui.button>
                    <x-ui.button type="button" variant="danger" faIcon="fa-file-pdf" @click="$('#allInstallationsExportTable_wrapper .buttons-pdf').click(); open = false;">
                        PDF
                    </x-ui.button>
                </div>
            </div>
        </x-ui.modal>

        <div style="display: none;">
            <table id="allInstallationsExportTable" class="w-full text-left display text-sm">
                <thead>
                    <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                        <th>Fecha de Instalación</th>
                        <th>Hora</th>
                        <th>Cliente</th>
                        <th>Unidad</th>
                        <th>IMEI</th>
                        <th>Técnico</th>
                        <th>Sensores Instalados</th>
                        <th>Observaciones</th>
                        <th>Marca</th>
                        <th>Modelo</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($allInstallations as $inst)
                        @php
                            $sensorsCount = $inst->sensors ? $inst->sensors->count() : 0;
                            $sensorNames = $sensorsCount > 0 ? $inst->sensors->map(fn($s) => $s->sensor_type . ($s->serial_number ? ' (' . $s->serial_number . ')' : ''))->implode(', ') : 'Ninguno';
                        @endphp
                        <tr>
                            <td></td> <!-- Para el # inyectado por el componente -->
                            <td>{{ $inst->created_at->format('d/m/Y') }}</td>
                            <td>{{ $inst->created_at->format('H:i') }}</td>
                            <td>{{ $inst->client->name ?? 'N/A' }}</td>
                            <td>{{ $inst->document_plate }} {{ $inst->document_name_alias_text }}</td>
                            <td>{{ $inst->document_imei_written }}</td>
                            <td>{{ $inst->technical->name ?? 'N/A' }}</td>
                            <td>{{ $sensorsCount }} sensores: {{ $sensorNames }}</td>
                            <td>{{ $inst->document_observation_general ?: 'N/A' }}</td>
                            <td>{{ $inst->document_device_type ?: 'N/A' }}</td>
                            <td>{{ $inst->document_device_model ?: 'N/A' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection



@push('scripts')
<x-datatable id="allInstallationsExportTable">
    <x-slot name="columns">
        { orderable: true },
        { orderable: true },
        { orderable: true },
        { orderable: true },
        { orderable: true },
        { orderable: true },
        { orderable: true },
        { orderable: true },
        { orderable: true },
        { orderable: true }
    </x-slot>
</x-datatable>

<x-datatable id="clientInstallationsTable">
    <x-slot name="columns">
        { orderable: true },
        { orderable: true },
        { orderable: true },
        { orderable: false, className: 'text-right no-export' }
    </x-slot>
</x-datatable>
@endpush
