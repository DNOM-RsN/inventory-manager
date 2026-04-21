@extends('layouts.app')

@section('content')
    <div class="space-y-6" x-data="distributionCreate()">
        <x-common.page-breadcrumb pageTitle="Nueva Distribución / Ruta" />

        <div class="flex items-center gap-4">
            <x-ui.button variant="outline" size="sm" href="{{ route('inventory.distributions.index') }}">
                <span class="material-symbols-outlined !text-sm">arrow_back</span>
                Volver al histórico
            </x-ui.button>
        </div>

        <form action="{{ route('inventory.distributions.store') }}" method="POST" class="space-y-6"
            @submit.prevent="submitForm">
            @csrf

            <!-- Header Configuration -->
            @if ($errors->any())
                <div class="mb-6 rounded-lg bg-red-50 p-4 text-red-500 border border-red-200">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <h3 class="mb-4 text-lg font-bold text-gray-800 dark:text-white">Datos de la Ruta</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Receptor (Técnico)</label>
                        <select name="recipient_id" required
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="">Seleccionar Técnico...</option>
                            @foreach ($technicians as $tech)
                                <option value="{{ $tech->id }}">{{ $tech->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Source Selection -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Origen de Inventario</label>
                        <select name="source_id" x-model="sourceId" @change="onSourceChange()"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            @can('distributions.create_from_warehouse')
                                <option value="">Bodega Central (Stock Global)</option>
                                @if(isset($warehouses) && $warehouses->count() > 0)
                                    <optgroup label="Almacenes Físicos">
                                        @foreach ($warehouses as $wh)
                                            <option value="Warehouse:{{ $wh->id }}">ALMACÉN: {{ $wh->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            @endcan
                            
                            @can('distributions.create_from_point')
                                <optgroup label="Puntos de Distribución (Cascada)">
                                    @foreach ($distributionPoints as $point)
                                        <option value="DistributionPoint:{{ $point->id }}">{{ $point->name }} ({{ $point->type }})</option>
                                    @endforeach
                                </optgroup>
                            @endcan
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipo de Ruta</label>
                        <div class="relative">
                            <input type="text" name="type" list="distribution-types" x-model="type"
                                placeholder="Ej. Ruta Financiera, Dealer..."
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <datalist id="distribution-types">
                                @foreach ($types as $t)
                                    <option value="{{ $t }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Notas Generales</label>
                        <textarea name="notes" rows="1"
                            class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                    </div>

                    <div class="flex items-center gap-4 py-2">
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-bold text-gray-900 dark:text-gray-300">Entrega Directa</span>
                            <div class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center"
                                @click="isDirect = !isDirect">
                                <input type="checkbox" name="is_direct" value="1" class="sr-only" x-model="isDirect" />
                                <div class="block h-6 w-11 rounded-full transition-colors duration-100 ease-linear"
                                    :class="isDirect ? 'bg-emerald-500' : 'bg-gray-200 dark:bg-white/10'">
                                </div>
                                <div :class="isDirect ? 'translate-x-full' : 'translate-x-0'"
                                    class="shadow-theme-sm absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white duration-100 ease-linear transition-transform">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Global Scanner Area (Hidden by default, shown when scanning active) -->
            <div x-show="showCamera" x-transition
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white p-4 dark:bg-gray-800 relative">
                    <button type="button" @click="stopScanner()"
                        class="absolute top-2 right-2 p-2 text-gray-500 hover:text-red-500">
                        <span class="material-symbols-outlined">close</span>
                    </button>

                    <h3 class="text-center font-bold mb-2 dark:text-white">
                        Escaneando para: <span class="text-brand-600" x-text="activeDropName"></span>
                    </h3>

                    <div id="reader" class="w-full h-64 bg-black rounded-lg overflow-hidden"></div>

                    <div class="mt-4 flex justify-between items-center text-sm">
                        <div class="text-gray-500">Último: <span x-text="scanQuery || 'Esperando...'"
                                class="font-mono font-bold text-black dark:text-white"></span></div>
                        <span x-text="scanMessage"
                            :class="scanMessage.includes('Error') ? 'text-red-500' : 'text-green-500'"></span>
                    </div>

                    <div class="mt-4 flex gap-2">
                        <button type="button" @click="setScanMode('barcode')"
                            :class="scanMode === 'barcode' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600'"
                            class="flex-1 py-2 rounded-lg text-xs font-bold uppercase">Barras (Cajas)</button>
                        <button type="button" @click="setScanMode('qr')"
                            :class="scanMode === 'qr' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600'"
                            class="flex-1 py-2 rounded-lg text-xs font-bold uppercase">QR (Individual)</button>
                    </div>
                </div>
            </div>

            <!-- Drops Management -->
            <div class="space-y-6">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-gray-800 dark:text-white flex items-center gap-2">
                        <span class="material-symbols-outlined">location_on</span>
                        Puntos de Entrega
                    </h3>
                    <a href="{{ route('distribution-points.index') }}" target="_blank"
                        class="text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">settings</span>
                        Gestionar Puntos
                    </a>
                </div>

                <template x-for="(drop, index) in drops" :key="index">
                    <div
                        class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 relative transition-all hover:border-brand-200">
                        <!-- Remove Drop Button -->
                        <button type="button" @click="removeDrop(index)"
                            class="absolute top-4 right-4 text-gray-400 hover:text-red-500 transition-colors">
                            <span class="material-symbols-outlined">delete</span>
                        </button>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                            <!-- Location Select -->
                            <div class="lg:col-span-2">
                                <label class="mb-1 block text-xs font-bold text-gray-500 uppercase">Ubicación</label>
                                <select :name="'drops[' + index + '][point_id]'" x-model="drop.point_id" required
                                    class="h-10 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm font-bold shadow-theme-xs focus:border-brand-300 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                    <option value="">Seleccionar Punto...</option>
                                    @foreach ($distributionPoints as $point)
                                        <option value="{{ $point->id }}" data-type="{{ $point->type }}">
                                            {{ $point->name }} ({{ $point->type }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Count Display (Just Info) -->
                            <div>
                                <label class="mb-1 block text-xs font-bold text-gray-500 uppercase">
                                    Conteo Actual
                                </label>
                                <div
                                    class="flex items-center gap-2 h-10 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm font-bold shadow-theme-xs dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                                    <span class="text-gray-400">Items:</span>
                                    <span x-text="drop.items.length" class="text-brand-600 dark:text-brand-400"></span>
                                </div>
                            </div>

                            <!-- Notes -->
                            <div>
                                <label class="mb-1 block text-xs font-bold text-gray-500 uppercase">Notas</label>
                                <input type="text" :name="'drops[' + index + '][notes]'" placeholder="Opcional"
                                    class="h-10 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm shadow-theme-xs dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                            </div>
                        </div>

                        <!-- Items Section -->
                        <div
                            class="bg-gray-50 rounded-xl p-4 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                                <h4 class="text-sm font-bold text-gray-700 dark:text-gray-300">
                                    Artículos Asignados (<span x-text="drop.items.length"></span>)
                                </h4>
                                <div class="grid grid-cols-4 sm:flex gap-2 w-full sm:w-auto">
                                    <button type="button" @click="startScanner(index)" title="Escanear QR/Barras"
                                        class="flex items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-2 py-2 sm:px-3 sm:py-1.5 text-xs font-bold text-white hover:bg-brand-700 transition-colors shadow-sm focus:ring-2 focus:ring-brand-500/50 dark:bg-brand-500/20 dark:text-brand-300 dark:border dark:border-brand-500/30 dark:hover:bg-brand-500/30 dark:shadow-none">
                                        <span class="material-symbols-outlined text-[20px] sm:text-sm">qr_code_scanner</span>
                                        <span class="hidden sm:inline">Escanear</span>
                                    </button>
                                    <button type="button" @click="addBox(index)" title="Agregar Caja"
                                        class="flex items-center justify-center gap-1.5 rounded-lg bg-indigo-600 px-2 py-2 sm:px-3 sm:py-1.5 text-xs font-bold text-white hover:bg-indigo-700 transition-colors shadow-sm focus:ring-2 focus:ring-indigo-500/50 dark:bg-indigo-500/20 dark:text-indigo-300 dark:border dark:border-indigo-500/30 dark:hover:bg-indigo-500/30 dark:shadow-none">
                                        <span class="material-symbols-outlined text-[20px] sm:text-sm">inventory_2</span>
                                        <span class="hidden sm:inline">Caja</span>
                                    </button>
                                    <button type="button" @click="addManualItem(index, 'gps')" title="Agregar GPS Manual"
                                        class="flex items-center justify-center gap-1.5 rounded-lg bg-gray-200 px-2 py-2 sm:px-3 sm:py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-300 transition-colors shadow-sm dark:bg-gray-700 dark:text-gray-300 dark:border dark:border-gray-600 dark:hover:bg-gray-600 dark:shadow-none">
                                        <span class="material-symbols-outlined text-[20px] sm:text-sm">router</span>
                                        <span class="hidden sm:inline">GPS</span>
                                    </button>
                                    <button type="button" @click="addManualItem(index, 'material')" title="Agregar Material Manual"
                                        class="flex items-center justify-center gap-1.5 rounded-lg bg-amber-100 px-2 py-2 sm:px-3 sm:py-1.5 text-xs font-bold text-amber-800 hover:bg-amber-200 transition-colors shadow-sm dark:bg-amber-500/20 dark:text-amber-300 dark:border dark:border-amber-500/30 dark:hover:bg-amber-500/30 dark:shadow-none">
                                        <span class="material-symbols-outlined text-[20px] sm:text-sm">category</span>
                                        <span class="hidden sm:inline">Material</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Items List -->
                            <div class="space-y-2 max-h-[300px] overflow-y-auto custom-scrollbar pr-2">
                                <template x-for="(item, iIndex) in drop.items" :key="iIndex">
                                    <div
                                        class="flex items-center justify-between bg-white p-2 rounded-lg border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-600">
                                        <div class="flex items-center gap-3 flex-1">
                                            <span class="material-symbols-outlined text-gray-400"
                                                x-text="item.type === 'gps' ? 'router' : 'category'"></span>

                                            <!-- GPS Selector -->
                                            <template x-if="item.type === 'gps'">
                                                <div class="flex-1 flex gap-2 items-center" x-init="initTomSelect($refs.gpsSelect, item)">
                                                    <select :name="'drops[' + index + '][items][' + iIndex + '][id]'"
                                                        x-model="item.id" required x-ref="gpsSelect"
                                                        class="h-8 flex-1 rounded text-xs border-gray-200 bg-transparent py-0 dark:border-gray-600 dark:text-white">
                                                        <template x-if="item.id && item.imei">
                                                            <option :value="item.id" x-text="item.imei" selected></option>
                                                        </template>
                                                    </select>
                                                    <template x-if="item.box_no">
                                                        <span
                                                            class="px-2 py-1 bg-blue-100 text-blue-700 text-[10px] font-bold rounded uppercase whitespace-nowrap"
                                                            x-text="'Caja: ' + item.box_no"></span>
                                                    </template>
                                                </div>
                                            </template>

                                            <!-- Material Selector -->
                                            <template x-if="item.type === 'material'">
                                                <select :name="'drops[' + index + '][items][' + iIndex + '][id]'"
                                                    x-model="item.id" required autocomplete="off"
                                                    class="h-8 flex-1 rounded text-xs border-gray-200 bg-transparent py-0 dark:border-gray-600 dark:text-white">
                                                    <option value="">Seleccionar Material...</option>
                                                    @foreach ($materials as $mat)
                                                        <option value="{{ $mat->id }}">{{ $mat->name }}</option>
                                                    @endforeach
                                                </select>
                                            </template>
                                            <input type="hidden"
                                                :name="'drops[' + index + '][items][' + iIndex + '][type]'"
                                                :value="item.type">
                                        </div>

                                        <div class="flex items-center gap-3 ml-4">
                                            <template x-if="item.type === 'material'">
                                                <input type="number"
                                                    :name="'drops[' + index + '][items][' + iIndex + '][quantity]'"
                                                    x-model="item.quantity" min="1"
                                                    class="w-16 h-8 rounded text-xs text-center border-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                            </template>
                                            <template x-if="item.type === 'gps'">
                                                <input type="hidden"
                                                    :name="'drops[' + index + '][items][' + iIndex + '][quantity]'"
                                                    value="1">
                                            </template>

                                            <button type="button" @click="drop.items.splice(iIndex, 1)"
                                                class="text-gray-400 hover:text-red-500">
                                                <span class="material-symbols-outlined text-sm">close</span>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                                <div x-show="drop.items.length === 0"
                                    class="text-center py-4 text-xs text-gray-400 italic">
                                    No hay artículos. Escanea o agrega manualmente.
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <button type="button" @click="addDrop()"
                    class="w-full rounded-2xl border-2 border-dashed border-gray-300 bg-gray-50 p-6 text-gray-500 transition-all hover:bg-gray-100 hover:border-gray-400 dark:border-gray-700 dark:bg-gray-900/50">
                    <span class="material-symbols-outlined text-3xl mb-2">add_location_alt</span>
                    <div class="font-bold">Agregar Punto de Entrega</div>
                </button>
            </div>

            <div class="flex justify-end pt-6 border-t border-gray-200 dark:border-gray-700">
                <button type="submit"
                    class="rounded-xl bg-brand-600 px-8 py-3 font-bold text-white shadow-lg hover:bg-brand-700 focus:ring-4 focus:ring-brand-500/20">
                    Procesar Despacho
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
        <style>
            /* Correcciones TomSelect para Modo Oscuro en esta vista */
            .dark .ts-control {
                background-color: transparent !important;
                border: none !important;
                color: rgba(255, 255, 255, 0.9) !important;
            }
            .dark .ts-control input {
                color: rgba(255, 255, 255, 0.9) !important;
            }
            .dark .ts-wrapper.single .ts-control, .dark .ts-wrapper.single .ts-control input {
                cursor: pointer;
            }
            .dark .ts-dropdown {
                background-color: #1f2937 !important; /* bg-gray-800 */
                border-color: rgba(255, 255, 255, 0.1) !important;
                color: rgba(255, 255, 255, 0.9) !important;
            }
            .dark .ts-dropdown .option {
                color: rgba(255, 255, 255, 0.9) !important;
            }
            .dark .ts-dropdown .option.active,
            .dark .ts-dropdown .option:hover {
                background-color: #374151 !important; /* bg-gray-700 */
                color: white !important;
            }
            .dark .ts-control .item {
                color: rgba(255, 255, 255, 0.9) !important;
                background: transparent !important;
            }
        </style>
        <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
        <script>
            function distributionCreate() {
                return {
                    type: '',
                    drops: [],
                    showCamera: false,
                    activeDropIndex: null,
                    html5QrcodeScanner: null,
                    scanQuery: '',
                    scanMessage: '',
                    sourceId: '',
                    isDirect: false,
                    init() {
                        this.addDrop();
                    },

                    onSourceChange() {
                        // Check if there are any items added
                        const hasItems = this.drops.some(drop => drop.items.length > 0);
                        
                        if (hasItems) {
                            Swal.fire({
                                title: '¿Cambiar origen?',
                                text: 'Al cambiar el origen se limpiarán los equipos que ya has agregado a la lista. ¿Deseas continuar?',
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonColor: '#d33',
                                cancelButtonColor: '#3085d6',
                                confirmButtonText: 'Sí, limpiar y cambiar',
                                cancelButtonText: 'Cancelar',
                                customClass: {
                                    popup: 'rounded-2xl',
                                    confirmButton: 'rounded-lg px-4 py-2 font-bold',
                                    cancelButton: 'rounded-lg px-4 py-2 font-bold'
                                }
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    this.drops.forEach(drop => {
                                        drop.items = [];
                                    });
                                } else {
                                    // Revert change if canceled (optional, but good UX)
                                    // This requires storing the previous value if we want to revert properly
                                }
                            });
                        }
                    },

                    addDrop() {
                        this.drops.push({
                            point_id: '',
                            notes: '',
                            target_qty: 1,
                            items: []
                        });
                    },

                    removeDrop(index) {
                        this.drops.splice(index, 1);
                    },

                    get activeDropName() {
                        if (this.activeDropIndex === null) return '';
                        return 'Punto #' + (this.activeDropIndex + 1);
                    },

                    addManualItem(dropIndex, type = 'gps') {
                        this.drops[dropIndex].items.push({
                            type: type,
                            id: '',
                            quantity: 1
                        });
                    },

                    initTomSelect(el, item) {
                        const ts = new TomSelect(el, {
                            valueField: 'value',
                            labelField: 'text',
                            searchField: 'text',
                            load: function(query, callback) {
                                if(!query.length) return callback();
                                fetch(`/api/gps-devices/search-distribution?q=${encodeURIComponent(query)}&source_id=${this.sourceId}`)
                                    .then(response => response.json())
                                    .then(json => {
                                        callback(json);
                                    }).catch(()=>{
                                        callback();
                                    });
                            },
                        });

                        // If item was added programmatically (like from a box scan)
                        // Make sure TomSelect knows about its pre-existing value and text
                        if (item.id && item.imei) {
                            ts.addOption({ value: item.id, text: item.imei });
                            ts.setValue(item.id, true);
                        }
                    },

                    startScanner(dropIndex) {
                        this.activeDropIndex = dropIndex;
                        this.showCamera = true;
                        this.$nextTick(() => {
                            this.initCamera();
                        });
                    },

                    stopScanner() {
                        if (this.html5QrcodeScanner) {
                            this.html5QrcodeScanner.stop().then(() => {
                                this.html5QrcodeScanner.clear();
                                this.html5QrcodeScanner = null;
                            }).catch(err => console.error(err));
                        }
                        this.showCamera = false;
                        this.activeDropIndex = null;
                    },

                    setScanMode(mode) {
                        this.scanMode = mode;
                        if (this.html5QrcodeScanner) {
                            this.html5QrcodeScanner.stop().then(() => {
                                this.initCamera();
                            });
                        }
                    },

                    initCamera() {
                        const formats = [
                            Html5QrcodeSupportedFormats.QR_CODE,
                            Html5QrcodeSupportedFormats.CODE_128,
                            Html5QrcodeSupportedFormats.EAN_13,
                        ];

                        this.html5QrcodeScanner = new Html5Qrcode("reader");
                        const config = {
                            fps: 10,
                            qrbox: this.scanMode === 'qr' ? {
                                width: 250,
                                height: 250
                            } : {
                                width: 300,
                                height: 150
                            },
                            formatsToSupport: formats,
                            useBarCodeDetectorIfSupported: true
                        };

                        this.html5QrcodeScanner.start({
                                facingMode: "environment"
                            }, config,
                            (decodedText) => {
                                this.scanQuery = decodedText;
                                this.handleScan(decodedText);
                            },
                            (errorMessage) => {}
                        );
                    },

                    handleScan(code) {
                        this.scanMessage = '';
                        const currentDrop = this.drops[this.activeDropIndex];

                        // 1. Check if Box (Boxno:...)
                        const boxMatch = code.match(/Boxno:([A-Z0-9]+)/i);
                        const boxNo = boxMatch ? boxMatch[1] : null;

                        if (boxNo) {
                            this.fetchBoxAndAdd(this.activeDropIndex, boxNo);
                            return;
                        }

                        // 2. Individual IMEI (15 digits)
                        const imeiMatch = code.match(/\d{15}/);
                        if (imeiMatch) {
                            const imei = imeiMatch[0];
                            fetch(`/api/gps-devices/search-imei?imei=${imei}`)
                                .then(res => {
                                    if(!res.ok) throw new Error('Error de red');
                                    return res.json();
                                })
                                .then(gps => {
                                    if (gps && gps.id) {
                                        if (this.itemExists(gps.id)) {
                                            this.scanMessage = 'Error: GPS ya agregado.';
                                        } else {
                                            this.drops[this.activeDropIndex].items.push({
                                                type: 'gps',
                                                id: gps.id,
                                                imei: gps.imei,
                                                quantity: 1
                                            });
                                            this.scanMessage = 'GPS agregado: ' + imei;
                                        }
                                    } else {
                                        this.scanMessage = 'Error: GPS no encontrado en inventario.';
                                    }
                                })
                                .catch(err => {
                                    console.error("Error al buscar IMEI", err);
                                    this.scanMessage = 'Error de conexión al buscar el IMEI.';
                                });
                        }
                    },

                    itemExists(id) {
                        return this.drops.some(drop => drop.items.some(item => item.type === 'gps' && item.id == id));
                    },

                    getDropGpsCount(index) {
                        return this.drops[index].items.filter(i => i.type === 'gps').length;
                    },

                    addBox(dropIndex) {
                        fetch(`/api/gps-devices/available-boxes?source_id=${this.sourceId}`)
                            .then(res => {
                                if(!res.ok) throw new Error('Error al obtener cajas');
                                return res.json();
                            })
                            .then(boxes => {
                                const availableBoxes = Object.keys(boxes);
                                if (availableBoxes.length === 0) {
                                    Swal.fire('Atención', 'No hay cajas con dispositivos disponibles en stock.', 'warning');
                                    return;
                                }

                                Swal.fire({
                                    title: 'Seleccionar Caja',
                                    input: 'select',
                                    inputOptions: availableBoxes.reduce((acc, curr) => ({
                                        ...acc,
                                        [curr]: curr + ` (${boxes[curr]} disp.)`
                                    }), {}),
                                    inputPlaceholder: 'Seleccione una caja',
                                    showCancelButton: true,
                                    confirmButtonText: 'Agregar',
                                    cancelButtonText: 'Cancelar'
                                }).then((result) => {
                                    if (result.isConfirmed && result.value) {
                                        this.addFromBox(dropIndex, result.value);
                                    }
                                });
                            });
                    },

                    addFromBox(dropIndex, boxNo) {
                        this.fetchBoxAndAdd(dropIndex, boxNo);
                    },

                    fetchBoxAndAdd(dropIndex, boxNo) {
                        fetch(`/api/gps-devices/by-box?box=${boxNo}&source_id=${this.sourceId}`)
                            .then(res => {
                                if(!res.ok) throw new Error('Network error');
                                return res.json();
                            })
                            .then(gpsInBox => {
                                let added = 0;
                                gpsInBox.forEach(gps => {
                                    if (!this.itemExists(gps.id)) {
                                        this.drops[dropIndex].items.push({
                                            type: 'gps',
                                            id: gps.id,
                                            imei: gps.imei,
                                            quantity: 1,
                                            box_no: boxNo
                                        });
                                        added++;
                                    }
                                });

                                const isScanning = this.showCamera && this.activeDropIndex === dropIndex;

                                if (added > 0) {
                                    const msg = `Caja ${boxNo}: ${added} GPS agregados.`;
                                    if (isScanning) this.scanMessage = msg;
                                    else window.showToast ? window.showToast('success', msg) : Swal.fire('Éxito', msg, 'success');
                                } else {
                                    const msg = `Caja ${boxNo} ya está escaneada o vacía.`;
                                    if (isScanning) this.scanMessage = msg;
                                    else Swal.fire('Atención', msg, 'warning');
                                }
                            })
                            .catch(error => {
                                console.error('Fetch box error:', error);
                                const isScanning = this.showCamera && this.activeDropIndex === dropIndex;
                                const msg = 'Error de red al consultar la caja.';
                                if (isScanning) this.scanMessage = msg;
                                else Swal.fire('Error', msg, 'error');
                            });
                    },

                    submitForm(e) {
                        // Optional: Validate counts match targets
                        e.target.submit();
                    }
                }
            }
        </script>

        @if ($errors->any())
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error de Validación',
                        html: `
                            <ul class="text-left text-sm" style="list-style: disc; padding-left: 20px;">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        `,
                        confirmButtonText: 'Entendido',
                        customClass: {
                            popup: 'rounded-xl',
                            confirmButton: 'bg-brand-600 rounded-lg px-4 py-2 text-white font-bold'
                        }
                    });
                });
            </script>
        @endif

        @if (session('error'))
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error del Sistema',
                        text: "{{ session('error') }}",
                        confirmButtonText: 'Cerrar',
                        customClass: {
                            popup: 'rounded-xl',
                            confirmButton: 'bg-brand-600 rounded-lg px-4 py-2 text-white font-bold'
                        }
                    });
                });
            </script>
        @endif
    @endpush
@endsection
