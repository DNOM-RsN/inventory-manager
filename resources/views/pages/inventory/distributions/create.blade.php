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
            <input type="hidden" name="payload_json" id="payload_json">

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
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Receptor
                            (Técnico)</label>
                        @canany(['distributions.create', 'distributions.assign_others'])
                            <select name="recipient_id" required
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                <option value="">Seleccionar Técnico...</option>
                                @foreach ($technicians as $tech)
                                    <option value="{{ $tech->id }}" {{ Auth::id() == $tech->id ? 'selected' : '' }}>
                                        {{ $tech->name }}</option>
                                @endforeach
                            </select>
                        @else
                            <div class="relative">
                                <select name="recipient_id" required
                                    class="h-11 w-full rounded-lg border border-gray-200 bg-gray-100 px-4 py-2.5 text-sm text-gray-500 cursor-not-allowed dark:border-gray-700 dark:bg-gray-900/50 dark:text-gray-400"
                                    readonly style="pointer-events: none;">
                                    <option value="{{ Auth::id() }}" selected>{{ Auth::user()->name }}</option>
                                </select>
                                <div class="absolute inset-y-0 right-3 flex items-center pointer-events-none">
                                    <span class="material-symbols-outlined text-gray-400 text-sm">lock</span>
                                </div>
                            </div>
                        @endcanany
                    </div>

                    <!-- Source Selection -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Origen de
                            Inventario</label>
                        <select name="source_id" x-model="sourceId" @change="onSourceChange()"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            @canany(['distributions.create', 'distributions.create_from_warehouse'])
                                <option value="">Bodega Central (Stock Global)</option>
                                @if (isset($warehouses) && $warehouses->count() > 0)
                                    <optgroup label="Almacenes Físicos">
                                        @foreach ($warehouses as $wh)
                                            <option value="Warehouse:{{ $wh->id }}">ALMACÉN: {{ $wh->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            @endcanany

                            @canany(['distributions.create', 'distributions.create_from_point'])
                                <optgroup label="Puntos de Distribución (Cascada)">
                                    @foreach ($distributionPoints as $point)
                                        <option value="DistributionPoint:{{ $point->id }}">{{ $point->name }}
                                            ({{ $point->type }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endcanany
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipo de
                            Ruta</label>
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
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Notas
                            Generales</label>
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

            <!-- Global Scanner Area -->
            <div x-show="showCamera" x-cloak x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/95 backdrop-blur-sm p-4">
                <div class="w-full max-w-lg rounded-3xl bg-white shadow-2xl dark:bg-gray-800 relative overflow-hidden">
                    <!-- Scanner Header -->
                    <div class="p-5 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div
                                class="h-10 w-10 rounded-xl bg-brand-50 dark:bg-brand-500/10 flex items-center justify-center">
                                <span class="material-symbols-outlined text-brand-600 dark:text-brand-400"
                                    x-text="scanMode === 'qr' ? 'qr_code_2' : 'barcode_scanner'"></span>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-900 dark:text-white leading-tight"
                                    x-text="scanMode === 'qr' ? 'Escaneo de QR' : 'Escaneo de Barras'"></h3>
                                <p class="text-xs text-brand-600 dark:text-brand-400 font-medium" x-text="activeDropName">
                                </p>
                            </div>
                        </div>
                        <button type="button" @click="stopScanner()"
                            class="h-10 w-10 flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-red-500 transition-all dark:hover:bg-white/5">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>

                    <!-- Scanner Viewport Area -->
                    <div
                        class="relative bg-black aspect-square overflow-hidden border-b border-gray-100 dark:border-gray-700">
                        <div id="reader" class="w-full h-full"></div>

                        <!-- Custom Premium Overlay -->
                        <div class="absolute inset-0 pointer-events-none z-10 flex items-center justify-center">
                            <div :class="scanMode === 'qr' ? 'w-64 h-64' : 'w-72 h-40'"
                                class="relative border-2 border-white/20 rounded-2xl transition-all duration-500 shadow-[0_0_0_9999px_rgba(0,0,0,0.5)]">

                                <!-- Scanning Line Animation -->
                                <div class="animate-scan-line h-0.5 bg-brand-500 shadow-[0_0_15px_#3c50e0] opacity-80">
                                </div>

                                <!-- Corners -->
                                <div
                                    class="absolute -top-1 -left-1 w-6 h-6 border-t-4 border-l-4 border-brand-500 rounded-tl-lg">
                                </div>
                                <div
                                    class="absolute -top-1 -right-1 w-6 h-6 border-t-4 border-r-4 border-brand-500 rounded-tr-lg">
                                </div>
                                <div
                                    class="absolute -bottom-1 -left-1 w-6 h-6 border-b-4 border-l-4 border-brand-500 rounded-bl-lg">
                                </div>
                                <div
                                    class="absolute -bottom-1 -right-1 w-6 h-6 border-b-4 border-r-4 border-brand-500 rounded-br-lg">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer / Info -->
                    <div class="p-6">
                        <div
                            class="mb-5 flex items-center justify-between rounded-2xl bg-gray-50 p-4 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700">
                            <div class="flex flex-col">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Último
                                    Código</span>
                                <span x-text="scanQuery || 'Esperando...'"
                                    class="font-mono text-sm font-bold text-gray-800 dark:text-white"></span>
                            </div>
                            <div class="flex flex-col items-end">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Estado</span>
                                <div class="flex items-center gap-1.5">
                                    <div class="h-2 w-2 rounded-full animate-pulse"
                                        :class="scanMessage.includes('Error') ? 'bg-red-500' : (scanMessage ? 'bg-emerald-500' :
                                            'bg-brand-500')">
                                    </div>
                                    <span x-text="scanMessage || 'Buscando...'"
                                        :class="scanMessage.includes('Error') ? 'text-red-600' : 'text-emerald-600'"
                                        class="text-xs font-bold"></span>
                                </div>
                            </div>
                        </div>

                        <div class="flex gap-3">
                            <button type="button" @click="setScanMode('qr')"
                                :class="scanMode === 'qr' ? 'bg-brand-600 text-white shadow-lg shadow-brand-500/20' :
                                    'bg-gray-100 text-gray-500 dark:bg-white/5'"
                                class="flex-1 flex items-center justify-center gap-2 py-4 rounded-2xl text-[10px] font-black uppercase tracking-widest transition-all">
                                <span class="material-symbols-outlined text-xl">qr_code_2</span>
                                QR INDIVIDUAL
                            </button>
                            <button type="button" @click="setScanMode('barcode')"
                                :class="scanMode === 'barcode' ? 'bg-brand-600 text-white shadow-lg shadow-brand-500/20' :
                                    'bg-gray-100 text-gray-500 dark:bg-white/5'"
                                class="flex-1 flex items-center justify-center gap-2 py-4 rounded-2xl text-[10px] font-black uppercase tracking-widest transition-all">
                                <span class="material-symbols-outlined text-xl">barcode_scanner</span>
                                BARRAS (CAJAS)
                            </button>
                        </div>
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

                        <!-- Items Table -->
                        <div
                            class="mt-4 border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden bg-white dark:bg-gray-800">
                            <!-- Table Toolbar -->
                            <div
                                class="p-3 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 flex flex-wrap items-center gap-2">
                                <button type="button" @click="startScanner(index)"
                                    class="flex items-center gap-1 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-brand-700 transition-all shadow-sm">
                                    <span class="material-symbols-outlined text-[16px]">qr_code_scanner</span>
                                    Escanear
                                </button>
                                <button type="button" @click="addBox(index)"
                                    class="flex items-center gap-1 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-indigo-700 transition-all shadow-sm">
                                    <span class="material-symbols-outlined text-[16px]">inventory_2</span>
                                    Caja
                                </button>
                                <button type="button" @click="openBulkAddModal(index)"
                                    class="flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 transition-all shadow-sm">
                                    <span class="material-symbols-outlined text-[16px]">list_alt</span>
                                    Pegado Masivo
                                </button>
                                <div class="w-px h-5 bg-gray-300 dark:bg-gray-600 mx-1"></div>
                                <button type="button" @click="addManualItem(index, 'gps')"
                                    class="flex items-center gap-1 rounded-lg bg-white border border-gray-200 px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100 transition-all dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-600">
                                    <span class="material-symbols-outlined text-[16px]">router</span>
                                    + GPS
                                </button>
                                <button type="button" @click="addManualItem(index, 'material')"
                                    class="flex items-center gap-1 rounded-lg bg-amber-50 border border-amber-200 px-3 py-1.5 text-xs font-bold text-amber-800 hover:bg-amber-100 transition-all dark:bg-amber-500/10 dark:border-amber-500/30 dark:text-amber-400 dark:hover:bg-amber-500/20">
                                    <span class="material-symbols-outlined text-[16px]">category</span>
                                    + Material
                                </button>
                            </div>

                            <!-- Table Container (Max Height) -->
                            <div class="max-h-75 overflow-y-auto custom-scrollbar">
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-gray-50 dark:bg-gray-900/50 sticky top-0 z-10 shadow-sm">
                                        <tr>
                                            <th
                                                class="px-4 py-2 font-bold text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wider w-10">
                                                Tipo</th>
                                            <th
                                                class="px-4 py-2 font-bold text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wider">
                                                Artículo / Selección</th>
                                            <th
                                                class="px-4 py-2 font-bold text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wider w-24 text-center">
                                                Cant.</th>
                                            <th
                                                class="px-4 py-2 font-bold text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wider w-12 text-center">
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                        <template x-for="(item, iIndex) in drop.items" :key="item.uid || iIndex">
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                                                <td class="px-4 py-2 text-center">
                                                    <span class="material-symbols-outlined"
                                                        :class="item.type === 'gps' ? 'text-blue-500' : 'text-amber-500'"
                                                        x-text="item.type === 'gps' ? 'router' : 'category'"></span>
                                                </td>
                                                <td class="px-4 py-2">
                                                    <!-- GPS Selector -->
                                                    <template x-if="item.type === 'gps'">
                                                        <div class="flex flex-col sm:flex-row gap-2 sm:items-center table-gps-container"
                                                            x-init="initTomSelect($refs.gpsSelect, item, index)">
                                                            <select x-model="item.id" x-ref="gpsSelect"
                                                                class="h-8 flex-1 rounded text-xs border-gray-200 bg-transparent py-0 dark:border-gray-600 dark:text-white min-w-50">
                                                                <template x-if="item.id && item.imei">
                                                                    <option :value="item.id"
                                                                        x-text="item.imei + ' (' + (item.brand || '') + ' ' + (item.model || '') + ')' + (item.box_no ? ' [Caja: ' + item.box_no + ']' : '')"
                                                                        selected></option>
                                                                </template>
                                                            </select>
                                                            <template x-if="item.box_no">
                                                                <span
                                                                    class="px-2 py-1 bg-blue-100 text-blue-700 text-[10px] font-bold rounded uppercase whitespace-nowrap dark:bg-blue-900/50 dark:text-blue-300"
                                                                    x-text="'Caja: ' + item.box_no"></span>
                                                            </template>
                                                        </div>
                                                    </template>

                                                    <!-- Material Selector -->
                                                    <template x-if="item.type === 'material'">
                                                        <select x-model="item.id" autocomplete="off"
                                                            class="h-8 w-full rounded text-xs border border-gray-200 bg-white px-2 py-1 focus:ring-brand-500/20 focus:border-brand-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                                                            <option value="">Seleccionar Material...</option>
                                                            @foreach ($materials as $mat)
                                                                <option value="{{ $mat->id }}">{{ $mat->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </template>
                                                </td>
                                                <td class="px-4 py-2 text-center">
                                                    <template x-if="item.type === 'material'">
                                                        <input type="number" x-model="item.quantity" min="1"
                                                            class="w-16 h-8 rounded text-xs text-center border-gray-200 focus:ring-brand-500/20 focus:border-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white mx-auto block">
                                                    </template>
                                                    <template x-if="item.type === 'gps'">
                                                        <span
                                                            class="text-xs text-gray-500 dark:text-gray-400 font-bold block">1</span>
                                                    </template>
                                                </td>
                                                <td class="px-4 py-2 text-center">
                                                    <button type="button" @click="drop.items.splice(iIndex, 1)"
                                                        class="text-gray-400 hover:text-red-500 transition-colors p-1 rounded hover:bg-red-50 dark:hover:bg-red-500/10 inline-flex items-center justify-center">
                                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                                    </button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                                <div x-show="drop.items.length === 0"
                                    class="flex flex-col items-center justify-center py-8 px-4 text-center bg-gray-50 dark:bg-gray-900/30">
                                    <span class="material-symbols-outlined text-3xl text-gray-400 mb-2">inventory_2</span>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        Punto vacío. Escanea o agrega manualmente.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <button type="button" @click="addDrop()"
                    class="w-full rounded-2xl border-2 border-dashed border-gray-300 bg-gray-50/50 p-6 text-gray-500 transition-all hover:bg-brand-500/50 hover:border-brand-300/50 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-800/30 dark:text-gray-400 dark:hover:bg-brand-500/10 dark:hover:border-brand-500/50 dark:hover:text-brand-400 group">
                    <span
                        class="material-symbols-outlined text-3xl mb-2 transition-transform group-hover:scale-110">add_location_alt</span>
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
            /* Correcciones TomSelect para Modo Oscuro globales de la vista */
            .dark .ts-control {
                background-color: transparent !important;
                border: none !important;
                color: #fff !important;
            }

            .dark .ts-control input {
                color: #fff !important;
            }

            .dark .ts-control input::placeholder {
                color: rgba(255, 255, 255, 0.4) !important;
            }

            /* Estilos específicos para aislar el selector de GPS dentro de la tabla dinámica */
            .table-gps-container .ts-wrapper {
                width: 100%;
                min-width: 200px;
            }

            .table-gps-container .ts-control {
                background-color: #fff !important;
                border: 1px solid #e5e7eb !important;
                border-radius: 0.375rem !important;
                /* rounded-md */
                min-height: 2rem !important;
                /* h-8 = 32px */
                padding: 0.25rem 0.5rem !important;
                /* py-1 px-2 */
                box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            }

            .dark .table-gps-container .ts-control {
                background-color: #374151 !important;
                /* bg-gray-700 */
                border: 1px solid #4b5563 !important;
                /* border-gray-600 */
                color: #fff !important;
            }

            .dark .table-gps-container .ts-control.focus {
                border-color: #6366f1 !important;
                /* focus:border-brand-500 */
                box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.2) !important;
            }

            .dark .ts-wrapper.single .ts-control,
            .dark .ts-wrapper.single .ts-control input {
                cursor: pointer;
            }

            .dark .ts-dropdown {
                background-color: #1f2937 !important;
                /* bg-gray-800 */
                border-color: rgba(255, 255, 255, 0.1) !important;
                color: rgba(255, 255, 255, 0.9) !important;
            }

            .dark .ts-dropdown .option {
                color: rgba(255, 255, 255, 0.9) !important;
            }

            .dark .ts-dropdown .option.active,
            .dark .ts-dropdown .option:hover {
                background-color: #374151 !important;
                /* bg-gray-700 */
                color: white !important;
            }

            .dark .ts-control .item {
                color: rgba(255, 255, 255, 0.9) !important;
                background: transparent !important;
            }

            /* Animación para el láser del escáner */
            @keyframes scan-line {
                0% {
                    top: 0%;
                    opacity: 0.8;
                }

                50% {
                    top: 100%;
                    opacity: 1;
                }

                100% {
                    top: 0%;
                    opacity: 0.8;
                }
            }

            .animate-scan-line {
                animation: scan-line 3s infinite ease-in-out;
                position: absolute;
                width: 100%;
                z-index: 20;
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
                    scanMode: 'qr',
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
                        this.drops[dropIndex].items.unshift({
                            uid: Date.now() + Math.random(),
                            type: type,
                            id: '',
                            quantity: 1
                        });
                    },

                    initTomSelect(el, item, dropIndex) {
                        // Capturamos referencias al contexto Alpine para usarlas dentro
                        // de los callbacks de TomSelect donde `this` cambia de contexto.
                        const currentSourceId = this.sourceId || '';
                        const self = this;

                        const ts = new TomSelect(el, {
                            valueField: 'value',
                            labelField: 'text',
                            searchField: 'text',
                            dropdownParent: 'body',
                            load: function(query, callback) {
                                if (!query.length) return callback();
                                fetch(
                                        `/api/gps-devices/search-distribution?q=${encodeURIComponent(query)}&source_id=${encodeURIComponent(currentSourceId)}`
                                    )
                                    .then(response => response.json())
                                    .then(json => {
                                        // Filtrar GPS que ya están agregados en cualquier drop
                                        const usedIds = new Set(
                                            self.drops.flatMap(d =>
                                                d.items
                                                .filter(i => i.type === 'gps' && i.id)
                                                .map(i => String(i.id))
                                            )
                                        );
                                        const filtered = json.filter(g => !usedIds.has(String(g.value)));
                                        callback(filtered);
                                    }).catch(() => {
                                        callback();
                                    });
                            },
                            onItemAdd: function(value, itemEl) {
                                // Al seleccionar manualmente, actualizamos el objeto item con los datos adicionales
                                const option = this.options[value];
                                if (option) {
                                    item.imei = option.imei;
                                    item.brand = option.brand;
                                    item.model = option.model;
                                    item.box_no = option.box_code;
                                }
                            },
                            render: {
                                option: function(data, escape) {
                                    return `
                                        <div class="p-2 border-b border-gray-100 dark:border-gray-700/50 hover:bg-gray-50 dark:hover:bg-gray-700 flex flex-col gap-1 cursor-pointer">
                                            <div class="flex justify-between items-center">
                                                <span class="font-bold text-gray-800 dark:text-gray-200">${escape(data.imei)}</span>
                                                ${data.box_code ? `<span class="px-2 py-0.5 bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 text-[10px] rounded font-bold uppercase tracking-wide">Caja: ${escape(data.box_code)}</span>` : ''}
                                            </div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[14px]">branding_watermark</span>
                                                ${escape(data.brand || 'N/A')} ${escape(data.model || '')}
                                            </div>
                                        </div>
                                    `;
                                },
                                item: function(data, escape) {
                                    const boxLabel = data.box_code || data.box_no ?
                                        `<span class="ml-2 px-1.5 py-0.5 bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300 text-[10px] rounded font-bold uppercase">Caja: ${escape(data.box_code || data.box_no)}</span>` :
                                        '';
                                    const brandModel = (data.brand || data.model) ?
                                        `<span class="ml-1 text-gray-400 dark:text-gray-500">(${escape(data.brand || '')} ${escape(data.model || '')})</span>` :
                                        '';
                                    return `<div class="flex items-center text-sm font-medium">${escape(data.imei)}${brandModel}${boxLabel}</div>`;
                                }
                            },
                            onChange: function(value) {
                                if (!value) return;
                                // Contar cuántas veces aparece este GPS en todos los drops
                                const count = self.drops.flatMap(d => d.items)
                                    .filter(i => i.type === 'gps' && String(i.id) === String(value))
                                    .length;
                                // Si ya existe más de una vez (la actual + al menos otra), revertir
                                if (count > 1) {
                                    this.clear(true);
                                    window.showToast ?
                                        window.showToast('warning', 'Este GPS ya fue agregado en la lista.') :
                                        Swal.fire('Duplicado', 'Este GPS ya fue agregado en la lista.', 'warning');
                                }
                            },
                        });

                        // Si el ítem fue agregado programáticamente (escaneo de caja/QR),
                        // informar a TomSelect del valor preexistente.
                        if (item.id && item.imei) {
                            const optionText = item.imei + (item.brand ? ` (${item.brand} ${item.model || ''})` : '') + (item
                                .box_no ? ` [Caja: ${item.box_no}]` : '');
                            ts.addOption({
                                value: item.id,
                                text: optionText,
                                imei: item.imei,
                                brand: item.brand,
                                model: item.model,
                                box_code: item.box_no,
                                box_no: item.box_no // Para compatibilidad en render
                            });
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
                            Html5QrcodeSupportedFormats.CODE_39,
                            Html5QrcodeSupportedFormats.EAN_13,
                        ];

                        this.html5QrcodeScanner = new Html5Qrcode("reader");
                        const config = {
                            fps: 20, // Aumentado para mayor fluidez
                            qrbox: this.scanMode === 'qr' ? {
                                width: 250,
                                height: 250
                            } : {
                                width: 300,
                                height: 150
                            },
                            aspectRatio: 1.0,
                            formatsToSupport: formats,
                            experimentalFeatures: {
                                useBarCodeDetectorIfSupported: true
                            }
                        };

                        this.html5QrcodeScanner.start({
                                facingMode: "environment"
                            }, config,
                            (decodedText) => {
                                // Evitar scans duplicados inmediatos
                                if (this.scanQuery === decodedText && this.scanMessage.includes('agregado')) return;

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
                                    if (!res.ok) throw new Error('Error de red');
                                    return res.json();
                                })
                                .then(gps => {
                                    if (gps && gps.id) {
                                        if (this.itemExists(gps.id)) {
                                            this.scanMessage = 'Error: GPS ya agregado.';
                                        } else {
                                            this.drops[this.activeDropIndex].items.unshift({
                                                uid: Date.now() + Math.random(),
                                                type: 'gps',
                                                id: gps.id,
                                                imei: gps.imei,
                                                brand: gps.brand,
                                                model: gps.model,
                                                box_no: gps.box_code,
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
                                if (!res.ok) throw new Error('Error al obtener cajas');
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
                                    inputOptions: availableBoxes.reduce((acc, curr) => {
                                        let label = '';
                                        if (typeof boxes[curr] === 'object') {
                                            label = `${boxes[curr].box_code} - Lote: ${boxes[curr].batch_name} (${boxes[curr].count} disp.)`;
                                        } else {
                                            label = `${curr} (${boxes[curr]} disp.)`;
                                        }
                                        return { ...acc, [curr]: label };
                                    }, {}),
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
                        fetch(`/api/gps-devices/by-box?box=${encodeURIComponent(boxNo)}&source_id=${this.sourceId}`)
                            .then(res => {
                                if (!res.ok) throw new Error('Network error');
                                return res.json();
                            })
                            .then(gpsInBox => {
                                let added = 0;
                                gpsInBox.forEach(gps => {
                                    if (!this.itemExists(gps.id)) {
                                        this.drops[dropIndex].items.unshift({
                                            uid: Date.now() + Math.random(),
                                            type: 'gps',
                                            id: gps.id,
                                            imei: gps.imei,
                                            brand: gps.brand,
                                            model: gps.model,
                                            quantity: 1,
                                            box_no: gps.box_code || boxNo.split('|')[0]
                                        });
                                        added++;
                                    }
                                });

                                const isScanning = this.showCamera && this.activeDropIndex === dropIndex;

                                if (added > 0) {
                                    const msg = `Caja ${boxNo}: ${added} GPS agregados.`;
                                    if (isScanning) this.scanMessage = msg;
                                    else window.showToast ? window.showToast('success', msg) : Swal.fire('Éxito', msg,
                                        'success');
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

                    openBulkAddModal(dropIndex) {
                        Swal.fire({
                            title: 'Integración Masiva de IMEIs',
                            html: `
                                <div class="text-left space-y-4">
                                    <p class="text-xs text-gray-500">Pega aquí la lista de IMEIs (15 dígitos). El sistema buscará cuáles están disponibles en el origen seleccionado y los agregará automáticamente a este punto.</p>
                                    <textarea id="bulk-imeis-area" class="w-full h-48 rounded-xl border border-gray-200 p-4 font-mono text-sm dark:bg-gray-900 dark:border-gray-700" placeholder="861000000000001&#10;861000000000002..."></textarea>
                                </div>
                            `,
                            showCancelButton: true,
                            confirmButtonText: 'Procesar e Integrar',
                            cancelButtonText: 'Cancelar',
                            width: '600px',
                            focusConfirm: false,
                            preConfirm: () => {
                                const text = document.getElementById('bulk-imeis-area').value;
                                if (!text.trim()) {
                                    Swal.showValidationMessage('Por favor ingresa al menos un IMEI');
                                    return false;
                                }
                                return text;
                            }
                        }).then((result) => {
                            if (result.isConfirmed) {
                                this.processBulkAdd(dropIndex, result.value);
                            }
                        });
                    },

                    processBulkAdd(dropIndex, text) {
                        Swal.fire({
                            title: 'Procesando...',
                            text: 'Validando IMEIs en inventario',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        fetch('{{ url("/api/gps-devices/search-imeis-bulk") }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({
                                    imeis: text,
                                    source_id: this.sourceId
                                })
                            })
                            .then(res => res.json())
                            .then(data => {
                                let added = 0;
                                let alreadyAdded = 0;

                                if (data.found && data.found.length > 0) {
                                    data.found.forEach(gps => {
                                        if (!this.itemExists(gps.id)) {
                                            this.drops[dropIndex].items.unshift({
                                                uid: Date.now() + Math.random(),
                                                type: 'gps',
                                                id: gps.id,
                                                imei: gps.imei,
                                                brand: gps.brand,
                                                model: gps.model,
                                                box_no: gps.box_code,
                                                quantity: 1
                                            });
                                            added++;
                                        } else {
                                            alreadyAdded++;
                                        }
                                    });
                                }

                                const totalFound = data.found ? data.found.length : 0;
                                const notFound = data.not_found ? data.not_found.length : 0;

                                let summaryHtml = `
                                    <div class="text-left text-sm space-y-2">
                                        <p class="text-emerald-600 font-bold">✓ ${added} equipos agregados con éxito.</p>
                                        ${alreadyAdded > 0 ? `<p class="text-amber-600 font-bold">! ${alreadyAdded} equipos ya estaban en la lista.</p>` : ''}
                                        ${notFound > 0 ? `<p class="text-rose-600 font-bold">✗ ${notFound} equipos no se encontraron en el origen seleccionado o no están disponibles.</p>` : ''}
                                    </div>
                                `;

                                if (notFound > 0) {
                                    summaryHtml += `
                                        <div class="mt-4 p-3 bg-gray-50 rounded-lg border border-gray-100 dark:bg-gray-900 dark:border-gray-700">
                                            <p class="text-[10px] font-bold text-gray-400 uppercase mb-2">No encontrados:</p>
                                            <p class="font-mono text-[10px] break-all">${data.not_found.join(', ')}</p>
                                        </div>
                                    `;
                                }

                                Swal.fire({
                                    title: 'Resultado de Integración',
                                    html: summaryHtml,
                                    icon: added > 0 ? 'success' : 'info',
                                    confirmButtonText: 'Entendido'
                                });
                            })
                            .catch(err => {
                                console.error(err);
                                Swal.fire('Error', 'No se pudo completar la búsqueda masiva.', 'error');
                            });
                    },

                    async submitForm(e) {
                        const recipientSelect = document.querySelector('select[name="recipient_id"]');
                        const recipientId = recipientSelect ? recipientSelect.value : null;

                        if (!recipientId) {
                            Swal.fire('Atención', 'Debes seleccionar un técnico receptor.', 'warning');
                            return;
                        }

                        if (!this.drops || this.drops.length === 0) {
                            Swal.fire('Atención', 'Debes agregar al menos un punto de entrega.', 'warning');
                            return;
                        }

                        const hasEmptyDrop = this.drops.some(d => !d.items || d.items.length === 0);
                        if (hasEmptyDrop) {
                            Swal.fire('Atención', 'Todos los puntos de entrega deben tener al menos un item.', 'warning');
                            return;
                        }

                        const totalGps = this.drops.reduce((acc, d) => acc + (d.items || []).filter(i => (i.type || 'gps') === 'gps').length, 0);
                        const totalMaterials = this.drops.reduce((acc, d) => acc + (d.items || []).filter(i => i.type === 'material').length, 0);

                        Swal.fire({
                            title: 'Procesando Despacho',
                            html: `
                                <div class="space-y-3 text-sm text-gray-600 dark:text-gray-300">
                                    <p class="font-bold text-base text-gray-800 dark:text-white">Registrando ${totalGps} GPS y ${totalMaterials} materiales</p>
                                    <p class="text-xs text-gray-500">Por favor espera un momento mientras el servidor procesa los lotes e inventario...</p>
                                </div>
                            `,
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        const payload = {
                            recipient_id: recipientId,
                            source_id: this.sourceId || null,
                            type: this.type || null,
                            destination: this.destination || null,
                            is_direct: this.isDirect ? 1 : 0,
                            notes: document.querySelector('textarea[name="notes"]')?.value || null,
                            drops: this.drops.map(drop => ({
                                point_id: drop.point_id,
                                notes: drop.notes || null,
                                items: (drop.items || []).map(item => ({
                                    id: item.id,
                                    type: item.type || 'gps',
                                    quantity: parseInt(item.quantity, 10) || 1
                                }))
                            }))
                        };

                        const payloadInput = document.getElementById('payload_json');
                        if (payloadInput) {
                            payloadInput.value = JSON.stringify(payload);
                        }

                        try {
                            const res = await fetch("{{ route('inventory.distributions.store') }}", {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
                                },
                                body: JSON.stringify(payload)
                            });

                            const data = await res.json();

                            if (res.ok && data.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Despacho Exitoso',
                                    text: data.message || 'Despacho procesado exitosamente.',
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => {
                                    window.location.href = data.redirect || "{{ route('inventory.distributions.index') }}";
                                });
                            } else {
                                let errorMsg = data.message || 'Error al procesar el despacho.';
                                if (data.errors) {
                                    errorMsg = Object.values(data.errors).flat().join('<br>');
                                }
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error al Procesar Despacho',
                                    html: errorMsg,
                                    confirmButtonText: 'Entendido'
                                });
                            }
                        } catch (err) {
                            console.error(err);
                            Swal.fire('Error', 'Ocurrió un error inesperado al enviar los datos al servidor.', 'error');
                        }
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
