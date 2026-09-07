<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acta de Instalación {{ $installation->formatted_folio }}</title>
    <style>
        @page {
            margin: 120px 40px 100px 40px; /* Increased bottom margin */
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 13px;
            color: #1f2937;
            margin: 0;
            padding: 0;
        }
        header {
            position: fixed;
            top: -100px;
            left: 0;
            right: 0;
            height: 70px;
            border-bottom: 4px solid #eab308;
            padding-bottom: 15px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: bottom;
            border: none;
            padding: 0;
            background: transparent;
        }
        .header-logo {
            font-size: 28px;
            font-weight: 800;
            color: #111827;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .header-logo span {
            color: #eab308;
        }
        .header-info {
            text-align: right;
            font-size: 12px;
            color: #4b5563;
            line-height: 1.4;
        }
        .header-title {
            font-size: 18px;
            font-weight: 700;
            color: #111827;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        footer {
            position: fixed;
            bottom: -70px;
            left: 0;
            right: 0;
            height: 40px;
            border-top: 2px solid #eab308;
            text-align: center;
            line-height: 40px;
            font-size: 11px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .section {
            margin-bottom: 30px;
            page-break-inside: avoid;
        }
        .section-title {
            background-color: #fef3c7;
            color: #92400e;
            padding: 10px 14px;
            font-weight: bold;
            font-size: 15px;
            border-left: 5px solid #eab308;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table th, table td {
            padding: 12px 14px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        table th {
            font-weight: 600;
            width: 35%;
            color: #374151;
            background-color: #fdfbf7;
        }
        table tr:nth-child(even) td {
            background-color: #f9fafb;
        }
        .photos-grid {
            width: 100%;
        }
        .photo-item {
            width: 96%;
            display: block;
            margin: 0 auto 30px auto;
            text-align: center;
            vertical-align: top;
            border: 2px solid #eab308;
            padding: 10px; /* Margen interior pedido */
            box-sizing: border-box;
            background-color: #fff;
            overflow: hidden;
            border-radius: 6px;
        }
        .photo-image-wrapper {
            height: 220px;
            line-height: 220px;
            width: 100%;
            text-align: center;
            background-color: #f3f4f6;
        }
        .photo-item img {
            max-width: 100%;
            max-height: 220px;
            vertical-align: middle;
        }
        .photo-label {
            font-size: 12px;
            padding: 10px 5px;
            margin-top: 10px;
            font-weight: bold;
            word-wrap: break-word;
            background-color: #eab308;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>

    <header>
        <table class="header-table">
            <tr>
                <td style="width: 50%;">
                    <div class="header-logo">{{ $appName }}<span>.</span></div>
                </td>
                <td style="width: 50%;" class="header-info">
                    <div class="header-title">Acta de Instalación</div>
                    Folio: <strong>{{ $installation->formatted_folio }}</strong><br>
                    Fecha: {{ $installation->created_at->format('d/m/Y H:i') }}
                </td>
            </tr>
        </table>
    </header>

    <footer>
        {{ $appName }} - Documento Oficial de Instalación
    </footer>

    <main>

    <div class="section">
        <div class="section-title">Datos Generales</div>
        <table>
            <tr>
                <th>Cliente</th>
                <td>{{ $installation->client->name ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Técnico</th>
                <td>{{ $installation->technical->name ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Tipo de Trabajo</th>
                <td>
                    {{ $installation->document_work_type === 'new_installation' ? 'Nueva Instalación' : ($installation->document_work_type === 'migration' ? 'Migración' : 'Sensores') }}
                </td>
            </tr>
        </table>
    </div>

    @if($installation->document_work_type !== 'sensores')
    <div class="section">
        <div class="section-title">Datos del Vehículo</div>
        <table>
            <tr>
                <th>Marca / Modelo / Año</th>
                <td>{{ $installation->document_brand }} {{ $installation->document_model }} ({{ $installation->document_year }})</td>
            </tr>
            <tr>
                <th>Placa</th>
                <td>{{ $installation->document_plate }}</td>
            </tr>
            <tr>
                <th>Alias</th>
                <td>{{ $installation->document_name_alias_text }}</td>
            </tr>
            <tr>
                <th>Tipo de Vehículo</th>
                <td>{{ $installation->document_type }}</td>
            </tr>
        </table>
    </div>
    @endif

    <div class="section">
        <div class="section-title">Datos del Dispositivo y Técnicos</div>
        <table>
            <tr>
                <th>Dispositivo GPS</th>
                <td>{{ $installation->document_device_type }} - {{ $installation->document_device_model }}</td>
            </tr>
            <tr>
                <th>IMEI Registrado</th>
                <td>{{ $installation->document_imei_written ?: 'No capturado' }}</td>
            </tr>
            <tr>
                <th>ICCID Registrado</th>
                <td>{{ $installation->document_iccid_written ?: 'No capturado' }}</td>
            </tr>
            <tr>
                <th>Corte de Motor</th>
                <td>
                    {{ match($installation->document_cut_type) {
                        'start' => 'Arranque',
                        'ignition' => 'Ignición',
                        'pedal' => 'Pedal',
                        'push_button' => 'Botón de encendido',
                        'bomba' => 'Bomba',
                        default => 'No especificado'
                    } }}
                    @if($installation->document_cut_location)
                        ({{ $installation->document_cut_location }})
                    @endif
                </td>
            </tr>
            <tr>
                <th>Estado Tablero (Tacómetro)</th>
                <td>{{ $installation->document_status_tachometer === 'functional' ? 'Funcional' : 'No Funcional' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Observaciones Generales</div>
        <p>{{ $installation->document_observation_general ?: 'Sin observaciones.' }}</p>
    </div>

    <div class="page-break"></div>

    <div class="section">
        <div class="section-title">GPS e ICCID</div>
        <div class="photos-grid">
            @php
                $gpsPhotos = [
                    'Dispositivo GPS' => $installation->document_devicegps_photo,
                ];
            @endphp
            @foreach($gpsPhotos as $label => $path)
                @if($path && file_exists(public_path($path)))
                <div class="photo-item">
                    <div class="photo-image-wrapper">
                        <img src="{{ public_path($path) }}" alt="{{ $label }}">
                    </div>
                    <div class="photo-label">{{ $label }}</div>
                </div>
                @endif
            @endforeach
        </div>
    </div>

    <div class="section">
        <div class="section-title">Antes de Instalación</div>
        <div class="photos-grid">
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
            @endphp
            @foreach($antesPhotos as $label => $path)
                @if($path && file_exists(public_path($path)))
                <div class="photo-item">
                    <div class="photo-image-wrapper">
                        <img src="{{ public_path($path) }}" alt="{{ $label }}">
                    </div>
                    <div class="photo-label">{{ $label }}</div>
                </div>
                @endif
            @endforeach
        </div>
    </div>

    <div class="page-break"></div>

    <div class="section">
        <div class="section-title">Ubicación de GPS / Corte de Motor</div>
        <div class="photos-grid">
            @php
                $ubicacionPhotos = [
                    'Corte de Motor' => $installation->document_cut_location_photo,
                ];
            @endphp
            @foreach($ubicacionPhotos as $label => $path)
                @if($path && file_exists(public_path($path)))
                <div class="photo-item">
                    <div class="photo-image-wrapper">
                        <img src="{{ public_path($path) }}" alt="{{ $label }}">
                    </div>
                    <div class="photo-label">{{ $label }}</div>
                </div>
                @endif
            @endforeach
        </div>
    </div>

    <div class="section">
        <div class="section-title">Después de Instalación</div>
        <div class="photos-grid">
            @php
                $despuesPhotos = [
                    'Final Frontal' => $installation->document_final_vehicle_front,
                    'Final Trasero' => $installation->document_final_vehicle_rear,
                    'Final Derecho' => $installation->document_final_vehicle_right,
                    'Final Izquierdo' => $installation->document_final_vehicle_left,
                    'Final Cabina' => $installation->document_final_vehicle_cabin,
                    'Final Tablero' => $installation->document_final_vehicle_tachometer,
                ];
            @endphp
            @foreach($despuesPhotos as $label => $path)
                @if($path && file_exists(public_path($path)))
                <div class="photo-item">
                    <div class="photo-image-wrapper">
                        <img src="{{ public_path($path) }}" alt="{{ $label }}">
                    </div>
                    <div class="photo-label">{{ $label }}</div>
                </div>
                @endif
            @endforeach
        </div>
    </div>

    @if($installation->sensors && $installation->sensors->count() > 0)
    <div class="page-break"></div>
    <div class="section">
        <div class="section-title">Sensores Instalados</div>
        <div class="photos-grid">
            @foreach($installation->sensors as $sensor)
                @if($sensor->photo_path && file_exists(public_path($sensor->photo_path)))
                <div class="photo-item">
                    <div class="photo-image-wrapper">
                        <img src="{{ public_path($sensor->photo_path) }}" alt="Sensor">
                    </div>
                    <div class="photo-label">Sensor: {{ $sensor->sensor_type }}</div>
                </div>
                @endif
            @endforeach
        </div>
    </div>
    @endif

    </main>
</body>
</html>
