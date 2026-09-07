@extends('layouts.app')

@section('content')
    <div class="space-y-6">

        {{-- Header --}}
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                    Documento de Instalación
                </h2>
                <nav>
                    <ol class="flex items-center gap-1.5">
                        <li>
                            <a class="inline-flex items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400 hover:text-brand-600"
                                href="{{ url('/') }}">
                                Home
                                <svg class="stroke-current" width="17" height="16" viewBox="0 0 17 16" fill="none"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path d="M6.0765 12.667L10.2432 8.50033L6.0765 4.33366" stroke=""
                                        stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </a>
                        </li>
                        <li class="text-sm text-gray-800 dark:text-white/90">
                            Documento de Instalación
                        </li>
                    </ol>
                </nav>
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Crear un nuevo documento de instalación para registrar un nuevo dispositivo.
            </p>
        </div>

        {{-- Formulario Principal --}}
        <form action="{{ route('tecnico-portal.installation.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            {{-- PASO 1: REGISTRO DE CLIENTE Y TIPO DE TRABAJO --}}
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3" x-data="{ isNewClient: false }">
                <div class="px-5 py-4 sm:px-6 sm:py-5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        1. Información Principal
                    </h3>
                    <label class="flex cursor-pointer select-none items-center gap-3 p-2 border border-gray-200 rounded-lg dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                        <div class="relative">
                            <input type="checkbox" name="is_new_client" value="1" class="sr-only" x-model="isNewClient" />
                            <div class="block h-6 w-11 rounded-full" :class="isNewClient ? 'bg-brand-500 dark:bg-brand-500' : 'bg-gray-200 dark:bg-white/10'"></div>
                            <div :class="isNewClient ? 'translate-x-full' : 'translate-x-0'" class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200 ease-in-out"></div>
                        </div>
                        <div>
                            <span class="block text-sm font-medium text-gray-900 dark:text-white">Nuevo Cliente</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">Registrar uno que no exista</span>
                        </div>
                    </label>
                </div>

                <div class="p-5 sm:p-6 space-y-6">
                    <div class="-mx-2.5 flex flex-wrap gap-y-5">
                        <div class="w-full px-2.5 xl:w-1/2">
                            <label for="document_work_type" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipo de Trabajo <span class="text-red-500">*</span></label>
                            <select name="document_work_type" id="document_work_type" required class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                <option value="new_installation">Instalación Nueva</option>
                                <option value="migration">Migración</option>
                            </select>
                        </div>
                        <div class="w-full px-2.5 xl:w-1/2">
                            <label for="document_name_alias_text" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Alias del Vehículo (Texto) <span class="text-red-500">*</span></label>
                            <input type="text" name="document_name_alias_text" id="document_name_alias_text" required placeholder="Ej: Camión Volvo 01" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                    </div>

                    {{-- Select Existing Client --}}
                    <div x-show="!isNewClient" class="-mx-2.5 flex flex-wrap gap-y-5">
                        <div class="w-full px-2.5">
                            <label for="client_id" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Seleccionar Cliente Existente <span class="text-red-500">*</span></label>
                            <select name="client_id" id="client_id" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" :required="!isNewClient">
                                <option value="">Seleccione un cliente...</option>
                                @foreach ($clients as $client)
                                    <option value="{{ $client->id }}">{{ $client->name }} ({{ $client->email ?? 'Sin correo' }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Create New Client Form --}}
                    <div x-show="isNewClient" style="display: none;">
                        <div class="-mx-2.5 flex flex-wrap gap-y-5">
                            <div class="w-full px-2.5 xl:w-1/2">
                                <label for="client_name" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nombre Completo <span class="text-red-500">*</span></label>
                                <input type="text" name="client_name" id="client_name" placeholder="Ej: Juan Pérez" :required="isNewClient" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                            </div>
                            <div class="w-full px-2.5 xl:w-1/2">
                                <label for="client_email" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Correo Electrónico</label>
                                <input type="email" name="client_email" id="client_email" placeholder="correo@ejemplo.com" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                            </div>
                            <div class="w-full px-2.5 xl:w-1/2">
                                <label for="client_phone" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Teléfono</label>
                                <input type="text" name="client_phone" id="client_phone" placeholder="Ej: 3001234567" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                            </div>
                            <div class="w-full px-2.5 xl:w-1/2">
                                <label for="client_tax_id" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">ID Fiscal (RUT/RFC)</label>
                                <input type="text" name="client_tax_id" id="client_tax_id" placeholder="Ej: 12345678-9" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                            </div>
                            <div class="w-full px-2.5">
                                <label for="client_address" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Dirección</label>
                                <input type="text" name="client_address" id="client_address" placeholder="Ej: Av. Principal 123" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                            </div>
                            <div class="w-full px-2.5">
                                <label for="client_notes" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Notas</label>
                                <textarea name="client_notes" id="client_notes" rows="2" placeholder="Información adicional del cliente" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- PASO 2: REGISTRO DE VEHÍCULO (EVIDENCIA FOTOGRÁFICA) --}}
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                <div class="px-5 py-4 sm:px-6 sm:py-5 border-b border-gray-100 dark:border-gray-800">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        2. Registro de Vehículo (Evidencia Fotográfica)
                    </h3>
                </div>
                <div class="p-5 sm:p-6 space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        @php
                            $vehicleFields = [
                                'document_vehicle_front' => 'Frontal',
                                'document_vehicle_rear' => 'Trasera',
                                'document_vehicle_right' => 'Lateral Derecho',
                                'document_vehicle_left' => 'Lateral Izquierdo',
                                'document_vehicle_cabin' => 'Cabina',
                                'document_vehicle_tachometer' => 'Tacómetro',
                                'document_plate' => 'Placa',
                                'document_type' => 'Tipo de Vehículo',
                                'document_brand' => 'Marca',
                                'document_model' => 'Modelo',
                                'document_year' => 'Año',
                                'document_vin' => 'VIN (Chasis)',
                                'document_alias' => 'Alias (Foto Adicional)',
                            ];
                        @endphp
                        @foreach($vehicleFields as $name => $label)
                            <div>
                                <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ $label }} <span class="text-red-500">*</span></label>
                                <input type="file" name="{{ $name }}" id="{{ $name }}" accept="image/*" required class="block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-900/30 dark:file:text-brand-400 border border-gray-300 dark:border-gray-700 rounded-lg bg-transparent">
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- PASO 3: REGISTRO DE DISPOSITIVO GPS --}}
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                <div class="px-5 py-4 sm:px-6 sm:py-5 border-b border-gray-100 dark:border-gray-800">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        3. Registro de Dispositivo GPS
                    </h3>
                </div>
                <div class="p-5 sm:p-6 space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        @php
                            $deviceFields = [
                                'document_devicegps' => 'Dispositivo GPS',
                                'document_modelgps' => 'Modelo GPS',
                                'document_imeigps' => 'IMEI GPS',
                                'document_iccid' => 'ICCID (Simcard)',
                            ];
                        @endphp
                        @foreach($deviceFields as $name => $label)
                            <div>
                                <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">{{ $label }} <span class="text-red-500">*</span></label>
                                <input type="file" name="{{ $name }}" id="{{ $name }}" accept="image/*" required class="block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-900/30 dark:file:text-brand-400 border border-gray-300 dark:border-gray-700 rounded-lg bg-transparent">
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- PASO 4: SENSORES DINÁMICOS --}}
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3" x-data="{ sensors: [] }">
                <div class="px-5 py-4 sm:px-6 sm:py-5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        4. Sensores Adicionales
                    </h3>
                    <button type="button" @click="sensors.push({ id: Date.now() })" class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Añadir Sensor
                    </button>
                </div>
                <div class="p-5 sm:p-6 space-y-5">
                    <template x-for="(sensor, index) in sensors" :key="sensor.id">
                        <div class="relative grid grid-cols-1 sm:grid-cols-3 gap-5 p-4 border border-gray-200 dark:border-gray-700 rounded-xl bg-gray-50 dark:bg-gray-800/50">
                            <button type="button" @click="sensors.splice(index, 1)" class="absolute -top-3 -right-3 flex h-7 w-7 items-center justify-center rounded-full bg-red-500 text-white hover:bg-red-600 shadow-sm transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                            
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipo de Sensor <span class="text-red-500">*</span></label>
                                <select :name="'sensors[' + index + '][sensor_type]'" required class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                    <option value="">Seleccionar...</option>
                                    <option value="SENSOR COMBUSTIBLE">Sensor de Combustible</option>
                                    <option value="BOTON PANICO">Botón de Pánico</option>
                                    <option value="RPM">RPM</option>
                                    <option value="CAMARA">Cámara</option>
                                    <option value="OTRO">Otro</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Número de Serie</label>
                                <input type="text" :name="'sensors[' + index + '][serial_number]'" placeholder="Ej: SN-12345" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                            </div>
                            
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto del Sensor <span class="text-red-500">*</span></label>
                                <input type="file" :name="'sensors[' + index + '][photo]'" accept="image/*" required class="block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-900/30 dark:file:text-brand-400 border border-gray-300 dark:border-gray-700 rounded-lg bg-transparent">
                            </div>
                        </div>
                    </template>
                    <div x-show="sensors.length === 0" class="text-center py-6 text-sm text-gray-500 dark:text-gray-400">
                        No se han añadido sensores adicionales.
                    </div>
                </div>
            </div>

            {{-- PASO 5: OBSERVACIONES GENERALES --}}
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                <div class="px-5 py-4 sm:px-6 sm:py-5 border-b border-gray-100 dark:border-gray-800">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        5. Observaciones Generales
                    </h3>
                </div>
                <div class="p-5 sm:p-6 space-y-5">
                    <div>
                        <textarea name="document_observation_general" id="document_observation_general" rows="4" placeholder="Escribe aquí cualquier detalle, observación o eventualidad ocurrida durante la instalación..." class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"></textarea>
                    </div>
                </div>
            </div>

            {{-- BOTONES DE ACCIÓN --}}
            <div class="flex justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-800">
                <a href="{{ route('tecnico-portal.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition-colors">
                    Cancelar
                </a>
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition-colors">
                    Guardar Acta de Instalación
                </button>
            </div>

        </form>
    </div>
@endsection
