@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-4xl" x-data="gpsProgramming()">
        <x-common.page-breadcrumb pageTitle="Programación de GPS y SIM Cards" />

        <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white/90">Vincular Equipo</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Escanee o ingrese manualmente el IMEI del GPS y
                    luego el
                    ICCID de la SIM Card disponible en inventario.</p>
            </div>
            <div class="shrink-0">
                <a href="{{ route('inventory.gps-devices.programming-history') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-black uppercase tracking-tight text-gray-700 shadow-sm transition-all hover:bg-gray-50 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3">
                    <span class="material-symbols-outlined text-sm">history</span>
                    Historial
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 relative">

            <!-- Step 1: GPS Section -->
            <div class="space-y-6 transition-all duration-500 relative"
                :class="gpsLocked ? 'md:scale-[0.98] opacity-90' : 'scale-100 z-10'">
                <div class="rounded-3xl border border-gray-200 bg-white p-6 md:p-8 dark:border-white/[0.05] dark:bg-gray-900 transition-all duration-500 relative overflow-visible"
                    :class="gpsLocked ?
                        'border-brand-200 bg-gradient-to-br from-brand-50/50 to-white dark:border-brand-500/30 dark:from-brand-500/10 dark:to-gray-900 shadow-sm' :
                        (!gpsLocked && !simLocked ?
                            'ring-4 ring-brand-500/20 shadow-2xl shadow-brand-500/10 border-transparent md:scale-[1.02]' :
                            'shadow-sm')">
                    <div class="flex items-center gap-3 mb-5">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-600 dark:bg-blue-500/20 dark:text-blue-400">
                            <span class="material-symbols-outlined">router</span>
                        </div>
                        <h3 class="text-lg font-bold text-gray-800 dark:text-white/90">1. Escanear GPS</h3>
                    </div>

                    <div class="relative group" x-show="!gpsLocked" @click.outside="showGpsDropdown = false">
                        <form @submit.prevent="lookupGps" class="relative">
                            <span
                                class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-xl transition-colors group-focus-within:text-brand-500">barcode_scanner</span>
                            <input type="text" x-model="gpsImei" x-ref="gpsInput" placeholder="Ingrese el IMEI del GPS"
                                @input.debounce.300ms="fetchGpsSuggestions"
                                @focus="if(gpsImei.length >= 2) showGpsDropdown = true"
                                class="w-full rounded-2xl border-2 border-gray-200 bg-gray-50 py-4 pl-12 pr-[130px] text-xs sm:text-[13px] font-mono font-bold text-gray-800 focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:focus:border-brand-500 transition-all uppercase tracking-wider shadow-inner placeholder:font-medium placeholder:tracking-normal placeholder:text-gray-400"
                                required autocomplete="off">
                            <div
                                class="absolute right-2 top-1/2 -translate-y-1/2 flex items-center gap-1 bg-white p-1 rounded-xl shadow-sm border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                                <button type="button" @click="startScanner('gps')" title="Escanear con Cámara"
                                    class="h-10 w-10 flex items-center justify-center rounded-lg bg-gray-50 text-gray-600 hover:bg-gray-200 hover:text-brand-600 transition-colors dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-brand-400">
                                    <span class="material-symbols-outlined text-[20px]">photo_camera</span>
                                </button>
                                <button type="submit"
                                    class="h-10 px-4 rounded-lg bg-gray-900 text-white text-xs font-bold hover:bg-black transition-colors dark:bg-gray-700 dark:hover:bg-gray-600">
                                    Buscar
                                </button>
                            </div>
                        </form>

                        <!-- Autocomplete Dropdown -->
                        <ul x-show="showGpsDropdown && gpsSuggestions.length > 0" x-transition
                            class="absolute z-50 w-full mt-2 bg-white border border-gray-100 rounded-xl shadow-xl dark:bg-gray-800 dark:border-gray-700 max-h-60 overflow-y-auto">
                            <template x-for="item in gpsSuggestions" :key="item.value">
                                <li @click="selectGpsSuggestion(item.value)"
                                    class="px-5 py-3 hover:bg-brand-50 cursor-pointer border-b border-gray-50 last:border-0 dark:hover:bg-brand-500/20 dark:border-gray-700/50 transition-colors">
                                    <div class="font-mono font-bold text-gray-800 dark:text-white" x-text="item.value">
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400"
                                        x-text="item.text.replace(item.value, '').trim()"></div>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <!-- GPS Feedback Details -->
                    <template x-if="gpsData">
                        <div class="animate-fadeIn mt-2">
                            <div
                                class="rounded-xl border border-gray-100 bg-gray-50/50 p-4 dark:border-white/[0.05] dark:bg-white/[0.02]">
                                <div class="flex justify-between items-start mb-3">
                                    <div>
                                        <div class="text-[10px] font-black uppercase text-gray-400 tracking-wider">IMEI
                                            Localizado</div>
                                        <div class="text-lg font-mono font-black text-gray-800 dark:text-gray-100"
                                            x-text="gpsData.imei"></div>
                                    </div>
                                    <button @click="resetGps" type="button"
                                        class="text-gray-400 hover:text-red-500 transition-colors tooltip"
                                        title="Cambiar GPS">
                                        <span class="material-symbols-outlined">close</span>
                                    </button>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <div class="text-[10px] text-gray-500 uppercase font-medium">Marca / Modelo</div>
                                        <div class="text-xs font-bold text-gray-700 dark:text-gray-300"
                                            x-text="(gpsData.brand || 'N/A') + ' / ' + (gpsData.model || 'N/A')"></div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] text-gray-500 uppercase font-medium mb-1">Estado</div>
                                        <div class="flex items-center">
                                            <span
                                                class="flex h-5 items-center justify-center rounded px-2 text-[10px] font-bold uppercase tracking-wider"
                                                :class="{
                                                    'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400': gpsData
                                                        .status.toLowerCase() === 'stock',
                                                    'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400': gpsData
                                                        .status.toLowerCase() !== 'stock'
                                                }"
                                                x-text="translateStatus(gpsData.status)">
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <template x-if="gpsData.current_sim">
                                    <div
                                        class="mt-4 flex items-center gap-2 rounded-lg bg-red-50 p-3 text-red-600 border border-red-100 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400">
                                        <span class="material-symbols-outlined text-[16px]">warning</span>
                                        <div class="text-xs font-medium">
                                            Este GPS ya tiene una <span class="font-bold">SIM enlazada</span> (<span
                                                x-text="gpsData.current_sim"></span>). Programar una nueva sobrescribirá
                                            este estado.
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Arrow connector (Desktop only) -->
            <div
                class="hidden md:flex absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 h-10 w-10 items-center justify-center rounded-full bg-white border border-gray-200 shadow-sm z-10 dark:bg-gray-800 dark:border-gray-700 text-gray-400">
                <span class="material-symbols-outlined">arrow_forward</span>
            </div>

            <!-- Step 2: SIM Section -->
            <div class="space-y-6 transition-all duration-500 relative"
                :class="!gpsLocked ? 'opacity-40 pointer-events-none grayscale-[30%] scale-95' : (simLocked ?
                    'md:scale-[0.98] opacity-90' : 'scale-100 z-10')">
                <div class="rounded-3xl border border-gray-200 bg-white p-6 md:p-8 dark:border-white/[0.05] dark:bg-gray-900 transition-all duration-500 relative overflow-visible"
                    :class="simLocked ?
                        'border-emerald-200 bg-gradient-to-br from-emerald-50/50 to-white dark:border-emerald-500/30 dark:from-emerald-500/10 dark:to-gray-900 shadow-sm' :
                        (gpsLocked && !simLocked ?
                            'ring-4 ring-emerald-500/20 shadow-2xl shadow-emerald-500/10 border-transparent md:scale-[1.02]' :
                            'shadow-sm')">
                    <div class="flex items-center gap-3 mb-5">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400">
                            <span class="material-symbols-outlined">sim_card</span>
                        </div>
                        <h3 class="text-lg font-bold text-gray-800 dark:text-white/90">2. Escanear SIM Card</h3>
                    </div>

                    <div class="relative group" x-show="!simLocked" @click.outside="showSimDropdown = false">
                        <form @submit.prevent="lookupSim" class="relative">
                            <span
                                class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-xl transition-colors group-focus-within:text-emerald-500">barcode_scanner</span>
                            <input type="text" x-model="simIccid" x-ref="simInput" placeholder="Ingrese el ICCID"
                                @input.debounce.300ms="fetchSimSuggestions"
                                @focus="if(simIccid.length >= 2) showSimDropdown = true"
                                class="w-full rounded-2xl border-2 border-gray-200 bg-gray-50 py-4 pl-12 pr-[130px] text-xs sm:text-[13px] font-mono font-bold text-gray-800 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:focus:border-emerald-500 transition-all tracking-wider shadow-inner placeholder:font-medium placeholder:tracking-normal placeholder:text-gray-400"
                                required autocomplete="off" :disabled="!gpsLocked">
                            <div class="absolute right-2 top-1/2 -translate-y-1/2 flex items-center gap-1 bg-white p-1 rounded-xl shadow-sm border border-gray-100 dark:bg-gray-800 dark:border-gray-700"
                                :class="!gpsLocked ? 'opacity-50' : ''">
                                <button type="button" :disabled="!gpsLocked" @click="startScanner('sim')"
                                    title="Escanear con Cámara"
                                    class="h-10 w-10 flex items-center justify-center rounded-lg bg-gray-50 text-gray-600 hover:bg-gray-200 hover:text-emerald-600 transition-colors dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-emerald-400 disabled:cursor-not-allowed">
                                    <span class="material-symbols-outlined text-[20px]">photo_camera</span>
                                </button>
                                <button type="submit" :disabled="!gpsLocked"
                                    class="h-10 px-4 rounded-lg bg-gray-900 text-white text-xs font-bold hover:bg-black transition-colors dark:bg-gray-700 dark:hover:bg-gray-600 disabled:cursor-not-allowed">
                                    Buscar
                                </button>
                            </div>
                        </form>

                        <!-- Autocomplete Dropdown -->
                        <ul x-show="showSimDropdown && simSuggestions.length > 0" x-transition
                            class="absolute z-50 w-full mt-2 bg-white border border-gray-100 rounded-xl shadow-xl dark:bg-gray-800 dark:border-gray-700 max-h-60 overflow-y-auto">
                            <template x-for="item in simSuggestions" :key="item.value">
                                <li @click="selectSimSuggestion(item.value)"
                                    class="px-5 py-3 hover:bg-emerald-50 cursor-pointer border-b border-gray-50 last:border-0 dark:hover:bg-emerald-500/20 dark:border-gray-700/50 transition-colors">
                                    <div class="font-mono font-bold text-gray-800 dark:text-white" x-text="item.value">
                                    </div>
                                    <div class="text-[10px] uppercase font-bold text-emerald-600 mt-0.5"
                                        x-text="item.text.replace(item.value, '').replace('-', '').trim()"></div>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <!-- SIM Feedback Details -->
                    <template x-if="simData">
                        <div class="animate-fadeIn mt-2">
                            <div
                                class="rounded-xl border border-gray-100 bg-gray-50/50 p-4 dark:border-white/[0.05] dark:bg-white/[0.02]">
                                <div class="flex justify-between items-start mb-3">
                                    <div>
                                        <div class="text-[10px] font-black uppercase text-gray-400 tracking-wider">ICCID
                                            Validado</div>
                                        <div class="text-lg font-mono font-black text-gray-800 dark:text-gray-100"
                                            x-text="simData.iccid"></div>
                                    </div>
                                    <button @click="resetSim" type="button"
                                        class="text-gray-400 hover:text-red-500 transition-colors tooltip"
                                        title="Cambiar SIM">
                                        <span class="material-symbols-outlined">close</span>
                                    </button>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span
                                        class="flex h-5 items-center justify-center rounded px-2 text-[10px] font-bold uppercase tracking-wider"
                                        :class="{
                                            'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400': simData
                                                .status.toLowerCase() === 'stock',
                                            'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400': simData
                                                .status.toLowerCase() !== 'stock'
                                        }"
                                        x-text="translateStatus(simData.status)">
                                    </span>
                                    <span class="text-xs text-gray-500 font-medium">Disponible para enlace</span>
                                </div>
                            </div>
                        </div>
                </div>
            </div>
            </template>
        </div>
    </div>
    </div>

    <!-- Action Bar -->
    <div class="mt-8 flex justify-end animate-fadeIn" x-show="gpsLocked && simLocked">
        <button @click="linkDevices" :disabled="isLinking"
            class="flex items-center gap-3 rounded-2xl bg-brand-600 px-8 py-4 text-base font-black uppercase tracking-widest text-white shadow-lg shadow-brand-200 transition-all hover:bg-brand-700 hover:scale-[1.02] active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed dark:shadow-none min-w-[300px] justify-center">
            <span class="material-symbols-outlined text-xl" :class="isLinking ? 'animate-spin' : ''"
                x-text="isLinking ? 'progress_activity' : 'link'"></span>
            <span x-text="isLinking ? 'Enlazando...' : 'Vincular y Guardar'"></span>
        </button>
    </div>

    <!-- Camera Scanner Modal -->
    <div x-show="showScanner" style="display: none;"
        class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/80 px-4 py-6 backdrop-blur-sm"
        x-transition>
        <div class="w-full max-w-md bg-white dark:bg-gray-800 rounded-3xl overflow-hidden shadow-2xl flex flex-col"
            @click.outside="stopScanner()">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
                <h3 class="text-lg font-bold text-gray-800 dark:text-white"
                    x-text="scannerTarget === 'gps' ? 'Escanear IMEI (GPS)' : 'Escanear ICCID (SIMCard)'"></h3>
                <button @click="stopScanner()" type="button"
                    class="text-gray-400 hover:text-red-500 transition-colors w-8 h-8 flex items-center justify-center rounded-full bg-gray-50 dark:bg-gray-900">
                    <span class="material-symbols-outlined text-lg">close</span>
                </button>
            </div>
            <div class="p-2 bg-black relative">
                <div id="reader" class="w-full text-white bg-black rounded-2xl overflow-hidden"
                    x-ref="readerContainer"></div>
                <div x-show="isScannerStarting"
                    class="absolute inset-0 flex flex-col items-center justify-center bg-black/80 text-white z-10 rounded-2xl">
                    <span
                        class="material-symbols-outlined animate-spin text-4xl mb-2 text-brand-500">progress_activity</span>
                    <span class="text-xs text-gray-300 font-medium">Iniciando cámara...</span>
                </div>
            </div>
            <div class="p-4 bg-gray-50 dark:bg-gray-900/50 text-center text-xs text-gray-500 font-medium">
                Apunta la cámara de tu dispositivo hacia el código de barras principal. La captura se realizará
                automáticamente.
            </div>
        </div>
    </div>
    </div>

    @push('scripts')
        <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
        <script>
            function gpsProgramming() {
                return {
                    statusTranslations: {
                        'stock': 'En Stock',
                        'checked': 'Revisado',
                        'programmed': 'Programado',
                        'damaged': 'Dañado',
                        'pending_check': 'Pendiente Revisión',
                        'pending_reception': 'Pendiente Recepción',
                        'distributed': 'Distribuido',
                        'installed': 'Instalado'
                    },

                    translateStatus(status) {
                        if (!status) return 'N/A';
                        return this.statusTranslations[status.toLowerCase()] || status;
                    },

                    gpsImei: '',
                    simIccid: '',

                    gpsData: null,
                    simData: null,

                    gpsSuggestions: [],
                    showGpsDropdown: false,
                    simSuggestions: [],
                    showSimDropdown: false,

                    gpsLocked: false,
                    simLocked: false,
                    isLinking: false,

                    html5QrcodeScanner: null,
                    showScanner: false,
                    isScannerStarting: false,
                    scannerTarget: null,

                    init() {
                        this.$nextTick(() => this.$refs.gpsInput.focus());
                    },

                    async fetchGpsSuggestions() {
                        if (this.gpsImei.length < 2) {
                            this.gpsSuggestions = [];
                            this.showGpsDropdown = false;
                            return;
                        }

                        try {
                            const response = await fetch('{{ route('inventory.gps-devices.autocomplete') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                },
                                body: JSON.stringify({
                                    q: this.gpsImei
                                })
                            });

                            const data = await response.json();
                            this.gpsSuggestions = data;
                            this.showGpsDropdown = data.length > 0;
                        } catch (error) {
                            this.gpsSuggestions = [];
                            this.showGpsDropdown = false;
                        }
                    },

                    selectGpsSuggestion(value) {
                        this.gpsImei = value;
                        this.showGpsDropdown = false;
                        this.lookupGps();
                    },

                    async fetchSimSuggestions() {
                        if (this.simIccid.length < 2) {
                            this.simSuggestions = [];
                            this.showSimDropdown = false;
                            return;
                        }

                        try {
                            const response = await fetch('{{ route('inventory.sim-cards.autocomplete') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                },
                                body: JSON.stringify({
                                    q: this.simIccid
                                })
                            });

                            const data = await response.json();
                            this.simSuggestions = data;
                            this.showSimDropdown = data.length > 0;
                        } catch (error) {
                            this.simSuggestions = [];
                            this.showSimDropdown = false;
                        }
                    },

                    selectSimSuggestion(value) {
                        this.simIccid = value;
                        this.showSimDropdown = false;
                        this.lookupSim();
                    },

                    async lookupGps() {
                        if (!this.gpsImei) return;

                        try {
                            const response = await fetch('{{ route('inventory.gps-devices.search') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                },
                                body: JSON.stringify({
                                    imei: this.gpsImei
                                })
                            });

                            const data = await response.json();

                            if (response.ok && data.status === 'success') {
                                this.gpsData = data.data;
                                this.gpsLocked = true;
                                // Auto focus next input
                                setTimeout(() => this.$refs.simInput.focus(), 100);
                            } else {
                                throw new Error(data.message || 'Error al buscar GPS');
                            }
                        } catch (error) {
                            this.gpsData = null;
                            this.gpsLocked = false;
                            Swal.fire({
                                icon: 'error',
                                title: 'GPS no encontrado',
                                text: error.message,
                                confirmButtonColor: '#3b82f6',
                                customClass: {
                                    popup: 'rounded-2xl'
                                }
                            });
                            this.gpsImei = '';
                            this.$nextTick(() => this.$refs.gpsInput.focus());
                        }
                    },

                    async lookupSim() {
                        if (!this.simIccid) return;

                        try {
                            const response = await fetch('{{ route('inventory.sim-cards.search') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                },
                                body: JSON.stringify({
                                    iccid: this.simIccid
                                })
                            });

                            const data = await response.json();

                            if (response.ok && data.status === 'success') {
                                this.simData = data.data;
                                this.simLocked = true;
                            } else {
                                throw new Error(data.message || 'Error al buscar SIM Card');
                            }
                        } catch (error) {
                            this.simData = null;
                            this.simLocked = false;
                            Swal.fire({
                                icon: 'warning',
                                title: 'SIM no válida',
                                text: error.message,
                                confirmButtonColor: '#3b82f6',
                                customClass: {
                                    popup: 'rounded-2xl'
                                }
                            });
                            this.simIccid = '';
                            this.$nextTick(() => this.$refs.simInput.focus());
                        }
                    },

                    async linkDevices() {
                        if (!this.gpsData || !this.simData) return;

                        this.isLinking = true;

                        try {
                            const response = await fetch('{{ route('inventory.gps-devices.link') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                },
                                body: JSON.stringify({
                                    gps_id: this.gpsData.id,
                                    sim_id: this.simData.id
                                })
                            });

                            const data = await response.json();

                            if (response.ok && data.status === 'success') {
                                Swal.fire({
                                    icon: 'success',
                                    title: '¡Enlace Exitoso!',
                                    text: 'El equipo GPS y la SIM Card se han vinculado correctamente.',
                                    confirmButtonColor: '#10b981',
                                    timer: 2000,
                                    showConfirmButton: false,
                                    customClass: {
                                        popup: 'rounded-2xl'
                                    }
                                });

                                // Reset for next scan
                                this.resetEverything();
                            } else {
                                throw new Error(data.message || 'Error al enlazar los dispositivos');
                            }
                        } catch (error) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error de Vinculación',
                                text: error.message,
                                confirmButtonColor: '#ef4444',
                                customClass: {
                                    popup: 'rounded-2xl'
                                }
                            });
                        } finally {
                            this.isLinking = false;
                        }
                    },

                    resetGps() {
                        this.gpsData = null;
                        this.gpsLocked = false;
                        this.gpsImei = '';
                        this.resetSim(); // Reset sim too if gps is changed
                        this.$nextTick(() => this.$refs.gpsInput.focus());
                    },

                    resetSim() {
                        this.simData = null;
                        this.simLocked = false;
                        this.simIccid = '';
                        if (this.gpsLocked) {
                            this.$nextTick(() => this.$refs.simInput.focus());
                        }
                    },

                    resetEverything() {
                        this.resetGps();
                    },

                    async startScanner(target) {
                        this.scannerTarget = target;
                        this.showScanner = true;
                        this.isScannerStarting = true;

                        // Wait for Alpine to render modal
                        await this.$nextTick();

                        try {
                            if (!this.html5QrcodeScanner) {
                                this.html5QrcodeScanner = new Html5Qrcode("reader");
                            }

                            this.html5QrcodeScanner.start({
                                    facingMode: "environment"
                                }, {
                                    fps: 10,
                                    qrbox: {
                                        width: 250,
                                        height: 150
                                    }
                                },
                                (decodedText, decodedResult) => {
                                    this.onScanSuccess(decodedText);
                                },
                                (errorMessage) => {
                                    // Ignore fuzzy scan errors
                                }
                            ).then(() => {
                                this.isScannerStarting = false;
                            }).catch((err) => {
                                this.isScannerStarting = false;
                                console.error("Camera start failed", err);
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Cámara Inaccesible',
                                    text: 'No se pudo acceder a la cámara. Revisa los permisos e inténtalo de nuevo.',
                                    confirmButtonColor: '#3b82f6',
                                    customClass: {
                                        popup: 'rounded-2xl'
                                    }
                                });
                                this.stopScanner();
                            });
                        } catch (e) {
                            this.isScannerStarting = false;
                            console.error('Html5Qrcode initialization error', e);
                            Swal.fire({
                                icon: 'error',
                                title: 'Error de Librería',
                                text: 'El escáner no está disponible. Recarga la página o revisa la conexión.',
                                confirmButtonColor: '#3b82f6',
                            });
                            this.stopScanner();
                        }
                    },

                    stopScanner() {
                        if (this.html5QrcodeScanner && this.html5QrcodeScanner.isScanning) {
                            this.html5QrcodeScanner.stop().then(() => {
                                this.showScanner = false;
                                this.html5QrcodeScanner.clear();
                            }).catch(err => {
                                console.error('Failed to stop scanner.', err);
                                this.showScanner = false;
                            });
                        } else {
                            this.showScanner = false;
                        }
                    },

                    onScanSuccess(decodedText) {
                        this.stopScanner();

                        if (this.scannerTarget === 'gps') {
                            this.gpsImei = decodedText;
                            this.lookupGps();
                        } else if (this.scannerTarget === 'sim') {
                            this.simIccid = decodedText;
                            this.lookupSim();
                        }
                    }
                }
            }
        </script>
        <style>
            .animate-fadeIn {
                animation: fadeIn 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            }

            @keyframes fadeIn {
                from {
                    opacity: 0;
                    transform: translateY(10px);
                }

                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        </style>
    @endpush
@endsection
