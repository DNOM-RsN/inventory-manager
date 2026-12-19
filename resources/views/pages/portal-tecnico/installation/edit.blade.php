@extends('layouts.app')

@section('content')
    <div class="max-w-5xl mx-auto w-full space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                    Editar Acta Técnica
                    <span class="text-gray-400 font-normal text-lg">| Folio #{{ $installation->folio }}</span>
                </h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ $installation->formatted_folio }}</p>
            </div>
            <a href="{{ route('tecnico-portal.installation.show', $installation->id) }}"
                class="inline-flex items-center gap-2 px-4 py-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <span class="material-symbols-outlined text-[20px]">arrow_back</span>
                Volver al Detalle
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

        <form action="{{ route('tecnico-portal.installation.update', $installation->id) }}" method="POST"
            enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @php
                $inputClass = 'w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 transition-all';
                $labelClass = 'block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5';
            @endphp

            {{-- Datos del Vehículo --}}
            <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden mb-6">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700 flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">directions_car</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Datos del Vehículo</h3>
                </div>
                <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    <div>
                        <label class="{{ $labelClass }}">Alias / Rótulo</label>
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
                        <label class="{{ $labelClass }}">Tipo de Carrocería</label>
                        <input type="text" name="document_type"
                            value="{{ old('document_type', $installation->document_type) }}" class="{{ $inputClass }}"
                            placeholder="Ej. Sedán, Camión, Pick-up">
                    </div>
                </div>
            </div>

            {{-- Datos del GPS y Corte --}}
            <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden mb-6">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700 flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">gps_fixed</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Dispositivo GPS y Conexiones</h3>
                </div>
                <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    <div>
                        <label class="{{ $labelClass }}">Tipo de Dispositivo</label>
                        <input type="text" name="document_device_type"
                            value="{{ old('document_device_type', $installation->document_device_type) }}"
                            class="{{ $inputClass }}" placeholder="Ej. TELTONIKA, RUPTELA">
                    </div>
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
                    <div>
                        <label class="{{ $labelClass }}">ICCID Escrito (SIM)</label>
                        <input type="text" name="document_iccid_written"
                            value="{{ old('document_iccid_written', $installation->document_iccid_written) }}"
                            class="{{ $inputClass }}" placeholder="ICCID escrito">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Tipo de Corte</label>
                        <input type="text" name="document_cut_type"
                            value="{{ old('document_cut_type', $installation->document_cut_type) }}"
                            class="{{ $inputClass }}" placeholder="Ej. Ignición, Bomba, Pedal">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Ubicación del Corte</label>
                        <input type="text" name="document_cut_location"
                            value="{{ old('document_cut_location', $installation->document_cut_location) }}"
                            class="{{ $inputClass }}" placeholder="Ubicación física">
                    </div>
                </div>
            </div>

            {{-- Diagnóstico y Solución (Si es Revisión) --}}
            @if ($installation->document_work_type === 'revision')
                <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden mb-6">
                    <div class="p-5 border-b border-gray-100 dark:border-gray-700 flex items-center gap-3">
                        <span class="material-symbols-outlined text-amber-500">build_circle</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Detalles de Revisión</h3>
                    </div>
                    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="{{ $labelClass }}">Diagnóstico / Falla Reportada</label>
                            <textarea name="revision_diagnostic" rows="3" class="{{ $inputClass }}"
                                placeholder="Diagnóstico...">{{ old('revision_diagnostic', $installation->revision_diagnostic) }}</textarea>
                        </div>
                        <div>
                            <label class="{{ $labelClass }}">Solución Aplicada</label>
                            <textarea name="revision_solution" rows="3" class="{{ $inputClass }}"
                                placeholder="Solución...">{{ old('revision_solution', $installation->revision_solution) }}</textarea>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Observación General --}}
            <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden mb-6">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700 flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">notes</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Observación General</h3>
                </div>
                <div class="p-5">
                    <textarea name="document_observation_general" rows="3" class="{{ $inputClass }}"
                        placeholder="Observaciones generales...">{{ old('document_observation_general', $installation->document_observation_general) }}</textarea>
                </div>
            </div>

            {{-- Galería de Fotos y Reemplazo --}}
            @php
                $photoSections = [
                    [
                        'title' => 'Fotos Exteriores del Vehículo',
                        'icon' => 'photo_camera',
                        'fields' => [
                            'document_vehicle_front' => 'Frente Inicial',
                            'document_vehicle_rear' => 'Trasera Inicial',
                            'document_vehicle_right' => 'Lateral Derecho',
                            'document_vehicle_left' => 'Lateral Izquierdo',
                            'document_vehicle_cabin' => 'Cabina Inicial',
                            'document_vehicle_tachometer' => 'Tacómetro / Odómetro',
                        ],
                    ],
                    [
                        'title' => 'Identificación y Dispositivo GPS',
                        'icon' => 'description',
                        'fields' => [
                            'document_plate_photo' => 'Foto de Placa',
                            'document_vin' => 'Foto de VIN',
                            'document_alias' => 'Foto de Rótulo / Alias',
                            'document_imeigps' => 'Foto IMEI GPS',
                            'document_cut_location_photo' => 'Foto Corte Motor',
                            'document_iccid' => 'Foto SIM Card / ICCID',
                        ],
                    ],
                    [
                        'title' => 'Fotos Finales de Entrega',
                        'icon' => 'done_all',
                        'fields' => [
                            'document_final_vehicle_front' => 'Frente Final',
                            'document_final_vehicle_rear' => 'Trasera Final',
                            'document_final_vehicle_right' => 'Lateral Derecho Final',
                            'document_final_vehicle_left' => 'Lateral Izquierdo Final',
                            'document_final_vehicle_cabin' => 'Cabina Final',
                            'document_final_vehicle_tachometer' => 'Tacómetro Final',
                        ],
                    ],
                ];
            @endphp

            @foreach ($photoSections as $section)
                <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden mb-6">
                    <div class="p-5 border-b border-gray-100 dark:border-gray-700 flex items-center gap-3">
                        <span class="material-symbols-outlined text-brand-500">{{ $section['icon'] }}</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">
                            {{ $section['title'] }}
                        </h3>
                    </div>
                    <div class="p-5 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                        @foreach ($section['fields'] as $field => $label)
                            <div class="space-y-2" x-data="{ preview: '{{ $installation->{$field} ? asset($installation->{$field}) : '' }}' }">
                                <label class="{{ $labelClass }} truncate" title="{{ $label }}">{{ $label }}</label>
                                <div class="relative aspect-square rounded-xl overflow-hidden border-2 border-dashed border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-900 hover:border-brand-400 transition-colors cursor-pointer"
                                    onclick="document.getElementById('input-{{ $field }}').click()">
                                    <template x-if="preview">
                                        <img :src="preview" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="!preview">
                                        <div class="absolute inset-0 flex flex-col items-center justify-center gap-1">
                                            <span class="material-symbols-outlined text-gray-300 text-3xl">add_photo_alternate</span>
                                            <span class="text-[10px] text-gray-400 font-medium text-center px-1">Subir</span>
                                        </div>
                                    </template>
                                    <div x-show="preview" class="absolute bottom-1 right-1 bg-black/60 rounded-full p-1 shadow">
                                        <span class="material-symbols-outlined text-white text-[14px]">edit</span>
                                    </div>
                                </div>
                                <input type="file" id="input-{{ $field }}" name="{{ $field }}"
                                    accept="image/*" class="hidden"
                                    @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview">
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            {{-- Submit --}}
            <div class="flex justify-end gap-3 pb-8">
                <a href="{{ route('tecnico-portal.installation.show', $installation->id) }}"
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
