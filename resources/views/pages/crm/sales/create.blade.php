@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-5xl" x-data="salesCrm({
        routes: {
            plateSearch: '{{ route('crm.ventas.search-plate') }}',
            gpsAutocomplete: '{{ route('crm.ventas.autocomplete-gps') }}',
            gpsSearch: '{{ route('crm.ventas.search-gps') }}',
        }
    })">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-8">
            <div>
                <x-common.page-breadcrumb pageTitle="Nueva Venta / Prospecto" />
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Cree un nuevo registro de venta. Puede asociarlo a una placa y GPS existente.</p>
            </div>
            <a href="{{ route('crm.index') }}"
                class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-500 hover:text-brand-600 transition-colors">
                <span class="material-symbols-outlined text-sm">arrow_back</span>
                Volver al Tablero
            </a>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 dark:border-red-500/30 dark:bg-red-500/10">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-red-600 mt-0.5">error</span>
                    <div>
                        <h4 class="text-sm font-bold text-red-900 dark:text-red-100 uppercase tracking-tight">Errores de Validación</h4>
                        <ul class="mt-1 list-disc pl-4 text-xs text-red-800 dark:text-red-200">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <form action="{{ route('crm.ventas.store') }}" method="POST" id="form-venta">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                
                {{-- ── Columna Izquierda: Datos del Cliente (Ancho 7) ──────── --}}
                <div class="lg:col-span-7 space-y-6">
                    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                            <span class="material-symbols-outlined text-brand-500">person_add</span>
                            <h3 class="text-sm font-black uppercase tracking-tight text-gray-900 dark:text-white">1. Datos del Prospecto</h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="space-y-1.5 md:col-span-2">
                                <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Nombre Completo <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">badge</span>
                                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Ej. Juan Pérez"
                                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10 dark:border-gray-700 dark:bg-gray-900">
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">WhatsApp</label>
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-green-500">whatsapp</span>
                                    <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number') }}" placeholder="+504..."
                                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10 dark:border-gray-700 dark:bg-gray-900">
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Correo Electrónico</label>
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">mail</span>
                                    <input type="email" name="email" value="{{ old('email') }}" placeholder="correo@ejemplo.com"
                                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm transition-all focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10 dark:border-gray-700 dark:bg-gray-900">
                                </div>
                            </div>

                            <div class="space-y-1.5 md:col-span-2">
                                <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">RTN / ID Fiscal</label>
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">description</span>
                                    <input type="text" name="tax_id" value="{{ old('tax_id') }}" placeholder="12345678901234"
                                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm transition-all focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10 dark:border-gray-700 dark:bg-gray-900">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                            <span class="material-symbols-outlined text-brand-500">assignment_turned_in</span>
                            <h3 class="text-sm font-black uppercase tracking-tight text-gray-900 dark:text-white">2. Detalles de Venta CRM</h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="space-y-1.5">
                                <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Estado Inicial <span class="text-red-500">*</span></label>
                                <select name="initial_status" required
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm font-black uppercase tracking-wider text-gray-700 transition-all focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                                    @foreach (\App\CrmStatus::cases() as $status)
                                        <option value="{{ $status->value }}" {{ old('initial_status') === $status->value ? 'selected' : '' }}>
                                            {{ $status->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="space-y-1.5">
                                <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Técnico Referidor</label>
                                <select name="referred_by"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm transition-all focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10 dark:border-gray-700 dark:bg-gray-900">
                                    <option value="">Ninguno</option>
                                    @foreach ($technicians as $tech)
                                        <option value="{{ $tech->id }}" {{ old('referred_by') == $tech->id ? 'selected' : '' }}>
                                            {{ $tech->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="space-y-1.5">
                                <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Promesa de Pago</label>
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">calendar_month</span>
                                    <input type="date" name="payment_promise_date" value="{{ old('payment_promise_date') }}"
                                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm transition-all focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10 dark:border-gray-700 dark:bg-gray-900">
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Notas Adicionales</label>
                            <textarea name="notes" rows="3" placeholder="Detalles de lo conversado con el cliente..."
                                class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm transition-all focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10 dark:border-gray-700 dark:bg-gray-900 resize-none">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- ── Columna Derecha: Búsqueda Vehículo/GPS (Ancho 5) ────── --}}
                <div class="lg:col-span-5 space-y-6">
                    <div class="rounded-3xl border border-gray-200 bg-gradient-to-br from-indigo-50/50 to-white p-6 shadow-sm dark:border-indigo-500/20 dark:from-indigo-500/10 dark:to-gray-900 transition-all duration-300 relative overflow-visible"
                         :class="plateFound ? 'ring-2 ring-indigo-500/50' : ''">
                        <div class="flex items-center gap-3 mb-6 pb-4 border-b border-indigo-100 dark:border-indigo-500/20">
                            <span class="material-symbols-outlined text-indigo-500">directions_car</span>
                            <h3 class="text-sm font-black uppercase tracking-tight text-gray-900 dark:text-white">3. Vincular Vehículo (Opcional)</h3>
                        </div>

                        <div class="space-y-4">
                            <div class="space-y-1.5">
                                <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-indigo-400">Placa del Vehículo</label>
                                <div class="flex items-center gap-2">
                                    <div class="relative flex-1">
                                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">pin</span>
                                        <input type="text" x-model="plateInput" name="vehicle_plate" placeholder="Ej. HAA1234"
                                            @keyup.enter.prevent="searchPlate()"
                                            class="w-full rounded-xl border-2 border-indigo-100 bg-white pl-10 pr-4 py-3 text-sm font-bold uppercase tracking-widest text-indigo-900 transition-all focus:border-indigo-500 focus:ring-0 dark:border-indigo-500/30 dark:bg-gray-800 dark:text-indigo-100">
                                    </div>
                                    <button type="button" @click="searchPlate()" :disabled="isLoadingPlate || plateInput.length < 3"
                                        class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-md hover:bg-indigo-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                                        <span class="material-symbols-outlined" :class="isLoadingPlate ? 'animate-spin' : ''" x-text="isLoadingPlate ? 'progress_activity' : 'search'"></span>
                                    </button>
                                </div>
                            </div>

                            {{-- Resultados de Placa --}}
                            <template x-if="plateMessage">
                                <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400">
                                    <span class="font-medium" x-text="plateMessage"></span>
                                </div>
                            </template>

                            <template x-if="plateFound">
                                <div class="animate-fadeIn rounded-xl border border-indigo-100 bg-white p-4 shadow-sm dark:border-indigo-500/30 dark:bg-gray-800">
                                    <h4 class="text-[10px] font-black uppercase tracking-wider text-indigo-400 mb-2 border-b border-indigo-50 dark:border-indigo-500/20 pb-2">Datos Encontrados</h4>
                                    
                                    <template x-if="plateData.log">
                                        <div class="mb-3 space-y-1">
                                            <p class="text-[9px] font-bold uppercase tracking-widest text-gray-400">Última Instalación</p>
                                            <p class="text-xs text-gray-700 dark:text-gray-300 font-medium"><span x-text="plateData.log.installed_at"></span> — Grupo: <span class="font-bold text-gray-900 dark:text-white" x-text="plateData.log.group"></span></p>
                                        </div>
                                    </template>

                                    <template x-if="plateData.gps">
                                        <div class="rounded-lg bg-indigo-50/50 p-3 dark:bg-indigo-500/5 border border-indigo-100/50 dark:border-indigo-500/20">
                                            <p class="text-[9px] font-bold uppercase tracking-widest text-indigo-500 mb-1">GPS Detectado</p>
                                            <p class="font-mono text-sm font-black text-gray-900 dark:text-white" x-text="plateData.gps.imei"></p>
                                            <p class="text-[10px] text-gray-500 mt-0.5">SIM: <span class="font-bold text-emerald-600 dark:text-emerald-400" x-text="plateData.gps.iccid || 'NO ASIGNADA'"></span></p>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Vincular GPS (Opcional, pero si se vincula DEBE tener SIM) --}}
                    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-visible">
                        <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                            <span class="material-symbols-outlined text-brand-500">router</span>
                            <h3 class="text-sm font-black uppercase tracking-tight text-gray-900 dark:text-white">4. Seleccionar GPS (Opcional)</h3>
                        </div>

                        <div class="space-y-4">
                            <input type="hidden" name="gps_device_id" :value="gpsData?.id || ''">
                            
                            <div class="relative group" @click.outside="showGpsDropdown = false">
                                <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1.5 block">Buscar por IMEI</label>
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">barcode_scanner</span>
                                    <input type="text" x-model="gpsImeiInput" placeholder="IMEI..."
                                        @input.debounce.300ms="fetchGpsSuggestions"
                                        @focus="if(gpsImeiInput.length >= 2) showGpsDropdown = true"
                                        class="w-full rounded-xl border border-gray-200 bg-gray-50 py-3 pl-9 pr-[80px] text-xs font-mono font-bold uppercase tracking-widest text-gray-800 transition-all focus:border-brand-500 focus:bg-white focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                        autocomplete="off">
                                    
                                    <div class="absolute right-1.5 top-1/2 -translate-y-1/2">
                                        <button type="button" @click="searchGps()" :disabled="isLoadingGps || gpsImeiInput.length < 5"
                                            class="rounded-lg bg-gray-900 px-3 py-1.5 text-[10px] font-bold text-white hover:bg-black transition-colors disabled:opacity-50 dark:bg-gray-700 dark:hover:bg-gray-600">
                                            Buscar
                                        </button>
                                    </div>
                                </div>

                                <!-- Autocomplete Dropdown -->
                                <ul x-show="showGpsDropdown && gpsSuggestions.length > 0" x-transition
                                    class="absolute z-50 w-full mt-2 bg-white border border-gray-100 rounded-xl shadow-xl dark:bg-gray-800 dark:border-gray-700 max-h-60 overflow-y-auto">
                                    <template x-for="item in gpsSuggestions" :key="item.value">
                                        <li @click="selectGpsSuggestion(item.value)"
                                            class="px-5 py-3 hover:bg-brand-50 cursor-pointer border-b border-gray-50 last:border-0 dark:hover:bg-brand-500/20 dark:border-gray-700/50 transition-colors">
                                            <div class="font-mono font-bold text-gray-800 dark:text-white" x-text="item.value"></div>
                                        </li>
                                    </template>
                                </ul>
                            </div>

                            <template x-if="gpsMessage">
                                <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400">
                                    <span class="font-medium" x-text="gpsMessage"></span>
                                </div>
                            </template>

                            <template x-if="plateWarning">
                                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-700 flex gap-2 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-400">
                                    <span class="material-symbols-outlined text-sm">warning</span>
                                    <span class="font-medium mt-0.5" x-text="plateWarning"></span>
                                </div>
                            </template>

                            <template x-if="gpsData">
                                <div class="animate-fadeIn mt-2 rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/5">
                                    <div class="flex justify-between items-start mb-3">
                                        <div>
                                            <div class="text-[10px] font-black uppercase tracking-wider text-emerald-600 dark:text-emerald-400">GPS Seleccionado</div>
                                            <div class="text-base font-mono font-black text-gray-900 dark:text-white" x-text="gpsData.imei"></div>
                                        </div>
                                        <button type="button" @click="resetGps()" class="text-gray-400 hover:text-red-500 transition-colors tooltip" title="Quitar GPS">
                                            <span class="material-symbols-outlined text-sm">close</span>
                                        </button>
                                    </div>
                                    <div class="flex items-center gap-2 bg-white dark:bg-gray-800 rounded-lg py-2 px-3 border border-emerald-100 dark:border-emerald-500/20 shadow-sm inline-flex">
                                        <span class="material-symbols-outlined text-emerald-500 text-sm">sim_card</span>
                                        <span class="text-xs font-mono font-bold text-gray-700 dark:text-gray-300" x-text="gpsData.iccid"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex justify-end">
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-2xl bg-brand-600 px-8 py-3.5 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                    <span class="material-symbols-outlined text-base">check_circle</span>
                    Crear Registro de Venta
                </button>
            </div>
        </form>

    </div>

    @push('scripts')
    <script>
    function salesCrm(config) {
        return {
            // Vehículo
            plateInput: '',
            isLoadingPlate: false,
            plateFound: false,
            plateData: null,
            plateMessage: null,
            plateWarning: null,

            // GPS
            gpsImeiInput: '',
            isLoadingGps: false,
            gpsData: null,
            gpsMessage: null,
            showGpsDropdown: false,
            gpsSuggestions: [],

            init() {
                // Si la vista carga con validación fallida y teníamos datos, idealmente Alpine.js los recuperaría.
            },

            async searchPlate() {
                if(this.plateInput.length < 3) return;
                
                this.isLoadingPlate = true;
                this.plateFound = false;
                this.plateData = null;
                this.plateMessage = null;
                this.plateWarning = null;

                try {
                    const res = await fetch(`${config.routes.plateSearch}?plate=${encodeURIComponent(this.plateInput)}`);
                    const data = await res.json();
                    
                    if (data.found) {
                        this.plateFound = true;
                        this.plateData = data;
                        this.plateWarning = data.sim_warning;
                        
                        // Si encuentra un GPS y no he seteado uno manual, ofrezco usar este
                        if (data.gps && data.gps.iccid && !this.gpsData) {
                            this.gpsData = data.gps;
                            this.gpsImeiInput = data.gps.imei;
                        }
                    } else {
                        this.plateMessage = data.message;
                    }
                } catch (e) {
                    this.plateMessage = 'Error al buscar la placa.';
                } finally {
                    this.isLoadingPlate = false;
                }
            },

            async fetchGpsSuggestions() {
                if (this.gpsImeiInput.length < 2) {
                    this.gpsSuggestions = [];
                    return;
                }
                try {
                    const res = await fetch(`${config.routes.gpsAutocomplete}?q=${encodeURIComponent(this.gpsImeiInput)}`);
                    this.gpsSuggestions = await res.json();
                } catch (e) {
                    this.gpsSuggestions = [];
                }
            },

            selectGpsSuggestion(imei) {
                this.gpsImeiInput = imei;
                this.showGpsDropdown = false;
                this.searchGps();
            },

            async searchGps() {
                if(!this.gpsImeiInput) return;

                this.isLoadingGps = true;
                this.gpsMessage = null;
                this.gpsData = null;
                this.showGpsDropdown = false;

                try {
                    const res = await fetch(`${config.routes.gpsSearch}?imei=${encodeURIComponent(this.gpsImeiInput)}`);
                    const data = await res.json();

                    if (!res.ok) {
                        this.gpsMessage = data.message;
                    } else {
                        this.gpsData = data.data;
                        this.gpsImeiInput = data.data.imei;
                    }
                } catch (e) {
                    this.gpsMessage = 'Error de conexión al buscar el GPS.';
                } finally {
                    this.isLoadingGps = false;
                }
            },

            resetGps() {
                this.gpsData = null;
                this.gpsImeiInput = '';
                this.gpsMessage = null;
            }
        };
    }
    </script>
    <style>
        .animate-fadeIn { animation: fadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(5px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
    @endpush
@endsection
