@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="{{ isset($batch) ? 'Editar Lote de GPS: ' . $batch->name : 'Recibir Nuevo Lote de GPS' }}" />
            <a href="{{ route('gps-batches.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-gray-100 px-4 py-2.5 text-sm font-bold text-gray-600 transition-all hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600">
                <span class="material-symbols-outlined text-sm">arrow_back</span>
                Ver Listado
            </a>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 p-5 shadow-sm dark:border-red-500/30 dark:bg-red-500/10">
                <div class="flex items-center gap-2 text-red-600 dark:text-red-400 mb-2">
                    <span class="material-symbols-outlined">report</span>
                    <h4 class="font-bold">Se encontraron errores:</h4>
                </div>
                <ul class="list-inside list-disc text-sm text-red-600 dark:text-red-400">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
            <form action="{{ isset($batch) ? route('gps-batches.update', $batch) : route('gps-batches.store') }}" method="POST" enctype="multipart/form-data" class="space-y-8"
                x-data="{ uploadMode: '{{ request('mode') === 'file' ? 'file' : 'manual' }}' }">
                @csrf
                @if(isset($batch))
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 gap-6 md:grid-cols-3" x-data="{
                    selectedBrand: '{{ isset($batch) ? ($batch->equipmentModel->brand_id ?? '') : '' }}',
                    models: [],
                    loadingModels: false,
                    async fetchModels() {
                        if (!this.selectedBrand) {
                            this.models = [];
                            return;
                        }
                        this.loadingModels = true;
                        try {
                            const response = await fetch(`/api/equipment/models?brand_id=${this.selectedBrand}`);
                            this.models = await response.json();
                        } catch (e) {
                            console.error(e);
                        } finally {
                            this.loadingModels = false;
                        }
                    },
                    init() {
                        if (this.selectedBrand) {
                            this.fetchModels();
                        }
                    }
                }">
                    <div class="space-y-1.5">
                        <label class="px-1 text-xs font-bold uppercase tracking-wider text-gray-400">Referencia del
                            Lote</label>
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">label</span>
                            <input type="text" name="name" value="{{ old('name', $batch->name ?? '') }}" required
                                placeholder="Ej: Lote Import #45"
                                class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-blue-600 focus:ring-4 focus:ring-blue-600/5 dark:border-gray-700 dark:bg-gray-900">
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="px-1 text-xs font-bold uppercase tracking-wider text-gray-400">Marca de Equipos</label>
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 z-10 text-gray-400">branding_watermark</span>
                            <select name="brand_id" x-model="selectedBrand" @change="fetchModels()" required {{ isset($batch) ? 'disabled' : '' }}
                                class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-blue-600 focus:ring-4 focus:ring-blue-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 disabled:opacity-50">
                                <option value="">Selecciona Marca</option>
                                @foreach($brands as $brand)
                                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="px-1 text-xs font-bold uppercase tracking-wider text-gray-400">Modelo de Equipo</label>
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 z-10 text-gray-400"
                                :class="loadingModels ? 'animate-spin' : ''">
                                <template x-if="!loadingModels"><span>precision_manufacturing</span></template>
                                <template x-if="loadingModels"><span>sync</span></template>
                            </span>
                            <select name="equipment_model_id" required :disabled="!selectedBrand || loadingModels || {{ isset($batch) ? 'true' : 'false' }}"
                                class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-blue-600 focus:ring-4 focus:ring-blue-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 disabled:opacity-50">
                                <option value="">Selecciona Modelo</option>
                                <template x-for="model in models" :key="model.id">
                                    <option :value="model.id" x-text="model.name" :selected="model.id == '{{ isset($batch) ? $batch->equipment_model_id : '' }}'"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div class="space-y-1.5">
                        <label class="px-1 text-xs font-bold uppercase tracking-wider text-gray-400">Tipo de
                            Validación</label>
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">rule</span>
                            <select name="type" required {{ isset($batch) ? 'disabled' : '' }}
                                class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-blue-600 focus:ring-4 focus:ring-blue-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 disabled:opacity-50">
                                <option value="individual" {{ old('type', $batch->type ?? '') == 'individual' ? 'selected' : '' }}>Individual (Jimi / Escaneo IMEI)</option>
                                <option value="box" {{ old('type', $batch->type ?? '') == 'box' ? 'selected' : '' }}>Por Caja (Teltonika / Excel)</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="px-1 text-xs font-bold uppercase tracking-wider text-gray-400">Método de
                            Entrada</label>
                        <div
                            class="flex items-center gap-2 p-1.5 bg-gray-50 dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-700">
                            <button type="button" @click="uploadMode = 'manual'"
                                :class="uploadMode === 'manual' ? 'bg-white dark:bg-gray-800 shadow-sm text-blue-600' :
                                    'text-gray-400 hover:text-gray-600'"
                                class="flex-1 flex items-center justify-center gap-2 py-2 px-3 rounded-xl text-xs font-black uppercase tracking-widest transition-all">
                                <span class="material-symbols-outlined text-sm">edit_note</span>
                                Manual
                            </button>
                            <button type="button" @click="uploadMode = 'file'"
                                :class="uploadMode === 'file' ? 'bg-white dark:bg-gray-800 shadow-sm text-emerald-600' :
                                    'text-gray-400 hover:text-gray-600'"
                                class="flex-1 flex items-center justify-center gap-2 py-2 px-3 rounded-xl text-xs font-black uppercase tracking-widest transition-all">
                                <span class="material-symbols-outlined text-sm">upload_file</span>
                                Archivo
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Opciones de Validación Inmediata -->
                @can('gps_batches.auto_validate')
                <div class="rounded-2xl border-2 {{ isset($batch) ? 'border-orange-200 bg-orange-50/50 dark:border-orange-500/20 dark:bg-orange-500/5' : 'border-indigo-100 bg-indigo-50/30 dark:border-indigo-500/20 dark:bg-indigo-500/5' }} p-5 sm:p-6" x-data="{ applyValidation: {{ old('apply_validation') ? 'true' : 'false' }} }">
                    <div class="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
                        <div class="space-y-1">
                            <h4 class="flex items-center gap-2 text-sm font-black uppercase tracking-wider {{ isset($batch) ? 'text-orange-900 dark:text-orange-100' : 'text-indigo-900 dark:text-indigo-100' }}">
                                <span class="material-symbols-outlined text-lg {{ isset($batch) ? 'text-orange-600 dark:text-orange-400' : 'text-indigo-600 dark:text-indigo-400' }}">task_alt</span>
                                Aplicar Validación Directa
                            </h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400 max-w-xl">
                                Si activas esta opción, los equipos ingresados se registrarán automáticamente con estado <b>"En Stock"</b> y se asignarán al almacén que selecciones, saltándose el paso de recepción pendiente.
                            </p>
                            @if(isset($batch))
                            <p class="text-[10px] font-bold text-orange-600 dark:text-orange-400 mt-2 uppercase">
                                Nota: Esta validación directa solo aplicará a los <b>nuevos equipos</b> agregados en esta edición.
                            </p>
                            @endif
                        </div>
                        
                        <label class="flex cursor-pointer select-none items-center gap-3 p-3 border border-gray-200 rounded-lg dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                            <div class="relative">
                                <input type="checkbox" name="apply_validation" value="1" class="sr-only" x-model="applyValidation" />
                                <div class="block h-6 w-11 rounded-full"
                                    :class="applyValidation ? '{{ isset($batch) ? "bg-orange-500" : "bg-indigo-500" }}' : 'bg-gray-200 dark:bg-white/10'">
                                </div>
                                <div :class="applyValidation ? 'translate-x-full' : 'translate-x-0'"
                                    class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-100 ease-in-out">
                                </div>
                            </div>
                            <div>
                                <span class="block text-sm font-bold uppercase {{ isset($batch) ? 'text-orange-700 dark:text-orange-400' : 'text-indigo-700 dark:text-indigo-400' }}" x-text="applyValidation ? 'Activada' : 'Desactivada'"></span>
                            </div>
                        </label>
                    </div>

                    <div x-show="applyValidation" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="mt-6 pt-5 border-t border-indigo-200/50 dark:border-indigo-500/20">
                        <div class="space-y-1.5 max-w-md">
                            <label class="px-1 text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300">Almacén de Destino <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 z-10 text-gray-400">warehouse</span>
                                <select name="warehouse_id" :required="applyValidation" class="w-full rounded-2xl border border-gray-200 bg-white/80 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-indigo-600 focus:ring-4 focus:ring-indigo-600/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
                                    <option value="">Selecciona el almacén destino</option>
                                    @foreach($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                @endcan

                <!-- Input Contextual -->
                <div class="space-y-3 pt-4">
                    @if(isset($batch))
                        <div class="rounded-xl bg-blue-50 p-4 border border-blue-100 dark:bg-blue-500/10 dark:border-blue-500/20 flex gap-3 items-start">
                            <span class="material-symbols-outlined text-blue-600 dark:text-blue-400">info</span>
                            <p class="text-sm font-medium text-blue-800 dark:text-blue-300">
                                Estás en modo de edición. Puedes actualizar el nombre del lote o <b>adjuntar más dispositivos</b> al lote usando los campos de abajo. Los campos previamente registrados (Marca, Modelo, Tipo) están bloqueados para proteger la integridad del stock.
                            </p>
                        </div>
                    @endif
                    <div x-show="uploadMode === 'manual'" x-transition>
                        <div class="flex items-center justify-between px-1 mb-2">
                            <label class="text-sm font-bold text-gray-700 dark:text-gray-300">Pegar IMEIs / Series {{ isset($batch) ? '(Opcional)' : '' }}</label>
                            <span
                                class="rounded-full bg-blue-50 px-3 py-1 text-[10px] font-bold uppercase text-blue-600 dark:bg-blue-500/10">Soporta
                                Saltos de línea o comas</span>
                        </div>
                        <textarea name="imeis" rows="8" placeholder="Pega aquí el listado de series..." {{ !isset($batch) ? 'required' : '' }} :required="!@js(isset($batch)) && uploadMode === 'manual'"
                            class="w-full rounded-3xl border border-gray-200 bg-gray-50/50 p-6 font-mono text-sm tracking-widest transition-all focus:border-blue-600 focus:ring-4 focus:ring-blue-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">{{ old('imeis') }}</textarea>
                    </div>

                    <div x-show="uploadMode === 'file'" x-transition
                        class="bg-emerald-50/30 dark:bg-emerald-500/5 border-2 border-dashed border-emerald-200 dark:border-emerald-500/20 rounded-3xl p-8 text-center group transition-all hover:border-emerald-400">
                        <div class="flex flex-col items-center gap-4">
                            <div
                                class="h-16 w-16 rounded-full bg-emerald-100 dark:bg-emerald-500/10 flex items-center justify-center text-emerald-600 group-hover:scale-110 transition-transform">
                                <span class="material-symbols-outlined text-3xl">table_view</span>
                            </div>
                            <div>
                                <h4 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Subir
                                    archivo de Excel {{ isset($batch) ? '(Opcional)' : '' }}</h4>
                                <p class="text-xs text-gray-500 mt-1">Soporta .xls, .xlsx y .csv de Teltonika o Jimi</p>
                            </div>
                            <input type="file" name="file" {{ !isset($batch) ? 'required' : '' }} :required="!@js(isset($batch)) && uploadMode === 'file'"
                                class="block w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-6 file:rounded-xl file:border-0 file:text-xs file:font-black file:uppercase file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-4">
                    <button type="submit"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-blue-600 px-12 py-4 text-sm font-black text-white shadow-xl shadow-blue-200 transition-all hover:bg-blue-700 hover:-translate-y-0.5 dark:shadow-none">
                        <span class="material-symbols-outlined">{{ isset($batch) ? 'save' : 'cloud_upload' }}</span>
                        {{ isset($batch) ? 'ACTUALIZAR LOTE Y AGREGAR EQUIPOS' : 'REGISTRAR LOTE EN SISTEMA' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
    </div>
@endsection
