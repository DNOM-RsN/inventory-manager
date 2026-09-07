@extends('layouts.app')

@section('content')
    <div class="space-y-6" x-data="gpsProgramming({
        routes: {
            gpsAutocomplete: '{{ route('inventory.gps-devices.autocomplete') }}',
            simAutocomplete: '{{ route('inventory.sim-cards.autocomplete') }}',
            gpsSearch: '{{ route('inventory.gps-devices.search') }}',
            simSearch: '{{ route('inventory.sim-cards.search') }}',
            linkSubmit: '{{ route('inventory.gps-devices.link') }}',
            draftIndex: '{{ route('inventory.gps-devices.draft.index') }}',
            draftAdd: '{{ route('inventory.gps-devices.draft.add') }}',
            draftClear: '{{ route('inventory.gps-devices.draft.clear') }}',
            draftRemove: '{{ route('inventory.gps-devices.draft.remove', ['id' => ':id']) }}'
        }
    })">
        <x-common.page-breadcrumb pageTitle="Programación de GPS y SIM Cards" />

        <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white/90">Vincular Equipo</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Escanee o ingrese manualmente el IMEI del GPS y
                    luego el
                    ICCID de la SIM Card disponible en inventario.</p>
            </div>
            <div class="shrink-0 flex items-center gap-2">
                @can('gps_devices.mass_program')
                    <button type="button" @click="$dispatch('open-mass-programming')"
                        class="inline-flex items-center gap-2 rounded-xl border border-brand-200 bg-brand-50 px-4 py-2 text-xs font-black uppercase tracking-tight text-brand-700 shadow-sm transition-all hover:bg-brand-100 hover:text-brand-800 dark:border-brand-700 dark:bg-brand-900/30 dark:text-brand-400 dark:hover:bg-brand-900/50">
                        <span class="material-symbols-outlined text-sm">dynamic_feed</span>
                        Prog. Masiva
                    </button>
                @endcan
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
                <div class="rounded-3xl border border-gray-200 bg-white p-6 md:p-8 dark:border-white/5 dark:bg-gray-900 transition-all duration-500 relative overflow-visible"
                    :class="gpsLocked ?
                        'border-brand-200 bg-linear-to-br from-brand-50/50 to-white dark:border-brand-500/30 dark:from-brand-500/10 dark:to-gray-900 shadow-sm' :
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
                                class="w-full rounded-2xl border-2 border-gray-200 bg-gray-50 py-4 pl-12 pr-32.5 text-xs sm:text-[13px] font-mono font-bold text-gray-800 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:focus:border-brand-500 transition-all uppercase tracking-wider shadow-inner placeholder:font-medium placeholder:tracking-normal placeholder:text-gray-400"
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
                                class="rounded-xl border border-gray-100 bg-gray-50/50 p-4 dark:border-white/5 dark:bg-white/2">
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
                :class="!gpsLocked ? 'opacity-40 pointer-events-none grayscale-30 scale-95' : (simLocked ?
                    'md:scale-[0.98] opacity-90' : 'scale-100 z-10')">
                <div class="rounded-3xl border border-gray-200 bg-white p-6 md:p-8 dark:border-white/5 dark:bg-gray-900 transition-all duration-500 relative overflow-visible"
                    :class="simLocked ?
                        'border-emerald-200 bg-linear-to-br from-emerald-50/50 to-white dark:border-emerald-500/30 dark:from-emerald-500/10 dark:to-gray-900 shadow-sm' :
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
                                class="w-full rounded-2xl border-2 border-gray-200 bg-gray-50 py-4 pl-12 pr-32.5 text-xs sm:text-[13px] font-mono font-bold text-gray-800 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:focus:border-emerald-500 transition-all tracking-wider shadow-inner placeholder:font-medium placeholder:tracking-normal placeholder:text-gray-400"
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
                                class="rounded-xl border border-gray-100 bg-gray-50/50 p-4 dark:border-white/5 dark:bg-white/2">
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

    <!-- Action Bar: Añadir a Lista -->
    <div class="mt-8 flex justify-end animate-fadeIn" x-show="gpsLocked && simLocked">
        <button @click="addToList"
            class="flex items-center gap-3 rounded-2xl bg-indigo-600 px-8 py-4 text-base font-black uppercase tracking-widest text-white shadow-lg shadow-indigo-200 transition-all hover:bg-indigo-700 hover:scale-[1.02] active:scale-[0.98] dark:shadow-none min-w-75 justify-center">
            <span class="material-symbols-outlined text-xl">playlist_add</span>
            <span>Añadir a la Lista</span>
        </button>
    </div>

    <!-- Lista de Encolados para Envio Masivo -->
    <div class="mt-12 animate-fadeIn" x-show="pendingLinks.length > 0" style="display: none;">

        <!-- Banner de recuperación -->
        <div x-show="pendingLinks.length > 0" x-transition
            class="mb-4 flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3 dark:border-amber-500/30 dark:bg-amber-500/10">
            <span class="material-symbols-outlined text-amber-500">restore</span>
            <div class="flex-1">
                <p class="text-sm font-bold text-amber-800 dark:text-amber-400">Cola guardada restaurada</p>
                <p class="text-xs text-amber-600 dark:text-amber-500">Tu lista de programación se recuperó automáticamente.
                    Puedes continuar escaneando o enviar el lote.</p>
            </div>
            <button @click="clearQueue()"
                class="text-xs font-bold text-amber-700 hover:text-red-600 dark:text-amber-400 dark:hover:text-red-400 transition-colors underline underline-offset-2">
                Limpiar todo
            </button>
        </div>

        <div
            class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-white/5 dark:bg-gray-900 overflow-hidden">
            <div
                class="border-b border-gray-100 bg-gray-50/50 px-6 py-4 dark:border-gray-800 dark:bg-white/2 flex justify-between items-center">
                <h3 class="text-lg font-bold text-gray-800 dark:text-white/90 flex items-center gap-2">
                    <span class="material-symbols-outlined text-brand-600">checklist</span>
                    Lista de Programación (<span x-text="pendingLinks.length"></span> Equipos)
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-500 dark:text-gray-400">
                    <thead class="bg-gray-50/50 text-xs uppercase text-gray-700 dark:bg-gray-800/50 dark:text-gray-300">
                        <tr>
                            <th scope="col" class="px-6 py-4 font-black">Equipo GPS (IMEI)</th>
                            <th scope="col" class="px-6 py-4 font-black">SIM Card (ICCID)</th>
                            <th scope="col" class="px-6 py-4 text-right font-black">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <template x-for="(link, index) in pendingLinks" :key="index">
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/20 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-mono font-bold text-gray-900 dark:text-gray-100"
                                        x-text="link.gps.imei"></div>
                                    <div class="text-[10px] uppercase tracking-wider text-gray-400"
                                        x-text="link.gps.brand + ' / ' + link.gps.model"></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-mono font-bold text-emerald-600 dark:text-emerald-400"
                                        x-text="link.sim.iccid"></div>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <button @click="removeFromList(index)"
                                        class="text-red-500 hover:text-red-700 transition-colors"
                                        title="Remover de la lista">
                                        <span class="material-symbols-outlined">delete</span>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="p-6 bg-gray-50 dark:bg-gray-800/30 border-t border-gray-100 dark:border-gray-800 flex justify-end">
                <button @click="submitLinks" :disabled="isLinking"
                    class="flex items-center gap-3 rounded-2xl bg-brand-600 px-8 py-4 text-base font-black uppercase tracking-widest text-white shadow-lg shadow-brand-200 transition-all hover:bg-brand-700 hover:scale-[1.02] active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed dark:shadow-none min-w-75 justify-center">
                    <span class="material-symbols-outlined text-xl" :class="isLinking ? 'animate-spin' : ''"
                        x-text="isLinking ? 'progress_activity' : 'cloud_upload'"></span>
                    <span
                        x-text="isLinking ? 'Procesando Lote...' : 'Programar Lote (' + pendingLinks.length + ')'"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Camera Scanner Modal -->
    <div x-show="showScanner" style="display: none;"
        class="fixed inset-0 z-9999 flex items-center justify-center bg-black/80 px-4 py-6 backdrop-blur-sm" x-transition>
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
        @can('gps_devices.mass_program')
        <!-- Mass Programming Modal -->
        <div x-data="massProgramming"
            @open-mass-programming.window="open = true"
            x-show="open"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
            x-transition.opacity
            style="display: none;">

            <div x-show="open"
                @click.away="!isProcessing && (open = false)"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="w-full max-w-2xl rounded-3xl bg-white dark:bg-gray-800 shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden flex flex-col max-h-[90vh]">
                
                {{-- Modal Header --}}
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700 shrink-0">
                    <h3 class="flex items-center gap-2 text-base font-black text-gray-900 dark:text-white">
                        <span class="material-symbols-outlined text-brand-500">dynamic_feed</span>
                        Programación Masiva
                    </h3>
                    <button type="button" @click="open = false" :disabled="isProcessing"
                        class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors disabled:opacity-50">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="px-6 py-4 overflow-y-auto grow">
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-6 font-medium">Pegue el texto o suba un Excel con IMEI e ICCID para vincular múltiples equipos a la vez.</p>

                    <form @submit.prevent="submit" class="space-y-6">
                        <!-- User Selection -->
                        <div>
                            <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Asignar programación a:</label>
                            <select x-model="userId" required
                                class="w-full rounded-xl border-gray-300 bg-gray-50 py-3 px-4 text-sm focus:border-brand-500 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-900/50 dark:text-white shadow-sm transition-colors">
                                <option value="">-- Seleccione el usuario técnico --</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Data Input -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-sm font-bold text-gray-700 dark:text-gray-300">Datos a procesar (IMEI - ICCID):</label>
                                <button type="button" @click="triggerFile" 
                                    class="inline-flex items-center gap-1 rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-bold text-brand-600 hover:bg-brand-100 transition-colors dark:bg-brand-500/10 dark:text-brand-400 dark:hover:bg-brand-500/20">
                                    <span class="material-symbols-outlined text-[16px]">upload_file</span>
                                    Cargar Excel
                                </button>
                            </div>
                            <input type="file" id="massFileUpload" class="hidden" accept=".csv, .txt, .xlsx, .xls" @change="handleFileUpload">
                            <textarea x-model="dataContent" id="massDataInput" rows="6" required
                                placeholder="Pegue aquí el contenido. Cada línea debe contener un IMEI (15 dígitos) y un ICCID (19-22 dígitos)."
                                class="w-full rounded-xl border-gray-300 bg-gray-50 p-4 text-sm font-mono focus:border-brand-500 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-900/50 dark:text-white shadow-inner transition-colors"></textarea>
                        </div>

                        <!-- Errors Alert -->
                        <div x-show="errors.length > 0" class="rounded-xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-500/30 dark:bg-rose-500/10" style="display: none;">
                            <div class="flex items-center gap-2 text-rose-600 dark:text-rose-400 mb-2">
                                <span class="material-symbols-outlined text-sm">error</span>
                                <h4 class="font-bold text-sm">Errores detectados:</h4>
                            </div>
                            <ul class="list-inside list-disc text-xs text-rose-600 dark:text-rose-400 max-h-32 overflow-y-auto">
                                <template x-for="error in errors">
                                    <li x-text="error"></li>
                                </template>
                            </ul>
                        </div>
                    </form>
                </div>

                {{-- Modal Footer --}}
                <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700 flex items-center justify-end gap-3 shrink-0 bg-gray-50/50 dark:bg-gray-800/50">
                    <button type="button" @click="open = false" :disabled="isProcessing"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-gray-100 dark:bg-gray-700 px-5 py-2.5 text-sm font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors disabled:opacity-50">
                        Cancelar
                    </button>
                    <button type="button" @click="submit" :disabled="isProcessing || !userId || !dataContent"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-6 py-2.5 text-sm font-black text-white hover:bg-brand-700 transition-all disabled:opacity-50 shadow-sm focus:ring-4 focus:ring-brand-500/20">
                        <span x-show="!isProcessing" class="material-symbols-outlined text-sm">check_circle</span>
                        <span x-show="isProcessing" class="material-symbols-outlined animate-spin text-sm">progress_activity</span>
                        <span x-show="!isProcessing">Procesar Equipos</span>
                        <span x-show="isProcessing">Procesando...</span>
                    </button>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('massProgramming', () => ({
                    open: false,
                    isProcessing: false,
                    userId: '',
                    dataContent: '',
                    errors: [],
                    
                    triggerFile() {
                        document.getElementById('massFileUpload').click();
                    },

                    handleFileUpload(event) {
                        const file = event.target.files[0];
                        if (!file) return;

                        this.isProcessing = true;
                        const ext = file.name.split('.').pop().toLowerCase();
                        const reader = new FileReader();

                        if (ext === 'csv' || ext === 'txt') {
                            reader.onload = (e) => {
                                this.dataContent = e.target.result;
                                this.isProcessing = false;
                            };
                            reader.readAsText(file);
                        } else {
                            if (typeof XLSX === 'undefined') {
                                // Load script dynamically if not present
                                let script = document.createElement('script');
                                script.src = 'https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js';
                                script.onload = () => this.processExcel(file, reader);
                                document.head.appendChild(script);
                            } else {
                                this.processExcel(file, reader);
                            }
                        }
                    },
                    
                    processExcel(file, reader) {
                        reader.onload = (e) => {
                            try {
                                const data = new Uint8Array(e.target.result);
                                const workbook = XLSX.read(data, { type: 'array' });
                                if (workbook.SheetNames.length === 0) throw new Error('Archivo vacío');
                                
                                const worksheet = workbook.Sheets[workbook.SheetNames[0]];
                                const csv = XLSX.utils.sheet_to_csv(worksheet, { FS: " - " });
                                this.dataContent = csv;
                            } catch (error) {
                                alert('Error leyendo Excel: ' + error.message);
                            }
                            this.isProcessing = false;
                        };
                        reader.readAsArrayBuffer(file);
                    },

                    async submit() {
                        if (!this.userId || !this.dataContent) return;
                        
                        this.isProcessing = true;
                        this.errors = [];

                        try {
                            const res = await fetch('{{ route('inventory.gps-devices.mass-link') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                                },
                                body: JSON.stringify({
                                    user_id: this.userId,
                                    data: this.dataContent
                                })
                            });

                            const data = await res.json();

                            if (!res.ok) {
                                throw new Error(data.message || 'Error desconocido');
                            }

                            if (data.errors && data.errors.length > 0) {
                                this.errors = data.errors;
                                // Even if there are errors, some might have been linked, let's refresh page
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Proceso con observaciones',
                                    html: data.message + '<br><br>Revisa el recuadro de errores para ver cuáles fallaron.',
                                    confirmButtonColor: '#3085d6',
                                });
                            } else {
                                Swal.fire({
                                    icon: 'success',
                                    title: '¡É!xito',
                                    text: data.message,
                                    timer: 3000,
                                    showConfirmButton: false
                                }).then(() => {
                                    window.location.reload();
                                });
                            }

                        } catch (error) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                html: error.message,
                            });
                        } finally {
                            this.isProcessing = false;
                        }
                    }
                }));
            });
        </script>
        @endcan

    </div>

    @push('scripts')
        <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
        <script
            src="{{ asset('js/inventory/gps-programming.js') }}?v={{ filemtime(public_path('js/inventory/gps-programming.js')) }}">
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
