@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Análisis de Sincronización" />
            <div class="flex items-center gap-3">
                <form id="sync-confirm-form" action="{{ route('gps-devices.sync.process') }}" method="POST">
                    @csrf
                    <x-ui.button type="submit" variant="grad-primary" size="md">
                        <span class="material-symbols-outlined">verified</span>
                        Confirmar Sincronización
                    </x-ui.button>
                </form>
                <x-ui.button variant="outline" size="md" href="{{ route('gps-devices.sync.index') }}">
                    Cancelar
                </x-ui.button>
            </div>
        </div>

        <!-- Estadísticas Rápidas -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition-all hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-center gap-4">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                        <span class="material-symbols-outlined">database</span>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">Total Filas</p>
                        <h3 class="text-2xl font-black text-gray-900 dark:text-white">{{ $stats['total_rows'] }}</h3>
                    </div>
                </div>
            </div>
            <div class="group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition-all hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-center gap-4">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <span class="material-symbols-outlined">done_all</span>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-emerald-500/60">Equipos Registrados</p>
                        <h3 class="text-2xl font-black text-gray-900 dark:text-white">{{ $stats['found_devices'] }}</h3>
                    </div>
                </div>
            </div>
            <div class="group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition-all hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-center gap-4">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-purple-50 text-purple-600 dark:bg-purple-500/10 dark:text-purple-400">
                        <span class="material-symbols-outlined">warehouse</span>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">En Almacén</p>
                        <h3 class="text-2xl font-black text-gray-900 dark:text-white">{{ $stats['warehouse_devices'] }}</h3>
                    </div>
                </div>
            </div>
            <div class="group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition-all hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-center gap-4">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <span class="material-symbols-outlined">help</span>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-amber-500/60">No Registrados</p>
                        <h3 class="text-2xl font-black text-gray-900 dark:text-white">{{ $stats['missing_devices'] }}</h3>
                    </div>
                </div>
            </div>
        </div>

        @if(session('sync_warehouse'))
            <div class="rounded-2xl border border-purple-200 bg-purple-50 p-4 dark:border-purple-900/30 dark:bg-purple-900/10">
                <div class="flex items-center gap-3 text-purple-800 dark:text-purple-300">
                    <span class="material-symbols-outlined text-lg">info</span>
                    <p class="text-xs font-bold uppercase tracking-tight">Modo Regularización Activo: Los {{ $stats['warehouse_devices'] }} equipos en almacén pasarán a Punto de Distribución e Instalado.</p>
                </div>
            </div>
        @else
            @if($stats['warehouse_devices'] > 0)
                <div class="rounded-2xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/50">
                    <div class="flex items-center gap-3 text-gray-600 dark:text-gray-400">
                        <span class="material-symbols-outlined text-lg">block</span>
                        <p class="text-xs font-bold uppercase tracking-tight">Omitiendo {{ $stats['warehouse_devices'] }} equipos en almacén según configuración.</p>
                    </div>
                </div>
            @endif
        @endif

        @if(session('sync_skip_uninstall'))
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-900/30 dark:bg-rose-900/10">
                <div class="flex items-center gap-3 text-rose-800 dark:text-rose-300">
                    <span class="material-symbols-outlined text-lg">shield_lock</span>
                    <p class="text-xs font-bold uppercase tracking-tight">Modo Protección Activo: Los equipos instalados ausentes del reporte <strong>NO</strong> serán marcados como Desinstalados.</p>
                </div>
            </div>
        @else
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900/30 dark:bg-amber-900/10">
                <div class="flex items-center gap-3 text-amber-800 dark:text-amber-300">
                    <span class="material-symbols-outlined text-lg">warning</span>
                    <p class="text-xs font-bold uppercase tracking-tight">Auto-Limpieza Activa: Los equipos instalados ausentes del reporte pasarán automáticamente a Desinstalado.</p>
                </div>
            </div>
        @endif


        @php
            $missing_points = array_keys($stats['missing_points'] ?? []);
        @endphp

        @if(count($missing_points) > 0)
            <!-- Alerta de Grupos Faltantes -->
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 dark:border-amber-900/30 dark:bg-amber-900/10">
                <div class="flex items-start gap-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400">
                        <span class="material-symbols-outlined text-xl">warning</span>
                    </div>
                    <div>
                        <h4 class="text-sm font-black text-amber-900 dark:text-amber-100 uppercase tracking-tight">Puntos de Distribución no mapeados</h4>
                        <p class="text-[11px] font-medium text-amber-700/80 dark:text-amber-300/80 mt-1">
                            Los siguientes grupos del reporte no coinciden con registros en el sistema. Los equipos mantendrán su PD actual.
                        </p>
                        
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach($missing_points as $point)
                                <span class="inline-flex items-center rounded-lg bg-white/50 border border-amber-200 px-3 py-1 text-[10px] font-black text-amber-800 dark:bg-gray-800 dark:text-amber-400 dark:border-amber-900/50">
                                    {{ $point }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
            <div class="p-5 flex items-center gap-3">
                <span class="material-symbols-outlined text-brand-500">list_alt</span>
                <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Detalle de Actualizaciones</h3>
            </div>

            <div class="header-separator"></div>

            <div class="px-6 py-4 overflow-x-auto">
                <table id="sync-preview-table" class="w-full text-left display">
                    <thead>
                        <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                            <th>IMEI</th>
                            <th>Placa / Localizador</th>
                            <th>Grupo Reporte</th>
                            <th class="text-center">Acción Destino</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Data loaded via JS --}}
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <style>
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.6rem;
            border-radius: 0.5rem;
            font-size: 9px;
            font-weight: 900;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        .badge-success { background-color: rgba(16, 185, 129, 0.1); color: #059669; border: 1px solid rgba(16, 185, 129, 0.2); }
        .badge-amber { background-color: rgba(245, 158, 11, 0.1); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.2); }
        .badge-gray { background-color: rgba(107, 114, 128, 0.1); color: #4b5563; border: 1px solid rgba(107, 114, 128, 0.2); }
        
        .header-separator {
            height: 1px;
            background: linear-gradient(to right, #f3f4f6 0%, #e5e7eb 50%, #f3f4f6 100%);
        }
        .dark .header-separator {
            background: linear-gradient(to right, #1f2937 0%, #374151 50%, #1f2937 100%);
        }
    </style>
@push('scripts')
    <script>
        window.pageConfig = {
            syncData: @json(session('sync_data', [])),
            routes: {
                gpsIndex: "{{ route('gps-devices.index') }}"
            }
        };
    </script>
    @vite(['resources/js/pages/gps-devices/sync-preview.js'])
@endpush
@endsection
