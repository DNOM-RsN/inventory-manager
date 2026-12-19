@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto w-full">
    <!-- Header with Back Button -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Acta de Instalación: {{ $installation->formatted_folio }} <span class="text-gray-400 font-normal text-lg">| Folio: #{{ $installation->folio }}</span></h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Registrada el {{ $installation->created_at->format('d/m/Y H:i') }}
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('tecnico-portal.installation.edit', $installation->id) }}"
                class="inline-flex items-center gap-2 px-4 py-2 bg-amber-500 border border-transparent rounded-lg text-sm font-medium text-white hover:bg-amber-600 transition-colors shadow-sm">
                <span class="material-symbols-outlined text-[20px]">edit</span>
                Editar Acta
            </a>
            @if ($installation->status === 'completed')
                <a href="{{ route('installation-documents.pdf', $installation->id) }}" target="_blank"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-red-600 border border-transparent rounded-lg text-sm font-medium text-white hover:bg-red-700 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">picture_as_pdf</span>
                    Descargar PDF
                </a>
            @endif
            <a href="{{ route('tecnico-portal.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <span class="material-symbols-outlined text-[20px]">arrow_back</span>
                Volver
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Galería de Evidencias -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Galería de Evidencias</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 gallery-container">
                        @php
                            $photos = [
                                'Vehículo Frontal' => $installation->document_vehicle_front,
                                'Vehículo Trasero' => $installation->document_vehicle_rear,
                                'Vehículo Lateral Derecho' => $installation->document_vehicle_right,
                                'Vehículo Lateral Izquierdo' => $installation->document_vehicle_left,
                                'Cabina' => $installation->document_vehicle_cabin,
                                'Tablero Inicial' => $installation->document_vehicle_tachometer,
                                'Placa' => $installation->document_plate_photo,
                                'VIN' => $installation->document_vin,
                                'Alias' => $installation->document_alias,
                                'IMEI' => $installation->document_imeigps,
                                'ICCID' => $installation->document_iccid,
                                'Corte de Motor' => $installation->document_cut_location_photo,
                                'Final Frontal' => $installation->document_final_vehicle_front,
                                'Final Trasero' => $installation->document_final_vehicle_rear,
                                'Final Derecho' => $installation->document_final_vehicle_right,
                                'Final Izquierdo' => $installation->document_final_vehicle_left,
                                'Final Cabina' => $installation->document_final_vehicle_cabin,
                                'Final Tablero' => $installation->document_final_vehicle_tachometer,
                            ];

                            if (! empty($installation->revision_evidence_photos) && is_array($installation->revision_evidence_photos)) {
                                foreach ($installation->revision_evidence_photos as $revKey => $revPath) {
                                    $label = ucwords(str_replace('_', ' ', $revKey));
                                    $photos['Evidencia: '.$label] = $revPath;
                                }
                            }
                        @endphp
                        @foreach($photos as $label => $path)
                            @if($path)
                            <div class="flex flex-col items-center gap-2">
                                <div class="group relative aspect-square w-full rounded-xl overflow-hidden bg-gray-100 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 cursor-pointer" onclick="openLightbox('{{ media_url($path) }}', '{{ $label }}')">
                                    <img src="{{ media_url($path) }}" alt="{{ $label }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                </div>
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300 text-center">{{ $label }}</span>
                            </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Sensores -->
            @if($installation->sensors && $installation->sensors->count() > 0)
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Sensores Instalados</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4 gallery-container">
                        @foreach($installation->sensors as $sensor)
                        <div class="flex flex-col items-center gap-2">
                            <div class="group relative aspect-square w-full rounded-xl overflow-hidden bg-gray-100 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 cursor-pointer" onclick="openLightbox('{{ media_url($sensor->photo_path) }}', 'Sensor: {{ $sensor->sensor_type }}')">
                                <img src="{{ media_url($sensor->photo_path) }}" alt="{{ $sensor->sensor_type }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            </div>
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300 text-center">{{ $sensor->sensor_type }}</span>
                            
                            @if($sensor->configurationPhotos && $sensor->configurationPhotos->count() > 0)
                            <div class="w-full mt-2">
                                <p class="text-[10px] font-bold uppercase text-gray-500 mb-1 text-center">Configuración</p>
                                <div class="flex flex-wrap gap-1 justify-center">
                                    @foreach($sensor->configurationPhotos as $configPhoto)
                                    <div class="group relative w-8 h-8 sm:w-10 sm:h-10 rounded-md overflow-hidden bg-gray-100 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 cursor-pointer" onclick="openLightbox('{{ media_url($configPhoto->photo_path) }}', 'Configuración de {{ $sensor->sensor_type }}')">
                                        <img src="{{ media_url($configPhoto->photo_path) }}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300">
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            <!-- Observaciones -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Observaciones Generales</h3>
                </div>
                <div class="p-6">
                    <p class="text-gray-700 dark:text-gray-300 whitespace-pre-wrap">{{ $installation->document_observation_general ?: 'Sin observaciones.' }}</p>
                </div>
            </div>
        </div>

        <!-- Sidebar / Details -->
        <div class="space-y-6">
            <!-- Detalles del Cliente y Vehículo -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Datos del Cliente y Vehículo</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Cliente</span>
                        <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $installation->client->name ?? 'N/A' }}</span>
                    </div>
                    <div>
                        <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Tipo de Trabajo</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-brand-100 text-brand-800 dark:bg-brand-500/20 dark:text-brand-400">
                            @if($installation->document_work_type === 'new_installation')
                                Nueva Instalación
                            @elseif($installation->document_work_type === 'migration')
                                Migración
                            @elseif($installation->document_work_type === 'revision')
                                Revisión / Mantenimiento
                            @else
                                {{ ucfirst($installation->document_work_type) }}
                            @endif
                        </span>
                    </div>

                    @if($installation->document_work_type === 'revision')
                    <hr class="border-gray-100 dark:border-gray-700">
                    <div>
                        <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Motivo de Revisión</span>
                        @php
                            $catNames = [
                                'panic_button' => 'Botón de Pánico',
                                'relocation' => 'Reubicación',
                                'gps_relocation' => 'Reubicación',
                                'device_replacement' => 'Cambio de GPS',
                                'gps_replacement' => 'Cambio de GPS',
                                'sensors' => 'Sensores',
                                'sensor_maintenance' => 'Sensores',
                                'configuration' => 'Reconfiguración',
                                'engine_cut' => 'Corte de Motor',
                                'general_maintenance' => 'Mantenimiento General',
                            ];
                            $docCats = is_array($installation->revision_category)
                                ? $installation->revision_category
                                : ($installation->revision_category ? (json_decode($installation->revision_category, true) ?? [$installation->revision_category]) : []);
                        @endphp
                        <div class="flex flex-wrap gap-1.5">
                            @forelse($docCats as $c)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400">
                                    {{ $catNames[$c] ?? ucfirst(str_replace('_', ' ', (string) $c)) }}
                                </span>
                            @empty
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400">
                                    General
                                </span>
                            @endforelse
                        </div>
                    </div>
                    @if($installation->revision_diagnostic)
                    <div>
                        <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Diagnóstico</span>
                        <p class="text-xs text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-900/50 p-2.5 rounded-lg border border-gray-100 dark:border-gray-800">{{ $installation->revision_diagnostic }}</p>
                    </div>
                    @endif
                    @if($installation->revision_solution)
                    <div>
                        <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Solución Técnica</span>
                        <p class="text-xs text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-500/10 p-2.5 rounded-lg border border-emerald-100 dark:border-emerald-500/20">{{ $installation->revision_solution }}</p>
                    </div>
                    @endif
                    @if($installation->old_imei || $installation->new_imei)
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        @if($installation->old_imei)
                        <div>
                            <span class="text-gray-400 block">GPS Retirado:</span>
                            <span class="font-mono text-gray-700 dark:text-gray-300">{{ $installation->old_imei }}</span>
                        </div>
                        @endif
                        @if($installation->new_imei)
                        <div>
                            <span class="text-emerald-500 block font-bold">GPS Instalado:</span>
                            <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ $installation->new_imei }}</span>
                        </div>
                        @endif
                    </div>
                    @endif
                    @endif

                    @if($installation->document_work_type !== 'sensores')
                    <hr class="border-gray-100 dark:border-gray-700">
                    <div>
                        <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Vehículo</span>
                        <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $installation->document_brand }} {{ $installation->document_model }} ({{ $installation->document_year }})</span>
                    </div>
                    <div>
                        <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Placa / Alias</span>
                        <span class="text-sm text-gray-900 dark:text-white">{{ $installation->document_plate }} / {{ $installation->document_name_alias_text }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Detalles del Dispositivo -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Datos del Dispositivo</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Dispositivo GPS</span>
                        <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $installation->document_device_type }} - {{ $installation->document_device_model }}</span>
                    </div>
                    <div>
                        <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">IMEI</span>
                        <span class="text-sm text-gray-900 dark:text-white">{{ $installation->document_imei_written ?: 'No capturado' }}</span>
                    </div>
                    @if($installation->document_iccid_written)
                    <div>
                        <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">ICCID (SIM)</span>
                        <span class="text-sm text-gray-900 dark:text-white">{{ $installation->document_iccid_written }}</span>
                    </div>
                    @endif
                    @if($installation->new_imei)
                    <div class="pt-2 border-t border-gray-100 dark:border-gray-700">
                        <span class="block text-xs font-medium text-brand-600 dark:text-brand-400 uppercase tracking-wider mb-1">Nuevo IMEI Asignado</span>
                        <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $installation->new_imei }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Detalles Técnicos -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Detalles Técnicos</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Corte de Motor</span>
                        <span class="text-sm font-semibold text-gray-900 dark:text-white">
                            {{ match($installation->document_cut_type) {
                                'start' => 'Arranque',
                                'ignition' => 'Ignición',
                                'pedal' => 'Pedal',
                                'push_button' => 'Botón de encendido',
                                'bomba' => 'Bomba',
                                default => 'No especificado'
                            } }}
                        </span>
                        @if($installation->document_cut_location)
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $installation->document_cut_location }}</p>
                        @endif
                    </div>
                    <div>
                        <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Estado Tablero (Tacómetro)</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $installation->document_status_tachometer === 'functional' ? 'bg-success-100 text-success-800 dark:bg-success-500/20 dark:text-success-400' : 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400' }}">
                            {{ $installation->document_status_tachometer === 'functional' ? 'Funcional' : 'No Funcional' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Lightbox Modal -->
<div id="lightbox" class="fixed inset-0 z-100 flex items-center justify-center bg-black/90 hidden opacity-0 transition-opacity duration-300">
    <button onclick="closeLightbox()" class="absolute top-4 right-4 text-white hover:text-gray-300 transition-colors bg-black/50 rounded-full p-2 z-[110]">
        <span class="material-symbols-outlined text-[32px]">close</span>
    </button>
    <div class="max-w-5xl max-h-[90vh] w-full p-4 flex flex-col items-center">
        <img id="lightbox-img" src="" alt="Vista previa" class="max-w-full max-h-[80vh] object-contain rounded-lg shadow-2xl">
        <p id="lightbox-caption" class="text-white text-lg font-medium mt-4 text-center"></p>
    </div>
</div>

@push('scripts')
<script src="{{ asset('js/portal-tecnico/installation-show.js') }}"></script>
@endpush
@endsection
