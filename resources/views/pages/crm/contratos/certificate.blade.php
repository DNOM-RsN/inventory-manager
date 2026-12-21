@extends('layouts.app')

@section('content')
    @php
        $installationsPayload = $clientInstallations->map(function ($doc) {
            $modelParts = [];
            if (! empty($doc->document_model)) {
                $modelParts[] = strtoupper(trim($doc->document_model));
            }
            if (! empty($doc->document_year)) {
                $modelParts[] = trim((string) $doc->document_year);
            }

            $installType = 'Localización vehicular y monitoreo GPS.';
            if (! empty($doc->document_cut_type)) {
                $cut = mb_strtolower(trim($doc->document_cut_type), 'UTF-8');
                if (str_contains($cut, 'sin') || str_contains($cut, 'ning')) {
                    $installType = 'Localización vehicular satelital GPS.';
                } else {
                    $installType = 'Localización vehicular y paro de motor.';
                }
            }

            return [
                'id' => (string) $doc->id,
                'folio' => $doc->formatted_folio,
                'technical' => $doc->technical ? $doc->technical->name : 'Sin técnico',
                'brand' => ! empty($doc->document_brand) ? strtoupper(trim($doc->document_brand)) : null,
                'model_year' => count($modelParts) > 0 ? implode(' ', $modelParts) : null,
                'plate' => ! empty($doc->document_plate) ? strtoupper(trim($doc->document_plate)) : null,
                'unit_type' => ! empty($doc->document_type) ? strtoupper(trim($doc->document_type)) : null,
                'gps_brand' => ! empty($doc->document_device_type) ? strtoupper(trim($doc->document_device_type)) : '',
                'gps_model' => ! empty($doc->document_device_model) ? strtoupper(trim($doc->document_device_model)) : null,
                'installation_date' => $doc->created_at ? $doc->created_at->format('d / m / Y') : null,
                'installation_type' => $installType,
            ];
        })->keyBy('id');
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Constancia de Servicio GPS" />
            <div class="flex flex-wrap items-center gap-3">
                @if ($matchedInstallation)
                    <a href="{{ route('installation-documents.show', $matchedInstallation->id) }}"
                        class="inline-flex items-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-medium text-indigo-700 shadow-theme-xs transition-colors hover:bg-indigo-100 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20">
                        <span class="material-symbols-outlined text-[18px]!">assignment</span>
                        Ver Acta Vinculada
                    </a>
                @endif
                <a href="{{ route('crm.contratos.show', $contrato) }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                    <span class="material-symbols-outlined text-[18px]!">arrow_back</span>
                    Volver al Contrato
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-500/30 dark:bg-red-500/10" role="alert">
                <div class="mb-1 flex items-center gap-2 text-sm font-semibold text-red-700 dark:text-red-400">
                    <span class="material-symbols-outlined text-[18px]!">error</span>
                    Ocurrieron errores al generar la constancia:
                </div>
                <ul class="list-disc space-y-0.5 pl-5 text-xs text-red-600 dark:text-red-400">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($statusInfo['is_attention_needed'])
            <div class="flex flex-col gap-3 rounded-xl border p-4 sm:flex-row sm:items-center sm:justify-between {{ $statusInfo['tone'] === 'warning' ? 'border-amber-200 bg-amber-50 dark:border-amber-500/30 dark:bg-amber-500/10' : 'border-red-200 bg-red-50 dark:border-red-500/30 dark:bg-red-500/10' }}">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined mt-0.5 {{ $statusInfo['tone'] === 'warning' ? 'text-amber-600 dark:text-amber-400' : 'text-red-600 dark:text-red-400' }}">warning</span>
                    <div>
                        <p class="text-sm font-bold {{ $statusInfo['tone'] === 'warning' ? 'text-amber-900 dark:text-amber-200' : 'text-red-900 dark:text-red-200' }}">
                            Estado del Contrato: {{ $statusInfo['label'] }}
                        </p>
                        <p class="text-xs {{ $statusInfo['tone'] === 'warning' ? 'text-amber-700 dark:text-amber-300' : 'text-red-700 dark:text-red-300' }}">
                            {{ $statusInfo['message'] }} Tanto el certificado como su enlace QR reflejarán este estado en tiempo real hasta ponerse al día.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('crm.contratos.renew', $contrato) }}"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white shadow-theme-xs hover:bg-emerald-700 transition-colors">
                        <span class="material-symbols-outlined text-[16px]!">autorenew</span>
                        Renovar Plan
                    </a>
                    <a href="{{ route('crm.contratos.show', $contrato) }}"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-bold text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 transition-colors">
                        Ver Pagos
                    </a>
                </div>
            </div>
        @endif

        <x-common.component-card title="Generar Certificado de Instalación y Monitoreo GPS"
            desc="Si existe un acta de instalación del técnico para este vehículo, la constancia se vincula automáticamente; si no existe, se genera únicamente con los datos del contrato.">

            <form action="{{ route('crm.contratos.certificate.render', $contrato) }}" method="POST" target="_blank" class="space-y-6"
                x-data="{
                    installations: @js($installationsPayload),
                    selectedActaId: '{{ old('installation_document_id', $matchedInstallation ? $matchedInstallation->id : '') }}',
                    vehicleBrand: @js(old('vehicle_brand', $defaults['vehicle_brand'])),
                    vehicleModelYear: @js(old('vehicle_model_year', $defaults['vehicle_model_year'])),
                    vehiclePlate: @js(old('vehicle_plate', $defaults['vehicle_plate'])),
                    vehicleVin: @js(old('vehicle_vin', $defaults['vehicle_vin'])),
                    unitType: @js(old('unit_type', $defaults['unit_type'])),
                    gpsBrand: @js(old('gps_brand', $defaults['gps_brand'])),
                    contractGpsBrand: @js($contrato->gpsDevice?->brand ? strtoupper(trim($contrato->gpsDevice->brand)) : ($contrato->gpsDevice?->equipmentModel?->brand ? strtoupper(trim($contrato->gpsDevice->equipmentModel->brand->name)) : '')),
                    gpsModel: @js(old('gps_model', $defaults['gps_model'])),
                    gpsImei: @js(old('gps_imei', $defaults['gps_imei'])),
                    installationDate: @js(old('installation_date', $defaults['installation_date'])),
                    installationType: @js(old('installation_type', $defaults['installation_type'])),
                    applySelectedActa() {
                        const acta = this.installations[this.selectedActaId];
                        if (!acta) {
                            this.gpsBrand = this.contractGpsBrand || '';
                            return;
                        }
                        if (acta.brand) this.vehicleBrand = acta.brand;
                        if (acta.model_year) this.vehicleModelYear = acta.model_year;
                        if (acta.plate) this.vehiclePlate = acta.plate;
                        if (acta.unit_type) this.unitType = acta.unit_type;
                        this.gpsBrand = acta.gps_brand ? acta.gps_brand : (this.contractGpsBrand || '');
                        if (acta.gps_model) this.gpsModel = acta.gps_model;
                        if (acta.installation_date) this.installationDate = acta.installation_date;
                        if (acta.installation_type) this.installationType = acta.installation_type;
                    }
                }">
                @csrf

                <!-- Estado de vinculación con Acta de Instalación -->
                @if ($matchedInstallation)
                    <div class="flex flex-col gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-emerald-500/30 dark:bg-emerald-500/10">
                        <div class="flex items-start gap-3">
                            <span class="material-symbols-outlined mt-0.5 text-emerald-600 dark:text-emerald-400">verified</span>
                            <div>
                                <p class="text-sm font-bold text-emerald-900 dark:text-emerald-200">
                                    Amarrado al Acta de Instalación {{ $matchedInstallation->formatted_folio }}
                                </p>
                                <p class="text-xs text-emerald-700 dark:text-emerald-300">
                                    Técnico: {{ $matchedInstallation->technical?->name ?? 'N/D' }} · Placa: {{ $matchedInstallation->document_plate ? strtoupper($matchedInstallation->document_plate) : 'N/D' }} · GPS: {{ trim(($matchedInstallation->document_device_type ?? '') . ' ' . ($matchedInstallation->document_device_model ?? '')) ?: 'N/D' }}
                                </p>
                            </div>
                        </div>
                        <span class="inline-flex w-fit items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300">
                            Acta Detectada
                        </span>
                    </div>
                @else
                    <div class="flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-amber-500/30 dark:bg-amber-500/10">
                        <div class="flex items-start gap-3">
                            <span class="material-symbols-outlined mt-0.5 text-amber-600 dark:text-amber-400">info</span>
                            <div>
                                <p class="text-sm font-bold text-amber-900 dark:text-amber-200">
                                    Sin Acta de Instalación vinculada
                                </p>
                                <p class="text-xs text-amber-700 dark:text-amber-300">
                                    No se encontró un acta del técnico para este IMEI/placa. La constancia se generará sin amarrarse a ningún acta, usando los datos del contrato.
                                </p>
                            </div>
                        </div>
                        <span class="inline-flex w-fit items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">
                            Solo Contrato
                        </span>
                    </div>
                @endif

                <!-- Selector opcional de Acta -->
                <div>
                    <label for="installation_document_id" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                        Vinculación con Acta de Instalación
                    </label>
                    <div class="relative z-20 bg-transparent">
                        <select name="installation_document_id" id="installation_document_id" x-model="selectedActaId" @change="applySelectedActa()"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                            <option value="" class="bg-white text-gray-800 dark:bg-gray-900 dark:text-white">
                                Sin Acta vinculada (No amarrar — usar solo datos del contrato)
                            </option>
                            @foreach ($clientInstallations as $doc)
                                <option value="{{ $doc->id }}" class="bg-white text-gray-800 dark:bg-gray-900 dark:text-white">
                                    {{ $doc->formatted_folio }} — {{ $doc->document_plate ? strtoupper($doc->document_plate) : 'Sin placa' }} · GPS: {{ trim(($doc->document_device_type ?? '') . ' ' . ($doc->document_device_model ?? '')) ?: 'N/D' }} ({{ $doc->technical?->name ?? 'Sin técnico' }})
                                </option>
                            @endforeach
                        </select>
                        <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-700 dark:text-gray-400">
                            <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                    </div>
                </div>

                <!-- 1. Datos de la Unidad -->
                <div class="space-y-4 border-t border-gray-100 pt-5 dark:border-gray-800">
                    <h4 class="text-sm font-bold uppercase tracking-wider text-gray-800 dark:text-white">1. Datos de la Unidad</h4>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Cliente / Propietario</label>
                            <input type="text" name="client_name" value="{{ old('client_name', $defaults['client_name']) }}" required
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Fecha de Emisión</label>
                            <input type="text" name="issue_date" value="{{ old('issue_date', $defaults['issue_date']) }}" required
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Color</label>
                            <input type="text" name="vehicle_color" value="{{ old('vehicle_color', $defaults['vehicle_color']) }}" placeholder="Ej: NEGRO"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm uppercase text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Marca</label>
                            <input type="text" name="vehicle_brand" x-model="vehicleBrand" placeholder="Ej: HONDA"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm uppercase text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Modelo / Año</label>
                            <input type="text" name="vehicle_model_year" x-model="vehicleModelYear" placeholder="Ej: CRV 2017"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm uppercase text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Placas / Patente</label>
                            <input type="text" name="vehicle_plate" x-model="vehiclePlate"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm uppercase text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">VIN / Serie (Chasis)</label>
                            <input type="text" name="vehicle_vin" x-model="vehicleVin"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm font-mono uppercase text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipo de Unidad</label>
                            <input type="text" name="unit_type" x-model="unitType" placeholder="Ej: CAMIONETA / PICKUP / TURISMO"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm uppercase text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                    </div>
                </div>

                <!-- 2. Datos del Sistema GPS -->
                <div class="space-y-4 border-t border-gray-100 pt-5 dark:border-gray-800">
                    <h4 class="text-sm font-bold uppercase tracking-wider text-gray-800 dark:text-white">2. Datos del Sistema GPS</h4>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Fabricante / Marca GPS</label>
                            <input type="text" name="gps_brand" x-model="gpsBrand" placeholder="Ej: TELTONIKA, JIMI IOT"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm uppercase text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Modelo del GPS</label>
                            <input type="text" name="gps_model" x-model="gpsModel"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm uppercase text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Número de Serie / IMEI</label>
                            <input type="text" name="gps_imei" x-model="gpsImei"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 font-mono text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Fecha de Instalación</label>
                            <input type="text" name="installation_date" x-model="installationDate"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Plataforma de Monitoreo</label>
                            <input type="text" name="platform_domain" value="{{ old('platform_domain', $defaults['platform_domain']) }}"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Estado</label>
                            <input type="text" name="service_status" value="{{ old('service_status', $defaults['service_status']) }}"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm uppercase text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Vigencia del Servicio</label>
                            <input type="text" name="service_validity" value="{{ old('service_validity', $defaults['service_validity']) }}"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipo de Instalación</label>
                            <input type="text" name="installation_type" x-model="installationType"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                    </div>
                </div>

                <!-- 3. Constancia y Código QR -->
                <div class="space-y-4 border-t border-gray-100 pt-5 dark:border-gray-800">
                    <h4 class="text-sm font-bold uppercase tracking-wider text-gray-800 dark:text-white">3. Constancia y Código QR</h4>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Texto de Constancia</label>
                        <textarea name="constancy_text" rows="3"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">{{ old('constancy_text', $defaults['constancy_text']) }}</textarea>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Dirección en Pie de Página</label>
                            <input type="text" name="footer_address" value="{{ old('footer_address', $defaults['footer_address']) }}"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Teléfono Soporte</label>
                            <input type="text" name="footer_phone_one" value="{{ old('footer_phone_one', $defaults['footer_phone_one']) }}"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                    </div>
                    <div class="flex items-center gap-2 rounded-lg border border-dashed border-gray-200 bg-gray-50 p-3 text-xs text-gray-600 dark:border-gray-700 dark:bg-gray-900/50 dark:text-gray-400">
                        <span class="material-symbols-outlined text-[18px]! text-brand-500">qr_code_2</span>
                        <span>El certificado incluye el logo de <strong>FUELCHECK</strong> y un <strong>código QR con enlace directo al certificado en nuestro sistema</strong>, mostrando en tiempo real si el servicio está activo, vencido, suspendido o cancelado.</span>
                    </div>
                </div>

                <!-- Botones -->
                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-100 pt-6 dark:border-gray-800">
                    <a href="{{ route('crm.contratos.show', $contrato) }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                        Cancelar
                    </a>
                    <button type="submit" name="output" value="print"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-brand-200 bg-brand-50 px-5 py-2.5 text-sm font-medium text-brand-700 shadow-theme-xs transition-colors hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 dark:hover:bg-brand-500/25">
                        <span class="material-symbols-outlined text-[18px]!">print</span>
                        Vista Imprimible
                    </button>
                    <button type="submit" name="output" value="pdf"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white shadow-theme-xs transition-colors hover:bg-brand-600 focus:outline-hidden focus:ring-3 focus:ring-brand-500/20">
                        <span class="material-symbols-outlined text-[18px]!">picture_as_pdf</span>
                        Descargar PDF
                    </button>
                </div>
            </form>
        </x-common.component-card>
    </div>
@endsection
