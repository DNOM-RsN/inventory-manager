@extends('layouts.app')

@push('scripts')
    <script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('simImport', () => ({
                fileName: '',
                isProcessing: false,
                showInstructions: false,

                triggerFile() {
                    const el = document.getElementById('fileUpload');
                    if (el) el.click();
                },

                handleFileUpload(event) {
                    const file = event.target.files[0];
                    if (!file) return;

                    this.fileName = file.name;
                    this.isProcessing = true;

                    const ext = file.name.split('.').pop().toLowerCase();
                    const reader = new FileReader();

                    if (ext === 'csv' || ext === 'txt') {
                        reader.onload = (e) => {
                            this.updateTextarea(e.target.result);
                        };
                        reader.readAsText(file);
                    } else {
                        reader.onload = (e) => {
                            try {
                                const data = new Uint8Array(e.target.result);
                                const workbook = XLSX.read(data, {
                                    type: 'array'
                                });
                                if (workbook.SheetNames.length === 0) {
                                    throw new Error('El archivo Excel está vacío.');
                                }
                                const firstSheetName = workbook.SheetNames[0];
                                const worksheet = workbook.Sheets[firstSheetName];
                                const csv = XLSX.utils.sheet_to_csv(worksheet, {
                                    FS: "\t"
                                });
                                this.updateTextarea(csv);

                                Swal.fire({
                                    icon: 'success',
                                    title: '¡Archivo Cargado!',
                                    text: 'Datos listos para importar',
                                    timer: 2000,
                                    showConfirmButton: false,
                                    background: document.documentElement.classList.contains(
                                        'dark') ? '#1f2937' : '#fff',
                                    color: document.documentElement.classList.contains(
                                        'dark') ? '#f3f4f6' : '#111827',
                                });
                            } catch (error) {
                                console.error(error);
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error al leer archivo',
                                    text: error.message,
                                    background: document.documentElement.classList.contains(
                                        'dark') ? '#1f2937' : '#fff',
                                    color: document.documentElement.classList.contains(
                                        'dark') ? '#f3f4f6' : '#111827',
                                });
                                this.isProcessing = false;
                            }
                        };
                        reader.readAsArrayBuffer(file);
                    }
                },

                updateTextarea(content) {
                    const el = document.getElementById('dataInput');
                    if (el) {
                        el.value = content;
                        el.dispatchEvent(new Event('input'));
                    }
                    this.isProcessing = false;
                }
            }));
        });
    </script>
@endpush

@section('content')
    <div class="space-y-6" x-data="simImport">
        <!-- Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <x-common.page-breadcrumb pageTitle="Recibir Nuevo Lote de SIM Cards" />
            </div>

            <div class="flex items-center gap-3">
                <button @click="showInstructions = true" type="button"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-gray-100 px-4 py-2.5 text-sm font-bold text-gray-600 transition-all hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600">
                    <span class="material-symbols-outlined text-sm">help</span>
                    <span class="hidden sm:inline">Ayuda</span>
                </button>

                <a href="{{ route('sim-cards.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-gray-100 px-4 py-2.5 text-sm font-bold text-gray-600 transition-all hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    <span class="hidden sm:inline">Volver</span>
                </a>
            </div>
        </div>

        <!-- Errors -->
        @if ($errors->any())
            <div
                class="rounded-2xl border border-red-200 bg-red-50 p-5 shadow-sm dark:border-red-500/30 dark:bg-red-500/10">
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

        <!-- Main Form Card -->
        <div
            class="rounded-3xl border border-gray-200 bg-white p-4 sm:p-6 lg:p-8 shadow-sm dark:border-gray-700 dark:bg-gray-800 relative overflow-hidden">

            <!-- Decorative Background -->
            <div
                class="absolute top-0 right-0 w-64 sm:w-96 h-64 sm:h-96 bg-gradient-to-br from-blue-50 to-transparent dark:from-blue-900/10 rounded-full blur-3xl -z-0 pointer-events-none">
            </div>

            <form action="{{ route('sim-cards.store') }}" method="POST" enctype="multipart/form-data"
                class="space-y-6 sm:space-y-8 relative z-10">
                @csrf

                <!-- Info Card -->
                <div
                    class="rounded-2xl border border-blue-100 bg-gradient-to-r from-blue-50 to-indigo-50 p-4 sm:p-5 dark:border-blue-900/30 dark:from-blue-900/10 dark:to-indigo-900/10">
                    <div class="flex flex-col sm:flex-row items-start gap-4">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-lg shadow-blue-200 dark:shadow-none">
                            <span class="material-symbols-outlined text-2xl">sim_card</span>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white mb-1">Importación de
                                Lote de SIM Cards</h3>
                            <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400">
                                Carga un archivo Excel/CSV o pega los datos directamente. El sistema detectará
                                automáticamente la estructura y extraerá los campos <strong>ICCID</strong> y <strong>Box
                                    No</strong>.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Detalles Generales -->
                <div class="grid gap-6 sm:grid-cols-2">
                    <div class="space-y-3">
                        <label
                            class="flex items-center gap-2 text-xs sm:text-sm font-black uppercase tracking-wider text-gray-700 dark:text-gray-300">
                            <span
                                class="material-symbols-outlined text-base sm:text-lg text-blue-600 dark:text-blue-400">branding_watermark</span>
                            Marca / Proveedor
                            <span class="text-red-500">*</span>
                        </label>
                        <div class="relative group">
                            <select name="brand" required
                                class="w-full rounded-2xl border-2 border-gray-200 bg-gray-50/50 px-4 py-3 sm:py-3.5 text-sm font-semibold transition-all focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-blue-400 dark:focus:bg-gray-800 appearance-none cursor-pointer">
                                <option value="">Selecciona la marca...</option>
                                @foreach($brands as $brand)
                                    <option value="{{ $brand->name }}" {{ old('brand') == $brand->name ? 'selected' : '' }}>{{ $brand->name }}</option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4 text-gray-500">
                                <span class="material-symbols-outlined text-sm">expand_more</span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <label
                            class="flex items-center gap-2 text-xs sm:text-sm font-black uppercase tracking-wider text-gray-700 dark:text-gray-300">
                            <span
                                class="material-symbols-outlined text-base sm:text-lg text-blue-600 dark:text-blue-400">calendar_today</span>
                            Fecha de Recepción
                            <span class="text-red-500">*</span>
                        </label>
                        <div class="relative group">
                            <input type="datetime-local" name="received_at" required
                                value="{{ old('received_at', now()->format('Y-m-d\TH:i')) }}"
                                class="w-full rounded-2xl border-2 border-gray-200 bg-gray-50/50 px-4 py-3 sm:py-3.5 text-sm font-semibold transition-all focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:border-blue-400 dark:focus:bg-gray-800">
                        </div>
                    </div>
                </div>

                <!-- File Upload Section -->
                <div class="space-y-4">
                    <div class="flex flex-col gap-3">
                        <label
                            class="flex items-center gap-2 text-xs sm:text-sm font-black uppercase tracking-wider text-gray-700 dark:text-gray-300">
                            <span
                                class="material-symbols-outlined text-base sm:text-lg text-blue-600 dark:text-blue-400">upload_file</span>
                            Carga de Datos
                            <span class="text-red-500">*</span>
                        </label>

                        <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3">
                            <input type="file" id="fileUpload" class="hidden" accept=".xlsx,.xls,.csv"
                                @change="handleFileUpload">

                            <button type="button" @click="triggerFile()"
                                class="group relative inline-flex items-center justify-center gap-2 overflow-hidden rounded-xl bg-success-600 px-5 sm:px-6 py-3 sm:py-2.5 text-sm font-bold text-white shadow-md transition-all hover:bg-success-700 hover:-translate-y-0.5 active:translate-y-0">
                                <span class="material-symbols-outlined text-lg relative z-10"
                                    x-show="!isProcessing">cloud_upload</span>
                                <span class="material-symbols-outlined animate-spin text-lg relative z-10"
                                    x-show="isProcessing" style="display: none;">sync</span>
                                <span x-text="isProcessing ? 'Procesando...' : 'Subir Archivo'"
                                    class="relative z-10"></span>
                            </button>

                            <transition x-show="fileName" x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100">
                                <div class="flex items-center gap-2 rounded-lg bg-blue-50 px-3 py-2 dark:bg-blue-900/20">
                                    <span
                                        class="material-symbols-outlined text-sm text-blue-600 dark:text-blue-400">description</span>
                                    <span class="text-xs font-bold text-blue-700 dark:text-blue-300 truncate max-w-[200px]"
                                        x-text="fileName"></span>
                                </div>
                            </transition>

                            <div class="hidden sm:block flex-grow"></div>

                            <div
                                class="flex items-center gap-1.5 text-xs bg-gray-100 dark:bg-gray-900 rounded-lg px-3 py-2">
                                <span class="material-symbols-outlined text-sm text-gray-400">info</span>
                                <span class="font-medium text-gray-500 dark:text-gray-400">Excel, CSV, TSV</span>
                            </div>
                        </div>
                    </div>

                    <div
                        class="rounded-xl border-2 border-dashed border-gray-300 bg-gray-50/50 p-3 sm:p-4 dark:border-gray-700 dark:bg-gray-900/50">
                        <div class="flex items-start gap-3 mb-3">
                            <span
                                class="material-symbols-outlined text-blue-500 text-base sm:text-lg flex-shrink-0">lightbulb</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                    Estructura esperada del archivo:
                                </p>
                                <ul class="text-xs text-gray-600 dark:text-gray-400 space-y-0.5 list-disc list-inside">
                                    <li><strong>Fila 1:</strong> Nombre del Lote (automático)</li>
                                    <li><strong>Fila 2:</strong> Encabezados (debe incluir "Box No" e "ICCID")</li>
                                    <li><strong>Fila 3+:</strong> Datos de las SIM Cards</li>
                                </ul>
                            </div>
                        </div>

                        <textarea name="data" id="dataInput" rows="12" required
                            class="block w-full rounded-xl border-2 border-gray-300 bg-white p-3 sm:p-4 text-xs font-mono leading-relaxed transition-all focus:border-blue-500 focus:ring-4 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:placeholder-gray-500 whitespace-pre resize-y"
                            placeholder="Pegue aquí los datos copiados de Excel o use el botón 'Cargar Archivo'...&#10;&#10;Ejemplo:&#10;Lote Enero 2026&#10;Box No    ICCID&#10;001       8952010123456789012&#10;002       8952010123456789013">{{ old('data') }}</textarea>
                    </div>
                </div>

                <!-- Opciones de Validación Inmediata -->
                @can('sim_cards.auto_validate')
                <div class="rounded-2xl border-2 {{ isset($batch) ? 'border-orange-200 bg-orange-50/50 dark:border-orange-500/20 dark:bg-orange-500/5' : 'border-indigo-100 bg-indigo-50/30 dark:border-indigo-500/20 dark:bg-indigo-500/5' }} p-5 sm:p-6" x-data="{ applyValidation: {{ old('apply_validation') ? 'true' : 'false' }} }">
                    <div class="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
                        <div class="space-y-1">
                            <h4 class="flex items-center gap-2 text-sm font-black uppercase tracking-wider {{ isset($batch) ? 'text-orange-900 dark:text-orange-100' : 'text-indigo-900 dark:text-indigo-100' }}">
                                <span class="material-symbols-outlined text-lg {{ isset($batch) ? 'text-orange-600 dark:text-orange-400' : 'text-indigo-600 dark:text-indigo-400' }}">task_alt</span>
                                Aplicar Validación Directa
                            </h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400 max-w-xl">
                                Si activas esta opción, las SIM cards ingresadas se registrarán automáticamente con estado <b>"En Stock"</b> y se asignarán al almacén que selecciones, saltándose el paso de recepción pendiente.
                            </p>
                            @if(isset($batch))
                            <p class="text-[10px] font-bold text-orange-600 dark:text-orange-400 mt-2 uppercase">
                                Nota: Esta validación directa solo aplicará a los <b>nuevos registros</b> agregados en esta edición.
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

                    <div x-show="applyValidation" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="mt-6 pt-5 border-t {{ isset($batch) ? 'border-orange-200/50 dark:border-orange-500/20' : 'border-indigo-200/50 dark:border-indigo-500/20' }}" style="display: none;">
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

                <!-- Submit Button -->
                <div
                    class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <button type="submit"
                        class="group relative flex-1 sm:flex-none inline-flex items-center justify-center gap-3 overflow-hidden rounded-2xl bg-brand-600 px-8 sm:px-10 py-4 text-sm sm:text-base font-black text-white shadow-lg transition-all hover:bg-brand-700 hover:-translate-y-1 active:translate-y-0">
                        <span class="material-symbols-outlined text-xl sm:text-2xl relative z-10">rocket_launch</span>
                        <span class="relative z-10 uppercase">Procesar Importación</span>
                        <span
                            class="hidden sm:inline absolute right-4 opacity-0 group-hover:opacity-100 group-hover:translate-x-0 translate-x-2 transition-all material-symbols-outlined text-xl z-10">arrow_forward</span>
                    </button>


                </div>
            </form>
        </div>

        <!-- Instructions Modal -->
        <x-ui.modal x-model="showInstructions" size="xl">
            <div class="p-4 sm:p-8">
                <!-- Header -->
                <div class="text-center mb-6 sm:mb-8">
                    <div
                        class="inline-flex h-12 w-12 sm:h-16 sm:w-16 items-center justify-center rounded-2xl sm:rounded-3xl bg-brand-50 text-brand-600 mb-4 sm:mb-5 shadow-sm ring-4 ring-brand-50/50 dark:bg-brand-500/20 dark:text-brand-400 dark:ring-brand-500/10">
                        <span class="material-symbols-outlined text-3xl sm:text-4xl">school</span>
                    </div>
                    <h3 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight leading-tight">
                        Guía de Importación</h3>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-2 max-w-md mx-auto leading-relaxed">
                        Sigue estas instrucciones para asegurar que tu archivo o datos sean procesados correctamente.
                    </p>
                </div>

                <!-- Content Grid -->
                <div class="grid gap-4 sm:gap-6 md:grid-cols-2 mb-6 sm:mb-8">
                    <!-- Estructura -->
                    <div
                        class="rounded-2xl sm:rounded-3xl border border-gray-100 bg-gray-50/50 p-4 sm:p-6 dark:border-gray-700 dark:bg-gray-800/50">
                        <h4
                            class="font-bold text-sm sm:text-base text-gray-900 dark:text-white mb-4 sm:mb-5 flex items-center gap-3">
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-white shadow-sm ring-1 ring-gray-100 dark:bg-gray-700 dark:ring-gray-600">
                                <span class="material-symbols-outlined text-brand-500 text-lg">table_chart</span>
                            </span>
                            Estructura Excel
                        </h4>
                        <div class="space-y-2 sm:space-y-3 relative">
                            <!-- Visual representation of rows -->
                            <div
                                class="flex items-center gap-3 p-2.5 sm:p-3 bg-white rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                                <span
                                    class="text-[10px] font-black text-gray-400 uppercase w-10 sm:w-12 text-right shrink-0">Fila
                                    1</span>
                                <div class="h-2 w-16 sm:w-20 rounded-full bg-brand-100 dark:bg-brand-500/20"></div>
                                <span
                                    class="text-[10px] sm:text-xs font-bold text-gray-700 dark:text-gray-300 truncate">Nombre
                                    Lote</span>
                            </div>
                            <div
                                class="flex items-center gap-3 p-2.5 sm:p-3 bg-white rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                                <span
                                    class="text-[10px] font-black text-gray-400 uppercase w-10 sm:w-12 text-right shrink-0">Fila
                                    2</span>
                                <div class="flex gap-1.5 flex-1 overflow-hidden">
                                    <div class="h-2 w-8 sm:w-10 rounded-full bg-gray-200 dark:bg-gray-700 shrink-0">
                                    </div>
                                    <div class="h-2 w-8 sm:w-10 rounded-full bg-gray-200 dark:bg-gray-700 shrink-0">
                                    </div>
                                    <div class="h-2 w-8 sm:w-10 rounded-full bg-gray-200 dark:bg-gray-700 shrink-0">
                                    </div>
                                </div>
                                <span
                                    class="text-[10px] sm:text-xs font-bold text-gray-700 dark:text-gray-300 shrink-0">Headers</span>
                            </div>
                            <div
                                class="flex items-center gap-3 p-2.5 sm:p-3 bg-white rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                                <span
                                    class="text-[10px] font-black text-gray-400 uppercase w-10 sm:w-12 text-right shrink-0">Fila
                                    3+</span>
                                <div class="flex gap-1.5 flex-1 overflow-hidden">
                                    <div class="h-2 w-8 sm:w-10 rounded-full bg-gray-100 dark:bg-gray-800 shrink-0">
                                    </div>
                                    <div class="h-2 w-8 sm:w-10 rounded-full bg-gray-100 dark:bg-gray-800 shrink-0">
                                    </div>
                                    <div class="h-2 w-8 sm:w-10 rounded-full bg-gray-100 dark:bg-gray-800 shrink-0">
                                    </div>
                                </div>
                                <span
                                    class="text-[10px] sm:text-xs font-bold text-gray-500 dark:text-gray-400 shrink-0">Datos</span>
                            </div>
                        </div>
                    </div>

                    <!-- Columnas -->
                    <div class="flex flex-col gap-4 sm:gap-6">
                        <div
                            class="flex-1 rounded-2xl sm:rounded-3xl border border-brand-100 bg-brand-50/50 p-4 sm:p-6 dark:border-brand-500/20 dark:bg-brand-500/5">
                            <h4
                                class="font-bold text-sm sm:text-base text-gray-900 dark:text-white mb-4 sm:mb-5 flex items-center gap-3">
                                <span
                                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-white shadow-sm ring-1 ring-brand-100 dark:bg-brand-900 dark:ring-brand-500/30">
                                    <span class="material-symbols-outlined text-brand-500 text-lg">checklist</span>
                                </span>
                                Requisitos
                            </h4>
                            <ul class="space-y-4">
                                <li class="flex items-start gap-3 sm:gap-4">
                                    <div
                                        class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-200 text-brand-700 dark:bg-brand-500/30 dark:text-white">
                                        <span class="material-symbols-outlined text-sm font-bold">check</span>
                                    </div>
                                    <div>
                                        <span class="block text-sm font-black text-gray-900 dark:text-white">Box No</span>
                                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Número de caja
                                            (Ej: 001)</span>
                                    </div>
                                </li>
                                <li class="flex items-start gap-3 sm:gap-4">
                                    <div
                                        class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-200 text-brand-700 dark:bg-brand-500/30 dark:text-white">
                                        <span class="material-symbols-outlined text-sm font-bold">check</span>
                                    </div>
                                    <div>
                                        <span class="block text-sm font-black text-gray-900 dark:text-white">ICCID</span>
                                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">ID de SIM (19-20
                                            dígitos)</span>
                                    </div>
                                </li>
                            </ul>
                        </div>

                        <!-- Mini Tip -->
                        <div
                            class="rounded-2xl sm:rounded-3xl bg-amber-50 p-4 sm:p-5 ring-1 ring-inset ring-amber-100 dark:bg-amber-500/10 dark:ring-amber-500/20">
                            <div class="flex gap-3">
                                <span
                                    class="material-symbols-outlined text-amber-500 dark:text-white shrink-0">lightbulb</span>
                                <div>
                                    <h5 class="font-bold text-gray-900 dark:text-white text-xs uppercase mb-1">Tip Pro
                                    </h5>
                                    <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400 font-medium">
                                        Puedes copiar la tabla directamente desde Excel (Ctrl+C) y pegarla aquí (Ctrl+V).
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-center">
                    <button @click="showInstructions = false"
                        class="inline-flex items-center justify-center w-full sm:w-auto rounded-xl bg-brand-600 px-10 sm:px-12 py-4 sm:py-4.5 text-xs font-black uppercase tracking-wide text-white shadow-lg shadow-brand-200 transition-all hover:bg-brand-700 hover:-translate-y-0.5 hover:shadow-xl dark:shadow-brand-900/30">
                        ¡Entendido, Comenzar!
                    </button>
                </div>
            </div>
        </x-ui.modal>
    </div>
@endsection
