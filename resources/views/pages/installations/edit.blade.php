@extends('layouts.app')

@section('content')
    <div class="max-w-5xl mx-auto w-full space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                    Editar Acta
                    <span class="text-gray-400 font-normal text-lg">| Folio #{{ $installation->folio }}</span>
                </h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ $installation->formatted_folio }}</p>
            </div>
            <a href="{{ route('installation-documents.show', $installation->id) }}"
                class="inline-flex items-center gap-2 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <span class="material-symbols-outlined text-[20px]">arrow_back</span>
                Volver
            </a>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 dark:bg-red-500/10 dark:border-red-500/20 p-4">
                <p class="text-sm font-semibold text-red-700 dark:text-red-400 mb-2">Por favor corrige los errores:</p>
                <ul class="list-disc list-inside text-sm text-red-600 dark:text-red-400 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('installation-documents.update', $installation->id) }}" method="POST"
            enctype="multipart/form-data">
            @csrf
            @method('PUT')

            {{-- Datos del Vehículo --}}
            <div
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden mb-6">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700 flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">directions_car</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Datos del Vehículo
                    </h3>
                </div>
                <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    @php
                        $inputClass =
                            'w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 transition-all';
                        $labelClass =
                            'block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5';
                    @endphp

                    <div>
                        <label class="{{ $labelClass }}">Alias</label>
                        <input type="text" name="document_name_alias_text"
                            value="{{ old('document_name_alias_text', $installation->document_name_alias_text) }}"
                            class="{{ $inputClass }}" placeholder="Alias del vehículo">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Placa</label>
                        <input type="text" name="document_plate"
                            value="{{ old('document_plate', $installation->document_plate) }}" class="{{ $inputClass }}"
                            placeholder="Placa">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Marca</label>
                        <input type="text" name="document_brand"
                            value="{{ old('document_brand', $installation->document_brand) }}" class="{{ $inputClass }}"
                            placeholder="Marca">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Modelo</label>
                        <input type="text" name="document_model"
                            value="{{ old('document_model', $installation->document_model) }}" class="{{ $inputClass }}"
                            placeholder="Modelo">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Año</label>
                        <input type="text" name="document_year"
                            value="{{ old('document_year', $installation->document_year) }}" class="{{ $inputClass }}"
                            placeholder="Año">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Tipo de Vehículo</label>
                        <input type="text" name="document_type"
                            value="{{ old('document_type', $installation->document_type) }}" class="{{ $inputClass }}"
                            placeholder="Ej. Sedán, SUV, Pick-up, Camión">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Tipo de Trabajo</label>
                        <input type="text" name="document_work_type"
                            value="{{ old('document_work_type', $installation->document_work_type) }}"
                            class="{{ $inputClass }}" placeholder="Tipo de trabajo">
                    </div>
                </div>
            </div>

            {{-- Datos del GPS --}}
            <div
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden mb-6">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700 flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">gps_fixed</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Dispositivo GPS
                    </h3>
                </div>
                <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="{{ $labelClass }}">Modelo GPS</label>
                        <input type="text" name="document_device_model"
                            value="{{ old('document_device_model', $installation->document_device_model) }}"
                            class="{{ $inputClass }}" placeholder="Modelo del GPS">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">IMEI Escrito</label>
                        <input type="text" name="document_imei_written"
                            value="{{ old('document_imei_written', $installation->document_imei_written) }}"
                            class="{{ $inputClass }}" placeholder="IMEI escrito">
                    </div>
                </div>
            </div>

            {{-- Observación --}}
            <div
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden mb-6">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700 flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">notes</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Observación
                        General</h3>
                </div>
                <div class="p-5">
                    <textarea name="document_observation_general" rows="4" class="{{ $inputClass }}"
                        placeholder="Observaciones...">{{ old('document_observation_general', $installation->document_observation_general) }}</textarea>
                </div>
            </div>

            {{-- Fotos --}}
            @php
                $photoSections = [
                    [
                        'title' => 'Fotos Exteriores',
                        'icon' => 'photo_camera',
                        'fields' => [
                            'document_vehicle_front' => ['label' => 'Frente'],
                            'document_vehicle_rear' => ['label' => 'Trasera'],
                            'document_vehicle_right' => ['label' => 'Derecha'],
                            'document_vehicle_left' => ['label' => 'Izquierda'],
                            'document_vehicle_cabin' => ['label' => 'Cabina'],
                            'document_vehicle_tachometer' => ['label' => 'Tacómetro'],
                        ],
                    ],
                    [
                        'title' => 'Documentación',
                        'icon' => 'description',
                        'fields' => [
                            'document_plate_photo' => [
                                'label' => 'Foto Placa',
                            ],
                            'document_vin' => [
                                'label' => 'Foto VIN',
                            ],
                            'document_alias' => [
                                'label' => 'Foto Alias',
                            ],
                        ],
                    ],
                    [
                        'title' => 'Dispositivo GPS',
                        'icon' => 'gps_fixed',
                        'fields' => [
                            'document_imeigps' => [
                                'label' => 'Foto GPS',
                            ],
                            'document_cut_location_photo' => [
                                'label' => 'Foto Corte GPS',
                            ],
                            'document_iccid' => [
                                'label' => 'Foto ICCID',
                            ],
                        ],
                    ],
                    [
                        'title' => 'Fotos Finales',
                        'icon' => 'done_all',
                        'fields' => [
                            'document_final_vehicle_front' => ['label' => 'Frente Final'],
                            'document_final_vehicle_rear' => ['label' => 'Trasera Final'],
                            'document_final_vehicle_right' => ['label' => 'Derecha Final'],
                            'document_final_vehicle_left' => ['label' => 'Izquierda Final'],
                            'document_final_vehicle_cabin' => ['label' => 'Cabina Final'],
                            'document_final_vehicle_tachometer' => ['label' => 'Tacómetro Final'],
                        ],
                    ],
                ];
            @endphp

            @foreach ($photoSections as $section)
                <div
                    class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden mb-6">
                    <div class="p-5 border-b border-gray-100 dark:border-gray-700 flex items-center gap-3">
                        <span class="material-symbols-outlined text-brand-500">{{ $section['icon'] }}</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">
                            {{ $section['title'] }}</h3>
                    </div>
                    <div class="p-5 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                        @foreach ($section['fields'] as $field => $fieldData)
                            @php
                                $label = is_array($fieldData) ? $fieldData['label'] : $fieldData;
                                $hasInput = is_array($fieldData) && isset($fieldData['text_input']);
                            @endphp
                            <div class="space-y-3" x-data="{ preview: '{{ $installation->{$field} ? asset($installation->{$field}) : '' }}' }">
                                <div>
                                    <label class="{{ $labelClass }}">{{ $label }}</label>
                                    <div class="relative aspect-square rounded-xl overflow-hidden border-2 border-dashed border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-900 hover:border-brand-400 transition-colors cursor-pointer"
                                        onclick="document.getElementById('input-{{ $field }}').click()">
                                        <template x-if="preview">
                                            <img :src="preview" class="w-full h-full object-cover">
                                        </template>
                                        <template x-if="!preview">
                                            <div class="absolute inset-0 flex flex-col items-center justify-center gap-2">
                                                <span
                                                    class="material-symbols-outlined text-gray-300 text-4xl">add_photo_alternate</span>
                                                <span class="text-xs text-gray-400 font-medium text-center px-2">Clic para
                                                    subir</span>
                                            </div>
                                        </template>
                                        <div x-show="preview"
                                            class="absolute bottom-1 right-1 bg-black/50 rounded-full p-1">
                                            <span class="material-symbols-outlined text-white text-[14px]">edit</span>
                                        </div>
                                    </div>
                                    <input type="file" id="input-{{ $field }}" name="{{ $field }}"
                                        accept="image/*" class="hidden"
                                        @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview">
                                </div>

                                @if ($hasInput)
                                    <div>
                                        <label class="{{ $labelClass }}">{{ $fieldData['text_label'] }}</label>
                                        <input type="text" name="{{ $fieldData['text_input'] }}"
                                            value="{{ old($fieldData['text_input'], $installation->{$fieldData['text_input']} ?? '') }}"
                                            class="{{ $inputClass }}"
                                            placeholder="{{ $fieldData['text_placeholder'] }}">
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            {{-- Sensores --}}
            <div x-data="{
                sensors: {{ Js::from($installation->sensors->map(fn($s) => ['id' => $s->id, 'type' => $s->sensor_type, 'serial' => $s->serial_number, 'photo' => $s->photo_path ? asset($s->photo_path) : ''])->values()) }},
                addSensor() {
                    this.sensors.push({ id: 'new_' + Date.now(), type: '', serial: '', photo: '', isNew: true });
                },
                removeSensor(index) {
                    this.sensors.splice(index, 1);
                }
            }"
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden mb-6">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-brand-500">sensors</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Sensores
                            Instalados</h3>
                    </div>
                    <button type="button" @click="addSensor()"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-brand-50 text-brand-700 hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-400 text-xs font-bold transition-colors">
                        <span class="material-symbols-outlined text-[16px]">add</span>
                        Agregar Sensor
                    </button>
                </div>
                <div class="p-5 space-y-4">
                    <template x-if="sensors.length === 0">
                        <p class="text-sm text-gray-500 text-center py-4">No hay sensores registrados en esta instalación.
                        </p>
                    </template>
                    <template x-for="(sensor, index) in sensors" :key="sensor.id">
                        <div
                            class="p-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 relative">
                            <button type="button" @click="removeSensor(index)"
                                class="absolute top-3 right-3 text-red-500 hover:text-red-700 p-1 rounded-md hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                                <span class="material-symbols-outlined text-[18px]">delete</span>
                            </button>

                            <input type="hidden" :name="'sensors[' + index + '][id]'"
                                :value="sensor.isNew ? '' : sensor.id">

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                <div>
                                    <label class="{{ $labelClass }}">Tipo de Sensor</label>
                                    <input type="text" :name="'sensors[' + index + '][type]'" x-model="sensor.type"
                                        class="{{ $inputClass }}" placeholder="Ej. Combustible, Temperatura">
                                </div>
                                <div>
                                    <label class="{{ $labelClass }}">Número de Serie</label>
                                    <input type="text" :name="'sensors[' + index + '][serial]'" x-model="sensor.serial"
                                        class="{{ $inputClass }}" placeholder="S/N">
                                </div>
                                <div>
                                    <label class="{{ $labelClass }}">Foto del Sensor</label>
                                    <div class="flex items-center gap-3">
                                        <template x-if="sensor.photo">
                                            <img :src="sensor.photo"
                                                class="w-10 h-10 rounded object-cover border border-gray-300 dark:border-gray-600">
                                        </template>
                                        <input type="file" :name="'sensors[' + index + '][photo]'" accept="image/*"
                                            class="w-full text-sm text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/10 dark:file:text-brand-400">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Submit --}}
            <div class="flex justify-end gap-3 pb-8">
                <a href="{{ route('installation-documents.show', $installation->id) }}"
                    class="px-6 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Cancelar
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-brand-600 text-white text-sm font-bold hover:bg-brand-700 shadow-lg shadow-brand-200 dark:shadow-none transition-colors">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    Guardar Cambios
                </button>
            </div>
        </form>
    </div>
@endsection
