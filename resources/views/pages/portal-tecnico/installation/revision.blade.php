@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto w-full" x-data="revisionWizard()">
  <!-- Encabezado con Breadcrumb oficial de la plantilla -->
  <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <x-common.page-breadcrumb pageTitle="Acta de Revisión y Mantenimiento" />
    <a href="{{ route('tecnico-portal.index') }}"
       class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03] transition-colors">
      <span class="material-symbols-outlined text-[18px]">arrow_back</span>
      Volver
    </a>
  </div>

  <!-- Barra de Pasos / Progreso (Diseño oficial de la plantilla) -->
  <div class="mb-8 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
    <nav aria-label="Progress">
      <ol role="list" class="grid grid-cols-2 divide-y divide-gray-200 sm:grid-cols-4 sm:divide-y-0 sm:divide-x dark:divide-gray-800">
        <template x-for="(st, idx) in stepLabels" :key="idx">
          <li class="relative flex-1">
            <div @click="if (idx + 1 <= maxStepReached && documentId) { step = idx + 1; }"
                 :class="idx + 1 <= maxStepReached ? 'cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800/50' : 'cursor-default'"
                 class="flex items-center px-4 py-3.5 text-xs sm:text-sm font-medium w-full transition-colors">
              <!-- Completado -->
              <span x-show="step > idx + 1" class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-brand-500 text-white shadow-sm">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                </svg>
              </span>
              <!-- Actual -->
              <span x-show="step === idx + 1" class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full border-2 border-brand-500 bg-brand-50/50 text-brand-600 font-bold dark:bg-brand-500/10 dark:text-brand-400" x-text="'0' + (idx + 1)"></span>
              <!-- Futuro -->
              <span x-show="step < idx + 1" class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full border border-gray-300 bg-gray-50 text-gray-400 font-medium dark:border-gray-700 dark:bg-gray-800 dark:text-gray-500" x-text="'0' + (idx + 1)"></span>
              
              <div class="ml-3 truncate">
                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500" x-text="'Paso 0' + (idx + 1)"></p>
                <p class="truncate text-xs sm:text-sm font-semibold" :class="step === idx + 1 ? 'text-brand-600 dark:text-brand-400' : (step > idx + 1 ? 'text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-500')" x-text="st"></p>
              </div>
            </div>
          </li>
        </template>
      </ol>
    </nav>
  </div>

  <!-- PASO 1: UNIDAD Y CLIENTE -->
  <div x-show="step === 1" x-transition>
    <x-common.component-card title="1. Identificación de Unidad y Cliente" desc="Seleccione el cliente registrado y asigne la placa o unidad a revisar">
      <form @submit.prevent="submitStep($event, 1)">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
          <!-- Tipo de Cliente -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Tipo de Cliente <span class="text-error-500">*</span>
            </label>
            <div class="relative z-20 bg-transparent">
              <select name="client_type" x-model="clientType"
                      class="h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"
                      required>
                <option value="personal" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Personal</option>
                <option value="empresarial" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Empresarial</option>
                <option value="all" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Todos los Clientes</option>
              </select>
              <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
              </span>
            </div>
          </div>

          <!-- Cliente Existente -->
          <div>
            <label class="mb-1.5 flex items-center justify-between text-sm font-medium text-gray-700 dark:text-gray-400">
              <span>Cliente <span class="text-error-500">*</span></span>
              <span x-show="clients.length > 0" class="text-[11px] font-normal text-gray-500" x-text="clients.length + ' disponible' + (clients.length === 1 ? '' : 's')"></span>
            </label>
            <div class="relative z-20 bg-transparent">
              <select name="client_id" x-model="selectedClientId" @change="fetchClientUnits"
                      class="h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"
                      required>
                <option value="" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Seleccione un cliente...</option>
                <template x-for="c in clients" :key="c.id">
                  <option :value="c.id" x-text="c.name + (c.client_type ? ' [' + (c.client_type === 'empresarial' ? 'Empresa' : 'Personal') + ']' : '') + (c.phone ? ' ('+c.phone+')' : '')" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400"></option>
                </template>
              </select>
              <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
              </span>
            </div>
          </div>

          <!-- Placa o Alias de la Unidad (Select) -->
          <div class="sm:col-span-2">
            <label class="mb-1.5 flex items-center justify-between text-sm font-medium text-gray-700 dark:text-gray-400">
              <span>Placa o Alias de la Unidad <span class="text-error-500">*</span></span>
              <span x-show="clientUnits.length > 0" class="text-xs text-gray-500 font-normal" x-text="clientUnits.length + ' unidad' + (clientUnits.length === 1 ? '' : 'es') + ' registrada' + (clientUnits.length === 1 ? '' : 's')"></span>
            </label>

            <!-- Selector desplegable de Unidades -->
            <div class="relative z-20 bg-transparent">
              <select name="selected_unit_select" x-model="selectedUnitPlate" @change="onUnitSelect($event)"
                      class="h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:focus:border-brand-800"
                      :required="!isManualPlate && clientUnits.length > 0">
                <option value="" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400"
                        x-text="!selectedClientId ? 'Primero seleccione un cliente...' : (isLoadingUnits ? 'Cargando unidades del cliente...' : (clientUnits.length === 0 ? '-- Cliente sin unidades registradas --' : 'Seleccione una unidad (Placa / Alias)...'))">
                  Seleccione una unidad...
                </option>
                <template x-for="u in clientUnits" :key="u.document_plate">
                  <option :value="u.document_plate" 
                          x-text="u.document_plate + (u.document_name_alias_text && u.document_name_alias_text.toUpperCase() !== u.document_plate.toUpperCase() ? ' — Alias: ' + u.document_name_alias_text : '') + ((u.document_brand || u.document_model) ? ' (' + (u.document_brand ? u.document_brand + ' ' : '') + (u.document_model || '') + ')' : '')"
                          class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">
                  </option>
                </template>
                <option value="__manual__" class="text-brand-600 dark:bg-gray-900 dark:text-brand-400">+ Ingresar otra placa / unidad manualmente...</option>
              </select>
              <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
              </span>
            </div>

            <!-- Input manual de placa (si el cliente no tiene unidades previas o eligió __manual__) -->
            <div x-show="isManualPlate || (selectedClientId && clientUnits.length === 0 && !isLoadingUnits)"
                 class="relative mt-3">
              <span class="absolute top-1/2 left-0 -translate-y-1/2 border-r border-gray-200 px-3.5 py-3 text-gray-500 dark:border-gray-800 dark:text-gray-400">
                <span class="material-symbols-outlined text-[18px]">directions_car</span>
              </span>
              <input type="text" name="manual_plate_input" x-model="manualPlate"
                     placeholder="Escriba la placa del vehículo (ej. ABC1234)..."
                     class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pl-13 text-sm uppercase text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"
                     :required="isManualPlate || (selectedClientId && clientUnits.length === 0)">
            </div>

            <!-- Input hidden que envía el valor final de document_plate en el submit -->
            <input type="hidden" name="document_plate" :value="isManualPlate || (selectedClientId && clientUnits.length === 0) ? manualPlate.toUpperCase().trim() : selectedUnitPlate.toUpperCase().trim()">

            <!-- Estado de carga o sin unidades -->
            <div x-show="isLoadingUnits" class="mt-2 flex items-center gap-1.5 text-xs text-brand-500">
              <span class="material-symbols-outlined text-[14px] animate-spin">progress_activity</span>
              <span>Cargando unidades del cliente...</span>
            </div>
            <div x-show="selectedClientId && clientUnits.length === 0 && !isLoadingUnits" class="mt-2 text-xs text-amber-600 dark:text-amber-400 flex items-center gap-1">
              <span class="material-symbols-outlined text-[14px]">info</span>
              <span>Este cliente no tiene unidades previas registradas. Ingrese la placa y datos manualmente abajo.</span>
            </div>
          </div>

          <!-- Alias de la Unidad -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Alias o Nombre de la Unidad</label>
            <input type="text" name="document_name_alias_text" x-model="unitAlias" placeholder="Ej. T-34, Móvil 01, Camión Norte..."
                   class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
          </div>

          <!-- Datos Autocompletados o manuales -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Marca</label>
            <input type="text" name="document_brand" x-model="unitBrand" placeholder="Ej. Toyota, Nissan..."
                   class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Modelo</label>
            <input type="text" name="document_model" x-model="unitModel" placeholder="Ej. Hilux, Versa..."
                   class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Año</label>
            <input type="text" name="document_year" x-model="unitYear" placeholder="Ej. 2022"
                   class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
          </div>
          <div class="sm:col-span-2">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">IMEI Actual del GPS (Si se conoce)</label>
            <input type="text" name="current_imei" x-model="unitImei" placeholder="15 dígitos" maxlength="15"
                   class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
          </div>
        </div>

        <div class="mt-8 flex justify-end">
          <button type="submit"
                  class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-6 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 transition-colors"
                  :disabled="isLoading">
            <span x-show="!isLoading">Continuar al Diagnóstico</span>
            <span x-show="isLoading">Guardando...</span>
            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
          </button>
        </div>
      </form>
    </x-common.component-card>
  </div>

  <!-- PASO 2: MOTIVO Y DIAGNÓSTICO -->
  <div x-show="step === 2" x-transition style="display: none;">
    <x-common.component-card title="2. Motivo del Servicio y Diagnóstico Previo" desc="Indique la causa principal de la intervención técnica en campo">
      <form @submit.prevent="submitStep($event, 2)">
        <div class="space-y-6">
          <!-- Selección Visual de Categoría (Múltiple) -->
          <div>
            <div class="mb-2 flex items-center justify-between">
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">
                Seleccione el Tipo de Revisión <span class="text-error-500">*</span>
                <span class="text-xs font-normal text-gray-400 dark:text-gray-500 ml-1">(Puede seleccionar varios motivos)</span>
              </label>
              <span class="text-xs font-semibold text-brand-600 dark:text-brand-400"
                    x-show="selectedCategories.length > 0"
                    x-text="selectedCategories.length + ' motivo' + (selectedCategories.length === 1 ? '' : 's') + ' seleccionado' + (selectedCategories.length === 1 ? '' : 's')"></span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
              <template x-for="cat in categories" :key="cat.id">
                <div @click="toggleCategory(cat.id)"
                     :class="isCategorySelected(cat.id) ? 'border-brand-500 bg-brand-50/50 dark:bg-brand-500/10 ring-2 ring-brand-500/20' : 'border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 hover:border-gray-300 dark:hover:border-gray-700'"
                     class="cursor-pointer rounded-xl border p-4 shadow-theme-xs transition-all relative select-none">
                  <!-- Indicador de Selección -->
                  <div class="absolute top-3 right-3">
                    <div :class="isCategorySelected(cat.id) ? 'bg-brand-500 text-white' : 'border border-gray-300 dark:border-gray-600 bg-white/50 dark:bg-gray-800 text-transparent'"
                         class="flex h-5 w-5 items-center justify-center rounded-md transition-all shadow-xs">
                      <span class="material-symbols-outlined text-[15px]">check</span>
                    </div>
                  </div>
                  <div class="flex items-center gap-3 pr-6">
                    <div :class="isCategorySelected(cat.id) ? 'bg-brand-100 text-brand-600 dark:bg-brand-500/20 dark:text-brand-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'"
                         class="flex h-10 w-10 items-center justify-center rounded-lg transition-colors shrink-0">
                      <span class="material-symbols-outlined text-[22px]" x-text="cat.icon"></span>
                    </div>
                    <div>
                      <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90" x-text="cat.name"></h4>
                      <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5" x-text="cat.desc"></p>
                    </div>
                  </div>
                </div>
              </template>
            </div>
            <!-- Inputs hidden para enviar las categorías seleccionadas como array -->
            <template x-for="catId in selectedCategories" :key="catId">
              <input type="hidden" name="revision_category[]" :value="catId">
            </template>
            <p x-show="selectedCategories.length === 0" class="mt-2 text-xs text-error-500 flex items-center gap-1">
              <span class="material-symbols-outlined text-[14px]">error</span>
              Debe seleccionar al menos un tipo de revisión para continuar.
            </p>
          </div>

          <!-- Detalle si seleccionó categoría Sensores -->
          <div x-show="isCategorySelected('sensors')"
               class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-4 dark:border-indigo-900/40 dark:bg-indigo-950/20 space-y-3">
            <h4 class="text-sm font-semibold text-indigo-900 dark:text-indigo-300 flex items-center gap-2">
              <span class="material-symbols-outlined text-[18px]">sensors</span>
              Información del Sensor
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Tipo de Sensor <span class="text-error-500">*</span></label>
                <div class="relative z-20">
                  <select name="sensor_type" x-model="selectedSensorType"
                          class="h-11 w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                          :required="isCategorySelected('sensors')">
                    <option value="">Seleccione tipo de sensor...</option>
                    <option value="Sensor de Combustible (Varilla / BLE)">Sensor de Combustible (Varilla / BLE)</option>
                    <option value="Sensor de Temperatura">Sensor de Temperatura</option>
                    <option value="Sensor de Puerta (Magnético)">Sensor de Puerta (Magnético)</option>
                    <option value="Lector iButton / RFID (Conductor)">Lector iButton / RFID (Conductor)</option>
                    <option value="Sensor de Asiento / Presencia">Sensor de Asiento / Presencia</option>
                    <option value="Sensor de Desenganche / Quinta Rueda">Sensor de Desenganche / Quinta Rueda</option>
                    <option value="__other__">Otro sensor (Especificar)...</option>
                  </select>
                </div>
              </div>
              <div x-show="selectedSensorType === '__other__'">
                <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Especifique el Sensor <span class="text-error-500">*</span></label>
                <input type="text" name="sensor_type_custom" x-model="customSensorType"
                       placeholder="Ej. Sensor de presión de llantas..."
                       class="h-11 w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                       :required="isCategorySelected('sensors') && selectedSensorType === '__other__'">
              </div>
              <div :class="selectedSensorType === '__other__' ? 'sm:col-span-2' : ''">
                <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Serie o Modelo del Sensor (Opcional)</label>
                <input type="text" name="sensor_serial" x-model="sensorSerial"
                       placeholder="Ej. DUT-E / BLE-0492"
                       class="h-11 w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
              </div>
            </div>
          </div>

          <!-- Nuevo IMEI e ICCID si seleccionó Reemplazo de GPS -->
          <div x-show="isCategorySelected('device_replacement')"
               class="rounded-xl border border-amber-200 bg-amber-50/70 p-4 dark:border-amber-900/40 dark:bg-amber-950/20 space-y-3">
            <h4 class="text-sm font-semibold text-amber-900 dark:text-amber-300 flex items-center gap-2">
              <span class="material-symbols-outlined text-[18px]">swap_horiz</span>
              Datos del Nuevo Equipo Asignado
            </h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="mb-1.5 block text-xs font-medium text-amber-800 dark:text-amber-400">
                  IMEI del Nuevo GPS Asignado <span class="text-error-500">*</span>
                </label>
                <input type="text" name="new_imei" maxlength="15" minlength="15"
                       placeholder="Escriba los 15 dígitos del nuevo GPS"
                       class="h-11 w-full rounded-lg border border-amber-300 bg-white px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-amber-700 dark:bg-gray-900 dark:text-white"
                       :required="isCategorySelected('device_replacement')">
              </div>
              <div>
                <label class="mb-1.5 block text-xs font-medium text-amber-800 dark:text-amber-400">
                  ICCID de la Simcard (Con la que queda el GPS)
                </label>
                <input type="text" name="new_iccid" maxlength="20" x-model="newIccid"
                       placeholder="19-20 dígitos del ICCID"
                       class="h-11 w-full rounded-lg border border-amber-300 bg-white px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-amber-700 dark:bg-gray-900 dark:text-white">
              </div>
            </div>
            <p class="text-xs text-amber-700 dark:text-amber-300">Este dispositivo será activado y vinculado automáticamente a la unidad al finalizar.</p>
          </div>

          <!-- Diagnóstico / Causa Detectada -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Diagnóstico Técnico y Causa Encontrada <span class="text-error-500">*</span>
            </label>
            <textarea name="revision_diagnostic" rows="3"
                      placeholder="Describa el problema encontrado (ej. Cable del pulsador desconectado, equipo no reporta por falso contacto en arnés, GPS expuesto que requiere nueva reubicación...)"
                      class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"
                      required></textarea>
          </div>
        </div>

        <div class="mt-8 flex justify-between gap-3">
          <button type="button" @click="step = 1"
                  class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] transition-colors">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Regresar
          </button>
          <button type="submit"
                  class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-6 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 transition-colors"
                  :disabled="isLoading">
            <span x-show="!isLoading">Continuar a Evidencias</span>
            <span x-show="isLoading">Guardando...</span>
            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
          </button>
        </div>
      </form>
    </x-common.component-card>
  </div>

  <!-- PASO 3: EVIDENCIAS ESPECÍFICAS -->
  <div x-show="step === 3" x-transition style="display: none;">
    <x-common.component-card title="3. Evidencias Fotográficas" desc="Fotografías de respaldo de la intervención técnica realizada en el vehículo">
      <form @submit.prevent="submitStep($event, 3)">
        <div class="space-y-6">
          <!-- Evidencia General: Tablero y Kilometraje (Obligatorio) -->
          <div>
            <h4 class="mb-2 text-sm font-semibold text-gray-800 dark:text-white/90">
              1. Constancia de Tablero y Odómetro <span class="text-error-500">*</span>
            </h4>
            <x-forms.camera-upload name="photo_odometer" label="Foto Tablero / Odómetro (Kilometraje y estado del auto)" :required="true" />
          </div>

          <hr class="border-gray-100 dark:border-gray-800">

          <!-- Evidencia Dinámica según motivo(s) seleccionado(s) -->
          <div x-show="isCategorySelected('panic_button')">
            <h4 class="mb-2 text-sm font-semibold text-gray-800 dark:text-white/90">2. Evidencia de Botón de Pánico</h4>
            <x-forms.camera-upload name="photo_panic_button" label="Foto del Pulsador de Pánico Instalado" />
          </div>

          <div x-show="isCategorySelected('relocation')">
            <h4 class="mb-2 text-sm font-semibold text-gray-800 dark:text-white/90">2. Evidencia de Reubicación</h4>
            <x-forms.camera-upload name="photo_new_location" label="Foto del Nuevo Punto de Ocultamiento / Fijación" />
          </div>

          <!-- Reemplazo de GPS: Foto GPS Retirado + Foto GPS Nuevo + Foto ICCID Simcard -->
          <div x-show="isCategorySelected('device_replacement')" class="space-y-4">
            <h4 class="mb-2 text-sm font-semibold text-gray-800 dark:text-white/90">2. Evidencias de Reemplazo</h4>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <x-forms.camera-upload name="photo_old_device" label="Foto GPS Retirado (IMEI visible)" :required="true" />
              <x-forms.camera-upload name="photo_new_device" label="Foto Nuevo GPS Instalado" :required="true" />
              <x-forms.camera-upload name="photo_new_iccid" label="Foto ICCID Simcard (Con la que queda el GPS)" :required="true" />
            </div>
          </div>

          <!-- Sensores: Foto del Sensor + Foto Conexión / Calibración -->
          <div x-show="isCategorySelected('sensors')" class="space-y-4">
            <h4 class="mb-2 text-sm font-semibold text-gray-800 dark:text-white/90">2. Evidencias del Sensor</h4>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <x-forms.camera-upload name="photo_sensor_evidence" label="Foto Sensor Instalado / Revisado" :required="true" />
              <x-forms.camera-upload name="photo_sensor_extra" label="Foto Conexión / Calibración / Arnés" />
            </div>
          </div>

          <div x-show="isCategorySelected('engine_cut')">
            <h4 class="mb-2 text-sm font-semibold text-gray-800 dark:text-white/90">2. Evidencia de Paro de Motor</h4>
            <x-forms.camera-upload name="photo_cut_relay" label="Foto del Relé de Corte y Empalmes" />
          </div>

          <div x-show="isCategorySelected('configuration')">
            <h4 class="mb-2 text-sm font-semibold text-gray-800 dark:text-white/90">2. Evidencia de Configuración</h4>
            <x-forms.camera-upload name="photo_config_evidence" label="Captura de Pantalla / Foto de Respuesta de Comandos" />
          </div>

          <div x-show="isCategorySelected('general_maintenance')">
            <h4 class="mb-2 text-sm font-semibold text-gray-800 dark:text-white/90">2. Evidencia de Mantenimiento General</h4>
            <x-forms.camera-upload name="photo_extra" label="Foto de Antena / Arnés / Revisión" />
          </div>
        </div>

        <div class="mt-8 flex justify-between gap-3">
          <button type="button" @click="step = 2"
                  class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] transition-colors">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Regresar
          </button>
          <button type="submit"
                  class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-6 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 transition-colors"
                  :disabled="isLoading">
            <span x-show="!isLoading">Continuar a Conclusión</span>
            <span x-show="isLoading">Subiendo fotos...</span>
            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
          </button>
        </div>
      </form>
    </x-common.component-card>
  </div>

  <!-- PASO 4: SOLUCIÓN Y FINALIZACIÓN -->
  <div x-show="step === 4" x-transition style="display: none;">
    <x-common.component-card title="4. Solución Aplicada y Cierre del Servicio" desc="Describa el trabajo concluido y confirme las pruebas con monitoreo">
      <form @submit.prevent="submitStep($event, 4)">
        <div class="space-y-6">
          <!-- Solución realizada -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Solución Técnica Aplicada <span class="text-error-500">*</span>
            </label>
            <textarea name="revision_solution" rows="3"
                      placeholder="Describa el trabajo realizado (ej. Se reemplazó el pulsador y se validó alerta con cabina de monitoreo; se reubicó equipo bajo el tablero central bien asegurado; se configuró IP y tiempo de reporte en ignición...)"
                      class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"
                      required></textarea>
          </div>

          <!-- Observaciones adicionales -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Observaciones Generales o Recomendaciones al Cliente
            </label>
            <textarea name="document_observation_general" rows="2"
                      placeholder="Recomendaciones para el cliente o anotaciones para monitoreo..."
                      class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"></textarea>
          </div>

          <!-- Checkbox de confirmación de pruebas (Diseño oficial de template) -->
          <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-4 dark:border-gray-800 dark:bg-white/[0.02]">
            <label for="test_monitoreo" class="flex cursor-pointer items-start text-sm font-medium text-gray-700 select-none dark:text-gray-300">
              <input type="checkbox" id="test_monitoreo" name="test_monitoreo_passed" value="1"
                     class="mt-0.5 h-5 w-5 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900">
              <span class="ml-3 text-sm text-gray-700 dark:text-gray-300">
                Se realizaron pruebas satisfactorias de reporte, botón o comandos con la plataforma de monitoreo.
              </span>
            </label>
          </div>
        </div>

        <div class="mt-8 flex justify-between gap-3">
          <button type="button" @click="step = 3"
                  class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] transition-colors">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Regresar
          </button>
          <button type="submit"
                  class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-8 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-emerald-700 focus:outline-hidden focus:ring-3 focus:ring-emerald-500/10 transition-colors"
                  :disabled="isLoading">
            <span x-show="!isLoading">Finalizar Acta de Revisión</span>
            <span x-show="isLoading">Generando acta...</span>
            <span class="material-symbols-outlined text-[18px]">verified</span>
          </button>
        </div>
      </form>
    </x-common.component-card>
  </div>
</div>

<script>
function revisionWizard() {
    return {
        step: 1,
        maxStepReached: {{ isset($pendingRevision) ? 4 : 1 }},
        documentId: {{ isset($pendingRevision) ? $pendingRevision->id : 'null' }},
        isLoading: false,
        isLoadingUnits: false,
        stepLabels: ['Unidad & Cliente', 'Motivo & Diagnóstico', 'Evidencias', 'Solución & Cierre'],
        clientType: 'personal',
        clients: [],
        selectedClientId: '{{ isset($pendingRevision) ? $pendingRevision->client_id : "" }}',
        clientUnits: [],
        selectedUnitPlate: '{{ isset($pendingRevision) ? $pendingRevision->document_plate : "" }}',
        manualPlate: '{{ isset($pendingRevision) ? $pendingRevision->document_plate : "" }}',
        isManualPlate: false,
        unitAlias: '{{ isset($pendingRevision) ? $pendingRevision->document_name_alias_text : "" }}',
        unitBrand: '{{ isset($pendingRevision) ? $pendingRevision->document_brand : "" }}',
        unitModel: '{{ isset($pendingRevision) ? $pendingRevision->document_model : "" }}',
        unitYear: '{{ isset($pendingRevision) ? $pendingRevision->document_year : "" }}',
        unitImei: '{{ isset($pendingRevision) ? $pendingRevision->document_imei_written : "" }}',
        selectedCategories: @json(
            is_array($pendingRevision->revision_category ?? null) 
                ? $pendingRevision->revision_category 
                : ($pendingRevision->revision_category ?? null ? [$pendingRevision->revision_category] : ['panic_button'])
        ),
        selectedSensorType: '',
        customSensorType: '',
        sensorSerial: '',
        newIccid: '{{ isset($pendingRevision) ? $pendingRevision->document_iccid_written : "" }}',
        isCategorySelected(catId) {
            return Array.isArray(this.selectedCategories) && this.selectedCategories.includes(catId);
        },
        toggleCategory(catId) {
            if (!Array.isArray(this.selectedCategories)) {
                this.selectedCategories = [];
            }
            if (this.selectedCategories.includes(catId)) {
                this.selectedCategories = this.selectedCategories.filter(c => c !== catId);
            } else {
                this.selectedCategories.push(catId);
            }
        },
        categories: [
            { id: 'panic_button', name: 'Botón de Pánico', icon: 'emergency', desc: 'Falla o prueba de pulsador' },
            { id: 'relocation', name: 'Reubicación', icon: 'near_me', desc: 'Cambio de lugar del GPS' },
            { id: 'device_replacement', name: 'Cambio de GPS', icon: 'swap_horiz', desc: 'Reemplazo de equipo dañado' },
            { id: 'sensors', name: 'Sensores', icon: 'sensors', desc: 'Revisión, calibración o cambio de sensor' },
            { id: 'configuration', name: 'Reconfiguración', icon: 'settings_suggest', desc: 'IP, APN, comandos o firmware' },
            { id: 'engine_cut', name: 'Corte de Motor', icon: 'power_settings_new', desc: 'Relé, falso contacto o prueba' },
            { id: 'general_maintenance', name: 'Mantenimiento General', icon: 'health_and_safety', desc: 'Revisión preventiva completa' }
        ],
        init() {
            this.fetchClients();
            this.$watch('clientType', () => {
                this.selectedClientId = '';
                this.clientUnits = [];
                this.selectedUnitPlate = '';
                this.manualPlate = '';
                this.isManualPlate = false;
                this.unitAlias = '';
                this.unitBrand = '';
                this.unitModel = '';
                this.unitYear = '';
                this.unitImei = '';
                this.fetchClients();
            });
            this.$watch('selectedClientId', (newVal) => {
                this.clientUnits = [];
                this.selectedUnitPlate = '';
                this.manualPlate = '';
                this.isManualPlate = false;
                if (newVal) {
                    this.fetchClientUnits();
                }
            });
            if (this.selectedClientId) {
                this.fetchClientUnits();
            }
        },
        async fetchClients() {
            try {
                const res = await fetch(`{{ route("tecnico-portal.installation.clients-by-type") }}?type=${this.clientType}`);
                if (res.ok) {
                    this.clients = await res.json();
                }
            } catch (e) { console.error(e); }
        },
        async fetchClientUnits() {
            if (!this.selectedClientId) return;
            this.isLoadingUnits = true;
            try {
                const res = await fetch(`{{ route("tecnico-portal.installation.client-units") }}?client_id=${this.selectedClientId}`);
                if (res.ok) {
                    this.clientUnits = await res.json();
                    if (this.selectedUnitPlate) {
                        const existing = this.clientUnits.find(u => 
                            (u.document_plate || '').toUpperCase().trim() === this.selectedUnitPlate.toUpperCase().trim() ||
                            (u.document_name_alias_text || '').toUpperCase().trim() === this.selectedUnitPlate.toUpperCase().trim()
                        );
                        if (existing) {
                            this.applyUnit(existing);
                        }
                    }
                }
            } catch (e) { console.error(e); }
            finally {
                this.isLoadingUnits = false;
            }
        },
        onUnitSelect(event) {
            const val = event.target.value;
            if (val === '__manual__') {
                this.isManualPlate = true;
                this.manualPlate = '';
                this.unitAlias = '';
                this.unitBrand = '';
                this.unitModel = '';
                this.unitYear = '';
                this.unitImei = '';
                return;
            }
            this.isManualPlate = false;
            if (!val) {
                this.selectedUnitPlate = '';
                this.manualPlate = '';
                this.unitAlias = '';
                this.unitBrand = '';
                this.unitModel = '';
                this.unitYear = '';
                this.unitImei = '';
                return;
            }
            const unit = this.clientUnits.find(u => (u.document_plate || '').toUpperCase().trim() === val.toUpperCase().trim());
            if (unit) {
                this.applyUnit(unit);
            }
        },
        applyUnit(unit) {
            if (!unit) return;
            this.selectedUnitPlate = (unit.document_plate || '').toUpperCase().trim();
            this.manualPlate = this.selectedUnitPlate;
            this.isManualPlate = false;
            this.unitAlias = unit.document_name_alias_text || '';
            this.unitBrand = unit.document_brand || '';
            this.unitModel = unit.document_model || '';
            this.unitYear = unit.document_year || '';
            this.unitImei = unit.document_imei_written || '';
        },
        async submitStep(event, stepNumber) {
            this.isLoading = true;
            try {
                if (stepNumber === 2) {
                    if (!this.selectedCategories || this.selectedCategories.length === 0) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Atención',
                                text: 'Debe seleccionar al menos un tipo de revisión para continuar.'
                            });
                        } else {
                            alert('Debe seleccionar al menos un tipo de revisión para continuar.');
                        }
                        this.isLoading = false;
                        return;
                    }
                }

                let formData = new FormData(event.target);

                if (stepNumber === 2) {
                    formData.delete('revision_category[]');
                    formData.delete('revision_category');
                    this.selectedCategories.forEach(cat => {
                        formData.append('revision_category[]', cat);
                    });
                }

                let endpoint = '';
                
                if (stepNumber === 1) {
                    if (this.documentId) formData.append('document_id', this.documentId);
                    endpoint = '{{ route("tecnico-portal.installation.revision.step1") }}';
                } else {
                    const stepRoutes = {
                        2: '{{ route("tecnico-portal.installation.revision.step2", ["id" => ":id"]) }}',
                        3: '{{ route("tecnico-portal.installation.revision.step3", ["id" => ":id"]) }}',
                        4: '{{ route("tecnico-portal.installation.revision.step4", ["id" => ":id"]) }}',
                    };
                    endpoint = stepRoutes[stepNumber].replace(':id', this.documentId);
                }

                const res = await fetch(endpoint, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const data = await res.json();

                if (res.ok && data.success) {
                    if (stepNumber === 1) {
                        this.documentId = data.document_id;
                        this.step = 2;
                    } else if (stepNumber === 4) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Revisión Finalizada!',
                                text: 'El acta de revisión y mantenimiento se ha generado exitosamente.',
                                confirmButtonColor: '#3085d6',
                                confirmButtonText: 'Ver Acta'
                            }).then(() => { window.location.href = data.redirect; });
                        } else {
                            window.location.href = data.redirect;
                        }
                    } else {
                        this.step++;
                    }
                    if (this.step > this.maxStepReached) {
                        this.maxStepReached = this.step;
                    }
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    console.error('Validation error in step ' + stepNumber, data);
                    let errMsg = data?.message || 'Error en los datos';
                    if (data?.errors) {
                        errMsg += '\n' + Object.values(data.errors).flat().join('\n');
                    }
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: 'Error en Paso ' + stepNumber, text: errMsg });
                    } else {
                        alert(errMsg);
                    }
                }
            } catch (e) {
                console.error(e);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Error de Red', text: 'Ocurrió un error al enviar la información.' });
                } else {
                    alert('Error de conexión.');
                }
            } finally {
                this.isLoading = false;
            }
        }
    };
}
</script>
@endsection
