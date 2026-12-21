<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $globalAppLogo = app_setting('logo_path') ?? app_setting('app_logo');
        $globalAppName = app_setting('app_name') ?? config('app.name');
    @endphp

    @if ($globalAppLogo)
        <link rel="icon" type="image/png" href="{{ asset($globalAppLogo) }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    <title>Acta de Instalación {{ $installation->formatted_folio }}</title>
    <script>
        const originalWarn = console.warn;
        console.warn = (...args) => {
            if (args[0] && typeof args[0] === 'string' && args[0].includes('cdn.tailwindcss.com')) return;
            originalWarn(...args);
        };
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            background: #f3f4f6;
            color: #1f2937;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .page {
            width: 216mm;
            /* Letter width */
            padding: 15mm 20mm;
            margin: 10mm auto;
            background: white;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            position: relative;
            box-sizing: border-box;
        }

        @media print {
            body {
                background: white;
                margin: 0;
            }

            .page {
                margin: 0;
                box-shadow: none;
                width: 100%;
                padding: 10mm 15mm;
                page-break-after: always;
            }

            .no-print {
                display: none !important;
            }

            @page {
                margin: 0;
                size: Letter portrait;
            }
        }

        /* Custom Styles for Boxes */
        .box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            padding: 1.25rem;
        }

        .photo-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
            margin-bottom: 1.5rem;
        }

        .photo-card img {
            width: 100%;
            height: 350px;
            object-fit: contain;
            background-color: #f3f4f6;
            border-radius: 0.5rem;
            border: 1px solid #d1d5db;
        }
    </style>
</head>

<body>

    <!-- Floating Print Button -->
    <div class="no-print"
        style="position: fixed; top: 20px; right: 20px; z-index: 50; display: flex; flex-direction: column; gap: 10px;">
        <button onclick="window.print()"
            style="background-color: #2563eb; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); cursor: pointer; display: flex; align-items: center; gap: 8px; transition: background-color 0.2s;">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Imprimir / Guardar PDF
        </button>
    </div>

    <!-- Sheet 1: General Info -->
    <div class="page">
        <!-- Letterhead (Membrete) -->
        <div class="absolute top-0 left-0 w-full h-4 bg-yellow-400"></div>

        <div class="flex justify-between items-start mb-10 pt-8 border-b-2 border-yellow-400 pb-6">
            <div class="flex items-center gap-4">
                <!-- Logo -->
                @if ($globalAppLogo && file_exists(public_path($globalAppLogo)))
                    <div class="w-16 h-16 flex items-center justify-center">
                        <img src="{{ asset($globalAppLogo) }}" alt="Logo"
                            class="max-w-full max-h-full object-contain rounded-lg">
                    </div>
                @else
                    <div class="w-16 h-16 bg-black rounded-lg flex items-center justify-center text-yellow-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                @endif

                <div>
                    <h1 class="text-3xl font-black text-black tracking-tight uppercase" style="line-height: 1;">
                        {{ $globalAppName }}
                    </h1>
                    <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest mt-1">
                        {{ $installation->document_work_type === 'revision' ? 'Acta de Revisión y Mantenimiento' : 'Acta de Instalación' }}
                    </h2>
                    <div class="text-[10px] text-gray-400 mt-2 font-medium">
                        {{ $installation->document_work_type === 'revision' ? 'Documento Oficial de Servicio Técnico' : 'Documento Oficial de Instalación' }}
                    </div>
                </div>
            </div>
            <div class="text-right">
                <div class="inline-block bg-gray-50 border border-gray-200 rounded-lg p-3 text-right">
                    <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">
                        Folio
                    </div>
                    <div class="text-2xl font-black text-black">
                        {{ $installation->formatted_folio }}
                    </div>
                    <div class="text-[10px] text-gray-500 mt-1 font-medium">
                        Fecha: {{ format_date($installation->created_at) }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Meta Grid -->
        <div class="mb-8">
            <h3 class="text-lg font-black text-gray-900 mb-2">Datos del Vehículo y Cliente</h3>
            <div
                class="grid grid-cols-2 md:grid-cols-3 gap-y-4 gap-x-4 bg-gray-50 border border-gray-200 rounded-xl p-4">
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Cliente</span>
                    <span class="text-sm font-bold text-gray-800">{{ $installation->client->name ?? 'N/A' }}</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Tipo Trabajo</span>
                    <span class="text-sm font-bold text-gray-800">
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
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Estado</span>
                    <span
                        class="text-sm font-bold text-gray-800">{{ ucfirst($installation->status ?? 'Pendiente') }}</span>
                </div>

                @if ($installation->document_work_type !== 'sensores')
                    <div>
                        <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Placa
                            Vehículo</span>
                        <span class="text-sm font-bold text-gray-800">{{ $installation->document_plate ? mb_strtoupper($installation->document_plate, 'UTF-8') : '—' }}</span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Marca / Modelo
                            / Año</span>
                        <span class="text-sm font-bold text-gray-800">{{ $installation->document_brand ? mb_strtoupper($installation->document_brand, 'UTF-8') : '' }}
                            {{ $installation->document_model ? mb_strtoupper($installation->document_model, 'UTF-8') : '' }} ({{ $installation->document_year }})</span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Alias
                            Vehículo</span>
                        <span
                            class="text-sm font-bold text-gray-800">{{ $installation->document_name_alias_text ? mb_strtoupper($installation->document_name_alias_text, 'UTF-8') : '—' }}</span>
                    </div>
                    <div>
                        <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Tipo de
                            Vehículo</span>
                        <span
                            class="text-sm font-bold text-gray-800">{{ $installation->document_type ? mb_strtoupper($installation->document_type, 'UTF-8') : '—' }}</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Sender & Recipient -->
        <div class="grid grid-cols-2 gap-8 mb-8">
            <div class="box relative overflow-hidden">
                <div
                    class="absolute top-0 right-0 bg-blue-100 px-2 py-1 text-[10px] font-bold text-blue-600 rounded-bl">
                    TÉCNICO INSTALADOR
                </div>
                <div class="font-bold text-blue-900 text-base mt-2">
                    {{ $installation->technical?->name ?? 'Sin Asignar' }}</div>
            </div>

            <div class="box relative overflow-hidden">
                <div
                    class="absolute top-0 right-0 bg-gray-100 px-2 py-1 text-[10px] font-bold text-gray-500 rounded-bl">
                    DATOS TÉCNICOS GPS
                </div>
                <div class="mt-2 text-xs text-gray-800 space-y-1">
                    <div><strong>GPS:</strong> {{ mb_strtoupper((string) $installation->document_device_type, 'UTF-8') }} -
                        {{ mb_strtoupper((string) $installation->document_device_model, 'UTF-8') }}</div>
                    @php
                        $displayImei = $resolvedImei ?? $installation->resolveServiceImei();
                    @endphp
                    <div><strong>IMEI:</strong> <span
                            class="font-mono">{{ $displayImei ?: 'No capturado' }}</span></div>
                    <div><strong>Corte:</strong>
                        {{ match ($installation->document_cut_type) {
                            'start' => 'Arranque',
                            'ignition' => 'Ignición',
                            'pedal' => 'Pedal',
                            'push_button' => 'Botón de encendido',
                            'bomba' => 'Bomba',
                            default => 'No especificado',
                        } }}
                        {{ $installation->document_cut_location ? "({$installation->document_cut_location})" : '' }}
                    </div>
                    <div><strong>Tacómetro:</strong>
                        {{ $installation->document_status_tachometer === 'functional' ? 'Funcional' : 'No Funcional' }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Description -->
        <div class="mb-8">
            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-2 border-b border-gray-200 pb-2">
                Observaciones Generales
            </h3>
            <div class="text-sm text-gray-700 bg-gray-50 p-4 rounded-lg border border-gray-200">
                {{ $installation->document_observation_general ?: 'Sin observaciones.' }}
            </div>
        </div>

        <!-- Footer -->
        <div class="mt-auto pt-6 text-center">
            <div class="text-[10px] text-gray-400 border-t border-gray-200 pt-3">
                {{ $globalAppName }} &bull; Documento Generado {{ format_date(now()) }}
            </div>
        </div>
    </div>

    <!-- SHEET 2: Evidencias Fotográficas GPS -->
    @php
        $gpsPhotos = [
            'Dispositivo GPS' => $installation->document_devicegps_photo,
            'Foto IMEI' => $installation->document_imeigps,
            'Foto ICCID' => $installation->document_iccid,
            'Corte de Motor / Ubicación' => $installation->document_cut_location_photo,
        ];
        $hasGpsPhotos = collect($gpsPhotos)->filter()->count() > 0;
    @endphp

    @if ($hasGpsPhotos)
        <div class="page pt-8" style="page-break-before: always; border-top-width: 0;">
            <div class="absolute top-0 left-0 w-full h-2 bg-blue-500"></div>

            <div class="flex justify-between items-end mb-6 border-b border-gray-200 pb-4">
                <div>
                    <h2 class="text-2xl font-black text-gray-900 tracking-tight">Evidencias Fotográficas</h2>
                    <p class="text-sm text-gray-500 font-medium">GPS e Instalación</p>
                </div>
            </div>

            <div class="mb-6">
                <h3
                    class="text-sm font-bold text-blue-800 uppercase tracking-wide mb-2 bg-blue-50 py-1 px-3 rounded-md border border-blue-100">
                    1. GPS y Ubicación
                </h3>
                <div class="photo-grid">
                    @foreach ($gpsPhotos as $label => $path)
                        @if ($path && (file_exists(public_path($path)) || file_exists(storage_path('app/public/'.$path))))
                            <div class="photo-card">
                                <span
                                    class="block text-[10px] font-bold text-gray-500 mb-1 uppercase">{{ $label }}</span>
                                <img src="{{ media_url($path) }}" alt="{{ $label }}">
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- SHEET 3: Evidencias Antes -->
    @php
        $antesPhotos = [
            'Placa' => $installation->document_plate_photo,
            'VIN' => $installation->document_vin_photo,
            'Alias' => $installation->document_alias_photo,
            'Vehículo Frontal' => $installation->document_vehicle_front,
            'Vehículo Trasero' => $installation->document_vehicle_rear,
            'Lateral Derecho' => $installation->document_vehicle_right,
            'Lateral Izquierdo' => $installation->document_vehicle_left,
            'Cabina' => $installation->document_vehicle_cabin,
            'Tablero Inicial' => $installation->document_vehicle_tachometer,
        ];
        $hasAntesPhotos = collect($antesPhotos)->filter()->count() > 0;
    @endphp

    @if ($hasAntesPhotos)
        <div class="page pt-8" style="page-break-before: always; border-top-width: 0;">
            <div class="absolute top-0 left-0 w-full h-2 bg-blue-500"></div>
            <div class="flex justify-between items-end mb-6 border-b border-gray-200 pb-4">
                <div>
                    <h2 class="text-2xl font-black text-gray-900 tracking-tight">Evidencias Fotográficas</h2>
                    <p class="text-sm text-gray-500 font-medium">Antes de Instalación</p>
                </div>
            </div>

            <div class="mb-6">
                <h3
                    class="text-sm font-bold text-blue-800 uppercase tracking-wide mb-2 bg-blue-50 py-1 px-3 rounded-md border border-blue-100">
                    2. Condiciones Iniciales
                </h3>
                <div class="photo-grid">
                    @foreach ($antesPhotos as $label => $path)
                        @if ($path && (file_exists(public_path($path)) || file_exists(storage_path('app/public/'.$path))))
                            <div class="photo-card">
                                <span
                                    class="block text-[10px] font-bold text-gray-500 mb-1 uppercase">{{ $label }}</span>
                                <img src="{{ media_url($path) }}" alt="{{ $label }}">
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- SHEET 4: Evidencias Después -->
    @php
        $despuesPhotos = [
            'Final Frontal' => $installation->document_final_vehicle_front,
            'Final Trasero' => $installation->document_final_vehicle_rear,
            'Final Derecho' => $installation->document_final_vehicle_right,
            'Final Izquierdo' => $installation->document_final_vehicle_left,
            'Final Cabina' => $installation->document_final_vehicle_cabin,
            'Final Tablero' => $installation->document_final_vehicle_tachometer,
        ];
        $hasDespuesPhotos = collect($despuesPhotos)->filter()->count() > 0;
    @endphp

    @if ($hasDespuesPhotos)
        <div class="page pt-8" style="page-break-before: always; border-top-width: 0;">
            <div class="absolute top-0 left-0 w-full h-2 bg-blue-500"></div>
            <div class="flex justify-between items-end mb-6 border-b border-gray-200 pb-4">
                <div>
                    <h2 class="text-2xl font-black text-gray-900 tracking-tight">Evidencias Fotográficas</h2>
                    <p class="text-sm text-gray-500 font-medium">Después de Instalación</p>
                </div>
            </div>

            <div class="mb-6">
                <h3
                    class="text-sm font-bold text-blue-800 uppercase tracking-wide mb-2 bg-blue-50 py-1 px-3 rounded-md border border-blue-100">
                    3. Condiciones Finales (Acabados)
                </h3>
                <div class="photo-grid">
                    @foreach ($despuesPhotos as $label => $path)
                        @if ($path && (file_exists(public_path($path)) || file_exists(storage_path('app/public/'.$path))))
                            <div class="photo-card">
                                <span
                                    class="block text-[10px] font-bold text-gray-500 mb-1 uppercase">{{ $label }}</span>
                                <img src="{{ media_url($path) }}" alt="{{ $label }}">
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- SHEET 5: Sensores -->
    @if ($installation->sensors && $installation->sensors->count() > 0)
        <div class="page pt-8" style="page-break-before: always; border-top-width: 0;">
            <div class="absolute top-0 left-0 w-full h-2 bg-blue-500"></div>
            <div class="flex justify-between items-end mb-6 border-b border-gray-200 pb-4">
                <div>
                    <h2 class="text-2xl font-black text-gray-900 tracking-tight">Evidencias Fotográficas</h2>
                    <p class="text-sm text-gray-500 font-medium">Sensores Instalados</p>
                </div>
            </div>

            <div class="mb-6">
                <h3
                    class="text-sm font-bold text-purple-800 uppercase tracking-wide mb-2 bg-purple-50 py-1 px-3 rounded-md border border-purple-100">
                    4. Sensores Adicionales
                </h3>
                <div class="photo-grid">
                    @foreach ($installation->sensors as $sensor)
                        @if ($sensor->photo_path && (file_exists(public_path($sensor->photo_path)) || file_exists(storage_path('app/public/'.$sensor->photo_path))))
                            <div class="photo-card">
                                <span class="block text-[10px] font-bold text-gray-500 mb-1 uppercase">Sensor:
                                    {{ $sensor->sensor_type }} (S/N: {{ $sensor->serial_number ?: 'N/A' }})</span>
                                <img src="{{ media_url($sensor->photo_path) }}" alt="Sensor {{ $sensor->sensor_type }}">
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endif

</body>

</html>
