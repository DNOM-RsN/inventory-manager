<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ app_favicon_url() }}">
    <link rel="shortcut icon" href="{{ app_favicon_url() }}">
    <title>Estado de Certificado GPS - {{ $statusInfo['label'] }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 24px 16px;
            background: #f1f5f9;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .card {
            width: 100%;
            max-width: 560px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 32px 28px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            text-align: center;
        }

        .brand {
            font-weight: 800;
            font-size: 20px;
            color: #0f172a;
            letter-spacing: 0.6px;
            margin-bottom: 20px;
        }

        .brand span.accent {
            color: #f59e0b;
        }

        .brand span.sub {
            display: block;
            font-size: 8.5px;
            color: #64748b;
            letter-spacing: 2.5px;
            margin-top: 2px;
        }

        .badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-bottom: 14px;
        }

        .badge.danger {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .badge.warning {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        h1 {
            font-size: 22px;
            font-weight: 800;
            color: #0f3a60;
            margin: 0 0 10px 0;
        }

        .message {
            font-size: 13px;
            color: #475569;
            line-height: 1.55;
            margin: 0 0 22px 0;
        }

        .details {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 22px;
            text-align: left;
            font-size: 12px;
        }

        .details td {
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
        }

        .details td.label {
            width: 38%;
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10.5px;
        }

        .details td.value {
            color: #0f172a;
            font-weight: 600;
        }

        .footer {
            border-top: 1px solid #e2e8f0;
            padding-top: 14px;
            font-size: 11px;
            color: #64748b;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    @php
        $logoPath = app_setting('app_logo');
        if (empty($logoPath)) {
            $logoPath = app_setting('login_logo');
        }
        if (empty($logoPath)) {
            $logoPath = 'images/logo/pwa-512x512.png';
        }
        $fullLogo = public_path(ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $logoPath), DIRECTORY_SEPARATOR));
        $hasLogo = ! empty($logoPath) && file_exists($fullLogo) && ! is_dir($fullLogo);

        if ($statusInfo['label'] === 'VENCIDO') {
            $headline = 'Certificado Vencido';
            $badgeText = 'SERVICIO VENCIDO · NO ACTIVO';
        } elseif ($statusInfo['label'] === 'SUSPENDIDO') {
            $headline = 'Certificado No Activo';
            $badgeText = 'SERVICIO SUSPENDIDO · NO ACTIVO';
        } else {
            $headline = 'Certificado Cancelado';
            $badgeText = 'SERVICIO CANCELADO · NO ACTIVO';
        }
    @endphp

    <div class="card">
        @if ($hasLogo)
            <div style="margin-bottom: 18px;">
                <img src="{{ asset($logoPath) }}" alt="FUELCHECK" style="max-height: 46px; width: auto;">
            </div>
        @else
            <div class="brand">
                FUEL<span class="accent">CHECK</span>
                <span class="sub">GPS SOLUTIONS</span>
            </div>
        @endif

        <span class="badge {{ $statusInfo['tone'] }}">{{ $badgeText }}</span>

        <h1>{{ $headline }}</h1>

        <p class="message">
            {{ $statusInfo['message'] }} Por el momento este certificado de monitoreo GPS no se encuentra activo.
        </p>

        <table class="details">
            <tr>
                <td class="label">Titular</td>
                <td class="value">{{ $certificate['client_name'] }}</td>
            </tr>
            <tr>
                <td class="label">Placas / Unidad</td>
                <td class="value">{{ $certificate['vehicle_plate'] }} — {{ $certificate['vehicle_brand'] }} {{ $certificate['vehicle_model_year'] }}</td>
            </tr>
            <tr>
                <td class="label">IMEI GPS</td>
                <td class="value">{{ $certificate['gps_imei'] }}</td>
            </tr>
            @if (isset($installation) && $installation)
                <tr>
                    <td class="label">Acta de Instalación</td>
                    <td class="value">{{ $installation->formatted_folio }}</td>
                </tr>
            @endif
            <tr>
                <td class="label">Estado Actual</td>
                <td class="value" style="color: {{ $statusInfo['tone'] === 'warning' ? '#b45309' : '#b91c1c' }}; font-weight: 800;">
                    NO ACTIVO ({{ $statusInfo['label'] }})
                </td>
            </tr>
        </table>

        <div class="footer">
            Para reactivar o validar su servicio comuníquese con <strong>FUELCHECK</strong>:<br>
            Tel: <strong>{{ $certificate['footer_phone_one'] }}</strong> · {{ $certificate['footer_email'] }}
        </div>
    </div>
</body>
</html>
