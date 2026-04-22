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
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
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
        $(document).ready(function() {
            const syncData = @json(session('sync_data', []));

            initTailwindDataTable('#sync-preview-table', {
                data: syncData,
                pageLength: 25,
                dom: 'frtip',
                columns: [
                    { 
                        data: 'imei',
                        render: data => `
                            <div class="flex items-center gap-2 font-mono text-xs font-black tracking-widest text-gray-800 dark:text-gray-300">
                                <span class="material-symbols-outlined text-gray-400 text-sm">barcode_scanner</span>
                                ${data}
                            </div>`
                    },
                    { 
                        data: 'localizador',
                        render: data => `<span class="text-xs font-bold text-gray-600 dark:text-gray-300">${data || '<i class="text-gray-400 font-normal">N/A</i>'}</span>`
                    },
                    { 
                        data: 'grupo',
                        render: data => `<span class="text-[10px] font-black text-gray-400 uppercase tracking-tight">${data || '(Sin Grupo)'}</span>`
                    },
                    { 
                        data: 'point_id',
                        className: 'text-center',
                        render: function(data, type, row) {
                            if (data) {
                                return `<span class="badge badge-success">MOVER A PD #${data}</span>`;
                            } else if (row.grupo) {
                                return `<span class="badge badge-amber">ASIGNAR A PD ACTUAL</span>`;
                            } else {
                                return `<span class="badge badge-gray">SÓLO INSTALADO</span>`;
                            }
                        }
                    }
                ],
                order: [[0, 'asc']]
            });

            $('#sync-confirm-form').on('submit', function(e) {
                e.preventDefault();
                
                Swal.fire({
                    title: 'Procesando Sincronización',
                    text: 'Estamos vinculando los equipos y actualizando estados. Por favor, no cierres esta ventana.',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    },
                    customClass: {
                        popup: 'rounded-2xl border-none shadow-2xl',
                        title: 'text-lg font-black uppercase tracking-tight text-gray-900',
                        htmlContainer: 'text-sm font-medium text-gray-500'
                    }
                });

                $.ajax({
                    url: $(this).attr('action'),
                    type: 'POST',
                    data: $(this).serialize(),
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                title: '¡Éxito!',
                                text: response.message,
                                icon: 'success',
                                confirmButtonText: 'Ir al Inventario',
                                customClass: {
                                    confirmButton: 'rounded-xl bg-brand-600 px-8 py-3 text-xs font-black uppercase tracking-widest text-white shadow-xl shadow-brand-500/25 transition-all hover:bg-brand-700 active:scale-95 border-none outline-none'
                                }
                            }).then(() => {
                                window.location.href = "{{ route('gps-devices.index') }}";
                            });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            title: 'Error en Proceso',
                            text: xhr.responseJSON?.message || 'Ocurrió un error inesperado durante la sincronización.',
                            icon: 'error',
                            customClass: {
                                confirmButton: 'rounded-xl bg-gray-900 px-8 py-3 text-xs font-black uppercase tracking-widest text-white transition-all border-none outline-none'
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
@endsection
