@extends('layouts.app')



@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Revisión de GPS" />
            <div class="flex items-center gap-2">
                <button type="button" @click="$dispatch('open-modal', 'scan-gps-massive-modal')"
                    class="inline-flex items-center gap-2 rounded-xl bg-gray-100 px-4 py-2.5 text-sm font-black text-gray-700 hover:bg-gray-200 transition-all dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                    <span class="material-symbols-outlined text-sm">library_add</span> Registro Masivo
                </button>
                <button type="button" @click="$dispatch('open-modal', 'scan-gps-modal')"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-black text-white hover:bg-brand-700 transition-all">
                    <span class="material-symbols-outlined text-sm">qr_code_scanner</span> Escanear GPS Manual
                </button>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 shrink-0 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                    <p class="text-sm font-bold text-emerald-800">{{ session('success') }}</p>
                </div>
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 shrink-0 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-red-600">error</span>
                    <p class="text-sm font-bold text-red-800">{{ session('error') }}</p>
                </div>
            </div>
        @endif

        <div x-data="{ tab: 'pending' }" class="space-y-6">
            <!-- Tabs Navigation -->
            <div class="border-b border-gray-200 dark:border-gray-700">
                <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                    <button @click="tab = 'pending'"
                        :class="tab === 'pending' ? 'border-brand-500 text-brand-600' :
                            'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                        class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium flex items-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[20px]">pending_actions</span>
                        Pendientes de Revisión ({{ $pendingCount }})
                    </button>
                    <button @click="tab = 'damaged'"
                        :class="tab === 'damaged' ? 'border-red-500 text-red-600' :
                            'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                        class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium flex items-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[20px]">broken_image</span>
                        Dañados ({{ $damagedCount }})
                    </button>
                    <button @click="tab = 'unknown'"
                        :class="tab === 'unknown' ? 'border-amber-500 text-amber-600' :
                            'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                        class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium flex items-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[20px]">help</span>
                        Desconocidos ({{ $unknownCount }})
                    </button>
                    <button @click="tab = 'history'"
                        :class="tab === 'history' ? 'border-emerald-500 text-emerald-600' :
                            'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                        class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium flex items-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[20px]">history</span>
                        Historial Completo ({{ $historyCount }})
                    </button>
                </nav>
            </div>

            <!-- Tab Content: Pending Devices -->
            <div x-show="tab === 'pending'" x-transition x-cloak x-data="{
                search: '',
                filtersOpen: false,
                columns: [
                    { id: 0, name: 'Lote / Caja', visible: true },
                    { id: 1, name: 'IMEI', visible: true },
                    { id: 2, name: 'Modelo', visible: true },
                    { id: 3, name: 'Fecha Recepción', visible: true }
                ],
                toggleColumn(col) {
                    const dt = $('#table-pending').DataTable();
                    dt.column(col.id).visible(col.visible);
                }
            }"
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-brand-500">pending_actions</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Equipos
                            Pendientes de Revisión</h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                            <input type="text" x-model="search"
                                @input="$('#table-pending').DataTable().search(search).draw()"
                                placeholder="Buscar equipo..."
                                class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                        </div>

                        <div class="relative" @click.away="filtersOpen = false">
                            <button @click="filtersOpen = !filtersOpen"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                                <span class="material-symbols-outlined text-base">filter_list</span>
                                Filtros
                            </button>

                            <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                                <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Columnas
                                    Visibles</p>
                                <div class="space-y-1">
                                    <template x-for="col in columns" :key="col.id">
                                        <label
                                            class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                            <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                                class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300"
                                                x-text="col.name"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="header-separator"></div>

                <div class="max-w-full overflow-x-auto rounded-b-2xl">
                    <table class="w-full text-left display" id="table-pending">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th>Lote Interno / Caja</th>
                                <th>IMEI</th>
                                <th>Modelo</th>
                                <th>Fecha de Recepción</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Content: Damaged Devices -->
            <div x-show="tab === 'damaged'" x-transition x-cloak x-data="{
                search: '',
                filtersOpen: false,
                columns: [
                    { id: 0, name: 'IMEI', visible: true },
                    { id: 1, name: 'Razón', visible: true },
                    { id: 2, name: 'Modelo', visible: true },
                    { id: 3, name: 'Lote', visible: true },
                    { id: 4, name: 'Fecha Registro', visible: true }
                ],
                toggleColumn(col) {
                    const dt = $('#table-damaged').DataTable();
                    dt.column(col.id).visible(col.visible);
                }
            }"
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-red-500">broken_image</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Equipos
                            Marcados como Dañados</h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                            <input type="text" x-model="search"
                                @input="$('#table-damaged').DataTable().search(search).draw()"
                                placeholder="Buscar equipo..."
                                class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                        </div>

                        <div class="relative" @click.away="filtersOpen = false">
                            <button @click="filtersOpen = !filtersOpen"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                                <span class="material-symbols-outlined text-base">filter_list</span>
                                Filtros
                            </button>

                            <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                                <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">
                                    Columnas Visibles</p>
                                <div class="space-y-1">
                                    <template x-for="col in columns" :key="col.id">
                                        <label
                                            class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                            <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                                class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300"
                                                x-text="col.name"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="header-separator"></div>

                <div class="max-w-full overflow-x-auto rounded-b-2xl">
                    <table class="w-full text-left display" id="table-damaged">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th>IMEI</th>
                                <th>Razón del Daño</th>
                                <th>Modelo</th>
                                <th>Lote Original</th>
                                <th>Revisado Por</th>
                                <th>Fecha de Registro</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Content: Unknown Devices -->
            <div x-show="tab === 'unknown'" x-transition x-cloak x-data="{
                search: '',
                filtersOpen: false,
                columns: [
                    { id: 0, name: 'Detalle / IMEI', visible: true },
                    { id: 1, name: 'Punto Origen', visible: true },
                    { id: 2, name: 'Motivo', visible: true },
                    { id: 3, name: 'Fecha Recepción', visible: true },
                    { id: 4, name: 'Aviso', visible: true }
                ],
                toggleColumn(col) {
                    const dt = $('#table-unknown').DataTable();
                    dt.column(col.id).visible(col.visible);
                }
            }"
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-amber-500">help</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Equipos no
                            Registrados en el Sistema</h3>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                            <input type="text" x-model="search"
                                @input="$('#table-unknown').DataTable().search(search).draw()"
                                placeholder="Buscar imei..."
                                class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                        </div>

                        <div class="relative" @click.away="filtersOpen = false">
                            <button @click="filtersOpen = !filtersOpen"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                                <span class="material-symbols-outlined text-base">filter_list</span>
                                Filtros
                            </button>

                            <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                                <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">
                                    Columnas Visibles</p>
                                <div class="space-y-1">
                                    <template x-for="col in columns" :key="col.id">
                                        <label
                                            class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                            <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                                class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300"
                                                x-text="col.name"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="header-separator"></div>

                <div class="max-w-full overflow-x-auto rounded-b-2xl">
                    <table class="w-full text-left display" id="table-unknown">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th>Detalle / IMEI / ID</th>
                                <th>Punto de Origen</th>
                                <th>Motivo Reportado</th>
                                <th>Fecha Reconciliación</th>
                                <th class="text-right">Aviso</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Review Modal -->
    <div id="review-modal" class="fixed inset-0 z-50 hidden bg-gray-900/50 backdrop-blur-sm transition-opacity"
        aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                <div
                    class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-md dark:bg-gray-800 border border-gray-100 dark:border-gray-700">
                    <form id="review-form" method="POST">
                        @csrf
                        <div class="bg-white dark:bg-gray-800 px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                            <div class="sm:flex sm:items-start">
                                <div
                                    class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-brand-100 sm:mx-0 sm:h-10 sm:w-10">
                                    <span class="material-symbols-outlined text-brand-600">verified</span>
                                </div>
                                <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left w-full">
                                    <h3 class="text-base font-bold leading-6 text-gray-900 dark:text-white"
                                        id="modal-title">
                                        Revisar Dispositivo
                                    </h3>
                                    <div class="mt-2">
                                        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                                            IMEI: <span id="modal-imei"
                                                class="font-mono font-bold text-gray-900 dark:text-gray-200"></span><br>
                                            Lote: <span id="modal-batch"
                                                class="font-bold text-gray-900 dark:text-gray-200"></span>
                                        </p>

                                        <div class="space-y-4">
                                            <div class="space-y-2" x-data="{ status: 'stock' }">
                                                <label
                                                    class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                                    Resultado de Revisión
                                                </label>
                                                <select name="status" id="status-select" x-model="status" required
                                                    class="w-full h-11 rounded-lg border border-gray-300 bg-white px-4 text-sm font-semibold shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-600 dark:bg-gray-700 dark:text-white outline-none transition-all">
                                                    <option value="checked">Operativo / En Buen Estado</option>
                                                    <option value="damaged">Dañado / Defectuoso</option>
                                                </select>

                                                <!-- Conditional Reason Input -->
                                                <div x-show="status === 'damaged'" x-transition class="mt-4 space-y-2">
                                                    <label
                                                        class="text-xs font-black uppercase tracking-widest text-red-500">
                                                        Razón del Daño
                                                    </label>
                                                    <select name="status_reason"
                                                        class="w-full h-11 rounded-lg border border-gray-300 bg-white px-4 text-sm font-semibold shadow-sm focus:border-red-500 focus:ring-4 focus:ring-red-500/5 dark:border-gray-600 dark:bg-gray-700 dark:text-white outline-none transition-all">
                                                        <option value="">Seleccione una razón...</option>
                                                        @foreach ($damageReasons as $reason)
                                                            <option value="{{ $reason }}">{{ $reason }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div
                            class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 border-t border-gray-100 dark:border-gray-700">
                            <button type="submit"
                                class="inline-flex w-full justify-center rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-brand-500 sm:ml-3 sm:w-auto transition-colors">
                                Guardar Revisión
                            </button>
                            <button type="button" id="btn-cancel"
                                class="mt-3 inline-flex w-full justify-center rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto dark:bg-gray-700 dark:text-gray-200 dark:ring-gray-600 dark:hover:bg-gray-600 transition-colors">
                                Cancelar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    </div>

    <!-- Modal para Registro Masivo de GPS -->
    <x-ui.modal id="scan-gps-massive-modal" size="lg">
        <div x-data="massGpsForm()" class="p-6 lg:p-10">
            <x-ui.modal-header
                title="Registro Masivo de GPS"
                description="Pega una lista de IMEIs o escanea múltiples códigos para registrarlos en lote."
                icon="library_add"
            />

            <form @submit.prevent="submitForm" class="space-y-6">
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Lista de IMEIs</label>
                    <textarea x-model="imeisText" rows="6" placeholder="Pega aquí los IMEIs (uno por línea)..."
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm font-mono focus:ring-2 focus:ring-brand-500 transition-all"></textarea>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Total detectados: <span x-text="detectedCount" class="font-bold text-brand-600"></span></p>
                </div>

                <div class="space-y-6">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Marca del GPS</label>
                        <select x-model="brand" @change="model = ''" required
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-brand-500 transition-all">
                            <option value="">Selecciona una marca...</option>
                            <template x-for="b in brandsList" :key="b.id">
                                <option :value="b.name" x-text="b.name"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Modelo del GPS</label>
                        <select x-model="model" required :disabled="!brand"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-brand-500 transition-all uppercase disabled:opacity-50 disabled:cursor-not-allowed">
                            <option value="">Selecciona un modelo...</option>
                            <template x-for="m in availableModels" :key="m.id">
                                <option :value="m.name" x-text="m.name"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Almacén</label>
                        <select x-model="warehouse_id" required
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-brand-500 transition-all">
                            <option value="">Selecciona un almacén...</option>
                            @foreach ($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" @click="$dispatch('close-modal', 'scan-gps-massive-modal')"
                        class="px-6 py-3 text-sm font-black uppercase tracking-wider text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 transition-colors">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="submitting || !canSubmit"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-8 py-3 text-sm font-black text-white hover:bg-brand-700 disabled:opacity-50 disabled:cursor-not-allowed transition-all uppercase tracking-widest">
                        <span class="material-symbols-outlined text-[20px]" x-show="!submitting">save</span>
                        <span class="material-symbols-outlined text-[20px] animate-spin" x-show="submitting">sync</span>
                        <span x-text="submitting ? 'Procesando...' : 'Registrar Masivo'"></span>
                    </button>
                </div>
            </form>
        </div>
    </x-ui.modal>

    <!-- Modal para Escanear GPS Manual -->
    <x-ui.modal id="scan-gps-modal" size="lg">
        <div x-data="scanGpsForm()" class="p-6 lg:p-10">
            <x-ui.modal-header
                title="Registrar GPS Manual"
                description="Escanea el IMEI del GPS o ingrésalo manualmente"
                icon="qr_code_scanner"
            />

            <form @submit.prevent="submitForm" class="space-y-6">
                {{-- Sección de Escaneo --}}
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Escaneo de IMEI</label>
                    <div class="space-y-4">
                        {{-- Contenedor de la cámara --}}
                        <div class="relative">
                            <div x-show="cameraActive" class="mb-4 overflow-hidden rounded-2xl border-2 border-dashed border-brand-400 bg-gray-50 dark:bg-gray-900/50">
                                <div id="gps-qr-reader" style="width: 100%"></div>
                            </div>
                            <button type="button" @click="toggleCamera"
                                :class="cameraActive ? 'bg-red-500 hover:bg-red-600' : 'bg-brand-600 hover:bg-brand-700'"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold text-white transition-all">
                                <span class="material-symbols-outlined text-[20px]" x-text="cameraActive ? 'videocam_off' : 'qr_code_scanner'"></span>
                                <span x-text="cameraActive ? 'Detener Cámara' : 'Escanear IMEI'"></span>
                            </button>
                        </div>

                        {{-- Input manual como alternativa --}}
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">dialpad</span>
                            <input type="text" x-model="imei" placeholder="O ingresa el IMEI manualmente (15 dígitos)" maxlength="15"
                                @input="validateImei"
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white pl-10 pr-4 py-3 text-sm font-bold focus:ring-2 focus:ring-brand-500 font-mono uppercase transition-all">
                        </div>

                        {{-- Validación del IMEI --}}
                        <div x-show="imeiValidation" x-transition class="p-4 rounded-xl" :class="imeiExists ? 'bg-amber-50 dark:bg-amber-500/5 border border-amber-200 dark:border-amber-500/20' : 'bg-emerald-50 dark:bg-emerald-500/5 border border-emerald-200 dark:border-emerald-500/20'">
                            <div class="flex items-center gap-2" :class="imeiExists ? 'text-amber-800 dark:text-amber-400' : 'text-emerald-800 dark:text-emerald-400'">
                                <span class="material-symbols-outlined text-[20px]" x-text="imeiExists ? 'warning' : 'check_circle'"></span>
                                <p class="text-sm font-black" x-text="imeiExists ? 'El IMEI ya existe en la base de datos' : 'El IMEI está disponible para registro'"></p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Campos de Marca y Modelo --}}
                <div x-show="!imeiExists && imei.length === 15" x-transition class="space-y-6">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Marca del GPS</label>
                        <select x-model="brand" @change="model = ''" required
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-brand-500 transition-all">
                            <option value="">Selecciona una marca...</option>
                            <template x-for="b in brandsList" :key="b.id">
                                <option :value="b.name" x-text="b.name"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Modelo del GPS</label>
                        <select x-model="model" required :disabled="!brand"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-brand-500 transition-all uppercase disabled:opacity-50 disabled:cursor-not-allowed">
                            <option value="">Selecciona un modelo...</option>
                            <template x-for="m in availableModels" :key="m.id">
                                <option :value="m.name" x-text="m.name"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Almacén</label>
                        <select x-model="warehouse_id" required
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-brand-500 transition-all">
                            <option value="">Selecciona un almacén...</option>
                            @foreach ($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" @click="$dispatch('close-modal', 'scan-gps-modal'); stopCamera()"
                        class="px-6 py-3 text-sm font-black uppercase tracking-wider text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 transition-colors">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="submitting || !canSubmit"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-8 py-3 text-sm font-black text-white hover:bg-brand-700 disabled:opacity-50 disabled:cursor-not-allowed transition-all uppercase tracking-widest">
                        <span class="material-symbols-outlined text-[20px]" x-show="!submitting">save</span>
                        <span class="material-symbols-outlined text-[20px] animate-spin" x-show="submitting">sync</span>
                        <span x-text="submitting ? 'Procesando...' : 'Registrar GPS'"></span>
                    </button>
                </div>
            </form>
        </div>
    </x-ui.modal>

    <!-- Scanner Library -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>


@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            const commonButtons = [
                { extend: 'csv', text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV', exportOptions: { columns: ':visible', format: window.getExportFormatter() } },
                { extend: 'excel', text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel', exportOptions: { columns: ':visible', format: window.getExportFormatter() } },
                { extend: 'pdf', text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF', orientation: 'landscape', exportOptions: { columns: ':visible', format: window.getExportFormatter() } },
                { extend: 'print', text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir', exportOptions: { columns: ':visible', format: window.getExportFormatter() } }
            ];

            initTailwindDataTable('#table-pending', {
                ajax: '{{ route('api.gps-devices.review.pending') }}',
                serverSide: true,
                disableAutoIndex: true,
                columns: [
                    { data: 'batch_html', name: 'gps_batch_id' },
                    { data: 'imei', name: 'imei', className: 'font-mono font-bold' },
                    { data: 'model_html', name: 'model' },
                    { data: 'date_html', name: 'updated_at' },
                    { data: 'actions_html', orderable: false, className: 'text-right' }
                ],
                buttons: commonButtons,
                pageLength: 25,
                language: {
                    emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                    <span class="material-symbols-outlined text-4xl text-gray-300">verified</span>
                                    <p class="font-bold text-gray-400 uppercase tracking-tighter">Sin equipos por ahora</p>
                                    <p class="text-[10px] font-medium text-gray-500">Todo el inventario está al día.</p>
                                </div>`
                },
                order: [
                    [3, "desc"]
                ]
            });

            initTailwindDataTable('#table-damaged', {
                ajax: '{{ route('api.gps-devices.review.damaged') }}',
                serverSide: true,
                disableAutoIndex: true,
                columns: [
                    { data: 'imei_html', name: 'imei' },
                    { data: 'reason_html', name: 'status_reason' },
                    { data: 'model', name: 'model' },
                    { data: 'batch', name: 'gps_batch_id' },
                    { data: 'reviewer_html', name: 'reviewed_by' },
                    { data: 'date_html', name: 'updated_at' }
                ],
                buttons: commonButtons,
                pageLength: 25,
                language: {
                    emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                    <span class="material-symbols-outlined text-4xl text-gray-300">broken_image</span>
                                    <p class="font-bold text-gray-400 uppercase tracking-tighter">Sin equipos dañados</p>
                                    <p class="text-[10px] font-medium text-gray-500">No hay registros en esta sección.</p>
                                </div>`
                },
                order: [
                    [5, "desc"]
                ]
            });

            initTailwindDataTable('#table-unknown', {
                ajax: '{{ route('api.gps-devices.review.unknown') }}',
                serverSide: true,
                disableAutoIndex: true,
                columns: [
                    { data: 'detail_html', name: 'notes' },
                    { data: 'origin_html', name: 'distribution_drop_id' },
                    { data: 'reason_html', orderable: false },
                    { data: 'date_html', name: 'confirmed_at' },
                    { data: 'actions_html', orderable: false, className: 'text-right' }
                ],
                buttons: commonButtons,
                pageLength: 25,
                language: {
                    emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                    <span class="material-symbols-outlined text-4xl text-gray-300">help</span>
                                    <p class="font-bold text-gray-400 uppercase tracking-tighter">Sin equipos desconocidos</p>
                                    <p class="text-[10px] font-medium text-gray-500">Todo el inventario devuelto está identificado.</p>
                                </div>`
                },
                order: [
                    [3, "desc"]
                ]
            });

            initTailwindDataTable('#table-history', {
                ajax: '{{ route('api.gps-devices.review.history') }}',
                serverSide: true,
                disableAutoIndex: true,
                columns: [
                    { data: 'date_html', name: 'created_at' },
                    { data: 'imei', name: 'gps_device_id', className: 'font-mono font-bold' },
                    { data: 'reviewer', name: 'user_id' },
                    { data: 'status_html', name: 'status' },
                    { data: 'observations', orderable: false }
                ],
                buttons: commonButtons,
                pageLength: 25,
                language: {
                    emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                    <span class="material-symbols-outlined text-4xl text-gray-300">history</span>
                                    <p class="font-bold text-gray-400 uppercase tracking-tighter">Sin historial de revisiones</p>
                                </div>`
                },
                order: [
                    [0, "desc"]
                ]
            });

            // Modal Logic
            const modal = document.getElementById('review-modal');
            const reviewForm = document.getElementById('review-form');
            const modalImei = document.getElementById('modal-imei');
            const modalBatch = document.getElementById('modal-batch');
            const btnCancel = document.getElementById('btn-cancel');

            $(document).on('click', '.btn-review', function() {
                const id = $(this).data('id');
                const imei = $(this).data('imei');
                const batch = $(this).data('batch');

                modalImei.textContent = imei;
                modalBatch.textContent = batch;

                reviewForm.action = `/gps-devices/${id}/review`;
                modal.classList.remove('hidden');
            });

            btnCancel.addEventListener('click', () => {
                modal.classList.add('hidden');
            });

            modal.addEventListener('click', (e) => {
                if (e.target === modal) modal.classList.add('hidden');
            });


        });

        // Alpine.js component para registro masivo
        function massGpsForm() {
            return {
                imeisText: '',
                brand: '',
                model: '',
                warehouse_id: '',
                submitting: false,
                brandsList: @json($brands),

                get detectedCount() {
                    const matches = this.imeisText.match(/\b\d{15}\b/g);
                    return matches ? matches.length : 0;
                },

                get availableModels() {
                    if (!this.brand) return [];
                    const selectedBrand = this.brandsList.find(b => b.name === this.brand);
                    return selectedBrand ? selectedBrand.models : [];
                },

                get canSubmit() {
                    return this.detectedCount > 0 && this.brand && this.model && this.warehouse_id;
                },

                async submitForm() {
                    if (!this.canSubmit || this.submitting) return;

                    this.submitting = true;

                    try {
                        const response = await fetch('{{ route('gps-devices.review.register-massive') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                imeis: this.imeisText,
                                brand: this.brand,
                                model: this.model,
                                warehouse_id: this.warehouse_id
                            })
                        });

                        const data = await response.json();

                        if (data.success) {
                            if (window.Swal) {
                                let htmlMsg = `<p>${data.message}</p>`;
                                if (data.omitted > 0) {
                                    htmlMsg += `<div class="mt-4 p-3 bg-amber-50 rounded-lg text-left text-sm text-amber-800"><strong>IMEIs omitidos:</strong><br><span class="font-mono text-xs">${data.omitted_imeis.join(', ')}</span></div>`;
                                }
                                
                                await Swal.fire({
                                    icon: 'success',
                                    title: 'Registro Completado',
                                    html: htmlMsg,
                                    confirmButtonColor: '#0ea5e9'
                                });
                            }
                            $('#table-pending').DataTable().ajax.reload();
                            this.imeisText = '';
                            this.brand = '';
                            this.model = '';
                            this.warehouse_id = '';
                            this.$dispatch('close-modal', 'scan-gps-massive-modal');
                        } else {
                            throw new Error(data.message || 'Error desconocido');
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        if (window.Swal) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: error.message || 'Ocurrió un error al procesar la solicitud.',
                                confirmButtonColor: '#0ea5e9'
                            });
                        }
                    } finally {
                        this.submitting = false;
                    }
                }
            }
        }

        // Alpine.js component para escaneo de GPS
        function scanGpsForm() {
            return {
                imei: '',
                brand: '',
                model: '',
                warehouse_id: '',
                cameraActive: false,
                imeiValidation: false,
                imeiExists: false,
                submitting: false,
                html5QrCode: null,
                brandsList: @json($brands),

                get availableModels() {
                    if (!this.brand) return [];
                    const selectedBrand = this.brandsList.find(b => b.name === this.brand);
                    return selectedBrand ? selectedBrand.models : [];
                },

                get canSubmit() {
                    return this.imei.length === 15 && !this.imeiExists && this.brand && this.model && this.warehouse_id;
                },

                toggleCamera() {
                    if (this.cameraActive) {
                        this.stopCamera();
                    } else {
                        this.startCamera();
                    }
                },

                startCamera() {
                    this.cameraActive = true;
                    this.$nextTick(() => {
                        this.html5QrCode = new Html5Qrcode("gps-qr-reader");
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

                stopCamera() {
                    if (this.html5QrCode) {
                        this.html5QrCode.stop().then(() => {
                            this.cameraActive = false;
                        });
                    } else {
                        this.cameraActive = false;
                    }
                },

                handleScan(decodedText) {
                    this.imei = decodedText.replace(/[^0-9]/g, '').substring(0, 15);
                    this.stopCamera();
                    this.validateImei();
                    // Vibration feedback if supported
                    if ("vibrate" in navigator) navigator.vibrate(200);
                },

                async validateImei() {
                    if (this.imei.length !== 15) {
                        this.imeiValidation = false;
                        return;
                    }

                    try {
                        const response = await fetch(`{{ route('api.gps-devices.search-imei') }}?imei=${this.imei}`);
                        const data = await response.json();
                        this.imeiExists = data.exists;
                        this.imeiValidation = true;
                    } catch (error) {
                        console.error("Error al validar IMEI:", error);
                    }
                },

                async submitForm() {
                    if (!this.canSubmit || this.submitting) return;

                    this.submitting = true;

                    try {
                        const response = await fetch('{{ route('gps-devices.review.register-manual') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                imei: this.imei,
                                brand: this.brand,
                                model: this.model,
                                warehouse_id: this.warehouse_id
                            })
                        });

                        const data = await response.json();

                        if (data.success) {
                            if (window.Swal) {
                                await Swal.fire({
                                    icon: 'success',
                                    title: 'GPS Registrado',
                                    text: data.message,
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                            }
                            window.location.reload();
                        } else {
                            throw new Error(data.message || 'Error al registrar GPS');
                        }
                    } catch (error) {
                        console.error("Error submitting form:", error);
                        if (window.Swal) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: error.message || 'No se pudo registrar el GPS.'
                            });
                        }
                    } finally {
                        this.submitting = false;
                    }
                }
            }
        }
    </script>
@endpush
