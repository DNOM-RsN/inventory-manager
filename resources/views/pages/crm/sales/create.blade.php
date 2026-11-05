@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-7xl" x-data="salesCrm({
        routes: {
            plateSearch: '{{ route('crm.ventas.search-plate') }}',
            gpsAutocomplete: '{{ route('crm.ventas.autocomplete-gps') }}',
            gpsSearch: '{{ route('crm.ventas.search-gps') }}',
            simSearch: '{{ route('crm.ventas.search-sim') }}',
            simAutocomplete: '{{ route('crm.ventas.autocomplete-sim') }}',
            clientAutocomplete: '{{ route('crm.ventas.autocomplete-clients') }}',
        }
    })">

        {{-- Header con Breadcrumbs --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between mb-8">
            <div class="flex flex-col items-start">
                <div class="w-fit">
                    <x-common.page-breadcrumb pageTitle="Nueva Operación CRM" />
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 -mt-2 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base">info</span>
                    Complete la información para registrar Prospectos, Ventas o Regularización de Servicios.
                </p>
            </div>
            
            <div class="flex items-center gap-3">
                <a href="{{ route('crm.index') }}"
                    class="inline-flex items-center gap-2 rounded-2xl bg-white border border-gray-200 px-5 py-2.5 text-xs font-black uppercase tracking-widest text-gray-750 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 transition-all active:scale-95">
                    <span class="material-symbols-outlined text-sm font-bold">arrow_back</span>
                    Tablero CRM
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div
                class="mb-8 rounded-2xl border border-red-200 bg-red-50/50 p-5 dark:border-red-500/30 dark:bg-red-500/10 backdrop-blur-sm animate-fadeIn">
                <div class="flex items-start gap-4">
                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-100 dark:bg-red-500/20 text-red-600 dark:text-red-400">
                        <span class="material-symbols-outlined">warning</span>
                    </div>
                    <div>
                        <h4 class="text-sm font-black text-red-900 dark:text-red-100 uppercase tracking-tight">Verifique su
                            información</h4>
                        <ul class="mt-2 list-disc pl-4 text-xs font-medium text-red-800 dark:text-red-200 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <form action="{{ route('crm.ventas.store') }}" method="POST" id="form-venta" enctype="multipart/form-data"
            class="space-y-8">
            @csrf

            {{-- ── Selector de Modo Premium ────────────────────────────────────────── --}}
            <div class="rounded-3xl border border-gray-200 bg-white/40 p-2.5 shadow-sm backdrop-blur-2xl dark:border-gray-800 dark:bg-gray-950/40 max-w-4xl mx-auto">
                <div class="flex relative rounded-2xl bg-gray-100/50 dark:bg-gray-900/50 p-1">
                    <input type="hidden" name="sale_type" :value="saleType">

                    <button type="button" @click="saleType = 'prospecto'; resetGps();"
                        class="flex-1 relative z-10 py-3.5 text-[10px] font-black uppercase tracking-[0.15em] transition-all duration-500 rounded-xl"
                        :class="saleType === 'prospecto' ? 'text-brand-700 dark:text-white' : 'text-gray-400 hover:text-gray-600 dark:hover:text-gray-300'">
                        <div class="flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-lg">person_add</span>
                            <span>Prospecto</span>
                        </div>
                    </button>

                    <button type="button" @click="saleType = 'venta'; resetGps();"
                        class="flex-1 relative z-10 py-3.5 text-[10px] font-black uppercase tracking-[0.15em] transition-all duration-500 rounded-xl"
                        :class="saleType === 'venta' ? 'text-brand-700 dark:text-white' : 'text-gray-400 hover:text-gray-600 dark:hover:text-gray-300'">
                        <div class="flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-lg">point_of_sale</span>
                            <span>Venta</span>
                        </div>
                    </button>

                    <button type="button" @click="saleType = 'servicio'; resetGps();"
                        class="flex-1 relative z-10 py-3.5 text-[10px] font-black uppercase tracking-[0.15em] transition-all duration-500 rounded-xl"
                        :class="saleType === 'servicio' ? 'text-brand-700 dark:text-white' : 'text-gray-400 hover:text-gray-600 dark:hover:text-gray-300'">
                        <div class="flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-lg">settings_suggest</span>
                            <span>Servicio</span>
                        </div>
                    </button>

                    <button type="button" @click="saleType = 'venta_especial'; resetGps();"
                        class="flex-1 relative z-10 py-3.5 text-[10px] font-black uppercase tracking-[0.15em] transition-all duration-500 rounded-xl"
                        :class="saleType === 'venta_especial' ? 'text-brand-700 dark:text-white' : 'text-gray-400 hover:text-gray-600 dark:hover:text-gray-300'">
                        <div class="flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-lg">shopping_bag</span>
                            <span class="hidden sm:inline">Venta Especial</span><span class="sm:hidden">Especial</span>
                        </div>
                    </button>

                    {{-- Background Highlight con Animación Fluida --}}
                    <div class="absolute top-1 bottom-1 left-1 w-[calc(25%-2px)] bg-white shadow-lg dark:bg-brand-600 rounded-xl transition-transform duration-500 ease-out"
                        :style="{ transform: `translateX(${saleType === 'prospecto' ? '0' : (saleType === 'venta' ? '100%' : (saleType === 'servicio' ? '200%' : '300%'))})` }">
                    </div>
                </div>
                <div class="text-center mt-4 px-6 h-6 overflow-hidden">
                    <p x-show="saleType === 'prospecto'" x-transition:enter="transition ease-out duration-300 transform"
                        x-transition:enter-start="translate-y-4 opacity-0"
                        x-transition:enter-end="translate-y-0 opacity-100"
                        class="text-[11px] text-gray-500 dark:text-gray-400 font-medium italic">Captura inicial de cliente
                        para seguimiento preventa.</p>
                    <p x-show="saleType === 'venta'" x-transition:enter="transition ease-out duration-300 transform"
                        x-transition:enter-start="translate-y-4 opacity-0"
                        x-transition:enter-end="translate-y-0 opacity-100"
                        class="text-[11px] text-brand-600 dark:text-brand-400 font-bold uppercase tracking-tight">Registro
                        de cliente nuevo con instalación de equipo y contrato.</p>
                    <p x-show="saleType === 'servicio'" x-transition:enter="transition ease-out duration-300 transform"
                        x-transition:enter-start="translate-y-4 opacity-0"
                        x-transition:enter-end="translate-y-0 opacity-100"
                        class="text-[11px] text-emerald-600 dark:text-emerald-400 font-bold uppercase tracking-tight">
                        Regularización de servicios para equipos ya instalados en el campo.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                {{-- ── Columna Izquierda: Información del Cliente ────────────────── --}}
                <div class="space-y-8 transition-all duration-300" :class="saleType === 'venta_especial' ? 'lg:col-span-12' : 'lg:col-span-7'">

                    {{-- 1. Datos de Identidad --}}
                    <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
                        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 px-6 py-5 bg-gray-50/50 dark:bg-gray-900/50">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 dark:text-white">1. Datos de Identidad</h3>
                                <p class="text-xs text-gray-400 mt-0.5">Busque clientes existentes o registre uno nuevo.</p>
                            </div>
                            <div class="hidden sm:flex items-center gap-2 text-xs text-gray-400 font-medium">
                                <span class="material-symbols-outlined text-xl text-indigo-500">person</span>
                            </div>
                        </div>
                        <div class="p-6">

                        {{-- Buscador Inteligente --}}
                        <div class="relative" @click.away="showClientDropdown = false">
                            <label
                                class="mb-2 block text-xs font-bold uppercase tracking-widest text-brand-600 dark:text-brand-400">
                                Buscar Cliente Existente (Opcional)
                            </label>
                            <div class="relative group">
                                <input type="text" x-model="clientSearchInput"
                                    @input.debounce.300ms="fetchClientSuggestions"
                                    placeholder="Escriba nombre, R.T.N. o teléfono..."
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 focus:ring-brand-500/10 dark:focus:border-brand-800 h-12 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-2.5 pl-12 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-4 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:placeholder:text-white/30 transition-all">
                                <span
                                    class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600 transition-colors">person_search</span>

                                <div x-show="isLoadingClients" class="absolute right-4 top-1/2 -translate-y-1/2">
                                    <div
                                        class="h-5 w-5 animate-spin rounded-full border-2 border-brand-600 border-t-transparent">
                                    </div>
                                </div>
                            </div>

                            {{-- Dropdown de Resultados --}}
                            <div x-show="showClientDropdown && clientSuggestions.length > 0"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                class="absolute z-50 mt-2 w-full overflow-hidden rounded-xl border border-gray-200 bg-white/95 shadow-xl backdrop-blur-xl dark:border-gray-700 dark:bg-gray-800/95 animate-fadeIn">
                                <template x-for="c in clientSuggestions" :key="c.id">
                                    <button type="button" @click="selectClient(c)"
                                        class="flex w-full items-center gap-3 px-4 py-2.5 text-left hover:bg-brand-50/80 dark:hover:bg-brand-900/30 transition-all border-b border-gray-100 last:border-0 dark:border-gray-700/50">
                                        <div
                                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-600/10 text-brand-600 dark:bg-brand-500/20 dark:text-brand-400">
                                            <span class="material-symbols-outlined text-lg">account_circle</span>
                                        </div>
                                        <div class="flex-1 overflow-hidden">
                                            <p class="truncate text-xs font-black text-gray-900 dark:text-white"
                                                x-text="c.name"></p>
                                            <div class="flex items-center gap-3 mt-0.5">
                                                <span
                                                    class="flex items-center gap-1 text-[9px] font-bold text-gray-500 dark:text-gray-400">
                                                    <span class="material-symbols-outlined text-[10px]">call</span>
                                                    <span x-text="c.phone || c.whatsapp || 'N/A'"></span>
                                                </span>
                                                <span
                                                    class="flex items-center gap-1 text-[9px] font-bold text-gray-500 dark:text-gray-400">
                                                    <span class="material-symbols-outlined text-[10px]">fingerprint</span>
                                                    <span x-text="c.tax_id || 'Sin RTN'"></span>
                                                </span>
                                            </div>
                                        </div>
                                        <span
                                            class="material-symbols-outlined text-gray-300 dark:text-gray-650 text-sm">arrow_forward_ios</span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- Vincular a Cuenta --}}
                        <div x-show="existingClientId" x-transition
                            class="mt-6 p-4 rounded-2xl bg-brand-50/50 border border-brand-100 dark:bg-brand-500/5 dark:border-brand-500/10 animate-fadeIn">
                            <div class="flex flex-col sm:flex-row items-center gap-4">
                                <div class="flex-1 text-center sm:text-left">
                                    <p
                                        class="text-[10px] font-black uppercase tracking-widest text-brand-700 dark:text-brand-400 mb-1">
                                        Cliente Vinculado</p>
                                    <p class="text-sm font-bold text-gray-900 dark:text-white" x-text="clientName"></p>
                                </div>
                                <div class="flex relative rounded-xl bg-gray-200/50 dark:bg-gray-900 p-1 w-full sm:w-64">
                                    <button type="button" @click="accountType = 'misma_cuenta'"
                                        class="flex-1 relative z-10 py-2 text-[10px] font-black uppercase transition-all duration-300 rounded-lg"
                                        :class="accountType === 'misma_cuenta' ? 'text-brand-700 dark:text-white' :
                                            'text-gray-500'">
                                        Misma Cuenta
                                    </button>
                                    <button type="button" @click="accountType = 'cuenta_diferente'"
                                        class="flex-1 relative z-10 py-2 text-[10px] font-black uppercase transition-all duration-300 rounded-lg"
                                        :class="accountType === 'cuenta_diferente' ? 'text-brand-700 dark:text-white' :
                                            'text-gray-500'">
                                        Nueva Cuenta
                                    </button>
                                    <div class="absolute inset-1 w-[calc(50%-4px)] bg-white shadow-sm dark:bg-brand-600 rounded-lg transition-all duration-300 ease-in-out"
                                        :style="{ transform: `translateX(${accountType === 'misma_cuenta' ? '0' : '100%'})` }">
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="existing_client_id" :value="existingClientId">
                            <input type="hidden" name="account_type" :value="accountType">
                        </div>

                        {{-- Campos de Formulario --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-5">
                            <div class="md:col-span-2">
                                <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">
                                    Nombre Completo <span class="text-red-500">*</span>
                                </label>
                                <div class="relative group">
                                    <input type="text" name="name" x-model="clientName" required
                                        placeholder="Nombre o Razón Social"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 focus:ring-brand-500/10 dark:focus:border-brand-800 h-12 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 pl-12 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-4 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white transition-all">
                                    <span
                                        class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600 transition-colors">person</span>
                                </div>
                            </div>

                            <div>
                                <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">
                                    WhatsApp (Notificaciones) <span class="text-red-500">*</span>
                                </label>
                                <div class="relative group">
                                    <input type="text" name="whatsapp_number" x-model="clientWhatsapp" required
                                        placeholder="Ej: 50499999999 (Código de país + número)"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-emerald-500 focus:ring-emerald-500/10 dark:focus:border-emerald-800 h-12 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 pl-12 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-4 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white transition-all">
                                    <div
                                        class="absolute left-4 top-1/2 -translate-y-1/2 text-emerald-500 pointer-events-none">
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                            <path
                                                d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">
                                    RTN / Identificación
                                </label>
                                <div class="relative group">
                                    <input type="text" name="tax_id" x-model="clientTaxId" placeholder="ID Fiscal"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 focus:ring-brand-500/10 dark:focus:border-brand-800 h-12 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 pl-12 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-4 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white transition-all">
                                    <span
                                        class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600 transition-colors">fingerprint</span>
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">
                                    Correo Electrónico <span
                                        class="text-gray-400 dark:text-gray-500 font-normal">(Opcional)</span>
                                </label>
                                <div class="relative group">
                                    <input type="email" name="email" x-model="clientEmail"
                                        placeholder="ejemplo@correo.com"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 focus:ring-brand-500/10 dark:focus:border-brand-800 h-12 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 pl-12 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-4 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white transition-all">
                                    <span
                                        class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600 transition-colors">mail</span>
                                </div>
                            </div>
                        </div>
                        </div>
                    </div>

                    <div x-show="saleType === 'venta' || saleType === 'servicio'">
                        <x-common.component-card title="2. Plan de Servicio"
                            desc="Defina el contrato y la periodicidad de pago.">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="md:col-span-2">
                                    <label
                                        class="mb-2 block text-xs font-bold uppercase tracking-widest text-brand-600">Seleccione
                                        un Plan <span class="text-red-500">*</span></label>
                                    <div x-data="{ isOptionSelected: false }" class="relative group">
                                        <select name="contract_type_id" id="contract_type_id"
                                            :required="saleType === 'venta' || saleType === 'servicio'"
                                            @change="updateAmount($event); isOptionSelected = true"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 focus:ring-brand-500/10 dark:focus:border-brand-800 h-12 w-full appearance-none rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 pl-12 pr-12 text-sm font-bold text-gray-900 dark:text-white focus:ring-4 focus:outline-hidden dark:border-gray-700 transition-all">
                                            <option value="" data-price="" data-months="1">Seleccione...</option>
                                            @foreach ($plans as $plan)
                                                <option value="{{ $plan->id }}" data-price="{{ $plan->price }}" data-months="{{ $plan->billing_period_months ?: 1 }}"
                                                    {{ old('contract_type_id') == $plan->id ? 'selected' : '' }}>
                                                    {{ $plan->name }} ({{ $plan->billing_period_months }} Meses) —
                                                    {{ app_setting('currency_symbol', 'L.') }}
                                                    {{ number_format($plan->price, 2) }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <span
                                            class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600 transition-colors">list_alt</span>
                                        <span
                                            class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600 transition-colors">
                                            <span class="material-symbols-outlined">expand_more</span>
                                        </span>
                                    </div>
                                </div>

                                <div>
                                    <label
                                        class="mb-2 block text-xs font-bold uppercase tracking-widest text-brand-600">Monto
                                        del Contrato ({{ app_setting('currency_symbol', 'L.') }})</label>
                                    <div class="relative group">
                                        <input type="number" name="amount" x-model="amount"
                                            :required="saleType === 'venta' || saleType === 'servicio'" step="0.01" min="0"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 focus:ring-brand-500/10 dark:focus:border-brand-800 h-12 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 pl-12 text-sm font-black text-brand-600 dark:text-brand-400 focus:ring-4 focus:outline-hidden dark:border-gray-700 transition-all"
                                            placeholder="0.00">
                                        <span
                                            class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-brand-600/50 group-focus-within:text-brand-600 transition-colors">payments</span>
                                    </div>
                                </div>

                                <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-4 mt-2">
                                    <div>
                                        <label
                                            class="mb-2 block text-xs font-bold uppercase tracking-widest text-brand-600">Fecha de Inicio</label>
                                        <div class="relative group">
                                            <input type="text" name="start_date" x-model="startDate"
                                                x-init="startDatePicker = flatpickr($el, { dateFormat: 'Y-m-d', defaultDate: startDate, onChange: (d, s) => { startDate = s; recalculateNextPaymentDate(); } })"
                                                :required="saleType === 'venta' || saleType === 'servicio'"
                                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 focus:ring-brand-500/10 dark:focus:border-brand-800 h-12 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 pl-12 text-sm font-black text-gray-700 dark:text-gray-300 focus:ring-4 focus:outline-hidden dark:border-gray-700 transition-all cursor-pointer">
                                            <span
                                                 class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600 transition-colors">calendar_today</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label
                                            class="mb-2 block text-xs font-bold uppercase tracking-widest text-brand-600">Día de Corte (Opcional)</label>
                                        <div class="relative group">
                                            <input type="number" name="billing_day" x-model="billingDay" min="1" max="31" @input="recalculateNextPaymentDate()"
                                                placeholder="Ej. 15 (auto si vacío)"
                                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 focus:ring-brand-500/10 dark:focus:border-brand-800 h-12 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 pl-12 text-sm font-bold text-gray-700 dark:text-gray-300 focus:ring-4 focus:outline-hidden dark:border-gray-700 transition-all">
                                            <span
                                                class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600 transition-colors">event_repeat</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label
                                            class="mb-2 block text-xs font-bold uppercase tracking-widest text-brand-600">Próximo Cobro</label>
                                        <div class="relative group">
                                            <input type="text" name="next_payment_date" x-model="nextPaymentDate"
                                                x-init="nextPaymentPicker = flatpickr($el, { dateFormat: 'Y-m-d', defaultDate: nextPaymentDate, onChange: (d, s) => { nextPaymentDate = s; periodEnd = s; } })"
                                                :required="saleType === 'venta' || saleType === 'servicio'"
                                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 focus:ring-brand-500/10 dark:focus:border-brand-800 h-12 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 pl-12 text-sm font-black text-gray-700 dark:text-gray-300 focus:ring-4 focus:outline-hidden dark:border-gray-700 transition-all cursor-pointer">
                                            <span
                                                class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600 transition-colors">event_upcoming</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-end md:col-span-2">
                                    <div class="flex flex-col gap-2 w-full">
                                        <div
                                            class="flex items-center gap-3 p-3 rounded-xl bg-brand-50/50 border border-brand-100 dark:bg-brand-500/5 dark:border-brand-500/20 w-full">
                                            <span class="material-symbols-outlined text-brand-500">verified_user</span>
                                            <p
                                                class="text-[10px] font-bold text-brand-700 dark:text-brand-300 leading-tight">
                                                Este monto generará automáticamente el <span class="uppercase">Cronograma
                                                    de Pagos</span>.
                                            </p>
                                        </div>

                                        {{-- Comisiones dinámicas --}}
                                        <div x-show="referredBy" x-transition
                                            class="flex flex-col gap-2 p-3 rounded-xl bg-indigo-50 border border-indigo-100 dark:bg-indigo-900/30 dark:border-indigo-800">
                                            <p
                                                class="text-[10px] font-black uppercase text-indigo-700 dark:text-indigo-400 flex items-center gap-1">
                                                <span class="material-symbols-outlined text-sm">payments</span>
                                                Comisión Estimada para el Técnico
                                            </p>
                                            <p class="text-sm font-bold text-indigo-900 dark:text-indigo-100">
                                                {{ app_setting('currency_symbol', 'L.') }} <span
                                                    x-text="calculateCommission()"></span>
                                                <span class="text-[10px] font-normal text-indigo-500 block"
                                                    x-text="commissionBreakdown()"></span>
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                {{-- Opciones Extra (Domicilio / Traslado) --}}
                                <div
                                    class="md:col-span-2 border-t border-gray-100 dark:border-gray-700/50 pt-4 mt-2 grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <label
                                        class="flex items-center gap-3 cursor-pointer p-3 rounded-xl border border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800 transition-colors">
                                        <input type="checkbox" name="includes_domicile" value="1"
                                            x-model="includesDomicile"
                                            class="h-4.5 w-4.5 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                        <div class="flex flex-col">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300">Incluye
                                                Instalación a Domicilio</span>
                                            <span class="text-[10px] text-gray-500">+ L. 300 (Se cobra al cliente /
                                                Comisión Técnico)</span>
                                        </div>
                                    </label>
                                    <label
                                        class="flex items-center gap-3 cursor-pointer p-3 rounded-xl border border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800 transition-colors">
                                        <input type="checkbox" name="includes_transfer" value="1"
                                            x-model="includesTransfer"
                                            class="h-4.5 w-4.5 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                        <div class="flex flex-col">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300">Incluye
                                                Traslado</span>
                                            <span class="text-[10px] text-gray-500">+ L. 400 (Se cobra al cliente /
                                                Comisión Técnico)</span>
                                        </div>
                                    </label>
                                </div>

                                <!-- Registrar pago inmediato / Paga de un solo -->
                                <div class="md:col-span-2 border-t border-gray-100 dark:border-gray-700/50 pt-4 mt-2">
                                    <label class="flex items-center gap-3 cursor-pointer">
                                        <input type="checkbox" name="immediate_payment" value="1"
                                            x-model="immediatePayment"
                                            class="h-4.5 w-4.5 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                        <span class="text-xs font-bold text-gray-700 dark:text-gray-300">
                                            ¿El cliente realiza el pago total/único de forma inmediata ahora? (Paga de un
                                            solo)
                                        </span>
                                    </label>
                                </div>

                                <!-- Campos de pago inmediato -->
                                <div class="md:col-span-2 space-y-4 bg-gray-50/50 dark:bg-gray-900/30 p-4 rounded-2xl border border-gray-100 dark:border-gray-800"
                                    x-show="immediatePayment" x-transition>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <!-- Método de pago -->
                                        <div>
                                            <label
                                                class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-400">Método
                                                de Pago</label>
                                            <select name="payment_method" :required="immediatePayment"
                                                class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                                <option value="transferencia">Transferencia Bancaria</option>
                                                <option value="efectivo">Efectivo</option>
                                                <option value="tarjeta">Tarjeta de Crédito/Débito</option>
                                                <option value="cheque">Cheque</option>
                                            </select>
                                        </div>

                                        <!-- Comprobante / Voucher / Factura -->
                                        <div>
                                            <label
                                                class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-400">Foto / Comprobante de Pago o Factura</label>
                                            <input type="file" name="payment_voucher" accept="image/*,application/pdf"
                                                class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/10 dark:file:text-brand-400">
                                            <p class="text-[10px] text-gray-400 mt-1">Sube la foto del depósito bancario, recibo o factura emitida.</p>
                                        </div>

                                        <!-- Checkbox registrar factura fiscal -->
                                        <div class="md:col-span-2">
                                            <label class="flex items-center gap-2 cursor-pointer">
                                                <input type="checkbox" x-model="requiresInvoice"
                                                    class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                                <span class="text-xs font-bold text-gray-600 dark:text-gray-400">¿Registrar
                                                    Factura Fiscal para este pago?</span>
                                            </label>
                                        </div>

                                        <!-- Campos de factura -->
                                        <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-gray-100 dark:border-gray-800"
                                            x-show="requiresInvoice" x-transition>
                                            <div>
                                                <label
                                                    class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-400">Número
                                                    de Factura</label>
                                                <input type="text" name="invoice_number"
                                                    :required="immediatePayment && requiresInvoice"
                                                    placeholder="Ej: FAC-001"
                                                    class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                            </div>
                                            <div>
                                                <label
                                                    class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-400">Fecha de Emisión Fiscal</label>
                                                <input type="date" name="invoice_date" x-model="invoiceDate"
                                                    class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                            </div>
                                            <div class="grid grid-cols-2 gap-2">
                                                <div>
                                                    <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-400">Periodo Desde</label>
                                                    <input type="date" name="period_start" x-model="periodStart"
                                                        class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                                </div>
                                                <div>
                                                    <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-400">Periodo Hasta</label>
                                                    <input type="date" name="period_end" x-model="periodEnd"
                                                        class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                                </div>
                                            </div>
                                            <div>
                                                <div class="flex items-center justify-between mb-1.5">
                                                    <label class="block text-xs font-bold uppercase tracking-widest text-gray-400">Archivo de Factura</label>
                                                    <label class="text-[10px] text-brand-600 dark:text-brand-400 cursor-pointer flex items-center gap-1 font-semibold">
                                                        <input type="checkbox" x-model="separateInvoiceFile" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                                        <span>¿Es un archivo por separado?</span>
                                                    </label>
                                                </div>
                                                <div x-show="separateInvoiceFile" x-transition>
                                                    <input type="file" name="payment_invoice_file" accept="image/*,application/pdf"
                                                        class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/10 dark:file:text-brand-400">
                                                    <p class="text-[10px] text-gray-400 mt-1">Usa esto si tienes un PDF fiscal distinto al voucher bancario.</p>
                                                </div>
                                                <div x-show="!separateInvoiceFile" class="flex items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800/40 p-2.5 rounded-xl border border-dashed border-gray-200 dark:border-gray-700">
                                                    <span class="material-symbols-outlined text-sm text-brand-500">check_circle</span>
                                                    <span>Se usará automáticamente la foto/comprobante adjuntado arriba.</span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Observaciones del pago -->
                                        <div class="md:col-span-2">
                                            <label
                                                class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-400">Notas
                                                del Pago</label>
                                            <input type="text" name="payment_notes"
                                                placeholder="Ej. Depósito verificado en cuenta Banco X"
                                                class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </x-common.component-card>
                    </div>

                    <div x-show="saleType !== 'venta_especial'" x-cloak>
                        <x-common.component-card title="3. Notas y Seguimiento"
                        desc="Detalles internos para el equipo administrativo.">
                        <div class="space-y-6">
                            <div>
                                <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">Técnico
                                    que atendió</label>
                                <div class="relative group">
                                    <select name="referred_by" x-model="referredBy"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 focus:ring-brand-500/10 dark:focus:border-brand-800 h-12 w-full appearance-none rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 pl-12 pr-12 text-sm text-gray-700 dark:text-white/80 focus:ring-4 focus:outline-hidden dark:border-gray-700 transition-all">
                                        <option value="">Ninguno / Venta Directa</option>
                                        @foreach ($technicians as $tech)
                                            <option value="{{ $tech->id }}"
                                                {{ old('referred_by') == $tech->id ? 'selected' : '' }}>
                                                {{ $tech->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <span
                                        class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600 transition-colors">engineering</span>
                                    <span
                                        class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-gray-400">
                                        <span class="material-symbols-outlined">unfold_more</span>
                                    </span>
                                </div>
                            </div>

                            <div>
                                <label
                                    class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">Observaciones</label>
                                <textarea name="notes" rows="4" placeholder="Comentarios sobre la negociación o requerimientos especiales..."
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-xl border border-gray-200 bg-transparent px-5 py-4 text-sm text-gray-700 placeholder:text-gray-400 focus:ring-4 focus:outline-hidden dark:border-gray-700 dark:text-white transition-all resize-none">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                        </x-common.component-card>
                    </div>

                    {{-- 4. Materiales Utilizados --}}
                    <div x-show="saleType !== 'prospecto' && saleType !== 'venta_especial'" x-cloak>
                        <x-common.component-card title="4. Materiales de Instalación / Venta"
                            desc="Seleccione los materiales utilizados para descontar del stock.">
                            <div class="space-y-6">
                                <div>
                                    <label
                                        class="mb-2 block text-xs font-bold uppercase tracking-widest text-brand-600">Agregar
                                        Material</label>
                                    <div class="relative group">
                                        <select
                                            @change="addMaterial($event.target.value, $event.target); $event.target.value = ''"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 focus:ring-brand-500/10 dark:focus:border-brand-800 h-14 w-full appearance-none rounded-2xl border border-gray-200 bg-transparent px-5 py-2.5 pl-12 pr-12 text-sm font-bold text-gray-700 dark:text-white/80 focus:ring-4 focus:outline-hidden dark:border-gray-700 transition-all">
                                            <option value="">Seleccione un material para la instalación...</option>
                                            @foreach ($materials as $material)
                                                <option value="{{ $material->id }}" data-name="{{ $material->name }}"
                                                    data-stock="{{ $material->batches_sum_quantity ?? 0 }}">
                                                    {{ $material->name }} (Stock:
                                                    {{ $material->batches_sum_quantity ?? 0 }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <span
                                            class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600 transition-colors">inventory_2</span>
                                        <span
                                            class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-gray-400">
                                            <span class="material-symbols-outlined">expand_more</span>
                                        </span>
                                    </div>
                                </div>

                                {{-- Lista de Materiales Seleccionados --}}
                                <div
                                    class="overflow-hidden rounded-2xl border border-gray-100 bg-gray-50/30 dark:border-gray-800 dark:bg-gray-900/20">
                                    <table class="w-full text-left">
                                        <thead class="bg-white/50 dark:bg-gray-900/50">
                                            <tr>
                                                <th
                                                    class="px-5 py-4 text-[10px] font-black uppercase tracking-widest text-gray-400">
                                                    Detalle del Material</th>
                                                <th
                                                    class="px-5 py-4 text-[10px] font-black uppercase tracking-widest text-gray-400 w-32 text-center">
                                                    Cantidad</th>
                                                <th class="px-5 py-4 w-12"></th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                            <template x-for="(mat, index) in selectedMaterials" :key="mat.id">
                                                <tr class="group hover:bg-white dark:hover:bg-gray-800/50 transition-all">
                                                    <td class="px-5 py-4">
                                                        <div class="flex items-center gap-3">
                                                            <div
                                                                class="flex h-9 w-9 items-center justify-center rounded-xl bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400 group-hover:bg-brand-50 group-hover:text-brand-600 transition-colors">
                                                                <span class="material-symbols-outlined text-lg">box</span>
                                                            </div>
                                                            <div class="flex flex-col">
                                                                <span
                                                                    class="text-sm font-black text-gray-900 dark:text-white"
                                                                    x-text="mat.name"></span>
                                                                <div class="flex items-center gap-2">
                                                                    <span
                                                                        class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                                    <span
                                                                        class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter"
                                                                        x-text="'Stock Disponible: ' + mat.stock + ' unidades'"></span>
                                                                </div>
                                                                <input type="hidden" :name="'materials[' + index + '][id]'"
                                                                    :value="mat.id">
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="px-5 py-4">
                                                        <div class="relative flex items-center">
                                                            <input type="number" :name="'materials[' + index + '][quantity]'"
                                                                x-model.number="mat.quantity" min="1"
                                                                :max="mat.stock"
                                                                class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-center text-sm font-black text-brand-600 shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-950 dark:text-brand-400 transition-all">
                                                        </div>
                                                    </td>
                                                    <td class="px-5 py-4 text-right">
                                                        <button type="button" @click="removeMaterial(index)"
                                                            class="flex h-8 w-8 items-center justify-center rounded-lg text-gray-300 hover:bg-red-50 hover:text-red-500 dark:hover:bg-red-500/10 transition-all">
                                                            <span class="material-symbols-outlined text-lg">delete</span>
                                                        </button>
                                                    </td>
                                                </tr>
                                            </template>
                                            <template x-if="selectedMaterials.length === 0">
                                                <tr>
                                                    <td colspan="3" class="px-5 py-12 text-center">
                                                        <div class="flex flex-col items-center gap-2">
                                                            <span
                                                                class="material-symbols-outlined text-4xl text-gray-200">inventory_2</span>
                                                            <p class="text-xs font-bold text-gray-400 italic">No se han
                                                                registrado materiales para este equipo.</p>
                                                        </div>
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </x-common.component-card>
                    </div>
                </div>

                {{-- ── Columna Derecha ────────────────────────────── --}}
                <div class="lg:col-span-5 space-y-8">

                    {{-- Flujo Normal: Vehículo y GPS --}}
                    <div x-show="saleType !== 'venta_especial'" class="space-y-8">
                        {{-- Tarjeta de Vehículo --}}
                        <div class="rounded-3xl border border-indigo-100 bg-white p-4 sm:p-6 shadow-sm dark:border-indigo-500/20 dark:bg-gray-900 transition-all duration-500 relative overflow-hidden"
                        :class="plateFound ? 'ring-2 ring-indigo-500/50 shadow-indigo-500/10' : ''">

                        {{-- Decoración de fondo --}}
                        <div class="absolute -right-12 -top-12 h-32 w-32 rounded-full bg-indigo-500/5 blur-3xl"></div>

                        <div class="flex items-center gap-4 mb-8 pb-4 border-b border-indigo-50 dark:border-indigo-500/10">
                            <div
                                class="flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-500 text-white shadow-lg shadow-indigo-500/20">
                                <span class="material-symbols-outlined">directions_car</span>
                            </div>
                            <h3 class="text-sm font-black uppercase tracking-widest text-indigo-900 dark:text-indigo-100">
                                Información del Vehículo</h3>
                        </div>

                        <div class="space-y-6">
                            <div>
                                <label
                                    class="mb-2 block text-[10px] font-black uppercase tracking-widest text-indigo-500">Placa
                                    Registrada <span class="text-red-500">*</span></label>
                                <div class="flex items-center gap-2">
                                    <div class="relative flex-1 group">
                                        <input type="text" x-model="plateInput" name="vehicle_plate"
                                            :required="saleType === 'venta' || saleType === 'servicio'"
                                            placeholder="HAA-0000" @keyup.enter.prevent="searchPlate()"
                                            class="w-full rounded-xl border-2 border-indigo-100 bg-white px-4 py-3 pl-12 text-base font-black uppercase tracking-[0.2em] text-indigo-900 transition-all focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/5 dark:border-indigo-500/30 dark:bg-gray-950 dark:text-indigo-100">
                                        <span
                                            class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-indigo-300 group-focus-within:text-indigo-500 transition-colors">tag</span>
                                    </div>
                                    <button type="button" @click="searchPlate()"
                                        :disabled="isLoadingPlate || plateInput.length < 3"
                                        class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-500/20 hover:bg-indigo-700 transition-all active:scale-90 disabled:opacity-50 disabled:grayscale">
                                        <span class="material-symbols-outlined text-2xl"
                                            :class="isLoadingPlate ? 'animate-spin' : ''"
                                            x-text="isLoadingPlate ? 'sync' : 'bolt'"></span>
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label
                                    class="mb-2 block text-[10px] font-black uppercase tracking-widest text-indigo-500">Alias
                                    del Vehículo <span class="text-gray-400 font-normal lowercase">(opcional)</span></label>
                                <div class="relative group">
                                    <input type="text" x-model="aliasInput" name="vehicle_alias"
                                        placeholder="Ej. Camión 01 / Reparto Norte / Hilux Gris"
                                        class="w-full rounded-xl border border-indigo-100 bg-white px-4 py-3 pl-12 text-sm font-bold text-gray-700 transition-all focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/5 dark:border-indigo-500/20 dark:bg-gray-950 dark:text-white">
                                    <span
                                        class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-indigo-200 group-focus-within:text-indigo-500 transition-colors">badge</span>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label
                                    class="mb-2 block text-[10px] font-black uppercase tracking-widest text-indigo-500">Modelo
                                    / Marca</label>
                                <div class="relative group">
                                    <input type="text" x-model="modelInput" name="vehicle_model"
                                        placeholder="Ej. Toyota Hilux 2024"
                                        class="w-full rounded-xl border border-indigo-100 bg-white px-4 py-3 pl-12 text-sm font-bold text-gray-700 transition-all focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/5 dark:border-indigo-500/20 dark:bg-gray-950 dark:text-white">
                                    <span
                                        class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-indigo-200 group-focus-within:text-indigo-500 transition-colors">commute</span>
                                </div>
                            </div>

                            <div class="space-y-2" x-show="saleType === 'venta' || saleType === 'servicio'" x-transition>
                                <label
                                    class="mb-2 block text-[10px] font-black uppercase tracking-widest text-indigo-500">VIN (Chasis) <span class="text-red-500" x-show="plateInput || gpsImeiInput">*</span></label>
                                <div class="relative group">
                                    <input type="text" name="vehicle_vin"
                                        placeholder="17 caracteres del chasis"
                                        :required="(saleType === 'venta' || saleType === 'servicio') && (plateInput.length > 0 || gpsImeiInput.length > 0)"
                                        class="w-full rounded-xl border border-indigo-100 bg-white px-4 py-3 pl-12 text-sm font-bold uppercase text-gray-700 transition-all focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/5 dark:border-indigo-500/20 dark:bg-gray-950 dark:text-white">
                                    <span
                                        class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-indigo-200 group-focus-within:text-indigo-500 transition-colors">pin</span>
                                </div>
                            </div>

                            {{-- Estado del Historial --}}
                            <div x-show="plateFound" x-transition
                                class="mt-4 p-4 rounded-xl bg-indigo-50 border border-indigo-100 dark:bg-indigo-500/5 dark:border-indigo-500/20">
                                <div class="flex items-start gap-3">
                                    <span class="material-symbols-outlined text-indigo-600 text-lg">history_edu</span>
                                    <div class="flex-1">
                                        <p
                                            class="text-[10px] font-black uppercase tracking-widest text-indigo-700 dark:text-indigo-400 mb-1">
                                            Registro Encontrado</p>
                                        <template x-if="plateData?.log">
                                            <p class="text-xs font-medium text-indigo-900 dark:text-indigo-100">
                                                Última instalación: <span class="font-black"
                                                    x-text="plateData.log.installed_at"></span>
                                            </p>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Tarjeta de GPS --}}
                    <div class="relative z-30">
                        <x-common.component-card title="Dispositivo GPS" desc="Vincule el equipo de inventario o manual.">
                            <div class="space-y-6">
                                <input type="hidden" name="gps_device_id" :value="gpsData?.id || ''">
                                <input type="hidden" name="gps_imei_manual" :value="gpsImeiInput">

                                <div class="relative group" @click.outside="showGpsDropdown = false">
                                    <label
                                        class="mb-2 block text-[10px] font-black uppercase tracking-widest text-gray-500">IMEI
                                        del Equipo <span class="text-red-500">*</span></label>
                                    <div class="relative">
                                        <input type="text" x-model="gpsImeiInput" placeholder="000000000000000"
                                            :required="saleType === 'venta' || saleType === 'servicio'" @input.debounce.300ms="fetchGpsSuggestions"
                                            maxlength="15" pattern="\d{15}" title="El IMEI debe tener exactamente 15 dígitos numéricos"
                                            @input="gpsImeiInput = gpsImeiInput.replace(/\D/g, '').slice(0, 15)"
                                            @focus="if(gpsImeiInput.length >= 2) showGpsDropdown = true"
                                            class="w-full rounded-xl border border-gray-200 bg-gray-50/50 py-3.5 pl-12 pr-32.5 text-sm font-mono font-black tracking-widest text-gray-900 transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                            autocomplete="off">
                                        <span
                                            class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600 transition-colors">barcode_scanner</span>

                                        <div
                                            class="absolute right-2 top-1/2 -translate-y-1/2 flex items-center gap-1 bg-white p-1 rounded-xl shadow-sm border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                                            <button type="button" @click="startScanner('gps')"
                                                title="Escanear con Cámara"
                                                class="h-10 w-10 flex items-center justify-center rounded-lg bg-gray-50 text-gray-600 hover:bg-gray-200 hover:text-brand-600 transition-colors dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-brand-400">
                                                <span class="material-symbols-outlined text-[20px]">photo_camera</span>
                                            </button>
                                            <button type="button" @click="searchGps()"
                                                :disabled="isLoadingGps || gpsImeiInput.length < 5"
                                                class="h-10 px-4 rounded-lg bg-gray-900 text-white text-xs font-bold hover:bg-black transition-colors dark:bg-gray-700 dark:hover:bg-gray-600 disabled:opacity-50">
                                                <span x-show="!isLoadingGps">Validar</span>
                                                <span x-show="isLoadingGps"
                                                    class="animate-spin material-symbols-outlined text-sm">sync</span>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Sugerencias GPS --}}
                                    <div x-show="showGpsDropdown && gpsSuggestions.length > 0"
                                        x-transition:enter="transition ease-out duration-200"
                                        x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                        class="absolute left-0 right-0 top-full z-100 mt-2 overflow-hidden rounded-2xl border border-gray-200 bg-white/95 shadow-2xl backdrop-blur-xl dark:border-gray-700 dark:bg-gray-800/95 max-h-60 overflow-y-auto scrollbar-thin">
                                        <template x-for="item in gpsSuggestions" :key="item.value">
                                            <button type="button" @click="selectGpsSuggestion(item.value)"
                                                class="flex w-full items-center gap-4 px-5 py-4 hover:bg-brand-50 cursor-pointer border-b border-gray-100 last:border-0 dark:hover:bg-brand-900/30 dark:border-gray-700/50 transition-all text-left">
                                                <div
                                                    class="flex h-9 w-9 items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500">
                                                    <span class="material-symbols-outlined text-sm">router</span>
                                                </div>
                                                <div class="flex flex-col">
                                                    <span
                                                        class="font-mono font-black text-xs text-gray-900 dark:text-white tracking-widest"
                                                        x-text="item.value"></span>
                                                    <span class="text-[10px] font-bold text-gray-400 uppercase"
                                                        x-text="item.model || 'Modelo genérico'"></span>
                                                </div>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                <template x-if="gpsMessage">
                                    <div
                                        class="rounded-xl bg-red-50 border border-red-100 p-4 flex items-center gap-3 animate-headShake">
                                        <span class="material-symbols-outlined text-red-500">error</span>
                                        <p class="text-xs font-bold text-red-700" x-text="gpsMessage"></p>
                                    </div>
                                </template>

                                <template x-if="gpsData">
                                    <div
                                        class="animate-fadeIn mt-4 rounded-2xl bg-emerald-500/5 border border-emerald-500/20 p-5 relative">
                                        <div class="flex justify-between items-start mb-4">
                                            <div class="flex items-center gap-3">
                                                <div
                                                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500 text-white shadow-lg shadow-emerald-500/20">
                                                    <span class="material-symbols-outlined">memory</span>
                                                </div>
                                                <div>
                                                    <p
                                                        class="text-[10px] font-black uppercase tracking-widest text-emerald-600 dark:text-emerald-400">
                                                        Equipo Identificado</p>
                                                    <p class="text-lg font-mono font-black text-gray-900 dark:text-white"
                                                        x-text="gpsData.imei"></p>
                                                </div>
                                            </div>
                                            <button type="button" @click="resetGps()"
                                                class="h-8 w-8 rounded-full flex items-center justify-center bg-white text-gray-400 hover:text-red-500 transition-all shadow-sm">
                                                <span class="material-symbols-outlined text-sm">delete</span>
                                            </button>
                                        </div>
                                        <div class="flex flex-wrap gap-2">
                                            <div
                                                class="flex items-center gap-2 bg-white dark:bg-gray-800 rounded-lg py-2 px-3 border border-emerald-100 dark:border-emerald-500/20 shadow-xs">
                                                <span
                                                    class="material-symbols-outlined text-emerald-500 text-base">sim_card</span>
                                                <span class="text-xs font-mono font-bold text-gray-700 dark:text-gray-300"
                                                    x-text="gpsData.iccid || 'Sin SIM'"></span>
                                            </div>
                                            <div
                                                class="flex items-center gap-2 bg-white dark:bg-gray-800 rounded-lg py-2 px-3 border border-indigo-100 dark:border-indigo-500/20 shadow-xs">
                                                <span
                                                    class="material-symbols-outlined text-indigo-500 text-base">precision_manufacturing</span>
                                                <span class="text-xs font-bold text-gray-700 dark:text-gray-300"
                                                    x-text="gpsData.model || 'Genérico'"></span>
                                            </div>
                                        </div>

                                        {{-- Selector de SIM si el equipo no tiene --}}
                                        <div x-show="needsSim || !gpsData || !gpsData.id" x-transition
                                            class="mt-6 pt-6 border-t border-emerald-500/10">
                                            <div
                                                class="mb-4 flex items-center gap-2 rounded-xl bg-amber-500/10 px-3 py-2 border border-amber-500/20">
                                                <span
                                                    class="material-symbols-outlined text-amber-500 text-lg animate-pulse">warning</span>
                                                <p
                                                    class="text-[10px] font-black uppercase tracking-widest text-amber-600 dark:text-amber-400">
                                                    Equipo sin SIM: Requiere activación o registro manual
                                                </p>
                                            </div>
                                            <input type="hidden" name="sim_card_id" :value="simData?.id || ''">
                                            <input type="hidden" name="sim_iccid_manual" :value="simIccidInput">

                                            <div class="relative" @click.outside="showSimDropdown = false">
                                                <div class="relative group">
                                                    <input type="text" x-model="simIccidInput"
                                                        placeholder="Ingrese o busque ICCID..."
                                                        @input.debounce.300ms="fetchSimSuggestions"
                                                        @focus="if(simIccidInput.length >= 2) showSimDropdown = true"
                                                        class="w-full rounded-xl border border-gray-200 bg-white py-3 pl-12 pr-32.5 text-xs font-mono font-black tracking-widest text-gray-900 transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-950 dark:text-white"
                                                        autocomplete="off">
                                                    <span
                                                        class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600">sim_card</span>

                                                    <div
                                                        class="absolute right-2 top-1/2 -translate-y-1/2 flex items-center gap-1 bg-white p-1 rounded-xl shadow-sm border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                                                        <button type="button" @click="startScanner('sim')"
                                                            title="Escanear con Cámara"
                                                            class="h-10 w-10 flex items-center justify-center rounded-lg bg-gray-50 text-gray-600 hover:bg-gray-200 hover:text-brand-600 transition-colors dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-brand-400">
                                                            <span
                                                                class="material-symbols-outlined text-[20px]">photo_camera</span>
                                                        </button>
                                                        <button type="button" @click="searchSim()"
                                                            :disabled="isLoadingSim || simIccidInput.length < 5"
                                                            class="h-10 px-4 rounded-lg bg-gray-900 text-white text-xs font-bold hover:bg-black transition-colors dark:bg-gray-700 dark:hover:bg-gray-600 disabled:opacity-50">
                                                            <span x-show="!isLoadingSim">Validar</span>
                                                            <span x-show="isLoadingSim"
                                                                class="animate-spin material-symbols-outlined text-sm">sync</span>
                                                        </button>
                                                    </div>
                                                </div>

                                                {{-- Sugerencias SIM --}}
                                                <div x-show="showSimDropdown && simSuggestions.length > 0"
                                                    x-transition:enter="transition ease-out duration-200"
                                                    x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                                                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                                    class="absolute left-0 right-0 top-full z-100 mt-2 overflow-hidden rounded-2xl border border-gray-200 bg-white/95 shadow-2xl backdrop-blur-xl dark:border-gray-700 dark:bg-gray-800/95 max-h-60 overflow-y-auto scrollbar-thin">
                                                    <template x-for="item in simSuggestions" :key="item.value">
                                                        <button type="button" @click="selectSimSuggestion(item.value)"
                                                            class="flex w-full items-center gap-4 px-5 py-4 hover:bg-brand-50 cursor-pointer border-b border-gray-100 last:border-0 dark:hover:bg-brand-900/30 dark:border-gray-700/50 transition-all text-left">
                                                            <div
                                                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-500">
                                                                <span
                                                                    class="material-symbols-outlined text-sm">sim_card</span>
                                                            </div>
                                                            <span
                                                                class="font-mono font-black text-xs text-gray-900 dark:text-white tracking-widest"
                                                                x-text="item.value"></span>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>

                                            <template x-if="simData">
                                                <div
                                                    class="mt-3 flex items-center justify-between bg-white dark:bg-gray-800 rounded-lg p-2 border border-emerald-200 dark:border-emerald-500/30">
                                                    <div class="flex items-center gap-2">
                                                        <span
                                                            class="material-symbols-outlined text-emerald-500 text-sm">check_circle</span>
                                                        <span
                                                            class="text-[10px] font-black font-mono text-emerald-700 dark:text-emerald-400"
                                                            x-text="simData.iccid"></span>
                                                    </div>
                                                    <button type="button" @click="simData = null; simIccidInput = ''"
                                                        class="text-gray-300 hover:text-red-500 transition-colors">
                                                        <span class="material-symbols-outlined text-sm">close</span>
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </x-common.component-card>
                    </div> {{-- Fin Flujo Normal --}}

                </div>
            </div>
            {{-- Fin Grid Layout --}}
        </div>

        {{-- Flujo Venta Especial --}}
        <div x-show="saleType === 'venta_especial'" class="mt-8" x-cloak>

            {{-- Invoice Card --}}
                        <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900 overflow-hidden" x-data="invoiceProducts()">

                            {{-- Card Header --}}
                            <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 px-6 py-5">
                                <div>
                                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Venta Especial</h3>
                                    <p class="text-xs text-gray-400 mt-0.5">Agregue los artículos del inventario para esta operación.</p>
                                </div>
                                <div class="flex items-center gap-2 text-xs text-gray-400 font-medium">
                                    <span class="material-symbols-outlined text-lg text-indigo-500">inventory_2</span>
                                    <span x-text="products.length + ' artículo(s)'"></span>
                                </div>
                            </div>

                            {{-- Product Table --}}
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="border-b border-gray-100 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-900/60">
                                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider w-12">S. No.</th>
                                            <th class="px-6 py-3 text-left text-xs font-semibold text-indigo-500 uppercase tracking-wider">Productos</th>
                                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Cantidad</th>
                                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">Costo Unit.</th>
                                            <th class="px-6 py-3 text-left text-xs font-semibold text-indigo-500 uppercase tracking-wider">Descuento</th>
                                            <th class="px-6 py-3 text-left text-xs font-semibold text-indigo-500 uppercase tracking-wider">Total</th>
                                            <th class="px-6 py-3 w-10"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                        <template x-for="(product, idx) in products" :key="idx">
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30 transition-colors">
                                                <td class="px-6 py-4 text-sm text-indigo-500 font-semibold" x-text="idx + 1"></td>
                                                <td class="px-6 py-4">
                                                    <span class="text-sm font-semibold text-indigo-600 dark:text-indigo-400" x-text="product.name"></span>
                                                    <span class="block text-[10px] font-medium text-gray-400 uppercase tracking-wider mt-0.5" x-text="product.type"></span>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400 font-medium" x-text="product.quantity"></td>
                                                <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400 font-medium" x-text="currency(product.price)"></td>
                                                <td class="px-6 py-4 text-sm font-semibold text-indigo-500" x-text="product.discount > 0 ? product.discount + '%' : '0%'"></td>
                                                <td class="px-6 py-4 text-sm font-semibold text-indigo-600 dark:text-indigo-400" x-text="currency(product.total)"></td>
                                                <td class="px-6 py-4 text-right">
                                                    <button type="button" @click="products.splice(idx, 1)" class="flex items-center justify-center h-8 w-8 rounded-lg text-gray-300 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                                                        <span class="material-symbols-outlined text-lg">delete</span>
                                                    </button>
                                                </td>
                                            </tr>
                                        </template>
                                        <template x-if="products.length === 0">
                                            <tr>
                                                <td colspan="7" class="px-6 py-14 text-center">
                                                    <div class="flex flex-col items-center gap-2">
                                                        <span class="material-symbols-outlined text-4xl text-gray-200 dark:text-gray-700">shopping_basket</span>
                                                        <p class="text-xs font-semibold text-gray-400">No hay artículos agregados aún.</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            {{-- Add Product Form --}}
                            <div class="border-t border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-900/50 px-6 py-5">
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12 items-end">
                                    {{-- Tipo de Producto --}}
                                    <div class="lg:col-span-2">
                                        <label class="mb-1.5 block text-[11px] font-semibold text-indigo-600 dark:text-indigo-400">Tipo de Producto</label>
                                        <select x-model="form.categoryFilter" @change="form.selectedItemJson = ''; updateFormFromSelection()"
                                            class="h-11 w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700 shadow-sm transition-all focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400/20 focus:outline-none dark:border-gray-700 dark:bg-gray-950 dark:text-white appearance-none">
                                            <option value="">Todos</option>
                                            <option value="gps">GPS</option>
                                            <option value="sim">SIM</option>
                                            <option value="accessory">Accesorio</option>
                                            <option value="material">Material</option>
                                        </select>
                                    </div>

                                    {{-- Selector Artículo --}}
                                    <div class="lg:col-span-3">
                                        <label class="mb-1.5 block text-[11px] font-semibold text-indigo-600 dark:text-indigo-400">Nombre del Producto</label>
                                        <select x-model="form.selectedItemJson" @change="updateFormFromSelection()"
                                            class="h-11 w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700 shadow-sm transition-all focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400/20 focus:outline-none dark:border-gray-700 dark:bg-gray-950 dark:text-white appearance-none">
                                            <option value="">Seleccione del inventario...</option>
                                            <optgroup label="Dispositivos GPS" x-show="form.categoryFilter === '' || form.categoryFilter === 'gps'">
                                                @if(isset($gpsDevices))
                                                    @foreach ($gpsDevices as $gps)
                                                        <option value="{{ json_encode(['id' => $gps->id, 'type' => 'gps', 'name' => $gps->imei . ' - ' . ($gps->equipmentModel->name ?? 'GPS'), 'price' => $gps->price ?? 0]) }}">
                                                            {{ $gps->imei }} - {{ $gps->equipmentModel->name ?? 'Sin nombre' }}
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </optgroup>
                                            <optgroup label="Tarjetas SIM" x-show="form.categoryFilter === '' || form.categoryFilter === 'sim'">
                                                @if(isset($simCards))
                                                    @foreach ($simCards as $sim)
                                                        <option value="{{ json_encode(['id' => $sim->id, 'type' => 'sim', 'name' => $sim->iccid, 'price' => $sim->price ?? 0]) }}">
                                                            {{ $sim->iccid }}
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </optgroup>
                                            <optgroup label="Accesorios" x-show="form.categoryFilter === '' || form.categoryFilter === 'accessory'">
                                                @if(isset($accessories))
                                                    @foreach ($accessories as $acc)
                                                        <option value="{{ json_encode(['id' => $acc->id, 'type' => 'accessory', 'name' => $acc->unique_code . ' - ' . ($acc->accessoryType->name ?? 'Acc'), 'price' => $acc->price ?? 0]) }}">
                                                            {{ $acc->unique_code }} - {{ $acc->accessoryType->name ?? 'N/A' }}
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </optgroup>
                                            <optgroup label="Materiales" x-show="form.categoryFilter === '' || form.categoryFilter === 'material'">
                                                @if(isset($materials))
                                                    @foreach ($materials as $mat)
                                                        <option value="{{ json_encode(['id' => $mat->id, 'type' => 'material', 'name' => $mat->name, 'price' => $mat->price ?? 0, 'max_stock' => $mat->batches_sum_quantity ?? 0]) }}">
                                                            {{ $mat->name }} (Stock: {{ $mat->batches_sum_quantity ?? 0 }})
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </optgroup>
                                        </select>
                                    </div>

                                    {{-- Precio --}}
                                    <div class="lg:col-span-2">
                                        <label class="mb-1.5 block text-[11px] font-semibold text-gray-500 dark:text-gray-400">Precio</label>
                                        <input type="number" x-model.number="form.price" min="0" step="0.01"
                                            class="h-11 w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700 shadow-sm transition-all focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400/20 focus:outline-none dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                                    </div>

                                    {{-- Cantidad con stepper --}}
                                    <div class="lg:col-span-2">
                                        <label class="mb-1.5 block text-[11px] font-semibold text-gray-500 dark:text-gray-400">Cantidad</label>
                                        <div class="flex h-11 items-center rounded-lg border border-gray-200 bg-white overflow-hidden shadow-sm dark:border-gray-700 dark:bg-gray-950"
                                            :class="{ 'opacity-50 cursor-not-allowed bg-gray-100 dark:bg-gray-800': form.type !== 'material' && form.type !== '' }">
                                            <button type="button"
                                                :disabled="form.type !== 'material' && form.type !== ''"
                                                @click="if(form.type === 'material') form.quantity = Math.max(1, form.quantity - 1)"
                                                class="flex h-full w-10 shrink-0 items-center justify-center border-r border-gray-200 text-gray-400 transition-colors dark:border-gray-700"
                                                :class="form.type === 'material' ? 'hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-900/20' : 'cursor-not-allowed'">
                                                <span class="material-symbols-outlined text-sm leading-none">remove</span>
                                            </button>
                                            <input type="number" min="1" :max="form.type === 'material' ? form.maxStock : 1" x-model.number="form.quantity"
                                                @input="if (form.type === 'material' && form.quantity > form.maxStock) form.quantity = form.maxStock"
                                                :disabled="form.type !== 'material' && form.type !== ''"
                                                class="w-full bg-transparent px-2 text-center text-sm font-bold text-gray-700 dark:text-white focus:outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none disabled:cursor-not-allowed">
                                            <button type="button"
                                                :disabled="(form.type !== 'material' && form.type !== '') || (form.type === 'material' && form.quantity >= form.maxStock)"
                                                @click="if(form.type === 'material' && form.quantity < form.maxStock) form.quantity = form.quantity + 1"
                                                class="flex h-full w-10 shrink-0 items-center justify-center border-l border-gray-200 text-gray-400 transition-colors dark:border-gray-700"
                                                :class="(form.type === 'material' && form.quantity < form.maxStock) ? 'hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-900/20' : 'cursor-not-allowed opacity-50'">
                                                <span class="material-symbols-outlined text-sm leading-none">add</span>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Descuento --}}
                                    <div class="lg:col-span-1">
                                        <label class="mb-1.5 block text-[11px] font-semibold text-gray-500 dark:text-gray-400">Dcto.</label>
                                        <select x-model.number="form.discount"
                                            class="h-11 w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700 shadow-sm transition-all focus:border-indigo-400 focus:ring-2 focus:ring-indigo-400/20 focus:outline-none dark:border-gray-700 dark:bg-gray-950 dark:text-white appearance-none">
                                            <option value="0">0%</option>
                                            <option value="10">10%</option>
                                            <option value="15">15%</option>
                                            <option value="20">20%</option>
                                            <option value="30">30%</option>
                                            <option value="50">50%</option>
                                            <option value="100">100% (Gratis)</option>
                                        </select>
                                    </div>

                                    {{-- Botón Guardar --}}
                                    <div class="lg:col-span-2">
                                        <button type="button" @click="addProduct"
                                            class="h-11 w-full flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 text-xs font-bold uppercase tracking-wider text-white shadow-md hover:bg-indigo-700 active:scale-95 transition-all">
                                            Guardar Producto
                                        </button>
                                    </div>
                                </div>

                                <p class="mt-3 flex items-center gap-1.5 text-[11px] text-gray-400">
                                    <span class="material-symbols-outlined text-sm">info</span>
                                    Después de completar los datos del producto, presione Enter/Return o haga clic en <span class="font-bold text-indigo-500">'Guardar Producto'</span> para agregarlo a la lista.
                                </p>
                            </div>

                            {{-- Order Summary --}}
                            <div class="flex justify-end border-t border-gray-100 dark:border-gray-800 px-6 py-5">
                                <div class="w-full sm:w-72 space-y-2">
                                    <h5 class="text-sm font-bold text-gray-700 dark:text-gray-300 mb-3">Resumen del Pedido</h5>
                                    <div class="flex justify-between items-center text-sm text-gray-500 dark:text-gray-400">
                                        <span>Sub Total</span>
                                        <span class="font-bold text-indigo-600 dark:text-indigo-400" x-text="currency(subtotal)"></span>
                                    </div>
                                    <div class="flex justify-between items-center text-sm text-gray-500 dark:text-gray-400">
                                        <span>ISV (15%)</span>
                                        <span class="font-bold text-indigo-600 dark:text-indigo-400" x-text="currency(vat)"></span>
                                    </div>
                                    <div class="flex justify-between items-center pt-3 border-t border-gray-200 dark:border-gray-700 mt-1">
                                        <span class="text-sm font-bold text-gray-800 dark:text-white">Total</span>
                                        <span class="text-xl font-black text-brand-600 dark:text-brand-400" x-text="currency(total)"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- Hidden inputs for Form Submit --}}
                            <template x-for="(product, idx) in products" :key="idx">
                                <div>
                                    <input type="hidden" :name="`special_items[${idx}][id]`" :value="product.id">
                                    <input type="hidden" :name="`special_items[${idx}][type]`" :value="product.type">
                                    <input type="hidden" :name="`special_items[${idx}][quantity]`" :value="product.quantity">
                                    <input type="hidden" :name="`special_items[${idx}][price]`" :value="product.price">
                                    <input type="hidden" :name="`special_items[${idx}][discount]`" :value="product.discount">
                                </div>
                            </template>
                        </div>
                    </div> {{-- Fin Flujo Venta Especial --}}

                    {{-- Panel de Acción --}}
                    <div
                        class="rounded-3xl bg-brand-600 max-w-6xl mx-auto p-8 shadow-2xl shadow-brand-600/30 text-white relative z-10 overflow-hidden group">
                        {{-- Animación de fondo --}}
                        <div
                            class="absolute -right-10 -bottom-10 h-40 w-40 rounded-full bg-white/10 blur-3xl transition-all duration-700 group-hover:scale-150">
                        </div>

                        <div class="relative z-10">
                            <h4 class="text-lg font-black uppercase tracking-widest mb-2">Finalizar Registro</h4>
                            <p class="text-xs text-brand-100 font-medium mb-6 leading-relaxed">
                                Verifique que la información sea correcta. 
                                <span x-show="saleType !== 'venta_especial'">
                                    Al guardar se iniciará el proceso de <span class="font-black underline decoration-brand-300">Seguimiento CRM</span>.
                                </span>
                                <span x-show="saleType === 'venta_especial'">
                                    Al guardar se registrará la operación y los artículos pasarán por el proceso de <span class="font-black underline decoration-brand-300">Caja de Venta</span>.
                                </span>
                            </p>

                            <button type="submit"
                                class="w-full flex items-center justify-center gap-3 rounded-xl bg-white px-6 py-4 text-xs font-black uppercase tracking-[0.2em] text-brand-700 shadow-xl transition-all hover:bg-brand-50 hover:shadow-2xl active:scale-95">
                                <span class="material-symbols-outlined text-xl">cloud_done</span>
                                Procesar Operación
                            </button>
                        </div>
                    </div> {{-- Fin Panel de Accion --}}
        </form>

        <!-- Camera Scanner Modal -->
        <div x-show="showScanner" style="display: none;"
            class="fixed inset-0 z-9999 flex items-center justify-center bg-black/80 px-4 py-6 backdrop-blur-sm"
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
            function salesCrm(config) {
                return {
                    // Configuración
                    saleType: 'venta',
                    amount: '{{ old('amount', '') }}',
                    immediatePayment: false,
                    requiresInvoice: false,
                    separateInvoiceFile: false,
                    startDate: '{{ old('start_date', now()->format('Y-m-d')) }}',
                    nextPaymentDate: '{{ old('next_payment_date', now()->format('Y-m-d')) }}',
                    selectedPlanMonths: 1,
                    billingDay: '{{ old('billing_day', '') }}',
                    invoiceDate: '{{ old('invoice_date', now()->format('Y-m-d')) }}',
                    periodStart: '{{ old('period_start', now()->format('Y-m-d')) }}',
                    periodEnd: '{{ old('period_end', now()->format('Y-m-d')) }}',
                    startDatePicker: null,
                    nextPaymentPicker: null,

                    // Comisiones
                    referredBy: '{{ old('referred_by', '') }}',
                    includesDomicile: false,
                    includesTransfer: false,

                    // Cliente
                    clientSearchInput: '',
                    clientSuggestions: [],
                    showClientDropdown: false,
                    isLoadingClients: false,
                    existingClientId: null,
                    accountType: 'misma_cuenta',
                    clientName: '{{ old('name', '') }}',
                    clientWhatsapp: '{{ old('whatsapp_number', '') }}',
                    clientPhone: '{{ old('phone', '') }}',
                    clientEmail: '{{ old('email', '') }}',
                    clientTaxId: '{{ old('tax_id', '') }}',

                    // Vehículo
                    plateInput: '{{ old('vehicle_plate', '') }}',
                    aliasInput: '{{ old('vehicle_alias', '') }}',
                    modelInput: '{{ old('vehicle_model', '') }}',
                    isLoadingPlate: false,
                    plateFound: false,
                    plateData: null,
                    plateMessage: null,

                    // GPS
                    gpsImeiInput: '',
                    isLoadingGps: false,
                    gpsData: null,
                    gpsMessage: null,
                    showGpsDropdown: false,
                    gpsSuggestions: [],

                    // SIM
                    simIccidInput: '',
                    simData: null,
                    isLoadingSim: false,
                    needsSim: false,
                    showSimDropdown: false,
                    simSuggestions: [],

                    // Materiales
                    selectedMaterials: [],

                    // Escáner de Cámara
                    html5QrcodeScanner: null,
                    showScanner: false,
                    isScannerStarting: false,
                    scannerTarget: null,

                    init() {
                        const oldSaleType = '{{ old('sale_type') }}';
                        if (oldSaleType) this.saleType = oldSaleType;

                        const oldClientId = '{{ old('existing_client_id') }}';
                        if (oldClientId) this.existingClientId = oldClientId;

                        const oldAccType = '{{ old('account_type') }}';
                        if (oldAccType) this.accountType = oldAccType;
                    },

                    async fetchClientSuggestions() {
                        if (this.clientSearchInput.length < 2) {
                            this.clientSuggestions = [];
                            this.showClientDropdown = false;
                            return;
                        }
                        this.isLoadingClients = true;
                        try {
                            const res = await fetch(
                                `${config.routes.clientAutocomplete}?q=${encodeURIComponent(this.clientSearchInput)}`);
                            this.clientSuggestions = await res.json();
                            this.showClientDropdown = true;
                        } catch (e) {
                            this.clientSuggestions = [];
                        } finally {
                            this.isLoadingClients = false;
                        }
                    },

                    selectClient(client) {
                        this.existingClientId = client.id;
                        this.clientName = client.name;
                        this.clientWhatsapp = client.whatsapp;
                        this.clientPhone = client.phone;
                        this.clientEmail = client.email;
                        this.clientTaxId = client.tax_id;
                        this.clientSearchInput = '';
                        this.showClientDropdown = false;
                        this.accountType = 'misma_cuenta';
                    },

                    calculateCommission() {
                        if (!this.referredBy) return 0;
                        let total = 0;
                        if (this.saleType === 'servicio') total += 200;
                        if (this.saleType === 'venta') total += 700; // 500 equipo + 200 servicio
                        if (this.includesDomicile) total += 300;
                        if (this.includesTransfer) total += 400;
                        return total;
                    },

                    commissionBreakdown() {
                        if (!this.referredBy) return '';
                        let parts = [];
                        if (this.saleType === 'servicio') parts.push('Servicio (200)');
                        if (this.saleType === 'venta') parts.push('Equipo (500) + Servicio (200)');
                        if (this.includesDomicile) parts.push('Domicilio (300)');
                        if (this.includesTransfer) parts.push('Traslado (400)');
                        return parts.join(' | ');
                    },

                    updateAmount(event) {
                        const select = event.target;
                        const opt = select.options[select.selectedIndex];
                        const price = opt.getAttribute('data-price');
                        const months = parseInt(opt.getAttribute('data-months') || 1, 10);
                        if (price) {
                            this.amount = price;
                        }
                        this.selectedPlanMonths = months;
                        this.recalculateNextPaymentDate();
                    },

                    recalculateNextPaymentDate() {
                        if (!this.startDate) return;
                        try {
                            const parts = this.startDate.split('-');
                            if (parts.length === 3) {
                                const year = parseInt(parts[0], 10);
                                const month = parseInt(parts[1], 10) - 1;
                                const day = parseInt(parts[2], 10);
                                const d = new Date(year, month, day);

                                d.setMonth(d.getMonth() + (this.selectedPlanMonths || 1));

                                if (this.billingDay && parseInt(this.billingDay, 10) >= 1 && parseInt(this.billingDay, 10) <= 31) {
                                    const targetDay = parseInt(this.billingDay, 10);
                                    const maxDay = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
                                    d.setDate(Math.min(targetDay, maxDay));
                                }

                                const y = d.getFullYear();
                                const m = String(d.getMonth() + 1).padStart(2, '0');
                                const dt = String(d.getDate()).padStart(2, '0');
                                this.nextPaymentDate = `${y}-${m}-${dt}`;
                                this.periodStart = this.startDate;
                                this.periodEnd = this.nextPaymentDate;

                                if (this.nextPaymentPicker) {
                                    this.nextPaymentPicker.setDate(this.nextPaymentDate);
                                }
                            }
                        } catch (e) {
                            console.error(e);
                        }
                    },

                    async searchPlate() {
                        if (this.plateInput.length < 3) return;

                        this.isLoadingPlate = true;
                        this.plateFound = false;
                        this.plateData = null;
                        this.plateMessage = null;

                        try {
                            const res = await fetch(
                                `${config.routes.plateSearch}?plate=${encodeURIComponent(this.plateInput)}`);
                            const data = await res.json();

                            if (data.found) {
                                this.plateFound = true;
                                this.plateData = data;

                                if (data.log && data.log.vehicle_model && !this.modelInput) {
                                    this.modelInput = data.log.vehicle_model;
                                }

                                if (data.gps && data.gps.vehicle_alias && !this.aliasInput) {
                                    this.aliasInput = data.gps.vehicle_alias;
                                } else if (data.log && data.log.vehicle_alias && !this.aliasInput) {
                                    this.aliasInput = data.log.vehicle_alias;
                                }

                                // Autocompletar GPS
                                if (data.gps && !this.gpsData) {
                                    this.gpsData = data.gps;
                                    this.gpsImeiInput = data.gps.imei;
                                } else if (data.log && data.log.imei && !this.gpsData) {
                                    this.gpsData = {
                                        id: null,
                                        imei: data.log.imei,
                                        iccid: 'N/A'
                                    };
                                    this.gpsImeiInput = data.log.imei;
                                }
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
                            const res = await fetch(
                                `${config.routes.gpsAutocomplete}?q=${encodeURIComponent(this.gpsImeiInput)}&type=${this.saleType}`
                                );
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
                        if (!this.gpsImeiInput) return;

                        this.isLoadingGps = true;
                        this.gpsMessage = null;
                        this.gpsData = null;
                        this.showGpsDropdown = false;

                        try {
                            const res = await fetch(
                                `${config.routes.gpsSearch}?imei=${encodeURIComponent(this.gpsImeiInput)}&type=${this.saleType}`
                                );
                            const data = await res.json();

                            if (!res.ok) {
                                this.gpsMessage = data.message;
                            } else {
                                this.gpsData = data.data;
                                this.gpsImeiInput = data.data.imei;
                                this.needsSim = data.needs_sim;

                                if (!this.needsSim) {
                                    this.simData = null;
                                    this.simIccidInput = '';
                                }
                            }
                        } catch (e) {
                            this.gpsMessage = 'Error de conexión al buscar el GPS.';
                        } finally {
                            this.isLoadingGps = false;
                        }
                    },

                    async fetchSimSuggestions() {
                        if (this.simIccidInput.length < 2) {
                            this.simSuggestions = [];
                            return;
                        }
                        this.isLoadingSim = true;
                        try {
                            const res = await fetch(
                                `${config.routes.simAutocomplete}?q=${encodeURIComponent(this.simIccidInput)}`);
                            this.simSuggestions = await res.json();
                            this.showSimDropdown = true;
                        } catch (e) {
                            this.simSuggestions = [];
                        } finally {
                            this.isLoadingSim = false;
                        }
                    },

                    selectSimSuggestion(iccid) {
                        this.simIccidInput = iccid;
                        this.showSimDropdown = false;
                        this.searchSim();
                    },

                    async searchSim() {
                        if (!this.simIccidInput) return;
                        this.isLoadingSim = true;
                        try {
                            const res = await fetch(
                                `${config.routes.simSearch}?iccid=${encodeURIComponent(this.simIccidInput)}`);
                            const data = await res.json();
                            if (res.ok) {
                                this.simData = data.data;
                                this.simIccidInput = data.data.iccid;
                            } else {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'SIM no disponible',
                                    text: data.message,
                                    confirmButtonColor: '#3b82f6',
                                    customClass: {
                                        popup: 'rounded-2xl'
                                    }
                                });
                            }
                        } catch (e) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Error al buscar la SIM.',
                                confirmButtonColor: '#3b82f6',
                                customClass: {
                                    popup: 'rounded-2xl'
                                }
                            });
                        } finally {
                            this.isLoadingSim = false;
                        }
                    },

                    addMaterial(materialId, target) {
                        if (!materialId) return;

                        // Buscar el elemento option dentro del select para obtener stock y nombre
                        const option = target.querySelector(`option[value="${materialId}"]`);
                        if (!option) return;

                        const name = option.getAttribute('data-name');
                        const stock = parseInt(option.getAttribute('data-stock') || 0);

                        if (this.selectedMaterials.some(m => m.id == materialId)) {
                            window.showToast('warning', 'Este material ya ha sido agregado.');
                            return;
                        }

                        if (stock <= 0) {
                            window.showToast('error', 'No hay stock disponible para este material.');
                            return;
                        }

                        this.selectedMaterials.push({
                            id: materialId,
                            name: name,
                            quantity: 1,
                            stock: stock
                        });
                    },

                    removeMaterial(index) {
                        this.selectedMaterials.splice(index, 1);
                    },

                    resetGps() {
                        this.gpsData = null;
                        this.gpsImeiInput = '';
                        this.gpsMessage = null;
                    },

                    async startScanner(target) {
                        this.scannerTarget = target;
                        this.showScanner = true;
                        this.isScannerStarting = true;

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
                                    // Ignorar errores de escaneo borroso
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
                                customClass: {
                                    popup: 'rounded-2xl'
                                }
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
                            this.gpsImeiInput = decodedText;
                            this.searchGps();
                        } else if (this.scannerTarget === 'sim') {
                            this.simIccidInput = decodedText;
                            this.searchSim();
                        }
                    }
                };
            }

            function invoiceProducts() {
                return {
                    products: [],
                    form: { selectedItemJson: "", id: null, type: "", categoryFilter: "", name: "", price: 0, quantity: 1, discount: 0, maxStock: 0 },
                    
                    updateFormFromSelection() {
                        if (!this.form.selectedItemJson) {
                            this.form.id = null;
                            this.form.type = "";
                            this.form.name = "";
                            this.form.price = 0;
                            return;
                        }
                        try {
                            const item = JSON.parse(this.form.selectedItemJson);
                            this.form.id = item.id;
                            this.form.type = item.type;
                            this.form.name = item.name;
                            this.form.price = parseFloat(item.price) || 0;
                            this.form.maxStock = parseInt(item.max_stock) || 0;
                            
                            // Forzar cantidad a 1 si el artículo no es un material (es único)
                            if (this.form.type !== 'material') {
                                this.form.quantity = 1;
                            }
                        } catch (e) {
                            console.error("Error parseando item", e);
                        }
                    },
                    
                    addProduct() {
                        if (!this.form.id || this.form.price < 0 || this.form.quantity <= 0) {
                            if (window.showToast) window.showToast('warning', 'Seleccione un artículo válido con precio mayor o igual a 0 y cantidad mayor a 0.');
                            return;
                        }
                        
                        // Validar duplicados para artículos únicos (GPS, SIM, Accesorios individualizados)
                        if (this.form.type !== 'material') {
                            const exists = this.products.find(p => p.id === this.form.id && p.type === this.form.type);
                            if (exists) {
                                if (window.showToast) window.showToast('warning', 'Este artículo ya fue agregado.');
                                return;
                            }
                            if (this.form.quantity > 1) {
                                if (window.showToast) window.showToast('warning', 'Los equipos y tarjetas SIM solo pueden agregarse con cantidad 1 por selección (son únicos).');
                                this.form.quantity = 1;
                            }
                        } else {
                            const addedQuantity = this.products
                                .filter(p => p.id === this.form.id && p.type === 'material')
                                .reduce((sum, p) => sum + p.quantity, 0);
                                
                            if ((this.form.quantity + addedQuantity) > this.form.maxStock) {
                                const remaining = Math.max(0, this.form.maxStock - addedQuantity);
                                if (window.showToast) {
                                    if (remaining > 0) {
                                        window.showToast('warning', `Stock insuficiente. Ya hay ${addedQuantity} en la lista. Puedes agregar máximo ${remaining} más.`);
                                        this.form.quantity = remaining;
                                    } else {
                                        window.showToast('warning', `Stock agotado. Has alcanzado el límite de ${this.form.maxStock} unidades.`);
                                    }
                                }
                                return;
                            }
                        }
                        
                        const discountAmount = this.form.price * this.form.quantity * (this.form.discount / 100);
                        const total = (this.form.price * this.form.quantity) - discountAmount;
                        
                        this.products.push({
                            id: this.form.id,
                            type: this.form.type,
                            name: this.form.name,
                            price: this.form.price,
                            quantity: this.form.quantity,
                            discount: this.form.discount,
                            total: total
                        });
                        
                        this.resetForm();
                    },
                    
                    resetForm() {
                        this.form = { selectedItemJson: "", id: null, type: "", name: "", price: 0, quantity: 1, discount: 0 };
                    },
                    
                    get subtotal() {
                        return this.products.reduce((sum, p) => sum + parseFloat(p.total), 0);
                    },
                    
                    get vat() {
                        return this.subtotal * 0.15; // 15% ISV (Ajustar si es diferente)
                    },
                    
                    get total() {
                        return this.subtotal + this.vat;
                    },
                    
                    currency(value) {
                        return 'L. ' + parseFloat(value).toFixed(2);
                    }
                };
            }
        </script>
        <style>
            .animate-fadeIn {
                animation: fadeIn 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            }

            @keyframes fadeIn {
                from {
                    opacity: 0;
                    transform: translateY(10px) scale(0.98);
                }

                to {
                    opacity: 1;
                    transform: translateY(0) scale(1);
                }
            }

            .animate-headShake {
                animation: headShake 1.2s infinite;
            }

            @keyframes headShake {
                0% {
                    transform: translateX(0);
                }

                6.5% {
                    transform: translateX(-6px) rotateY(-9deg);
                }

                18.5% {
                    transform: translateX(5px) rotateY(7deg);
                }

                31.5% {
                    transform: translateX(-3px) rotateY(-5deg);
                }

                43.5% {
                    transform: translateX(2px) rotateY(3deg);
                }

                50% {
                    transform: translateX(0);
                }
            }
        </style>
    @endpush
@endsection
