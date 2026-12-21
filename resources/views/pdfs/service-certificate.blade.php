<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @if (! $isPdf)
        <link rel="icon" href="{{ app_favicon_url() }}">
        <link rel="shortcut icon" href="{{ app_favicon_url() }}">
    @endif
    <title>Certificado de Instalación y Monitoreo GPS - {{ $certificate['vehicle_plate'] }}</title>
    <style>
        @page {
            size: letter portrait;
            margin: 10mm 14mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 0;
            color: #1e293b;
            font-size: 11px;
            line-height: 1.45;
            background: {{ $isPdf ? '#ffffff' : '#f1f5f9' }};
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .page {
            width: {{ $isPdf ? '100%' : '216mm' }};
            max-width: 100%;
            margin: {{ $isPdf ? '0' : '12mm auto' }};
            padding: 0;
            background: #ffffff;
            {{ $isPdf ? '' : 'box-shadow: 0 10px 30px rgba(15, 23, 42, 0.12); min-height: 279mm;' }}
            position: relative;
        }

        .page-content {
            padding: {{ $isPdf ? '0' : '8mm 14mm 10mm 14mm' }};
        }

        .letterhead-top-bar {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
            margin-bottom: {{ $isPdf ? '10px' : '0' }};
        }

        .letterhead-top-bar td,
        .letterhead-bottom-bar td,
        .header-accent-rule td {
            padding: 0;
            font-size: 0;
            line-height: 0;
        }

        .letterhead-top-bar td.top-primary {
            height: 7px;
            background-color: #0f172a;
        }

        .letterhead-top-bar td.top-gold {
            height: 4px;
            background-color: #f59e0b;
            width: 64%;
        }

        .letterhead-top-bar td.top-navy {
            height: 4px;
            background-color: #0f3a60;
            width: 36%;
        }

        .letterhead-top-bar td.top-step-clear {
            height: 2px;
            background-color: #ffffff;
            width: 82%;
        }

        .letterhead-top-bar td.top-step-gold {
            height: 2px;
            background-color: #f59e0b;
            width: 18%;
        }

        .letterhead-bottom-bar {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
            margin-top: {{ $isPdf ? '8px' : '0' }};
        }

        .letterhead-bottom-bar td.bot-gold {
            height: 3px;
            background-color: #f59e0b;
            width: 36%;
        }

        .letterhead-bottom-bar td.bot-navy {
            height: 3px;
            background-color: #0f3a60;
            width: 64%;
        }

        .letterhead-bottom-bar td.bot-primary {
            height: 6px;
            background-color: #0f172a;
        }

        .status-banner {
            margin: 0 0 12px 0;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 10.5px;
            font-weight: 700;
            border: 1px solid #cbd5e1;
        }

        .status-banner.success {
            background-color: #ecfdf5;
            border-color: #a7f3d0;
            color: #065f46;
        }

        .status-banner.warning {
            background-color: #fffbeb;
            border-color: #fde68a;
            color: #92400e;
        }

        .status-banner.danger {
            background-color: #fef2f2;
            border-color: #fecaca;
            color: #991b1b;
        }

        .status-text-success {
            color: #065f46;
            font-weight: 800;
        }

        .status-text-warning {
            color: #b45309;
            font-weight: 800;
        }

        .status-text-danger {
            color: #b91c1c;
            font-weight: 800;
        }

        @media screen and (max-width: 768px) {
            .page {
                margin: 0;
                padding: 0;
                min-height: auto;
                box-shadow: none;
            }
            .page-content {
                padding: 16px;
            }
            .no-print {
                position: static;
                margin: 12px 16px 0 16px;
                justify-content: flex-end;
            }
        }

        .no-print {
            position: fixed;
            top: 18px;
            right: 18px;
            z-index: 100;
            display: flex;
            gap: 10px;
        }

        .action-btn {
            border: none;
            border-radius: 8px;
            padding: 10px 18px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.12);
        }

        .btn-print {
            background: #0f3a60;
            color: #ffffff;
        }

        .btn-pdf {
            background: #059669;
            color: #ffffff;
        }

        .btn-back {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }

        @media print {
            body {
                background: #ffffff;
            }
            .page {
                width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
                min-height: auto;
            }
            .page-content {
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0;
        }

        .header-brand-cell {
            width: 100%;
            text-align: left;
            vertical-align: middle;
            padding: 4px 0 10px 0;
        }

        .header-accent-rule {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
            margin-bottom: 14px;
        }

        .header-accent-rule td.rule-gold {
            height: 3px;
            background-color: #f59e0b;
            width: 28%;
        }

        .header-accent-rule td.rule-navy {
            height: 3px;
            background-color: #0f3a60;
            width: 72%;
        }

        .brand-fuelcheck {
            font-weight: 800;
            font-size: 24px;
            color: #0f172a;
            letter-spacing: 0.6px;
            line-height: 1.05;
        }

        .brand-fuelcheck span.accent {
            color: #f59e0b;
        }

        .brand-fuelcheck span.sub {
            display: block;
            font-size: 9px;
            color: #475569;
            letter-spacing: 2.5px;
            margin-top: 3px;
        }

        .main-title {
            text-align: center;
            font-size: 16.5px;
            font-weight: 800;
            color: #0f3a60;
            margin: 4px 0 8px 0;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .subtitle {
            font-size: 11.5px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 6px 0;
        }

        .intro {
            font-size: 10.5px;
            color: #1e293b;
            margin: 0 0 11px 0;
            text-align: justify;
            line-height: 1.45;
        }

        .acta-badge {
            text-align: right;
            font-size: 9.5px;
            color: #475569;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 11px;
        }

        .data-table th.section-header {
            background-color: #0f3a60;
            color: #ffffff;
            text-align: left;
            padding: 7px 10px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            border: 1px solid #0f3a60;
        }

        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 9px;
            vertical-align: middle;
            font-size: 10.5px;
        }

        .data-table td.label {
            width: 18%;
            background-color: #f1f5f9;
            color: #334155;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 9.5px;
            letter-spacing: 0.2px;
        }

        .data-table td.value {
            width: 32%;
            background-color: #ffffff;
            color: #0f172a;
            font-weight: 500;
        }

        .data-table td.constancy-cell {
            background-color: #ffffff;
            padding: 10px 12px;
            font-size: 10.5px;
            line-height: 1.5;
            text-align: justify;
            color: #1e293b;
        }

        .qr-verification-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            margin-bottom: 10px;
        }

        .qr-verification-table td {
            padding: 6px 0;
            vertical-align: middle;
        }

        .qr-heading {
            font-size: 11px;
            font-weight: 700;
            color: #0f3a60;
            margin: 0 0 4px 0;
        }

        .qr-text {
            font-size: 10.5px;
            color: #1e293b;
            line-height: 1.5;
            margin: 0 0 4px 0;
        }

        .qr-subtext {
            font-size: 9.5px;
            color: #475569;
            margin: 0;
        }

        .disclaimer {
            text-align: center;
            font-size: 9px;
            color: #64748b;
            margin: 10px 10px 12px 10px;
            line-height: 1.4;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
            background-color: #f8fafc;
            border-top: 2px solid #0f3a60;
            border-bottom: 1px solid #e2e8f0;
            margin-top: 8px;
        }

        .footer-table td {
            padding: 9px 12px;
            font-size: 9.5px;
            color: #1e293b;
            vertical-align: top;
            line-height: 1.5;
        }

        .footer-right {
            text-align: right;
        }
    </style>
</head>
<body>
    @php
        $resolveLogoSrc = function (?string $relativePath) use ($isPdf) {
            if (empty($relativePath)) {
                return null;
            }
            $fullPath = public_path(ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath), DIRECTORY_SEPARATOR));
            if (! file_exists($fullPath) || is_dir($fullPath)) {
                return null;
            }
            $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
            if ($isPdf && $ext === 'svg') {
                return null;
            }
            if ($isPdf) {
                $mime = $ext === 'jpg' || $ext === 'jpeg' ? 'image/jpeg' : 'image/png';
                return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($fullPath));
            }
            return asset($relativePath);
        };

        $fuelcheckLogo = $resolveLogoSrc(app_setting('app_logo'))
            ?: $resolveLogoSrc(app_setting('login_logo'))
            ?: $resolveLogoSrc('images/logo/pwa-512x512.png');
    @endphp

    @php
        $isVerificationView = isset($isVerification) && $isVerification === true;
        $statusTone = isset($statusInfo['tone']) ? $statusInfo['tone'] : 'success';
    @endphp

    @if (! $isPdf)
        <div class="no-print">
            @if ($installation && ! empty($publicActaUrl))
                <a href="{{ $publicActaUrl }}" target="_blank" class="action-btn btn-back">
                    Mostrar Acta de Instalación
                </a>
            @endif
            @if (! $isVerificationView)
                <a href="{{ route('crm.contratos.certificate', $contrato) }}" class="action-btn btn-back">
                    ← Editar Datos
                </a>
                <form action="{{ route('crm.contratos.certificate.render', $contrato) }}" method="POST" style="display: inline;">
                    @csrf
                    @if ($installation)
                        <input type="hidden" name="installation_document_id" value="{{ $installation->id }}">
                    @endif
                    <input type="hidden" name="output" value="pdf">
                    @foreach ($certificate as $field => $val)
                        <input type="hidden" name="{{ $field }}" value="{{ $val }}">
                    @endforeach
                    <button type="submit" class="action-btn btn-pdf">
                        Descargar PDF
                    </button>
                </form>
            @endif
            <button type="button" onclick="window.print()" class="action-btn btn-print">
                Imprimir / Guardar PDF
            </button>
        </div>
    @endif

    <div class="page">
        <!-- Cinta superior de membretado -->
        <table class="letterhead-top-bar">
            <tr>
                <td colspan="2" class="top-primary"></td>
            </tr>
            <tr>
                <td class="top-gold"></td>
                <td class="top-navy"></td>
            </tr>
        </table>
        <table class="letterhead-top-bar" style="margin-bottom: {{ $isPdf ? '8px' : '0' }};">
            <tr>
                <td class="top-step-clear"></td>
                <td class="top-step-gold"></td>
            </tr>
        </table>

        <div class="page-content">
        <!-- Membrete oficial FUELCHECK -->
        <table class="header-table">
            <tr>
                <td class="header-brand-cell">
                    @if ($fuelcheckLogo)
                        <img src="{{ $fuelcheckLogo }}" alt="FUELCHECK GPS Solutions" style="height: 78px; max-width: 260px; width: auto; display: block;">
                    @else
                        <div class="brand-fuelcheck">
                            FUEL<span class="accent">CHECK</span>
                            <span class="sub">GPS SOLUTIONS · RASTREO SATELITAL</span>
                        </div>
                    @endif
                </td>
            </tr>
        </table>
        <table class="header-accent-rule">
            <tr>
                <td class="rule-gold"></td>
                <td class="rule-navy"></td>
            </tr>
        </table>

        <h1 class="main-title">CERTIFICADO DE INSTALACIÓN Y MONITOREO GPS</h1>

        <p class="subtitle">Constancia de equipamiento y servicio de localización vehicular</p>

        <p class="intro">{{ $certificate['intro_text'] }}</p>

        <!-- 1. DATOS DE LA UNIDAD -->
        <table class="data-table">
            <thead>
                <tr>
                    <th colspan="4" class="section-header">1. DATOS DE LA UNIDAD</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="label">CLIENTE / PROPIETARIO</td>
                    <td class="value">{{ $certificate['client_name'] }}</td>
                    <td class="label">FECHA DE EMISIÓN</td>
                    <td class="value">{{ $certificate['issue_date'] }}</td>
                </tr>
                <tr>
                    <td class="label">MARCA</td>
                    <td class="value">{{ $certificate['vehicle_brand'] }}</td>
                    <td class="label">MODELO / AÑO</td>
                    <td class="value">{{ $certificate['vehicle_model_year'] }}</td>
                </tr>
                <tr>
                    <td class="label">PLACAS / PATENTE</td>
                    <td class="value">{{ $certificate['vehicle_plate'] }}</td>
                    <td class="label">VIN / SERIE</td>
                    <td class="value">{{ $certificate['vehicle_vin'] }}</td>
                </tr>
                <tr>
                    <td class="label">TIPO DE UNIDAD</td>
                    <td class="value">{{ $certificate['unit_type'] }}</td>
                    <td class="label">COLOR</td>
                    <td class="value">{{ $certificate['vehicle_color'] }}</td>
                </tr>
            </tbody>
        </table>

        <!-- 2. DATOS DEL SISTEMA GPS -->
        <table class="data-table">
            <thead>
                <tr>
                    <th colspan="4" class="section-header">2. DATOS DEL SISTEMA GPS</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="label">FABRICANTE / MARCA</td>
                    <td class="value">{{ $certificate['gps_brand'] }}</td>
                    <td class="label">MODELO DEL GPS</td>
                    <td class="value">{{ $certificate['gps_model'] }}</td>
                </tr>
                <tr>
                    <td class="label">NÚMERO DE SERIE / IMEI</td>
                    <td class="value">{{ $certificate['gps_imei'] }}</td>
                    <td class="label">FECHA DE INSTALACIÓN</td>
                    <td class="value">{{ $certificate['installation_date'] }}</td>
                </tr>
                <tr>
                    <td class="label">PLATAFORMA DE MONITOREO</td>
                    <td class="value">{{ $certificate['platform_domain'] }}</td>
                    <td class="label">ESTADO</td>
                    <td class="value status-text-{{ $statusTone }}">{{ $certificate['service_status'] }}</td>
                </tr>
                <tr>
                    <td class="label">VIGENCIA DEL SERVICIO</td>
                    <td class="value">{{ $certificate['service_validity'] }}</td>
                    <td class="label">TIPO DE INSTALACIÓN</td>
                    <td class="value">{{ $certificate['installation_type'] }}</td>
                </tr>
                @if ($installation)
                    <tr>
                        <td class="label">ACTA DE INSTALACIÓN</td>
                        <td class="value">{{ $installation->formatted_folio }}</td>
                        <td class="label">TÉCNICO INSTALADOR</td>
                        <td class="value">{{ $installation->technical ? mb_strtoupper($installation->technical->name, 'UTF-8') : 'N/A' }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <!-- 3. CONSTANCIA -->
        <table class="data-table">
            <thead>
                <tr>
                    <th class="section-header">3. CONSTANCIA</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="constancy-cell">{{ $certificate['constancy_text'] }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Validación por QR (en lugar de firmas) -->
        <table class="qr-verification-table">
            <tr>
                <td style="width: 115px; text-align: left;">
                    <a href="{{ $verificationUrl }}" target="_blank" title="Abrir certificado en el sistema">
                        <img src="{{ $qrDataUri }}" alt="Código QR del Certificado" style="width: 102px; height: 102px; border: 1px solid #cbd5e1; background: #ffffff; padding: 3px;">
                    </a>
                </td>
                <td style="padding-left: 14px;">
                    <p class="qr-heading">Validación del Certificado</p>
                    <p class="qr-text">
                        Escanee este código QR para consultar este certificado directamente en el sistema de <strong>FUELCHECK</strong> y verificar la vigencia actual del servicio de <strong>{{ $certificate['client_name'] }}</strong> (placas <strong>{{ $certificate['vehicle_plate'] }}</strong>).
                    </p>
                    <p class="qr-subtext">
                        Fecha de emisión: {{ $certificate['issue_date'] }}<br>
                        Enlace de consulta: <a href="{{ $verificationUrl }}" target="_blank" style="color: #0f3a60; text-decoration: underline; word-break: break-all;">{{ $verificationUrl }}</a>
                    </p>
                </td>
            </tr>
        </table>

        <p class="disclaimer">
            Este certificado acredita la instalación y asociación del dispositivo GPS a la unidad indicada. La continuidad del monitoreo y las funciones disponibles estarán sujetas a la vigencia y condiciones del servicio contratado.
        </p>

        <table class="footer-table">
            <tr>
                <td style="width: 55%;">
                    <strong>SOPORTE WEB · FUELCHECK</strong><br>
                    {{ $certificate['footer_address'] }}
                </td>
                <td class="footer-right" style="width: 45%;">
                    <strong>Tel:</strong> {{ $certificate['footer_phone_one'] }}<br>
                    <strong>{{ $certificate['footer_email'] }}</strong><br>
                    @if (! empty($certificate['footer_email_two']))
                        <strong>{{ $certificate['footer_email_two'] }}</strong>
                    @endif
                </td>
            </tr>
        </table>
        </div>

        <table class="letterhead-bottom-bar">
            <tr>
                <td class="bot-gold"></td>
                <td class="bot-navy"></td>
            </tr>
            <tr>
                <td colspan="2" class="bot-primary"></td>
            </tr>
        </table>
    </div>
</body>
</html>
