@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6" x-data="dropRecorder()">
        <!-- Page Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <x-common.page-breadcrumb pageTitle="Registrar Entrega" />
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Entrega en Ruta: Guía
                    #{{ str_pad($distribution->id, 6, '0', STR_PAD_LEFT) }}</h1>
            </div>
            <a href="{{ route('inventory.distributions.show', $distribution) }}"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-gray-300 bg-white px-5 text-sm font-bold text-gray-700 shadow-sm transition-all hover:bg-gray-50 dark:border-white/10 dark:bg-white/5 dark:text-white/90">
                <span class="material-symbols-outlined text-sm">close</span>
                Cancelar
            </a>
        </div>

        <form @submit.prevent="submitForm">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-4">
                <!-- Left Side: Stop Info & Items (3/4 width) -->
                <div class="lg:col-span-3 space-y-6">
                    <!-- Step 1: Location -->
                    <div
                        class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-white/[0.05] dark:bg-white/[0.03]">
                        <div class="flex items-center gap-3 mb-6">
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 text-blue-600 dark:bg-blue-500/10">
                                <i class="fa-solid fa-location-dot"></i>
                            </div>
                            <h3 class="text-lg font-bold text-gray-800 dark:text-white/90">1. ¿Dónde se realiza la entrega?
                            </h3>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-white/90">Nombre de la
                                    Financiera / Sub-punto</label>
                                <input type="text" x-model="locationName" required
                                    placeholder="Ej: Financiera FICOHSA - Agencia Centro"
                                    class="w-full rounded-xl border border-gray-300 bg-transparent px-5 py-3 text-gray-800 outline-none transition focus:border-blue-500 dark:border-white/10 dark:text-white/90">
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-white/90">Notas
                                    (Opcional)</label>
                                <textarea x-model="notes" rows="2" placeholder="Detalles adicionales sobre la entrega..."
                                    class="w-full rounded-xl border border-gray-300 bg-transparent px-5 py-3 text-gray-800 outline-none transition focus:border-blue-500 dark:border-white/10 dark:text-white/90"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Items to Release -->
                    <div
                        class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-white/[0.05] dark:bg-white/[0.03]">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                            <div class="flex items-center gap-3">
                                <div
                                    class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-500/10">
                                    <i class="fa-solid fa-box"></i>
                                </div>
                                <h3 class="text-lg font-bold text-gray-800 dark:text-white/90">2. Items a Entregar</h3>
                            </div>
                            <!-- Scanner Toggle -->
                            <button type="button" @click="toggleScanner"
                                :class="scannerActive ? 'bg-red-500' : 'bg-blue-600'"
                                class="flex h-10 items-center justify-center gap-2 rounded-xl px-5 text-xs font-extrabold uppercase tracking-wider transition-all shadow-md text-white">
                                <i class="fa-solid" :class="scannerActive ? 'fa-video-slash' : 'fa-qrcode'"></i>
                                <span x-text="scannerActive ? 'Cerrar Cámara' : 'Escanear IMEI'"></span>
                            </button>
                        </div>

                        <!-- Scanner Viewport -->
                        <div x-show="scannerActive"
                            class="mb-6 overflow-hidden rounded-2xl border-2 border-dashed border-blue-400 bg-gray-50 dark:bg-gray-900/50">
                            <div id="reader" style="width: 100%"></div>
                        </div>

                        <!-- Selected Items Table -->
                        <div class="space-y-4">
                            <template x-for="(item, index) in selectedItems" :key="item.id">
                                <div
                                    class="flex flex-col sm:flex-row sm:items-center gap-4 rounded-xl border border-gray-100 bg-gray-50/50 p-4 dark:border-white/5 dark:bg-white/5">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-lg shrink-0"
                                        :class="item.type == 'App\\Models\\GpsDevice' ? 'bg-blue-100 text-blue-600' :
                                            'bg-purple-100 text-purple-600'">
                                        <i class="fa-solid"
                                            :class="item.type == 'App\\Models\\GpsDevice' ? 'fa-microchip' : 'fa-layer-group'"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="truncate text-sm font-bold text-gray-800 dark:text-white/90"
                                            x-text="item.label"></p>
                                        <p class="text-xs text-gray-400">
                                            Disponible en caja: <span class="font-bold text-gray-600 dark:text-gray-300"
                                                x-text="item.max"></span>
                                        </p>
                                    </div>
                                    <div class="flex items-center justify-between sm:justify-end gap-3">
                                        <div class="flex flex-col items-end">
                                            <label class="text-[10px] font-bold uppercase text-gray-400">Cantidad</label>
                                            <input type="number" x-model.number="item.quantity" :max="item.max"
                                                min="1" @input="validateQuantity(index)"
                                                class="w-20 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-center text-sm font-bold dark:border-white/10 dark:bg-gray-800">
                                        </div>
                                        <button type="button" @click="removeItem(index)"
                                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 text-red-500 hover:bg-red-500 hover:text-white transition-colors dark:bg-red-500/10">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </div>
                                </div>
                            </template>

                            <!-- Empty State -->
                            <div x-show="selectedItems.length === 0"
                                class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-gray-200 py-12 dark:border-white/5">
                                <i class="fa-solid fa-cart-flatbed text-4xl text-gray-200 dark:text-gray-700 mb-2"></i>
                                <p class="text-sm font-medium text-gray-400 px-4 text-center">No hay items seleccionados.
                                    Usa el selector o el escáner.</p>
                            </div>
                        </div>

                        <!-- Add Item Dropdown -->
                        <div class="mt-6 border-t border-gray-100 pt-6 dark:border-white/5">
                            <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-400">Añadir Item
                                Manualmente</label>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <select x-model="pendingItem"
                                    class="flex-1 rounded-xl border border-gray-300 bg-white px-5 py-3 text-sm font-medium dark:border-white/10 dark:bg-gray-900">
                                    <option value="">Selecciona un item de la caja...</option>
                                    @foreach ($items as $item)
                                        <option
                                            value="{{ json_encode(['id' => $item->id, 'label' => $item->itemable->imei ?? $item->itemable->name, 'max' => $item->remaining, 'type' => $item->itemable_type]) }}">
                                            {{ $item->itemable->imei ?? $item->itemable->name }} (Quedan:
                                            {{ $item->remaining }})
                                        </option>
                                    @endforeach
                                </select>
                                <button type="button" @click="addItem"
                                    class="rounded-xl bg-gray-900 px-8 py-3 text-sm font-bold text-white transition-all hover:bg-black dark:bg-white dark:text-black">
                                    Añadir
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Side: Summary & Actions (1/4 width) -->
                <div class="lg:col-span-1 space-y-6">
                    <!-- Reverse Logistics (Returns) -->
                    <div class="space-y-3">
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 px-1">
                            Devoluciones / Retornos
                        </label>
                        <div
                            class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-white/[0.05] dark:bg-white/[0.03]">
                            <div class="flex flex-col gap-4">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-orange-100 text-orange-600 dark:bg-orange-500/10 dark:text-orange-400">
                                        <i class="fa-solid fa-rotate"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-extrabold text-gray-800 dark:text-white/90">GPS Recibidos</p>
                                        <p class="text-[10px] uppercase font-bold text-gray-400">Para Revisión</p>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between rounded-xl bg-gray-50 p-2 dark:bg-white/5">
                                    <button type="button" @click="if(returnedGpsCount > 0) returnedGpsCount--"
                                        class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-gray-600 shadow-sm transition-all hover:text-orange-600 dark:bg-gray-800 dark:text-gray-400 dark:hover:text-orange-400">
                                        <i class="fa-solid fa-minus"></i>
                                    </button>
                                    <input type="number" x-model.number="returnedGpsCount"
                                        class="w-12 border-none bg-transparent text-center text-xl font-black text-gray-800 focus:ring-0 dark:text-white"
                                        min="0">
                                    <button type="button" @click="returnedGpsCount++"
                                        class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-gray-600 shadow-sm transition-all hover:text-orange-600 dark:bg-gray-800 dark:text-gray-400 dark:hover:text-orange-400">
                                        <i class="fa-solid fa-plus"></i>
                                    </button>
                                </div>
                                <p class="text-[10px] text-center text-gray-400 px-2 italic">Equipos defectuosos o retiros
                                    de cliente</p>
                            </div>
                        </div>
                    </div>

                    <!-- Summary Card -->
                    <div
                        class="sticky top-6 rounded-2xl border border-gray-200 bg-white p-6 dark:border-white/[0.05] dark:bg-white/[0.03] shadow-sm">
                        <h3
                            class="mb-6 text-lg font-extrabold text-gray-800 dark:text-white/90 border-b border-gray-100 pb-4 dark:border-white/5">
                            Resumen</h3>

                        <div class="space-y-4 mb-8">
                            <div class="flex flex-col gap-1">
                                <span class="text-[10px] font-bold uppercase text-gray-400">Ubicación destino:</span>
                                <span class="font-bold text-gray-800 dark:text-white truncate"
                                    x-text="locationName || 'No definida'"></span>
                            </div>
                            <div
                                class="flex justify-between items-center py-3 border-y border-gray-50 dark:border-white/5">
                                <span class="text-sm font-bold text-gray-500">Total Items:</span>
                                <span class="text-xl font-black text-blue-600" x-text="totalQuantity()"></span>
                            </div>
                        </div>

                        <button type="submit"
                            :disabled="(selectedItems.length === 0 && returnedGpsCount === 0) || !locationName"
                            class="w-full flex h-14 items-center justify-center gap-2 rounded-xl bg-brand-600 text-sm font-extrabold uppercase tracking-widest text-white shadow-lg shadow-brand-200 transition-all hover:bg-brand-700 hover:-translate-y-0.5 active:translate-y-0 disabled:opacity-40 disabled:shadow-none disabled:translate-y-0">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            Confirmar
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Scanner Library -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

    <script>
        function dropRecorder() {
            return {
                locationName: '',
                notes: '',
                returnedGpsCount: 0,
                selectedItems: [],
                pendingItem: '',
                scannerActive: false,
                html5QrCode: null,

                // All items in the box for scanner lookup
                boxItems: @json($boxItems),

                addItem() {
                    if (!this.pendingItem) return;
                    const data = JSON.parse(this.pendingItem);

                    if (this.selectedItems.find(i => i.id === data.id)) {
                        alert('Este item ya está en la lista.');
                        return;
                    }

                    this.selectedItems.push({
                        ...data,
                        quantity: 1
                    });
                    this.pendingItem = '';
                },

                removeItem(index) {
                    this.selectedItems.splice(index, 1);
                },

                validateQuantity(index) {
                    const item = this.selectedItems[index];
                    if (item.quantity > item.max) {
                        item.quantity = item.max;
                    }
                    if (item.quantity < 1) {
                        item.quantity = 1;
                    }
                },

                totalQuantity() {
                    return this.selectedItems.reduce((acc, curr) => acc + (curr.quantity || 0), 0);
                },

                toggleScanner() {
                    if (this.scannerActive) {
                        this.stopScanner();
                    } else {
                        this.startScanner();
                    }
                },

                startScanner() {
                    this.scannerActive = true;
                    this.$nextTick(() => {
                        this.html5QrCode = new Html5Qrcode("reader");
                        const config = {
                            fps: 10,
                            qrbox: {
                                width: 250,
                                height: 150
                            }
                        };

                        this.html5QrCode.start({
                                facingMode: "environment"
                            },
                            config,
                            (decodedText) => {
                                this.handleScan(decodedText);
                            }
                        );
                    });
                },

                stopScanner() {
                    if (this.html5QrCode) {
                        this.html5QrCode.stop().then(() => {
                            this.scannerActive = false;
                        });
                    } else {
                        this.scannerActive = false;
                    }
                },

                handleScan(imei) {
                    // Search if this imei is in our box
                    const item = this.boxItems.find(i => i.label === imei.trim());

                    if (item) {
                        if (!this.selectedItems.find(i => i.id === item.id)) {
                            this.selectedItems.push({
                                ...item,
                                quantity: 1
                            });
                            // Vibration feedback if supported
                            if ("vibrate" in navigator) navigator.vibrate(200);
                        }
                    } else {
                        // Optional: alert or visual feedback for "item not in this box"
                    }
                },

                async submitForm() {
                    const payload = {
                        location_name: this.locationName,
                        notes: this.notes,
                        returned_gps_count: this.returnedGpsCount,
                        items: this.selectedItems.map(i => ({
                            id: i.id,
                            quantity: i.quantity
                        }))
                    };

                    try {
                        const response = await fetch(
                            "{{ route('inventory.distributions.drops.store', $distribution) }}", {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                },
                                body: JSON.stringify(payload)
                            });

                        if (response.redirected) {
                            window.location.href = response.url;
                        } else {
                            const data = await response.json();
                            if (data.errors) {
                                alert(Object.values(data.errors).flat().join('\n'));
                            }
                        }
                    } catch (e) {
                        console.error(e);
                        alert('Error al procesar la entrega.');
                    }
                }
            }
        }
    </script>
@endsection
