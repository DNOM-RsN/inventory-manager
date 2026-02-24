@extends('layouts.app')

@section('content')
    <!-- Include html5-qrcode library -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

    <div class="space-y-6" x-data="{
        mode: '{{ session('success_data.last_mode') ?? 'imei' }}',
        cameraActive: false
    }">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Traslado y Recepción de GPS" />
            <div class="flex items-center gap-3">
                <x-ui.button variant="outline" size="sm" href="{{ route('warehouses.index') }}">
                    <span class="material-symbols-outlined !text-sm">inventory</span>
                    Gestionar Almacenes
                </x-ui.button>
                <div class="flex items-center gap-2 border-l border-gray-100 pl-3 dark:border-gray-800">
                    <span class="flex h-2 w-2 animate-pulse rounded-full bg-emerald-500"></span>
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Sistema en Vivo</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Processing Panel -->
            <div class="lg:col-span-5 xl:col-span-4 space-y-6">
                <div
                    class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div
                        class="border-b border-gray-100 p-5 dark:border-gray-800 flex items-center justify-between bg-gray-50/50 dark:bg-gray-900/20">
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-600 text-white shadow-lg shadow-blue-200 dark:shadow-none">
                                <span class="material-symbols-outlined">move_up</span>
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Panel
                                    de Traslado</h3>
                                <p class="text-[10px] font-bold text-gray-400 uppercase">Mover equipos a almacén</p>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('gps-devices.reception.store') }}" method="POST" class="p-6 space-y-6"
                        id="reception-form">
                        @csrf

                        <!-- Mode Selection -->
                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-3">Método
                                de Selección</label>
                            <div class="grid grid-cols-2 gap-3">
                                <!-- Option: Individual -->
                                <label
                                    class="relative flex cursor-pointer rounded-xl border-2 p-4 shadow-sm transition-all duration-200"
                                    :class="mode === 'imei' ?
                                        'border-brand-600 bg-brand-50/50 dark:bg-brand-500/5 ring-1 ring-brand-300' :
                                        'border-gray-100 bg-white dark:border-gray-700 dark:bg-gray-900/40 hover:border-brand-200'">
                                    <input type="radio" name="scan_mode" value="imei" class="sr-only" x-model="mode"
                                        @change="updateUI()">
                                    <div class="flex flex-1 flex-col items-center text-center">
                                        <div class="mb-2 flex h-12 w-12 items-center justify-center rounded-xl transition-all duration-200"
                                            :class="mode === 'imei' ? 'bg-brand-600 text-white shadow-lg shadow-brand-200' :
                                                'bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400'">
                                            <span class="material-symbols-outlined text-2xl">barcode_scanner</span>
                                        </div>
                                        <span
                                            class="block text-xs font-black uppercase tracking-tight transition-colors duration-200"
                                            :class="mode === 'imei' ? 'text-brand-600' : 'text-gray-900 dark:text-white'">Individual</span>
                                    </div>
                                    <div x-show="mode === 'imei'" x-transition class="absolute top-2 right-2">
                                        <span class="material-symbols-outlined text-brand-600 text-lg">check_circle</span>
                                    </div>
                                </label>

                                <!-- Option: Por Caja -->
                                <label
                                    class="relative flex cursor-pointer rounded-xl border-2 p-4 shadow-sm transition-all duration-200"
                                    :class="mode === 'box' ?
                                        'border-success-600 bg-success-50/50 dark:bg-success-500/5 ring-1 ring-success-300' :
                                        'border-gray-100 bg-white dark:border-gray-700 dark:bg-gray-900/40 hover:border-success-200'">
                                    <input type="radio" name="scan_mode" value="box" class="sr-only" x-model="mode"
                                        @change="updateUI()">
                                    <div class="flex flex-1 flex-col items-center text-center">
                                        <div class="mb-2 flex h-12 w-12 items-center justify-center rounded-xl transition-all duration-200"
                                            :class="mode === 'box' ?
                                                'bg-success-600 text-white shadow-lg shadow-success-200' :
                                                'bg-success-50 text-success-600 dark:bg-success-500/10 dark:text-success-400'">
                                            <span class="material-symbols-outlined text-2xl">package_2</span>
                                        </div>
                                        <span
                                            class="block text-xs font-black uppercase tracking-tight transition-colors duration-200"
                                            :class="mode === 'box' ? 'text-success-600' : 'text-gray-900 dark:text-white'">Por
                                            Caja</span>
                                    </div>
                                    <div x-show="mode === 'box'" x-transition class="absolute top-2 right-2">
                                        <span class="material-symbols-outlined text-success-600 text-lg">check_circle</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Warehouse Selection -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label for="warehouse_id"
                                    class="block text-[10px] font-black uppercase tracking-widest text-gray-400">Almacén de
                                    Destino</label>
                                <a href="{{ route('warehouses.index') }}"
                                    class="text-[10px] font-black uppercase text-brand-600 hover:text-brand-700 transition-colors">
                                    Configurar Almacenes
                                </a>
                            </div>
                            <select name="warehouse_id" id="warehouse_id" required
                                class="block w-full rounded-xl border-gray-300 bg-gray-50 p-3 text-sm font-bold text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Box Code (Dynamic) -->
                        <div id="box-code-wrapper" x-show="mode === 'imei'"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 -translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0">
                            <label for="box_code"
                                class="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-2">Asignar a
                                Caja (Opcional)</label>
                            <div class="relative">
                                <span
                                    class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">inventory_2</span>
                                <input type="text" name="box_code" id="box_code"
                                    class="block w-full rounded-xl border-gray-300 bg-gray-50 p-3 pl-10 text-sm font-bold text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                    placeholder="Ej. CAJA-01"
                                    value="{{ session('success_data.last_box_code') ?? old('box_code') }}">
                            </div>
                        </div>

                        <div class="flex items-center justify-between">
                            <label for="code"
                                class="text-[10px] font-black uppercase tracking-widest text-gray-400">Capturador de
                                Equipos</label>

                            <!-- Custom button without ::variant conflict -->
                            <button type="button" id="camera-btn"
                                :class="cameraActive ?
                                    'bg-rose-600 text-white shadow-lg shadow-rose-200 hover:bg-rose-700' :
                                    'bg-brand-600 text-white shadow-lg shadow-brand-200 hover:bg-brand-700'"
                                class="inline-flex items-center justify-center gap-2 rounded-lg px-3 py-2 text-xs font-bold transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2"
                                @click="cameraActive = !cameraActive; toggleCamera()">
                                <span class="material-symbols-outlined !text-sm"
                                    x-text="cameraActive ? 'videocam_off' : 'videocam'"></span>
                                <span x-text="cameraActive ? 'Detener Cámara' : 'Activar Cámara'"></span>
                            </button>
                        </div>

                        <!-- Integrated Camera View -->
                        <div id="camera-container"
                            class="hidden relative overflow-hidden rounded-xl border-2 border-dashed border-blue-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900/50">
                            <div id="qr-reader" class="w-full overflow-hidden"></div>
                            <div id="qr-reader-results"
                                class="absolute inset-0 z-10 hidden flex-col items-center justify-center bg-emerald-600/90 text-white"
                                :class="{ 'flex': !document.getElementById('qr-reader-results').classList.contains('hidden') }">
                                <span class="material-symbols-outlined text-3xl mb-1 animate-bounce">check_circle</span>
                                <p class="text-[10px] font-black uppercase tracking-widest">Código Detectado</p>
                            </div>
                        </div>

                        <div class="relative group">
                            <input type="text" name="code" id="code"
                                class="block w-full rounded-xl border-2 border-gray-100 bg-gray-50 p-5 text-center text-2xl font-black tracking-[0.2em] text-blue-600 shadow-inner group-focus-within:border-blue-500 dark:border-gray-700 dark:bg-gray-900 dark:text-blue-400 dark:group-focus-within:border-blue-400 transition-all"
                                placeholder="---- ---- ----" autofocus required autocomplete="off">
                            <div
                                class="absolute inset-y-0 right-4 flex items-center pointer-events-none opacity-0 group-focus-within:opacity-100 transition-opacity">
                                <span class="flex h-2 w-2 rounded-full bg-blue-500 animate-pulse"></span>
                            </div>
                        </div>
                        <p class="text-center text-[10px] font-bold text-gray-400 uppercase italic">Esperando lectura
                            física o de cámara...</p>

                        <div class="pt-4">
                            <x-ui.button type="submit" variant="grad-primary" fullWidth="true" size="lg"
                                className="!rounded-xl shadow-xl">
                                <span class="material-symbols-outlined">send</span>
                                Procesar Manualmente
                            </x-ui.button>
                        </div>
                    </form>
                </div>

                <!-- Info Help -->
                <div
                    class="flex w-full overflow-hidden rounded-2xl border border-warning-200 border-l-4 border-l-warning-500 bg-warning-50/50 shadow-sm dark:border-warning-900/50 dark:border-l-warning-500 dark:bg-warning-500/10">
                    <div class="flex items-start gap-3 sm:gap-4 p-4 sm:p-5 w-full">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-warning-500 text-white shadow-lg shadow-warning-500/30">
                            <span class="material-symbols-outlined">lightbulb</span>
                        </div>
                        <div class="flex-1">
                            <h5 class="mb-1 text-sm font-black uppercase tracking-wide text-warning-700 dark:text-white">
                                Tip Pro
                            </h5>
                            <p class="text-[11px] sm:text-xs font-medium leading-relaxed text-gray-700 dark:text-gray-300">
                                El sistema procesa automáticamente el código en cuanto detecta el <span
                                    class="font-black text-gray-900 dark:text-white">ENTER</span> del escáner o el
                                <span class="font-black text-gray-900 dark:text-white">QR</span> de la cámara.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Activity Feed -->
            <div class="lg:col-span-7 xl:col-span-8 flex flex-col">
                <div
                    class="flex-1 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 flex flex-col">
                    <div class="border-b border-gray-100 p-5 dark:border-gray-800 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-gray-400">history</span>
                            <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Actividad
                                de la Sesión</h3>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-bold uppercase text-gray-400">Registros:</span>
                            <span
                                class="rounded bg-gray-100 px-2 py-0.5 text-[10px] font-black text-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ count(session('reception_history', [])) }}</span>
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto custom-scrollbar p-6 space-y-4 h-[500px] max-h-[500px]">
                        @php
                            $history = session('reception_history', []);
                        @endphp

                        @forelse($history as $item)
                            <div
                                class="group relative flex items-center gap-4 rounded-2xl border border-gray-100 bg-white p-4 transition-all hover:bg-gray-50 hover:shadow-md dark:border-gray-700/50 dark:bg-gray-900/40 dark:hover:bg-gray-800/60">
                                <div @class([
                                    'flex h-12 w-12 shrink-0 items-center justify-center rounded-xl shadow-inner',
                                    'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400' =>
                                        $item['count'] > 0,
                                    'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400' =>
                                        $item['count'] == 0,
                                ])>
                                    @if ($item['mode'] === 'imei')
                                        <span class="material-symbols-outlined">barcode_scanner</span>
                                    @else
                                        <span class="material-symbols-outlined">inventory_2</span>
                                    @endif
                                </div>

                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between mb-1">
                                        <p
                                            class="truncate font-mono text-sm font-black tracking-widest text-gray-900 dark:text-white uppercase">
                                            {{ $item['code'] }}
                                        </p>
                                        <span
                                            class="text-[10px] font-medium text-gray-400 tabular-nums">{{ $item['time'] }}</span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3">
                                        <div class="flex items-center gap-1">
                                            <span
                                                class="material-symbols-outlined text-[12px] text-gray-400">location_on</span>
                                            <span
                                                class="text-[10px] font-bold uppercase text-gray-500">{{ $item['warehouse'] }}</span>
                                        </div>
                                        @if ($item['box_code'] && $item['mode'] === 'imei')
                                            <div class="flex items-center gap-1">
                                                <span
                                                    class="material-symbols-outlined text-[12px] text-blue-500">package_2</span>
                                                <span
                                                    class="text-[10px] font-bold uppercase text-blue-600/70">{{ $item['box_code'] }}</span>
                                            </div>
                                        @endif
                                        <span @class([
                                            'rounded-md px-1.5 py-0.5 text-[10px] font-black uppercase tracking-tighter',
                                            'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400' =>
                                                $item['mode'] === 'imei',
                                            'bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-400' =>
                                                $item['mode'] === 'box',
                                        ])>
                                            {{ $item['mode'] === 'imei' ? 'Individual' : 'Lote / Caja' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="text-right">
                                    <div @class([
                                        'text-xs font-black uppercase tracking-widest',
                                        'text-emerald-500' => $item['count'] > 0,
                                        'text-rose-500' => $item['count'] == 0,
                                    ])>
                                        {{ $item['count'] > 0 ? 'OK' : 'ERR' }}
                                    </div>
                                    <p class="text-[10px] font-bold text-gray-400 uppercase">{{ $item['count'] }} uds</p>
                                </div>
                            </div>
                        @empty
                            <div class="flex h-full flex-col items-center justify-center py-20 text-center">
                                <div
                                    class="mb-4 flex h-20 w-20 items-center justify-center rounded-full bg-gray-50 dark:bg-gray-900">
                                    <span
                                        class="material-symbols-outlined text-4xl text-gray-300 animate-pulse">qr_code_2</span>
                                </div>
                                <h4 class="text-sm font-black text-gray-400 uppercase tracking-widest">Esperando Actividad
                                </h4>
                                <p class="mt-2 text-xs text-gray-500 max-w-[200px]">Los equipos procesados aparecerán aquí
                                    en tiempo real.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Floating Toast Feedback -->
        @if (session('success') || session('error'))
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-300"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 scale-95"
                class="fixed bottom-8 left-1/2 -translate-x-1/2 z-[9999] w-full max-w-sm px-4 sm:px-0 sm:left-auto sm:right-8 sm:translate-x-0">
                <div
                    class="overflow-hidden rounded-2xl p-4 shadow-2xl backdrop-blur-md ring-1 {{ session('success') ? 'bg-emerald-600/95 ring-emerald-500 text-white' : 'bg-rose-600/95 ring-rose-500 text-white' }}">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/20">
                            <span class="material-symbols-outlined">{{ session('success') ? 'check' : 'warning' }}</span>
                        </div>
                        <div class="flex-1">
                            <p class="text-[10px] font-black uppercase tracking-widest opacity-80 leading-none mb-1">
                                {{ session('success') ? 'Operación Exitosa' : 'Fallo en Lectura' }}
                            </p>
                            <p class="text-sm font-bold leading-tight line-clamp-2 text-balance">
                                {{ session('success') ?? session('error') }}</p>
                        </div>
                        <button @click="show = false" class="text-white/50 hover:text-white transition-colors">
                            <span class="material-symbols-outlined text-sm">close</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif


    </div>

    <style>
        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.05);
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.1);
            border-radius: 20px;
        }

        .dark .custom-scrollbar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }

        .dark .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
        }
    </style>

    <script>
        let html5QrCode = null;

        function toggleCamera() {
            const container = document.getElementById('camera-container');
            const btn = document.getElementById('camera-btn');

            if (container.classList.contains('hidden')) {
                startScanner();
            } else {
                stopScanner();
            }
        }

        function startScanner() {
            document.getElementById('camera-container').classList.remove('hidden');

            html5QrCode = new Html5Qrcode("qr-reader");
            const config = {
                fps: 20,
                qrbox: {
                    width: 250,
                    height: 250
                },
                aspectRatio: 1.0
            };

            html5QrCode.start({
                    facingMode: "environment"
                },
                config,
                (decodedText, decodedResult) => {
                    document.getElementById('code').value = decodedText;
                    document.getElementById('qr-reader-results').classList.remove('hidden');

                    if (window.navigator.vibrate) window.navigator.vibrate(100);

                    setTimeout(() => {
                        document.getElementById('reception-form').submit();
                    }, 500);
                },
                (errorMessage) => {}
            ).catch((err) => {
                console.error(err);
                alert("Error al iniciar cámara. Revisa los permisos.");
                stopScanner();
            });
        }

        function stopScanner() {
            if (html5QrCode && html5QrCode.getState() === 2) {
                html5QrCode.stop().then(() => {
                    document.getElementById('camera-container').classList.add('hidden');
                    resetCameraBtn();
                });
            } else {
                document.getElementById('camera-container').classList.add('hidden');
                resetCameraBtn();
            }
        }

        function resetCameraBtn() {
            // UI state is handled by Alpine.js cameraActive variable
        }

        document.addEventListener('DOMContentLoaded', function() {
            const boxWrapper = document.getElementById('box-code-wrapper');
            const codeInput = document.getElementById('code');

            // The updateUI logic is now handled by Alpine but we need this for initial load and focus
            window.updateUI = function() {
                const modeInput = document.querySelector('input[name="scan_mode"]:checked');
                if (!modeInput) return;

                const mode = modeInput.value;
                if (mode === 'imei') {
                    if (boxWrapper) boxWrapper.classList.remove('hidden');
                    codeInput.placeholder = "ESCANEE IMEI";
                } else {
                    if (boxWrapper) boxWrapper.classList.add('hidden');
                    codeInput.placeholder = "ESCANEE LOTE";
                }
                codeInput.focus();
            };

            updateUI();

            // Auto-focus persistence
            document.addEventListener('click', (e) => {
                const isInteractive = e.target.closest('button, input, select, a');
                if (!isInteractive && codeInput) {
                    codeInput.focus();
                }
            });
        });
    </script>
@endsection
