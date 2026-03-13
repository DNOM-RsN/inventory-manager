@extends('layouts.app')

@push('styles')
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.min.css" rel="stylesheet">
@endpush

@section('content')
    <div class="space-y-6" x-data="transferManager()">
        <!-- Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Transferencia Rápida de Inventario" />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Formulario Principal -->
            <div class="lg:col-span-8 space-y-6">
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8 relative overflow-hidden">
                    <!-- Decoración de fondo -->
                    <div class="absolute -right-20 -top-20 z-0 h-40 w-40 rounded-full bg-brand-50 blur-3xl dark:bg-brand-900/20"></div>

                    <div class="relative z-10 flex items-center justify-between mb-8">
                        <div>
                            <h2 class="text-xl font-black text-gray-900 dark:text-white flex items-center gap-3">
                                <span class="material-symbols-outlined text-brand-600 rounded-lg bg-brand-50 p-2 dark:bg-brand-500/10">swap_horiz</span>
                                Configurar Desplazamiento
                            </h2>
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                Mueve dispositivos y equipos masivamente de sus ubicaciones actuales hacia un nuevo almacén base.
                            </p>
                        </div>
                    </div>

                    <form @submit.prevent="submitTransfer" class="space-y-8 relative z-10">
                        @csrf

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <!-- Tipo de Dispositivo -->
                            <div class="space-y-2">
                                <label class="text-xs font-bold uppercase tracking-widest text-gray-400">¿Qué vas a mover?</label>
                                <div class="relative">
                                    <select x-model="formData.type" class="w-full appearance-none rounded-2xl border border-gray-200 bg-gray-50 px-4 py-3 pl-12 text-sm font-medium text-gray-900 transition-all focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                        <option value="gps">Dispositivos GPS (IMEIs)</option>
                                        <option value="sim">Tarjetas SIM (ICCIDs)</option>
                                        <option value="box">Cajas Completas</option>
                                    </select>
                                    <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none" x-text="formData.type === 'gps' ? 'satellite_alt' : (formData.type === 'sim' ? 'sim_card' : 'inventory_2')"></span>
                                    <div class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 flex items-center px-1 text-gray-400">
                                        <span class="material-symbols-outlined text-xl">expand_more</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Almacén Destino -->
                            <div class="space-y-2">
                                <label class="text-xs font-bold uppercase tracking-widest text-gray-400">Almacén Destino</label>
                                <div class="relative">
                                    <select x-model="formData.warehouse_id" required class="w-full appearance-none rounded-2xl border border-gray-200 bg-gray-50 px-4 py-3 pl-12 text-sm font-medium text-gray-900 transition-all focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                        <option value="">Selecciona la Ubicación Base</option>
                                        @foreach($warehouses as $wh)
                                            <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                                        @endforeach
                                    </select>
                                    <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">warehouse</span>
                                    <div class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 flex items-center px-1 text-gray-400">
                                        <span class="material-symbols-outlined text-xl">expand_more</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Caja Destino (Opcional) -->
                            <div class="space-y-2">
                                <label class="text-xs font-bold uppercase tracking-widest text-gray-400 flex items-center justify-between">
                                    <span>Caja Destino</span>
                                    <span class="text-[10px] bg-gray-100 text-gray-500 px-2 py-0.5 rounded-full dark:bg-gray-800">Opcional</span>
                                </label>
                                <div class="relative">
                                    <input type="text" x-model="formData.box_code" placeholder="Ej: CAJA-001"
                                        class="w-full rounded-2xl border border-gray-200 bg-gray-50 px-4 py-3 pl-12 text-sm font-medium text-gray-900 transition-all focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white placeholder:text-gray-400">
                                    <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">inventory_2</span>
                                </div>
                            </div>
                        </div>

                        <!-- Panel de Datos -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between px-1" x-show="formData.type !== 'box'">
                                <label class="text-sm font-bold text-gray-700 dark:text-gray-300">
                                    Listado de <span x-text="formData.type === 'gps' ? 'IMEIs' : 'ICCIDs'"></span>
                                </label>
                                <span class="rounded-full bg-blue-50 px-3 py-1 text-[10px] font-bold uppercase text-brand-600 dark:bg-brand-500/10">Pegado Masivo Permitido</span>
                            </div>

                            <!-- Opción Cajas: Multiselector -->
                            <div x-show="formData.type === 'box'" class="space-y-4">
                                <label class="text-sm font-bold text-gray-700 dark:text-gray-300">Seleccionar Cajas a Transferir</label>

                                <div class="flex flex-col sm:flex-row gap-3">
                                    <div class="relative flex-1">
                                        <input type="text" list="box-source-list" x-model="currentBoxInput" placeholder="Escribe o selecciona una caja para añadir..."
                                            class="w-full rounded-2xl border border-gray-200 bg-gray-50 px-4 py-3 pl-12 text-sm font-medium text-gray-900 transition-all focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                            @keydown.enter.prevent="addBoxToList()">
                                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">search</span>
                                        <datalist id="box-source-list">
                                            <template x-for="box in Object.keys(availableBoxes)" :key="box">
                                                <option :value="box" x-text="box + ' (' + availableBoxes[box] + ' disp.)'"></option>
                                            </template>
                                        </datalist>
                                    </div>
                                    <button type="button" @click="addBoxToList()" class="rounded-2xl bg-brand-100 px-6 py-3 font-bold text-brand-700 hover:bg-brand-200 dark:bg-brand-900/30 dark:text-brand-400 dark:hover:bg-brand-900/50 transition-colors w-full sm:w-auto">
                                        Agregar Caja
                                    </button>
                                </div>

                                <div class="text-xs text-gray-500 px-2 mt-1">Solo se muestran las cajas que actualmente contienen dispositivos en stock. Presiona Enter para agregar.</div>

                                <!-- Lista de Cajas Agregadas -->
                                <div class="space-y-2 mt-4 max-h-[300px] overflow-y-auto custom-scrollbar pr-2">
                                    <template x-for="(box, index) in selectedBoxes" :key="box">
                                        <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 transition-all">
                                            <div class="flex items-center gap-3">
                                                <div class="rounded-full bg-brand-50 p-2 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                                                    <span class="material-symbols-outlined text-sm">inventory_2</span>
                                                </div>
                                                <span class="font-bold text-gray-700 dark:text-white" x-text="box"></span>
                                            </div>
                                            <div class="flex items-center gap-4">
                                                <span class="text-xs font-bold text-brand-600 bg-brand-50 px-3 py-1 rounded-full dark:bg-brand-500/10 dark:text-brand-400" x-text="availableBoxes[box] + ' Disp.'"></span>
                                                <button type="button" @click="removeBoxFromList(index)" class="text-gray-400 hover:text-red-500 transition-colors p-1" title="Quitar Caja">
                                                    <span class="material-symbols-outlined text-xl">delete</span>
                                                </button>
                                            </div>
                                        </div>
                                    </template>

                                    <div x-show="selectedBoxes.length === 0" class="flex flex-col items-center justify-center py-8 text-center border-2 border-dashed border-gray-200 rounded-2xl dark:border-gray-700">
                                        <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600 mb-2">box</span>
                                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">No hay cajas seleccionadas</span>
                                        <span class="text-xs text-gray-400 mt-1">Busca y agrega las cajas que deseas transferir</span>
                                    </div>
                                </div>
                            </div>


                            <!-- Opción GPS/SIM: Textarea Masivo -->
                            <div x-show="formData.type !== 'box'">
                                <textarea x-model="formData.identifiers" rows="10" :required="formData.type !== 'box'"
                                    :placeholder="formData.type === 'gps' ? 'Pega los de 15 dígitos aquí...\n861000000000001\n861000000000002' : 'Pega los de 19 dígitos aquí...\n8952140000000000001\n8952140000000000002'"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 p-6 font-mono text-sm tracking-widest transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 placeholder:text-gray-300 shadow-inner"></textarea>

                                <div class="flex justify-between items-center text-xs text-gray-500 font-medium px-2 mt-1">
                                    <span>Total detectados: <strong x-text="detectedCount" class="text-brand-600 dark:text-brand-400 font-black">0</strong></span>
                                    <span>No importa si están separados por saltos de línea o comas.</span>
                                </div>
                            </div>
                        </div>

                        <!-- Botón Enviar -->
                        <div class="pt-6 border-t border-gray-100 dark:border-gray-800 flex justify-end">
                            <button type="submit" :disabled="loading"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-brand-600 px-8 py-4 text-sm font-black uppercase tracking-widest text-white shadow-xl shadow-brand-200 transition-all hover:bg-brand-700 hover:-translate-y-0.5 focus:outline-none focus:ring-4 focus:ring-brand-500/30 disabled:opacity-50 disabled:pointer-events-none dark:shadow-none">
                                <span class="material-symbols-outlined" x-show="!loading" :class="{'animate-pulse': loading}">send</span>
                                <svg x-show="loading" class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span x-text="loading ? 'Procesando Transferencia...' : 'Ejecutar Transferencia'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Panel Lateral Instrucciones -->
            <div class="lg:col-span-4 space-y-6">
                <div class="rounded-3xl border border-gray-200 bg-gradient-to-br from-white to-gray-50 p-6 shadow-sm dark:border-gray-700 dark:from-gray-800 dark:to-gray-800/50">
                    <div class="mb-4 flex items-center gap-3">
                        <div class="rounded-full bg-yellow-100 p-2 text-yellow-600 dark:bg-yellow-500/20 dark:text-yellow-400">
                            <span class="material-symbols-outlined">lightbulb</span>
                        </div>
                        <h3 class="font-black text-gray-900 dark:text-white uppercase tracking-tight">¿Cómo funciona?</h3>
                    </div>

                    <ul class="space-y-4 text-sm text-gray-600 dark:text-gray-300">
                        <li class="flex items-start gap-3">
                            <span class="material-symbols-outlined text-gray-400 text-lg shrink-0 mt-0.5">filter_1</span>
                            <span>Selecciona el <strong>tipo de componente</strong> que vas a transferir (GPS, SIM Card o Caja Completa).</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="material-symbols-outlined text-gray-400 text-lg shrink-0 mt-0.5">filter_2</span>
                            <span>Elige el <strong>Almacén destino</strong> al cual estás traspasando los equipos.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="material-symbols-outlined text-gray-400 text-lg shrink-0 mt-0.5">filter_3</span>
                            <span>Pega la lista de identificadores o elige la caja origen. El sistema buscará esos equipos y cambiará su ubicación actual por la nueva.</span>
                        </li>
                    </ul>

                    <div class="mt-6 rounded-2xl bg-white p-4 border border-blue-100 shadow-sm dark:bg-gray-800 dark:border-blue-900/40">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400 flex items-center gap-1 mb-2">
                            <span class="material-symbols-outlined text-base">info</span>
                            Nota Importante
                        </h4>
                        <p class="text-[11px] leading-relaxed text-gray-500 dark:text-gray-400">
                            Si algún dispositivo de la lista no existe en la base de datos, la transferencia omitirá ese equipo y te informará en el resultado, pero los que <b>sí</b> se encontraron serán traspasados exitosamente.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.all.min.js"></script>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('transferManager', () => ({
                formData: {
                    type: 'gps',
                    warehouse_id: '',
                    identifiers: '',
                    box_code: ''
                },
                availableBoxes: {},
                selectedBoxes: [],
                currentBoxInput: '',
                loading: false,

                init() {
                    // Cargar las cajas disponibles al iniciar
                    this.fetchAvailableBoxes();
                },

                fetchAvailableBoxes() {
                    fetch('/api/gps-devices/available-boxes')
                        .then(res => res.json())
                        .then(data => {
                            this.availableBoxes = data;
                        })
                        .catch(err => console.error("Error cargando cajas:", err));
                },

                addBoxToList() {
                    const box = this.currentBoxInput.trim();
                    if (!box) return;

                    if (!this.availableBoxes[box]) {
                        Swal.fire({ icon: 'error', title: 'Caja no encontrada', text: 'Esta caja no existe o no tiene dispositivos en stock.', confirmButtonColor: '#3b82f6' });
                        return;
                    }

                    if (this.selectedBoxes.includes(box)) {
                        Swal.fire({ icon: 'warning', title: 'Caja duplicada', text: 'Ya has agregado esta caja a la lista.', confirmButtonColor: '#3b82f6' });
                        return;
                    }

                    this.selectedBoxes.push(box);
                    this.currentBoxInput = '';
                },

                removeBoxFromList(index) {
                    this.selectedBoxes.splice(index, 1);
                },

                get detectedCount() {
                    if (this.formData.type === 'box') {
                        // Sumar los dispositivos de todas las cajas seleccionadas
                        return this.selectedBoxes.reduce((total, box) => total + (this.availableBoxes[box] || 0), 0);
                    }
                    if (!this.formData.identifiers.trim()) return 0;
                    return this.formData.identifiers.trim().split(/[\r\n,]+/).filter(item => item.trim() !== '').length;
                },

                submitTransfer() {
                    if (this.formData.type === 'box') {
                        if (this.selectedBoxes.length === 0) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Oops...',
                                text: 'Debes añadir al menos una caja a la lista para transferir.',
                                confirmButtonColor: '#3b82f6',
                                confirmButtonText: 'Entendido'
                            });
                            return;
                        }
                        // Unir las cajas seleccionadas en un string para el envío
                        this.formData.identifiers = this.selectedBoxes.join(',');
                    } else if (this.detectedCount === 0) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Oops...',
                            text: 'Debes ingresar al menos un identificador (IMEI o ICCID) para poder transferir.',
                            confirmButtonColor: '#3b82f6',
                            confirmButtonText: 'Entendido'
                        });
                        return;
                    }

                    this.loading = true;

                    // Execute Axios or Fetch inside to prevent default
                    fetch('{{ route('inventory.traslados.process') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(this.formData)
                    })
                    .then(response => response.json())
                    .then(data => {
                        this.loading = false;

                        if (data.error) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error de Procesamiento',
                                text: data.error,
                                confirmButtonColor: '#3b82f6'
                            });
                        } else if (data.warning) {
                            // Parcialmente completado
                            Swal.fire({
                                icon: 'warning',
                                title: 'Transferencia Parcial',
                                html: `<b>${data.success}</b><br><br><span class="text-sm text-red-500">${data.warning}</span>`,
                                confirmButtonColor: '#eab308',
                                confirmButtonText: 'Hecho'
                            });
                            // Limpiar
                            this.formData.identifiers = '';
                        } else {
                            // Éxito total
                            Swal.fire({
                                icon: 'success',
                                title: '¡Completado!',
                                text: data.success,
                                confirmButtonColor: '#10b981',
                                confirmButtonText: 'Genial'
                            });
                            this.formData.identifiers = '';

                            // Si era caja, actualizar la lista
                            if (this.formData.type === 'box') {
                                this.init();
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        this.loading = false;
                        Swal.fire({
                            icon: 'error',
                            title: 'Error Inesperado',
                            text: 'Ocurrió un error al contactar al servidor. Revisa la consola.',
                            confirmButtonColor: '#3b82f6'
                        });
                    });
                }
            }));
        });
    </script>
@endpush
