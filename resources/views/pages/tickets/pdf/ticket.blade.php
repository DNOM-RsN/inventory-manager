<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
        $globalAppLogo = app_setting('logo_path') ?? app_setting('app_logo');
        $globalAppName = app_setting('app_name') ?? config('app.name');

        $getPhotoUrl = function ($path) {
            if (empty($path)) {
                return '';
            }
            $safePath = is_array($path) ? array_values($path)[0] ?? '' : $path;
            if (!is_string($safePath) || $safePath === '') {
                return '';
            }
            if (\Illuminate\Support\Facades\File::exists(public_path($safePath)) && !is_dir(public_path($safePath))) {
                return asset($safePath);
            }
            return Storage::url($safePath);
        };
    @endphp

    @if ($globalAppLogo)
        <link rel="icon" type="image/png" href="{{ asset($globalAppLogo) }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    <title>Ticket #{{ substr($ticket->uuid, 0, 8) }}</title>
    <script>
        const originalWarn = console.warn;
        console.warn = (...args) => {
            if (args[0] && typeof args[0] === 'string' && args[0].includes('cdn.tailwindcss.com')) return;
            originalWarn(...args);
        };
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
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

        .box-title {
            color: #9ca3af;
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-bottom: 0.5rem;
            display: block;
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

    <!-- Sheet 1: General Ticket Info -->
    <div class="page flex flex-col">
        <!-- Letterhead (Membrete) -->
        <div class="absolute top-0 left-0 w-full h-4 bg-yellow-400"></div>

        <div class="flex justify-between items-start mb-10 pt-8 border-b-2 border-yellow-400 pb-6">
            <div class="flex items-center gap-4">
                <!-- Logo -->
                @if ($globalAppLogo)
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
                    <h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest mt-1">Soporte Técnico</h2>
                    <div class="text-[10px] text-gray-400 mt-2 font-medium">
                        Sistema de Gestión de Inventario
                    </div>
                </div>
            </div>
            <div class="text-right">
                <div class="inline-block bg-gray-50 border border-gray-200 rounded-lg p-3 text-right">
                    <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">
                        Reporte de Ticket
                    </div>
                    <div class="text-2xl font-black text-black">
                        #{{ substr($ticket->uuid, 0, 8) }}
                    </div>
                    <div class="text-[10px] text-gray-500 mt-1 font-medium">
                        Creado: {{ format_date($ticket->created_at) }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Meta Grid -->
        <div class="mb-8">
            <h3 class="text-lg font-black text-gray-900 mb-2">{{ $ticket->subject }}</h3>
            <div
                class="grid grid-cols-2 md:grid-cols-3 gap-y-4 gap-x-4 bg-gray-50 border border-gray-200 rounded-xl p-4">
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Estado</span>
                    <span
                        class="text-sm font-bold text-gray-800">{{ $statusLabel }}</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Prioridad</span>
                    <span
                        class="text-sm font-bold text-gray-800">{{ $priorityLabel }}</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Tipo
                        Revisión</span>
                    <span class="text-sm font-bold text-gray-800">{{ $ticket->asset_type ?? '—' }}</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Placa
                        Vehículo</span>
                    <span
                        class="text-sm font-bold text-gray-800">{{ $ticket->vehicle_plate ?? ($ticket->license_plate ?? '—') }}</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">IMEI GPS</span>
                    <span class="text-sm font-bold text-gray-800 font-mono">{{ $ticket->imei ?? '—' }}</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">{{ $ticket->asset_type === 'Financiera' ? 'Financiera' : 'Punto Destino' }}</span>
                    <span class="text-sm font-bold text-gray-800">{{ $distributionPointName }}</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold text-indigo-400 uppercase tracking-wider">Propietario del Vehículo</span>
                    <span class="text-sm font-bold text-indigo-900">{{ $ticket->client_name ?? '\u2014' }}</span>
                    @if ($ticket->client_phone)
                        <span class="text-[10px] text-gray-500 block">{{ $ticket->client_phone }}</span>
                    @endif
                </div>
                <!-- vehiculo -->
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Vehículo</span>
                    <span class="text-sm font-bold text-gray-800">{{ $ticket->asset_type ?? '—' }}</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Placa
                        Vehículo</span>
                    <span
                        class="text-sm font-bold text-gray-800">{{ $ticket->vehicle_plate ?? ($ticket->license_plate ?? '—') }}</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">IMEI GPS</span>
                    <span class="text-sm font-bold text-gray-800 font-mono">{{ $ticket->imei ?? '—' }}</span>
                </div>

                <!-- modelo -->
                <div>
                    <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Modelo Vehículo</span>
                    <span class="text-sm font-bold text-gray-800">{{ $vehicleModel }}</span>
                </div>
            </div>
        </div>

        <!-- Sender & Recipient -->
        <div class="grid grid-cols-2 gap-8 mb-8">
            <div class="box relative overflow-hidden">
                <div
                    class="absolute top-0 right-0 bg-gray-100 px-2 py-1 text-[10px] font-bold text-gray-500 rounded-bl">
                    SOLICITANTE</div>
                <div class="font-bold text-gray-900 text-base mt-2">{{ $ticket->user?->name ?? '—' }}</div>
                <div class="text-xs text-gray-500 mt-1">ID: #{{ str_pad($ticket->user_id, 4, '0', STR_PAD_LEFT) }}
                </div>
            </div>
            <div class="box relative overflow-hidden">
                <div
                    class="absolute top-0 right-0 bg-blue-100 px-2 py-1 text-[10px] font-bold text-blue-600 rounded-bl">
                    TÉCNICO ASIGNADO</div>
                <div class="font-bold text-blue-900 text-base mt-2">{{ $ticket->assignedTo?->name ?? 'Sin Asignar' }}
                </div>
                <div class="text-xs text-blue-700/70 mt-1">ID:
                    #{{ $ticket->assigned_to ? str_pad($ticket->assigned_to, 4, '0', STR_PAD_LEFT) : '—' }}</div>
            </div>
        </div>

        <!-- Description -->
        <div class="mb-8">
            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-2 border-b border-gray-200 pb-2">
                Descripción Inicial</h3>
            <div class="text-sm text-gray-700 bg-gray-50 p-4 rounded-lg border border-gray-200">
                {{ $ticket->description }}
            </div>
        </div>

        <!-- Messages History (Only non-internal) -->
        @php
            $publicMessages = $ticket->messages->where('is_internal', false);
        @endphp
        @if ($publicMessages->count() > 0)
            <div class="mb-8" style="page-break-inside: auto;">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-3 border-b border-gray-200 pb-2">
                    Historial de Comunicación o Validaciones</h3>
                <div class="space-y-4">
                    @foreach ($publicMessages as $msg)
                        @php
                            $isValidation = str_starts_with(trim($msg->message), 'TICKET VALIDADO Y CERRADO');
                            $bgClass = $isValidation ? 'bg-emerald-50 border-emerald-300' : 'bg-white border-gray-200';
                            $textClass = $isValidation ? 'text-emerald-800' : 'text-gray-700';
                            $nameClass = $isValidation ? 'text-emerald-900' : 'text-gray-900';
                            $dateClass = $isValidation ? 'text-emerald-600' : 'text-gray-400';
                        @endphp
                        <div class="border {{ $bgClass }} rounded-lg p-3" style="page-break-inside: avoid;">
                            <div class="flex justify-between items-center mb-1">
                                <span class="font-bold text-sm {{ $nameClass }}">
                                    {{ $msg->user?->name ?? 'Sistema' }}
                                </span>
                                <span class="text-xs {{ $dateClass }}">{{ format_date($msg->created_at) }}</span>
                            </div>
                            <div class="text-sm font-medium {{ $textClass }}">{{ $msg->message }}</div>

                            @if (!empty($msg->attachment_paths))
                                <div class="mt-4 grid grid-cols-2 gap-4">
                                    @foreach ($msg->attachment_paths as $i => $path)
                                        <div
                                            class="w-full h-64 rounded-lg border {{ $isValidation ? 'border-emerald-200' : 'border-gray-200' }} overflow-hidden {{ $isValidation ? 'bg-emerald-50/50' : 'bg-gray-50' }}">
                                            <img src="{{ $getPhotoUrl($path) }}"
                                                class="w-full h-full object-contain">
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Footer -->
        <div class="mt-auto pt-6 text-center">
            <div class="text-[10px] text-gray-400 border-t border-gray-200 pt-3">
                {{ $globalAppName }} &bull; Documento Generado {{ format_date(now()) }}
            </div>
        </div>
    </div>

    <!-- PROTOCOL SECTION (IF EXISTS) -->
    @if ($ticket->protocol)
        @php $p = $ticket->protocol; @endphp

        <div class="page flex flex-col pt-8" style="page-break-before: always; border-top-width: 0;">
            <div class="absolute top-0 left-0 w-full h-2 bg-blue-500"></div>

            <div class="flex justify-between items-end mb-6 border-b border-gray-200 pb-4">
                <div>
                    <h2 class="text-2xl font-black text-gray-900 tracking-tight">Bitácora Técnica</h2>
                    <p class="text-sm text-gray-500 font-medium">Ticket #{{ substr($ticket->uuid, 0, 8) }}</p>
                </div>
                <div
                    class="text-right text-xs text-gray-500 font-bold bg-gray-50 px-3 py-1.5 rounded-lg border border-gray-200">
                    Iniciado: {{ $p->started_at ? format_date($p->started_at) : 'N/A' }} <br>
                    Completado: {{ $p->completed_at ? format_date($p->completed_at) : 'N/A' }}
                </div>
            </div>

            <!-- 1. Exterior -->
            @if ($p->exterior_photos)
                <div class="mb-6">
                    <h3
                        class="text-sm font-bold text-blue-800 uppercase tracking-wide mb-2 bg-blue-50 py-1 px-3 rounded-md border border-blue-100">
                        1. Inspección Exterior</h3>
                    <div class="photo-grid">
                        @foreach (['front' => 'Frente', 'rear' => 'Trasera', 'left' => 'Izquierdo', 'right' => 'Derecho', 'tachometer' => 'Tacómetro'] as $key => $label)
                            @if (!empty($p->exterior_photos[$key]))
                                <div class="photo-card">
                                    <span
                                        class="block text-[10px] font-bold text-gray-500 mb-1 uppercase">{{ $label }}</span>
                                    <img src="{{ $getPhotoUrl($p->exterior_photos[$key]) }}"
                                        alt="{{ $label }}">
                                </div>
                            @endif
                        @endforeach
                    </div>
                    @if (!empty($p->exterior_photos['tachometer_comment']))
                        <div class="text-xs text-gray-600 bg-gray-50 p-2 rounded relative -mt-3 mb-4"><strong>Nota
                                Tacómetro:</strong> {{ $p->exterior_photos['tachometer_comment'] }}</div>
                    @endif
                </div>
            @endif

            <!-- 1.5 Estado Funcional -->
            @if ($p->functionality_check)
                <div class="mb-6" style="page-break-inside: avoid;">
                    <h3
                        class="text-sm font-bold text-purple-800 uppercase tracking-wide mb-2 bg-purple-50 py-1 px-3 rounded-md border border-purple-100">
                        Estado Funcional del Vehículo</h3>
                    <div class="grid grid-cols-2 gap-3 bg-gray-50 p-3 rounded-lg border border-gray-200 text-sm text-gray-700">
                        @php
                            $labels = [
                                'ac_works' => 'Aire Acondicionado',
                                'lights_works' => 'Luces',
                                'windows_works' => 'Ventanas',
                                'camera_works' => 'Cámara Reversa',
                                'screen_works' => 'Pantalla/Tablero',
                                'radio_works' => 'Radio'
                            ];
                        @endphp
                        @foreach ($labels as $key => $label)
                            @if (isset($p->functionality_check[$key]))
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-gray-500">{{ $label }}:</span>
                                    <span class="{{ $p->functionality_check[$key] === 'si' ? 'text-emerald-700 font-bold' : 'text-red-700 font-bold' }}">
                                        {{ $p->functionality_check[$key] === 'si' ? '✓ Funciona' : '✗ No Funciona' }}
                                    </span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                    @if (!empty($p->functionality_check['observations']))
                        <div class="mt-3 bg-gray-50 p-3 rounded-lg border border-gray-200 text-sm text-gray-700">
                            <div class="font-bold text-xs text-gray-400 uppercase mb-1">Observaciones:</div>
                            {{ $p->functionality_check['observations'] }}
                        </div>
                    @endif
                </div>
            @endif

            <!-- 2. Recepción -->
            @if ($p->reception_observations)
                <div class="mb-6" style="page-break-inside: avoid;">
                    <h3
                        class="text-sm font-bold text-blue-800 uppercase tracking-wide mb-2 bg-blue-50 py-1 px-3 rounded-md border border-blue-100">
                        2. Recepción del Vehículo</h3>
                    <div class="flex flex-col gap-4">
                        @if (!empty($p->reception_observations['photo']))
                            <div class="w-full photo-card">
                                <img src="{{ $getPhotoUrl($p->reception_observations['photo']) }}" alt="Recepción">
                            </div>
                        @endif
                        <div class="w-full bg-gray-50 p-4 rounded-lg border border-gray-200 text-sm text-gray-700">
                            <div class="font-bold text-xs text-gray-400 uppercase mb-1">Observaciones:</div>
                            {{ $p->reception_observations['comment'] ?? 'Sin comentario' }}
                        </div>
                    </div>
                </div>
            @endif

            <!-- 3. Instalación -->
            @if ($p->installation_photos)
                <div class="mb-6" style="page-break-inside: avoid;">
                    <h3
                        class="text-sm font-bold text-blue-800 uppercase tracking-wide mb-2 bg-blue-50 py-1 px-3 rounded-md border border-blue-100">
                        3. Estado de la Instalación (Tal cual se encontró)</h3>

                    <div class="photo-grid mb-4">
                        @foreach ($p->installation_photos['photos'] ?? [] as $photo)
                            <div class="photo-card">
                                <img src="{{ $getPhotoUrl($photo) }}" alt="Instalación">
                            </div>
                        @endforeach
                    </div>

                    <div class="bg-gray-50 p-4 rounded-lg border border-gray-200 text-sm text-gray-700">
                        <div class="font-bold text-xs text-gray-400 uppercase mb-1">Comentario sobre la instalación:
                        </div>
                        {{ $p->installation_photos['comment'] ?? 'Sin comentario' }}
                    </div>
                </div>
            @endif

            <!-- 4. Diagnóstico -->
            @if ($p->diagnostic)
                <div class="mb-6" style="page-break-inside: avoid;">
                    <h3
                        class="text-sm font-bold text-blue-800 uppercase tracking-wide mb-2 bg-blue-50 py-1 px-3 rounded-md border border-blue-100">
                        4. Diagnóstico</h3>

                    <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 text-sm text-gray-700">
                        <div class="flex flex-wrap gap-2 mb-3">
                            @foreach ($p->diagnostic['causes'] ?? [] as $cause)
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                    {{ $cause }}
                                </span>
                            @endforeach
                        </div>
                        <div class="font-bold text-xs text-gray-400 uppercase mb-1">Detalle del diagnóstico:</div>
                        {{ $p->diagnostic['comment'] ?? 'N/A' }}
                    </div>
                </div>
            @endif

            <!-- 5. Reemplazo de GPS o SIM (Si fue aprobado) -->
            @if ($ticket->replacement && $ticket->replacement->status === 'approved')
                @php $r = $ticket->replacement; @endphp
                <div class="mb-6" style="page-break-inside: avoid;">
                    <h3
                        class="text-sm font-bold text-purple-800 uppercase tracking-wide mb-2 bg-purple-50 py-1 px-3 rounded-md border border-purple-100">
                        5. Evidencia de Reemplazo Autorizado</h3>
                    <div
                        class="grid grid-cols-2 gap-4 bg-purple-50/50 p-3 rounded-lg border border-purple-100 text-sm mb-3">
                        <div>
                            <span class="block text-[10px] font-bold text-purple-600 uppercase">Motivo</span>
                            <span class="font-semibold">{{ $r->reason }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-purple-600 uppercase">Aprobación</span>
                            <span
                                class="font-semibold">{{ $r->status === 'approved' ? 'Aprobado por ' . $r->approvedBy?->name : strtoupper($r->status) }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-gray-500 uppercase">ID/IMEI Antiguo</span>
                            <span class="font-mono bg-white px-1 py-0.5 rounded border">{{ $r->old_imei }}</span>
                        </div>
                        @if ($r->new_imei)
                            <div>
                                <span class="block text-[10px] font-bold text-emerald-600 uppercase">IMEI/Nuevo ID
                                    Instalado</span>
                                <span class="font-mono bg-white px-1 py-0.5 rounded border">{{ $r->new_imei }}</span>
                            </div>
                        @endif
                    </div>

                    @if (
                        $r->old_imei_visible_photo ||
                            $r->new_imei_visible_photo ||
                            $r->old_iccid_visible_photo ||
                            $r->new_iccid_visible_photo)
                        <div class="photo-grid mt-4">
                            @if ($r->old_imei_visible_photo)
                                <div class="photo-card">
                                    <span
                                        class="block text-[10px] font-bold text-gray-500 mb-1 uppercase text-center">IMEI
                                        Original Retirado</span>
                                    <img src="{{ $getPhotoUrl($r->old_imei_visible_photo) }}">
                                </div>
                            @endif
                            @if ($r->new_imei_visible_photo)
                                <div class="photo-card">
                                    <span
                                        class="block text-[10px] font-bold text-gray-500 mb-1 uppercase text-center">IMEI
                                        Nuevo Visible</span>
                                    <img src="{{ $getPhotoUrl($r->new_imei_visible_photo) }}">
                                </div>
                            @endif
                            @if ($r->old_iccid_visible_photo)
                                <div class="photo-card">
                                    <span
                                        class="block text-[10px] font-bold text-gray-500 mb-1 uppercase text-center">SIM
                                        Original Retirado</span>
                                    <img src="{{ $getPhotoUrl($r->old_iccid_visible_photo) }}">
                                </div>
                            @endif
                            @if ($r->new_iccid_visible_photo)
                                <div class="photo-card">
                                    <span
                                        class="block text-[10px] font-bold text-gray-500 mb-1 uppercase text-center">SIM
                                        Nuevo Registrado</span>
                                    <img src="{{ $getPhotoUrl($r->new_iccid_visible_photo) }}">
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            <!-- 6. Solución -->
            @if ($p->solution)
                <div class="mb-6" style="page-break-inside: avoid;">
                    <h3
                        class="text-sm font-bold text-blue-800 uppercase tracking-wide mb-2 bg-blue-50 py-1 px-3 rounded-md border border-blue-100">
                        <!-- condicion si hay reemplazo aprobado mostrar 6. Solución y Evidencia de Reemplazo Aplicada, si no mostrar 5. Solución Aplicada -->
                        @if ($ticket->replacement && $ticket->replacement->status === 'approved')
                            6. Solución y Evidencia de Reemplazo Aplicada
                    </h3>
                @else
                    5. Solución Aplicada</h3>
            @endif
            <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 text-sm text-gray-700">
                <div class="flex flex-wrap gap-2 mb-3">
                    @foreach ($p->solution['solutions'] ?? [] as $sol)
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            {{ $sol }}
                        </span>
                    @endforeach
                </div>
                <div class="font-bold text-xs text-gray-400 uppercase mb-1">Comentario Técnico:</div>
                {{ $p->solution['comment'] ?? 'N/A' }}
            </div>
        </div>
    @endif

    <!-- 7. Nuevas Conexiones -->
    @if ($p->new_connections)
        <div class="mb-6" style="page-break-inside: avoid;">
            <h3
                class="text-sm font-bold text-blue-800 uppercase tracking-wide mb-2 bg-blue-50 py-1 px-3 rounded-md border border-blue-100">
                <!-- condicion si hay reemplazo aprobado mostrar 6. Solución y Evidencia de Reemplazo Aplicada, si no mostrar 5. Solución Aplicada -->
                @if ($ticket->replacement && $ticket->replacement->status === 'approved')
                    7. Nuevas Conexiones
            </h3>
        @else
            6. Nuevas Conexiones</h3>
    @endif
    @if (!empty($p->new_connections['has_new']) && $p->new_connections['has_new'])
        <p class="text-xs font-bold text-amber-600 mb-4">Sí se realizaron nuevas modificaciones o conexiones
            eléctricas.</p>
        <div class="photo-grid">
            @foreach ($p->new_connections['photos'] ?? [] as $photo)
                <div class="photo-card">
                    <img src="{{ $getPhotoUrl($photo) }}" alt="Nueva Conexión">
                </div>
            @endforeach
        </div>
    @else
        <p class="text-sm font-medium text-gray-500 italic bg-gray-50 px-3 py-2 rounded">No se reportaron nuevas
            modificaciones eléctricas.</p>
    @endif
    </div>
    @endif

    <!-- 8. Finalización -->
    @if ($p->final_photos)
        <div class="mb-6" style="page-break-inside: avoid;">
            <h3
                class="text-sm font-bold text-blue-800 uppercase tracking-wide mb-2 bg-emerald-50 py-1 px-3 rounded-md border border-emerald-100">
                <!-- condicion si hay reemplazo aprobado mostrar 8. Cierre de Instalación Oficial, si no mostrar 7. Cierre de Instalación Oficial -->
                @if ($ticket->replacement && $ticket->replacement->status === 'approved')
                    8. Cierre de Instalación Oficial
            </h3>
        @else
            7. Cierre de Instalación Oficial</h3>
    @endif
    <div class="photo-grid">
        @foreach (['gps_location' => 'Ubicación / Acabado Final', 'dashboard_assembly' => 'Armado de Plásticos', 'final_tachometer' => 'Tacómetro Final'] as $key => $label)
            @if (!empty($p->final_photos[$key]))
                <div class="photo-card">
                    <span class="block text-[10px] font-bold text-gray-500 mb-1 uppercase">{{ $label }}</span>
                    <img src="{{ $getPhotoUrl($p->final_photos[$key]) }}" alt="{{ $label }}">
                </div>
            @endif
        @endforeach
    </div>
    </div>
    @endif

    <!-- 9. Validación Administrativa / Cierre -->
    @php
        // condicion si hay reemplazo aprobado mostrar 9. Validación Administrativa / Cierre, si no mostrar 8. Validación Administrativa / Cierre
        if ($ticket->replacement && $ticket->replacement->status === 'approved') {
            $validationMessage = $ticket->messages
                ->where('is_internal', false)
                ->filter(function ($m) {
                    return str_contains($m->message, 'TICKET VALIDADO Y CERRADO') && !empty($m->attachment_paths);
                })
                ->last();
        } else {
            $validationMessage = $ticket->messages
                ->where('is_internal', false)
                ->filter(function ($m) {
                    return str_contains($m->message, 'TICKET VALIDADO Y CERRADO') && !empty($m->attachment_paths);
                })
                ->last();
        }
    @endphp

    @if ($validationMessage)
        <div class="page flex flex-col pt-8 mt-10"
            style="page-break-before: always; border-top-width: 0; padding-top: 0;">
            <div class="mb-6">
                <!-- condicion si hay reemplazo aprobado mostrar 9. Validación Administrativa / Cierre, si no mostrar 8. Validación Administrativa / Cierre -->
                @if ($ticket->replacement && $ticket->replacement->status === 'approved')
                    <h3
                        class="text-xl font-black text-gray-900 uppercase tracking-widest mb-2 border-b-2 border-green-500 pb-2">
                        Validación Final de Cierre en Plataforma</h3>
                @else
                    <h3
                        class="text-xl font-black text-gray-900 uppercase tracking-widest mb-2 border-b-2 border-green-500 pb-2">
                        Validación Final de Cierre en Plataforma</h3>
                @endif
                <div class="bg-gray-50 border border-gray-200 rounded-xl overflow-hidden mt-4">
                    <div class="p-4 border-b border-gray-200 bg-white">
                        <div class="text-sm font-bold text-gray-800">
                            {{ $validationMessage->user?->name ?? 'Administrador' }}</div>
                        <div class="text-xs text-gray-500">{{ format_date($validationMessage->created_at) }}</div>
                        <div class="mt-2 text-sm text-gray-700 italic">"{{ $validationMessage->message }}"</div>
                    </div>
                    <div class="w-full text-center bg-gray-100 p-4">
                        <img src="{{ $getPhotoUrl($validationMessage->attachment_paths[0]) }}" alt="Validación GPS"
                            class="max-w-full mx-auto shadow-md rounded"
                            style="max-height: 800px; width: auto; object-fit: contain;">
                    </div>
                </div>
            </div>
        </div>
    @endif


    </div>
    @endif

</body>

</html>
