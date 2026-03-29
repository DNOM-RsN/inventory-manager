@extends('layouts.app')

@section('content')
    <!-- Include html5-qrcode library -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Validación de Lote: {{ $gpsBatch->name }}" />
            <div>
                <span
                    class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset {{ $gpsBatch->type === 'box' ? 'bg-purple-50 text-purple-700 ring-purple-700/10 dark:bg-purple-400/10 dark:text-purple-400 dark:ring-purple-400/30' : 'bg-blue-50 text-blue-700 ring-blue-700/10 dark:bg-blue-400/10 dark:text-blue-400 dark:ring-blue-400/30' }}">
                    {{ $gpsBatch->type === 'box' ? 'MODO CAJA (TELTONIKA)' : 'MODO INDIVIDUAL (JIMI)' }}
                </span>
            </div>
            <x-ui.button variant="outline" size="sm" href="{{ route('gps-batches.index') }}">
                <span class="material-symbols-outlined text-sm!">arrow_back</span>
                Volver al Listado
            </x-ui.button>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Left Column: Scanner (Individual) OR Instructions (Box) -->
            <div class="lg:col-span-7 xl:col-span-8">
                @if ($gpsBatch->type === 'individual')
                    <!-- Scanner Area (Individual Mode) -->
                    <div
                        class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div class="border-b border-gray-100 p-5 dark:border-gray-800 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div
                                    class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100 text-blue-600 dark:bg-blue-500/20 dark:text-blue-400">
                                    <span class="material-symbols-outlined">qr_code_scanner</span>
                                </div>
                                <h3 class="text-base font-black text-gray-900 dark:text-white">Escáner de Cámara</h3>
                            </div>
                            <x-ui.button variant="danger" size="xs" id="stop-scanner-btn" onclick="stopScanner()"
                                className="hidden">
                                DETENER CÁMARA
                            </x-ui.button>
                        </div>

                        <div class="relative bg-gray-900 p-4">
                            <div id="qr-reader" class="mx-auto w-full overflow-hidden rounded-xl bg-black"
                                style="min-height: 400px;"></div>

                            <div id="qr-reader-results"
                                class="absolute inset-0 z-20 hidden flex-col items-center justify-center bg-emerald-600/95 text-white backdrop-blur-sm transition-all">
                                <div class="animate-bounce mb-4">
                                    <span class="material-symbols-outlined text-6xl">check_circle</span>
                                </div>
                                <p class="text-xl font-black uppercase tracking-widest">¡CAPTURA EXITOSA!</p>
                            </div>

                            <div id="scanner-placeholder"
                                class="absolute inset-0 flex flex-col items-center justify-center bg-gray-900/40 text-center z-10 backdrop-blur-xs">
                                <div class="rounded-2xl bg-white/10 p-8 backdrop-blur-md ring-1 ring-white/20">
                                    <span
                                        class="material-symbols-outlined text-5xl text-white/50 mb-4 animate-pulse">videocam_off</span>
                                    <h4 class="text-lg font-bold text-white mb-2">Escáner Listo</h4>
                                    <p class="text-sm text-white/60 mb-6 max-w-xs">Activa la cámara posterior para escanear
                                        el código QR o IMEI.</p>
                                    <x-ui.button type="button" onclick="startScanner()" variant="primary" size="lg"
                                        className="rounded-xl! px-8! shadow-xl">
                                        <span class="material-symbols-outlined">videocam</span>
                                        ENCENDER ESCÁNER
                                    </x-ui.button>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <!-- Box Mode Instructions/Placeholder -->
                    <div
                        class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 h-full">
                        <div class="border-b border-gray-100 p-5 dark:border-gray-800 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div
                                    class="flex h-10 w-10 items-center justify-center rounded-lg bg-purple-100 text-purple-600 dark:bg-purple-500/20 dark:text-purple-400">
                                    <span class="material-symbols-outlined">inventory_2</span>
                                </div>
                                <h3 class="text-base font-black text-gray-900 dark:text-white">Validación por Caja</h3>
                            </div>
                        </div>
                        <div class="p-8 flex flex-col items-center justify-center text-center h-full min-h-[300px]">
                            <div
                                class="w-20 h-20 bg-purple-50 rounded-full flex items-center justify-center mb-4 dark:bg-purple-900/20">
                                <span class="material-symbols-outlined text-4xl text-purple-500">package_2</span>
                            </div>
                            <h4 class="text-xl font-bold text-gray-900 dark:text-white mb-2">Ingrese el Código de Caja</h4>
                            <p class="text-gray-500 max-w-md mx-auto">
                                Al ingresar el código (ej. 037-654), el sistema validará automáticamente todos los
                                dispositivos asociados a esa caja que fueron cargados previamente.
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Stats and Form Area -->
            <div class="lg:col-span-5 xl:col-span-4 space-y-6">
                <!-- Progress Card (Same as before) -->
                <div
                    class="overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-4">Progreso del Lote</h3>
                    <div class="flex items-end justify-between mb-2">
                        <div>
                            <span
                                class="text-3xl font-black text-gray-900 dark:text-white">{{ $gpsBatch->received_count }}</span>
                            <span class="text-sm font-bold text-gray-400">/ {{ $gpsBatch->devices_count }} validados</span>
                        </div>
                        @php $percentage = $gpsBatch->devices_count > 0 ? round(($gpsBatch->received_count / $gpsBatch->devices_count) * 100) : 0; @endphp
                        <span
                            class="text-lg font-black {{ $percentage == 100 ? 'text-emerald-500' : 'text-blue-600' }}">{{ $percentage }}%</span>
                    </div>
                    <div class="h-3 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                        <div class="h-full rounded-full transition-all duration-1000 {{ $percentage == 100 ? 'bg-emerald-500' : 'bg-blue-600 shadow-[0_0_15px_rgba(37,99,235,0.4)]' }}"
                            style="width: {{ $percentage }}%"></div>
                    </div>
                </div>

                <!-- Manual Validation Form -->
                <div
                    class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="border-b border-gray-100 p-5 dark:border-gray-800">
                        <h3 class="text-base font-black text-gray-900 dark:text-white">Datos de Procesamiento</h3>
                    </div>
                    <form id="validationForm" action="{{ route('gps-batches.validate-box', $gpsBatch) }}" method="POST" enctype="multipart/form-data" 
                        class="p-6 space-y-4" x-data="{ uploadMode: 'manual' }">
                        @csrf
                        <div>
                            <label for="warehouse_id"
                                class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">Almacén de
                                Recepción</label>
                            <select name="warehouse_id" id="warehouse_id" required
                                class="block w-full rounded-xl border-gray-300 bg-gray-50 p-3 text-sm font-bold text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($gpsBatch->type === 'box')
                        <div class="space-y-1.5 mb-4">
                            <label class="px-1 text-xs font-bold uppercase tracking-wider text-gray-400">Método de Validación</label>
                            <div class="flex items-center gap-2 p-1.5 bg-gray-50 dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-700">
                                <button type="button" @click="uploadMode = 'manual'"
                                    :class="uploadMode === 'manual' ? 'bg-white shadow-sm text-blue-600' : 'text-gray-400 hover:text-gray-600'"
                                    class="flex-1 flex items-center justify-center gap-2 py-2 px-3 rounded-xl text-xs font-black uppercase tracking-widest transition-all">
                                    <span class="material-symbols-outlined text-sm">edit_note</span> Escáner o Pegar Texto
                                </button>
                                <button type="button" @click="uploadMode = 'file'"
                                    :class="uploadMode === 'file' ? 'bg-white shadow-sm text-emerald-600' : 'text-gray-400 hover:text-gray-600'"
                                    class="flex-1 flex items-center justify-center gap-2 py-2 px-3 rounded-xl text-xs font-black uppercase tracking-widest transition-all">
                                    <span class="material-symbols-outlined text-sm">upload_file</span> Cargar Excel/CSV
                                </button>
                            </div>
                        </div>
                        @endif

                        <div>
                            <label for="qr_content" x-show="uploadMode === 'manual'"
                                class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">
                                {{ $gpsBatch->type === 'box' ? 'Código de Caja o Celdas Copiadas de Excel' : 'Contenido Capturado' }}
                            </label>
                            
                            <div x-show="uploadMode === 'manual'">
                                @if ($gpsBatch->type === 'box')
                                    <textarea name="qr_content" id="qr_content" rows="4" autofocus :required="uploadMode === 'manual'"
                                        class="block w-full rounded-xl border-gray-300 bg-gray-50 p-4 font-mono text-sm font-medium text-gray-900 focus:border-purple-500 focus:ring-purple-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200"
                                        placeholder="Ej: 037-654 o pega las celdas directamente (Caja | IMEI)..."></textarea>
                                @else
                                    <textarea name="qr_content" id="qr_content" rows="4" required
                                        class="block w-full rounded-xl border-gray-300 bg-gray-50 p-4 font-mono text-[10px] text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200"
                                        placeholder="El contenido del escaneo aparecerá aquí automáticamente..."></textarea>
                                @endif
                            </div>

                            @if ($gpsBatch->type === 'box')
                            <div x-show="uploadMode === 'file'" style="display: none;" class="bg-emerald-50/30 border-2 border-dashed border-emerald-200 rounded-2xl p-6 text-center hover:border-emerald-400 transition-all dark:bg-emerald-900/10 dark:border-emerald-500/30 mt-2">
                                <span class="material-symbols-outlined text-3xl text-emerald-600 mb-2">table_view</span>
                                <h4 class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-tight">Cargar Archivo de Excel</h4>
                                <p class="text-[10px] text-gray-500 mb-4 mt-1">Soporta .xls, .xlsx y .csv (Columna A: Caja, Columna B: IMEI)</p>
                                <input type="file" name="file" accept=".xlsx,.xls,.csv" :required="uploadMode === 'file'"
                                    class="block w-full text-xs text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:font-black file:uppercase file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer">
                            </div>
                            @endif
                        </div>

                        <x-ui.button type="submit" id="submit-btn"
                            variant="{{ $gpsBatch->type === 'box' ? 'primary' : 'success' }}" fullWidth="true"
                            size="lg"
                            className="shadow-lg! {{ $gpsBatch->type === 'box' ? 'shadow-purple-900/20! bg-purple-600! hover:bg-purple-700!' : 'shadow-emerald-900/20!' }}">
                            <span
                                class="material-symbols-outlined">{{ $gpsBatch->type === 'box' ? 'check_circle' : 'inventory_2' }}</span>
                            {{ $gpsBatch->type === 'box' ? 'VALIDAR CAJA' : 'PROCESAR CAJA' }}
                        </x-ui.button>
                    </form>
                </div>

                <!-- Info Alert -->
                <div
                    class="rounded-2xl bg-gray-50 p-4 ring-1 ring-inset ring-gray-200 dark:bg-gray-900/30 dark:ring-gray-800">
                    <div class="flex gap-3">
                        <span class="material-symbols-outlined text-gray-400">info</span>
                        <p class="text-xs leading-relaxed text-gray-500 font-medium">
                            @if ($gpsBatch->type === 'box')
                                Ingrese el código de la caja tal cual aparece en la etiqueta. El sistema buscará todos los
                                equipos vinculados a ese código.
                            @else
                                Validar equipos por escaneo. El sistema detectará automáticamente el Boxno y los IMEIs.
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let html5QrCode = null;

        function startScanner() {
            document.getElementById('scanner-placeholder').classList.add('hidden');
            document.getElementById('stop-scanner-btn').classList.remove('hidden');

            html5QrCode = new Html5Qrcode("qr-reader");
            const config = {
                fps: 20,
                qrbox: {
                    width: 280,
                    height: 280
                },
                aspectRatio: 1.0
            };

            html5QrCode.start({
                    facingMode: "environment"
                },
                config,
                (decodedText, decodedResult) => {
                    // Success!
                    document.getElementById('qr_content').value = decodedText;
                    document.getElementById('qr-reader-results').classList.remove('hidden');

                    // Vibración si está disponible
                    if (window.navigator.vibrate) window.navigator.vibrate(100);

                    // Stop scanner immediately
                    stopScanner();

                    // Auto-submit after 800ms
                    setTimeout(() => {
                        document.getElementById('submit-btn').innerHTML = `
                            <svg class="animate-spin h-5 w-5 mr-3 text-white" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            PROCESANDO...
                        `;
                        document.getElementById('validationForm').submit();
                    }, 800);
                },
                (errorMessage) => {
                    // console.log("Scanning...");
                }
            ).catch((err) => {
                console.error("Unable to start scanner", err);
                alert("Error: No se pudo acceder a la cámara. Revisa los permisos.");
                stopScanner();
            });
        }

        function stopScanner() {
            if (html5QrCode && html5QrCode.getState() === 2) { // 2 = SCANNING
                html5QrCode.stop().then(() => {
                    document.getElementById('scanner-placeholder').classList.remove('hidden');
                    document.getElementById('stop-scanner-btn').classList.add('hidden');
                }).catch(err => console.error("Error stopping scanner", err));
            } else {
                document.getElementById('scanner-placeholder').classList.remove('hidden');
                document.getElementById('stop-scanner-btn').classList.add('hidden');
            }
        }
    </script>
@endsection
