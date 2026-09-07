@extends('layouts.app')

@php
    use Carbon\Carbon;
@endphp

@section('content')
<div class="space-y-6">
    <!-- Header & Info -->
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between px-2">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Detalle de Cliente: {{ $client->name }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Instalaciones registradas en el periodo {{ Carbon::create()->month((int)$month)->translatedFormat('F') }} {{ $year }}</p>
        </div>
        <div class="flex items-center gap-4">
            <a href="{{ route('reports.client-installations.index', ['month' => $month, 'year' => $year]) }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 transition-all hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700 dark:hover:bg-gray-700">
                <span class="material-symbols-outlined text-sm">arrow_back</span>
                Volver al Reporte
            </a>
        </div>
    </div>

    <!-- Data Table -->
    <!-- Data Table -->
    <div x-data="{ search: '' }" class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-brand-500">grid_view</span>
                <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Listado de Instalaciones Detalladas</h3>
            </div>

            <div class="flex items-center gap-3">
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                    <input type="text" x-model="search"
                        @input="$('#clientInstallationsTable').DataTable().search(search).draw()"
                        placeholder="Buscar instalaciones..."
                        class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                </div>
            </div>
        </div>

        <div class="border-t border-gray-100 dark:border-gray-700"></div>

        <div class="max-w-full overflow-x-auto rounded-b-2xl">
            <table id="clientInstallationsTable" class="w-full text-left display text-sm">
                <thead>
                    <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                        <th class="px-4 py-3 text-left">FECHA DE INSTALACION</th>
                        <th class="px-4 py-3 text-left">HORA</th>
                        <th class="px-4 py-3 text-left">CLIENTE</th>
                        <th class="px-4 py-3 text-left">UNIDAD</th>
                        <th class="px-4 py-3 text-left">IMEI</th>
                        <th class="px-4 py-3 text-left">TECNICO</th>
                        <th class="px-4 py-3 text-left">SENSORES INSTALADOS</th>
                        <th class="px-4 py-3 text-left">OPERADOR</th>
                        <th class="px-4 py-3 text-left">OBSERVACIONES</th>
                        <th class="px-4 py-3 text-left">IMEI ANTERIOR</th>
                        <th class="px-4 py-3 text-left">PROTOCOLO AN.</th>
                        <th class="px-4 py-3 text-left">MARCA</th>
                        <th class="px-4 py-3 text-left">MODELO</th>
                        <th class="px-4 py-3 text-left">DICTAMEN</th>
                        <th class="px-4 py-3 text-right">ACCIONES</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($installations as $installation)
                        @php
                            $sensorsCount = $installation->sensors ? $installation->sensors->count() : 0;
                            $sensorNames = $sensorsCount > 0 ? $installation->sensors->pluck('document_sensor_name')->implode(', ') : 'Ninguno';
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                            <td></td>
                            <td class="px-4 py-3 text-left whitespace-nowrap">{{ $installation->created_at->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-left whitespace-nowrap">{{ $installation->created_at->format('H:i') }}</td>
                            <td class="px-4 py-3 text-left whitespace-nowrap">{{ $client->name }}</td>
                            <td class="px-4 py-3 text-left whitespace-nowrap">{{ $installation->document_plate }} {{ $installation->document_name_alias_text }}</td>
                            <td class="px-4 py-3 text-left whitespace-nowrap font-mono">{{ $installation->document_imei_written }}</td>
                            <td class="px-4 py-3 text-left whitespace-nowrap">{{ $installation->technical->name ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-left whitespace-nowrap">
                                <div>{{ $sensorsCount }} sensores</div>
                                <div class="text-xs text-gray-500 truncate max-w-[200px]" title="{{ $sensorNames }}">{{ $sensorNames }}</div>
                            </td>
                            <td class="px-4 py-3 text-left whitespace-nowrap">N/A</td>
                            <td class="px-4 py-3 text-left">
                                <div class="text-xs truncate max-w-[200px]" title="{{ $installation->document_observation_general }}">{{ $installation->document_observation_general ?: 'N/A' }}</div>
                            </td>
                            <td class="px-4 py-3 text-left whitespace-nowrap">NA</td>
                            <td class="px-4 py-3 text-left whitespace-nowrap">NA</td>
                            <td class="px-4 py-3 text-left whitespace-nowrap">{{ $installation->document_device_type ?: 'N/A' }}</td>
                            <td class="px-4 py-3 text-left whitespace-nowrap">{{ $installation->document_device_model ?: 'N/A' }}</td>
                            <td class="px-4 py-3 text-left">
                                <div class="text-xs truncate max-w-[200px]" title="{{ $installation->document_observation_general }}">{{ $installation->document_observation_general ?: 'N/A' }}</div>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('installation-documents.show', $installation->id) }}" class="inline-flex items-center justify-center gap-1 text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 font-medium">
                                    <span class="material-symbols-outlined text-[18px]">description</span>
                                    Ver Acta
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="16" class="px-4 py-12 text-center text-gray-500">
                                <p>No hay instalaciones detalladas disponibles.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<x-datatable id="clientInstallationsTable">
    <x-slot name="columns">
        { orderable: true },
        { orderable: true },
        { orderable: true },
        { orderable: true },
        { orderable: true },
        { orderable: true },
        { orderable: false },
        { orderable: false },
        { orderable: false },
        { orderable: false },
        { orderable: false },
        { orderable: true },
        { orderable: true },
        { orderable: false },
        { orderable: false, className: 'text-right no-export' }
    </x-slot>
</x-datatable>
@endpush
