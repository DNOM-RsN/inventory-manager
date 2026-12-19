@extends('layouts.app')

@section('content')
    <div class="max-w-5xl mx-auto w-full">
        <div class="space-y-6" x-data="installationWizard()">
            <!-- Alerta de Éxito -->
            <div x-show="successMessage" x-transition.opacity.duration.500ms style="display: none;" class="mb-4">
                <div
                    class="rounded-xl border border-success-500 bg-success-50 p-4 dark:border-success-500/30 dark:bg-success-500/15">
                    <div class="flex items-start gap-3">
                        <div class="-mt-0.5 text-success-500">
                            <svg class="fill-current" width="24" height="24" viewBox="0 0 24 24" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd"
                                    d="M3.70186 12.0001C3.70186 7.41711 7.41711 3.70186 12.0001 3.70186C16.5831 3.70186 20.2984 7.41711 20.2984 12.0001C20.2984 16.5831 16.5831 20.2984 12.0001 20.2984C7.41711 20.2984 3.70186 16.5831 3.70186 12.0001ZM12.0001 1.90186C6.423 1.90186 1.90186 6.423 1.90186 12.0001C1.90186 17.5772 6.423 22.0984 12.0001 22.0984C17.5772 22.0984 22.0984 17.5772 22.0984 12.0001C22.0984 6.423 17.5772 1.90186 12.0001 1.90186ZM15.6197 10.7395C15.9712 10.388 15.9712 9.81819 15.6197 9.46672C15.2683 9.11525 14.6984 9.11525 14.347 9.46672L11.1894 12.6243L9.6533 11.0883C9.30183 10.7368 8.73198 10.7368 8.38051 11.0883C8.02904 11.4397 8.02904 12.0096 8.38051 12.3611L10.553 14.5335C10.7217 14.7023 10.9507 14.7971 11.1894 14.7971C11.428 14.7971 11.657 14.7023 11.8257 14.5335L15.6197 10.7395Z"
                                    fill=""></path>
                            </svg>
                        </div>
                        <div>
                            <h4 class="mb-1 text-sm font-semibold text-gray-800 dark:text-white/90" x-text="successTitle">
                            </h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400" x-text="successText"></p>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Barra de Progreso (Tailwind UI Arrow Style) -->
            <div
                class="mb-8 overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                <nav aria-label="Progress">
                    <ol role="list"
                        class="flex overflow-x-auto divide-x divide-gray-200 dark:divide-gray-800 custom-scrollbar">
                        <template x-for="i in 11" :key="i">
                            <li class="relative flex-1 shrink-0" style="min-width: 140px;">
                                <a href="javascript:void(0)"
                                    @click="goToStep(i)"
                                    :class="i <= maxStepReached ? 'cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800/50' : 'cursor-default opacity-60'"
                                    class="group flex items-center w-full focus:outline-none transition-colors">
                                    <span class="px-5 py-4 flex items-center text-sm font-medium w-full">
                                        <!-- Completed Step -->
                                        <span x-show="i < step" style="display: none;"
                                            class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-brand-500 transition-colors">
                                            <svg class="h-5 w-5 text-white" viewBox="0 0 20 20" fill="currentColor"
                                                aria-hidden="true">
                                                <path fill-rule="evenodd"
                                                    d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z"
                                                    clip-rule="evenodd" />
                                            </svg>
                                        </span>
                                        <!-- Current Step -->
                                        <span x-show="i === step" style="display: none;"
                                            class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full border-2 border-brand-500">
                                            <span class="text-gray-800 dark:text-white font-medium"
                                                x-text="i < 10 ? '0' + i : i"></span>
                                        </span>
                                        <!-- Upcoming Step -->
                                        <span x-show="i > step" style="display: none;"
                                            class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full border-2 border-gray-300 dark:border-gray-700">
                                            <span class="text-gray-400 dark:text-gray-500 font-medium"
                                                x-text="i < 10 ? '0' + i : i"></span>
                                        </span>

                                        <span class="ml-3 text-sm font-medium whitespace-nowrap"
                                            :class="i === step ? 'text-brand-500' : (i < step ?
                                                'text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400'
                                                )">
                                            Paso <span x-text="i"></span>
                                        </span>
                                    </span>
                                    <!-- Arrow Separator -->
                                    <div x-show="i !== 20" style="display: none;"
                                        class="absolute top-0 right-0 h-full w-5 hidden md:block" aria-hidden="true">
                                        <svg class="h-full w-full text-gray-200 dark:text-gray-800" viewBox="0 0 22 80"
                                            fill="none" preserveAspectRatio="none">
                                            <path d="M0 -2L20 40L0 82" vector-effect="non-scaling-stroke"
                                                stroke="currentcolor" stroke-linejoin="round" />
                                        </svg>
                                    </div>
                                </a>
                            </li>
                        </template>
                    </ol>
                </nav>
            </div>

            <!-- Modal Esperando Autorización -->
            <div x-show="isAwaitingAuth" x-transition style="display: none;"
                class="mb-8 rounded-2xl border border-amber-200 bg-amber-50 p-6 dark:border-amber-500/30 dark:bg-amber-500/10">
                <div class="flex flex-col items-center justify-center text-center space-y-4">
                    <div class="animate-spin text-amber-500 h-12 w-12 flex items-center justify-center">
                        <span class="material-symbols-outlined text-[48px]">sync</span>
                    </div>
                    <h3 class="text-xl font-bold text-amber-800 dark:text-amber-400">⏳ Pendiente de Autorización</h3>
                    <p class="text-amber-700 dark:text-amber-300 max-w-md">
                        Este dispositivo pertenece al inventario interno. Se ha enviado una solicitud al área de monitoreo
                        para autorizar su uso.
                    </p>
                    <p class="text-sm font-medium text-amber-600 dark:text-amber-400/80">
                        Por favor espera la confirmación antes de continuar...
                    </p>
                </div>
            </div>

            <!-- PASO 1 -->
            <div x-show="step === 1 && !isAwaitingAuth" x-transition style="display: none;">
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                    <div class="px-5 py-4 sm:px-6 sm:py-5">
                        <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                            1. Datos del Cliente
                        </h3>
                    </div>
                    <div class="space-y-6 border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
                        <form @submit.prevent="submitStep($event, 1)">
                            <div class="-mx-2.5 flex flex-wrap gap-y-5">
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipo de
                                        Trabajo <span class="text-red-500">*</span></label>
                                    <select name="document_work_type" x-model="workType" @change="handleWorkTypeChange"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        required>
                                        <option value="new_installation"
                                            {{ isset($pendingInstallation) && $pendingInstallation->document_work_type === 'new_installation' ? 'selected' : '' }}>
                                            Nueva Instalación</option>
                                        <option value="migration"
                                            {{ isset($pendingInstallation) && $pendingInstallation->document_work_type === 'migration' ? 'selected' : '' }}>
                                            Migración</option>
                                        <option value="sensores"
                                            {{ isset($pendingInstallation) && $pendingInstallation->document_work_type === 'sensores' ? 'selected' : '' }}>
                                            Sensores</option>
                                    </select>
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2" x-show="workType !== 'sensores'">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Alias /
                                        Nombre del Acta <span class="text-red-500">*</span></label>
                                    <input type="text" name="document_name_alias_text"
                                        placeholder="Alias / Nombre del Acta"
                                        value="{{ isset($pendingInstallation) ? $pendingInstallation->document_name_alias_text : '' }}"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                                        :required="workType !== 'sensores'">
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2" x-show="workType !== 'sensores'">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Placa
                                        del Vehículo <span class="text-red-500"
                                            x-show="workType !== 'sensores'">*</span></label>
                                    <input type="text" name="document_plate" placeholder="Placa del Vehículo"
                                        value="{{ isset($pendingInstallation) ? $pendingInstallation->document_plate : '' }}"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        :required="workType !== 'sensores'">
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2" x-show="workType !== 'sensores'">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipo
                                        de Vehículo (Ej. Sedán, SUV) <span class="text-red-500"
                                            x-show="workType !== 'sensores'">*</span></label>
                                    <input type="text" name="document_type" placeholder="Tipo de Vehículo"
                                        value="{{ isset($pendingInstallation) ? $pendingInstallation->document_type : '' }}"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        :required="workType !== 'sensores'">
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2" x-show="workType !== 'sensores'">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Marca
                                        <span class="text-red-500" x-show="workType !== 'sensores'">*</span></label>
                                    <input type="text" name="document_brand" placeholder="Marca"
                                        value="{{ isset($pendingInstallation) ? $pendingInstallation->document_brand : '' }}"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        :required="workType !== 'sensores'">
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2" x-show="workType !== 'sensores'">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Modelo
                                        <span class="text-red-500" x-show="workType !== 'sensores'">*</span></label>
                                    <input type="text" name="document_model" placeholder="Modelo"
                                        value="{{ isset($pendingInstallation) ? $pendingInstallation->document_model : '' }}"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        :required="workType !== 'sensores'">
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2" x-show="workType !== 'sensores'">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Año
                                        <span class="text-red-500" x-show="workType !== 'sensores'">*</span></label>
                                    <input type="text" name="document_year" placeholder="Año"
                                        value="{{ isset($pendingInstallation) ? $pendingInstallation->document_year : '' }}"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        :required="workType !== 'sensores'">
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2" x-show="workType !== 'sensores'">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipo
                                        de Dispositivo <span class="text-red-500">*</span></label>
                                    <select name="document_device_type"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        :required="workType !== 'sensores'">
                                        <option value="">Seleccione tipo...</option>
                                        <option value="TELTONIKA"
                                            {{ isset($pendingInstallation) && $pendingInstallation->document_device_type === 'TELTONIKA' ? 'selected' : '' }}>
                                            TELTONIKA</option>
                                        <option value="RUPTELA"
                                            {{ isset($pendingInstallation) && $pendingInstallation->document_device_type === 'RUPTELA' ? 'selected' : '' }}>
                                            RUPTELA</option>
                                        <option value="MEITRAC"
                                            {{ isset($pendingInstallation) && $pendingInstallation->document_device_type === 'MEITRAC' ? 'selected' : '' }}>
                                            MEITRAC</option>
                                        <option value="AST"
                                            {{ isset($pendingInstallation) && $pendingInstallation->document_device_type === 'AST' ? 'selected' : '' }}>
                                            AST</option>
                                    </select>
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2" x-show="workType !== 'sensores'">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Modelo
                                        de Dispositivo <span class="text-red-500">*</span></label>
                                    <input type="text" name="document_device_model"
                                        placeholder="Modelo de Dispositivo"
                                        value="{{ isset($pendingInstallation) ? $pendingInstallation->document_device_model : '' }}"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        :required="workType !== 'sensores'">
                                </div>

                                <div class="w-full px-2.5">
                                    <hr class="border-gray-200 dark:border-gray-800 my-2">
                                </div>

                                <!-- Tipo de Cliente -->
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipo
                                        de Cliente <span class="text-red-500">*</span></label>
                                    <select name="client_type" x-model="clientType"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        required>
                                        <option value="personal"
                                            {{ isset($pendingInstallation) && ($pendingInstallation->client_type === 'personal' || ($pendingInstallation->client && $pendingInstallation->client->client_type === 'personal')) ? 'selected' : '' }}>
                                            Personal</option>
                                        <option value="empresarial"
                                            {{ isset($pendingInstallation) && ($pendingInstallation->client_type === 'empresarial' || ($pendingInstallation->client && $pendingInstallation->client->client_type === 'empresarial')) ? 'selected' : '' }}>
                                            Empresarial</option>
                                        <option value="all">Todos los Clientes</option>
                                    </select>
                                </div>

                                <!-- Toggle Nuevo Cliente -->
                                <div class="w-full px-2.5 xl:w-1/2 flex items-end pb-1">
                                    <label
                                        class="flex cursor-pointer select-none items-center gap-3 p-2 border border-gray-200 rounded-lg dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors w-full h-11">
                                        <div class="relative">
                                            <input type="checkbox" name="is_new_client" value="1" class="sr-only"
                                                x-model="isNewClient" />
                                            <div class="block h-6 w-11 rounded-full"
                                                :class="isNewClient ? 'bg-brand-500 dark:bg-brand-500' :
                                                    'bg-gray-200 dark:bg-white/10'">
                                            </div>
                                            <div :class="isNewClient ? 'translate-x-full' : 'translate-x-0'"
                                                class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200 ease-in-out">
                                            </div>
                                        </div>
                                        <div>
                                            <span class="block text-sm font-medium text-gray-900 dark:text-white">Nuevo
                                                Cliente</span>
                                        </div>
                                    </label>
                                </div>

                                <div class="w-full px-2.5 xl:w-1/2" x-show="!isNewClient">
                                    <label
                                        class="mb-1.5 flex items-center justify-between text-sm font-medium text-gray-700 dark:text-gray-400">
                                        <span>Seleccionar Cliente Existente <span class="text-red-500">*</span></span>
                                        <span x-show="clients.length > 0" class="text-[11px] font-normal text-gray-500" x-text="clients.length + ' disponible' + (clients.length === 1 ? '' : 's')"></span>
                                    </label>
                                    <select name="client_id" x-model="selectedClientId" @change="fetchClientUnits"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        :required="!isNewClient">
                                        <option value="">Seleccione un cliente...</option>
                                        <template x-for="c in clients" :key="c.id">
                                            <option :value="c.id"
                                                x-text="c.name + (c.client_type ? ' [' + (c.client_type === 'empresarial' ? 'Empresa' : 'Personal') + ']' : '') + (c.phone ? ' ('+c.phone+')' : '')"></option>
                                        </template>
                                    </select>
                                </div>

                                <!-- Seleccionar Unidad (Sólo para Sensores) -->
                                <div class="w-full px-2.5 xl:w-1/2" x-show="workType === 'sensores'"
                                    style="display: none;">
                                    <label
                                        class="mb-1.5 flex items-center justify-between text-sm font-medium text-gray-700 dark:text-gray-400">
                                        <span>Placa o Alias de la Unidad <span class="text-red-500">*</span></span>
                                        <span x-show="clientUnits.length > 0" class="text-xs text-gray-500 font-normal"
                                            x-text="clientUnits.length + ' unidad' + (clientUnits.length === 1 ? '' : 'es')"></span>
                                    </label>
                                    <div class="relative z-20 bg-transparent">
                                        <select name="selected_unit_select" x-model="selectedUnitPlate"
                                            @change="selectUnit($event)"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                            :required="workType === 'sensores'">
                                            <option value="" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400"
                                                x-text="!selectedClientId ? 'Primero seleccione un cliente...' : (clientUnits.length === 0 ? '-- Sin unidades registradas --' : 'Seleccione una unidad (Placa / Alias)...')">
                                                Seleccione una unidad...
                                            </option>
                                            <template x-for="u in clientUnits" :key="u.document_plate">
                                                <option :value="u.document_plate"
                                                    x-text="u.document_plate + (u.document_name_alias_text && u.document_name_alias_text.toUpperCase() !== u.document_plate.toUpperCase() ? ' — Alias: ' + u.document_name_alias_text : '') + ((u.document_brand || u.document_model) ? ' (' + (u.document_brand ? u.document_brand + ' ' : '') + (u.document_model || '') + ')' : '')"
                                                    class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">
                                                </option>
                                            </template>
                                        </select>
                                        <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                                            <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </span>
                                    </div>
                                </div>

                                <div class="w-full px-2.5 xl:w-1/2" x-show="isNewClient && workType !== 'sensores'"
                                    style="display: none;">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nombre
                                        del Cliente Nuevo <span class="text-red-500">*</span></label>
                                    <input type="text" name="client_name" placeholder="Nombre del Cliente Nuevo"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                                        :required="isNewClient && workType !== 'sensores'">
                                </div>

                                <div class="w-full px-2.5">
                                    <hr class="border-gray-200 dark:border-gray-800 my-2">
                                </div>

                                <div class="w-full px-2.5" x-show="workType !== 'sensores'">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">IMEI
                                        del Dispositivo (Opcional, obligatorio para Empresarial con inventario
                                        interno)</label>
                                    <input type="text" name="document_imei_written" @blur="checkImei" maxlength="15"
                                        minlength="15" pattern="\d{15}"
                                        oninput="this.value=this.value.replace(/[^0-9]/g,'');"
                                        value="{{ isset($pendingInstallation) ? $pendingInstallation->document_imei_written : '' }}"
                                        placeholder="Escriba los 15 dígitos del IMEI"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">

                                    <!-- Alerta de Estado del IMEI -->
                                    <div x-show="imeiStatus !== null" class="mt-2 text-sm" style="display: none;">
                                        <template x-if="imeiStatus && imeiStatus.in_inventory">
                                            <div
                                                class="flex items-center gap-2 text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-500/10 p-2 rounded-lg border border-amber-200 dark:border-amber-500/30">
                                                <span class="material-symbols-outlined text-[18px]">inventory_2</span>
                                                <span>Dispositivo en Inventario Interno.
                                                    <template x-if="clientType === 'empresarial'">
                                                        <b>Requerirá autorización de monitoreo.</b>
                                                    </template>
                                                </span>
                                            </div>
                                        </template>
                                        <template x-if="imeiStatus && !imeiStatus.in_inventory">
                                            <div
                                                class="flex items-center gap-2 text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-800/50 p-2 rounded-lg border border-gray-200 dark:border-gray-700">
                                                <span class="material-symbols-outlined text-[18px]">public</span>
                                                <span>Dispositivo Externo (No en inventario).</span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                                <div class="w-full px-2.5 mt-2">
                                    <button type="submit"
                                        class="bg-brand-500 hover:bg-brand-600 w-full rounded-lg p-3 text-sm font-medium text-white transition-colors flex justify-center items-center"
                                        :disabled="isLoading">
                                        <span x-show="!isLoading">Guardar y Siguiente</span>
                                        <span x-show="isLoading">Guardando...</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- PASO 2 -->
            <div x-show="step === 2" x-transition style="display: none;">
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                    <div class="px-5 py-4 sm:px-6 sm:py-5">
                        <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                            2. Dispositivos (IMEI e ICCID)
                        </h3>
                    </div>
                    <div class="space-y-6 border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
                        <form @submit.prevent="submitStep($event, 2)">
                            <div class="-mx-2.5 flex flex-wrap gap-y-5">
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <x-forms.camera-upload name="document_imeigps" label="Foto IMEI GPS" :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_imeigps ? media_url($pendingInstallation->document_imeigps) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <x-forms.camera-upload name="document_iccid" label="Foto ICCID (Simcard)"
                                        :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_iccid ? media_url($pendingInstallation->document_iccid) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 flex gap-3">
                                    <button type="button" @click="goBack()"
                                        class="bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 w-1/3 rounded-lg p-3 text-sm font-medium transition-colors">
                                        Regresar
                                    </button>
                                    <button type="submit"
                                        class="bg-brand-500 hover:bg-brand-600 w-2/3 rounded-lg p-3 text-sm font-medium text-white transition-colors flex justify-center items-center"
                                        :disabled="isLoading">
                                        <span x-show="!isLoading">Guardar y Siguiente</span>
                                        <span x-show="isLoading">Guardando...</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- PASO 3 -->
            <div x-show="step === 3" x-transition style="display: none;">
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                    <div class="px-5 py-4 sm:px-6 sm:py-5">
                        <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                            3. Alias / Económico
                        </h3>
                    </div>
                    <div class="space-y-6 border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
                        <form @submit.prevent="submitStep($event, 3)">
                            <div class="-mx-2.5 flex flex-wrap gap-y-5">
                                <div class="w-full px-2.5">
                                    <x-forms.camera-upload name="document_alias_photo" label="Foto Alias / Económico"
                                        :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_alias ? media_url($pendingInstallation->document_alias) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 flex gap-3">
                                    <button type="button" @click="goBack()"
                                        class="bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 w-1/3 rounded-lg p-3 text-sm font-medium transition-colors">
                                        Regresar
                                    </button>
                                    <button type="submit"
                                        class="bg-brand-500 hover:bg-brand-600 w-2/3 rounded-lg p-3 text-sm font-medium text-white transition-colors flex justify-center items-center"
                                        :disabled="isLoading">
                                        <span x-show="!isLoading">Guardar y Siguiente</span>
                                        <span x-show="isLoading">Guardando...</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- PASO 4 -->
            <div x-show="step === 4" x-transition style="display: none;">
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                    <div class="px-5 py-4 sm:px-6 sm:py-5">
                        <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                            4. Fotos Exteriores Unificadas
                        </h3>
                    </div>
                    <div class="space-y-6 border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
                        <form @submit.prevent="submitStep($event, 4)">
                            <div class="-mx-2.5 flex flex-wrap gap-y-5">
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <x-forms.camera-upload name="document_vehicle_front" label="Foto Frontal del Vehículo"
                                        :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_vehicle_front ? media_url($pendingInstallation->document_vehicle_front) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <x-forms.camera-upload name="document_vehicle_rear" label="Foto Trasera del Vehículo"
                                        :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_vehicle_rear ? media_url($pendingInstallation->document_vehicle_rear) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <x-forms.camera-upload name="document_vehicle_right" label="Foto Lateral Derecha"
                                        :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_vehicle_right ? media_url($pendingInstallation->document_vehicle_right) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <x-forms.camera-upload name="document_vehicle_left" label="Foto Lateral Izquierda"
                                        :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_vehicle_left ? media_url($pendingInstallation->document_vehicle_left) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <x-forms.camera-upload name="document_plate_photo" label="Foto Placa del Vehículo"
                                        :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_plate_photo ? media_url($pendingInstallation->document_plate_photo) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 flex gap-3 mt-4">
                                    <button type="button" @click="goBack()"
                                        class="bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 w-1/3 rounded-lg p-3 text-sm font-medium transition-colors">
                                        Regresar
                                    </button>
                                    <button type="submit"
                                        class="bg-brand-500 hover:bg-brand-600 w-2/3 rounded-lg p-3 text-sm font-medium text-white transition-colors flex justify-center items-center"
                                        :disabled="isLoading">
                                        <span x-show="!isLoading">Guardar y Siguiente</span>
                                        <span x-show="isLoading">Guardando...</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- PASO 5 -->
            <div x-show="step === 5" x-transition style="display: none;">
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                    <div class="px-5 py-4 sm:px-6 sm:py-5">
                        <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                            5. Número de Chasis (VIN)
                        </h3>
                    </div>
                    <div class="space-y-6 border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
                        <form @submit.prevent="submitStep($event, 5)">
                            <div class="-mx-2.5 flex flex-wrap gap-y-5">
                                <div class="w-full px-2.5">
                                    <x-forms.camera-upload name="document_vin_photo" label="Foto Número de Chasis (VIN)"
                                        :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_vin ? media_url($pendingInstallation->document_vin) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 flex gap-3">
                                    <button type="button" @click="goBack()"
                                        class="bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 w-1/3 rounded-lg p-3 text-sm font-medium transition-colors">
                                        Regresar
                                    </button>
                                    <button type="submit"
                                        class="bg-brand-500 hover:bg-brand-600 w-2/3 rounded-lg p-3 text-sm font-medium text-white transition-colors flex justify-center items-center"
                                        :disabled="isLoading">
                                        <span x-show="!isLoading">Guardar y Siguiente</span>
                                        <span x-show="isLoading">Guardando...</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- PASO 6 -->
            <div x-show="step === 6" x-transition style="display: none;">
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                    <div class="px-5 py-4 sm:px-6 sm:py-5">
                        <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                            6. Foto Cabina
                        </h3>
                    </div>
                    <div class="space-y-6 border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
                        <form @submit.prevent="submitStep($event, 6)">
                            <div class="-mx-2.5 flex flex-wrap gap-y-5">
                                <div class="w-full px-2.5">
                                    <x-forms.camera-upload name="document_vehicle_cabin" label="Foto Cabina"
                                        :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_vehicle_cabin ? media_url($pendingInstallation->document_vehicle_cabin) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 flex gap-3">
                                    <button type="button" @click="goBack()"
                                        class="bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 w-1/3 rounded-lg p-3 text-sm font-medium transition-colors">
                                        Regresar
                                    </button>
                                    <button type="submit"
                                        class="bg-brand-500 hover:bg-brand-600 w-2/3 rounded-lg p-3 text-sm font-medium text-white transition-colors flex justify-center items-center"
                                        :disabled="isLoading">
                                        <span x-show="!isLoading">Guardar y Siguiente</span>
                                        <span x-show="isLoading">Guardando...</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- PASO 7 -->
            <div x-show="step === 7" x-transition style="display: none;">
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                    <div class="px-5 py-4 sm:px-6 sm:py-5">
                        <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                            7. Foto Tablero (Tacómetro) y Estado
                        </h3>
                    </div>
                    <div class="space-y-6 border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
                        <form @submit.prevent="submitStep($event, 7)">
                            <div class="-mx-2.5 flex flex-wrap gap-y-5">
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Estado
                                        del Tacómetro <span class="text-red-500">*</span></label>
                                    <select name="document_status_tachometer"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        required>
                                        <option value="functional"
                                            {{ isset($pendingInstallation) && $pendingInstallation->document_status_tachometer === 'functional' ? 'selected' : '' }}>
                                            Funcional</option>
                                        <option value="notfunctional"
                                            {{ isset($pendingInstallation) && $pendingInstallation->document_status_tachometer === 'notfunctional' ? 'selected' : '' }}>
                                            No Funcional</option>
                                    </select>
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <x-forms.camera-upload name="document_vehicle_tachometer"
                                        label="Foto Tablero (Tacómetro)" :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_vehicle_tachometer ? media_url($pendingInstallation->document_vehicle_tachometer) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 flex gap-3">
                                    <button type="button" @click="goBack()"
                                        class="bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 w-1/3 rounded-lg p-3 text-sm font-medium transition-colors">
                                        Regresar
                                    </button>
                                    <button type="submit"
                                        class="bg-brand-500 hover:bg-brand-600 w-2/3 rounded-lg p-3 text-sm font-medium text-white transition-colors flex justify-center items-center"
                                        :disabled="isLoading">
                                        <span x-show="!isLoading">Guardar y Siguiente</span>
                                        <span x-show="isLoading">Guardando...</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- PASO 8 -->
            <div x-show="step === 8" x-transition style="display: none;">
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                    <div class="px-5 py-4 sm:px-6 sm:py-5">
                        <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                            8. Corte de motor
                        </h3>
                    </div>
                    <div class="space-y-6 border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
                        <form @submit.prevent="submitStep($event, 8)">
                            <div class="-mx-2.5 flex flex-wrap gap-y-5">
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipo
                                        de Corte <span class="text-red-500">*</span></label>
                                    <select name="document_cut_type"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        required>
                                        <option value="start"
                                            {{ isset($pendingInstallation) && $pendingInstallation->document_cut_type === 'start' ? 'selected' : '' }}>
                                            Arranque</option>
                                        <option value="ignition"
                                            {{ isset($pendingInstallation) && $pendingInstallation->document_cut_type === 'ignition' ? 'selected' : '' }}>
                                            Ignición</option>
                                        <option value="pedal"
                                            {{ isset($pendingInstallation) && $pendingInstallation->document_cut_type === 'pedal' ? 'selected' : '' }}>
                                            Pedal</option>
                                        <option value="push_button"
                                            {{ isset($pendingInstallation) && $pendingInstallation->document_cut_type === 'push_button' ? 'selected' : '' }}>
                                            Botón de encendido</option>
                                        <option value="bomba"
                                            {{ isset($pendingInstallation) && $pendingInstallation->document_cut_type === 'bomba' ? 'selected' : '' }}>
                                            Bomba</option>
                                    </select>
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <label
                                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Ubicación
                                        del Corte <span class="text-red-500">*</span></label>
                                    <input type="text" name="document_cut_location" placeholder="Ubicación detallada"
                                        value="{{ isset($pendingInstallation) ? $pendingInstallation->document_cut_location : '' }}"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                        required>
                                </div>
                                <div class="w-full px-2.5">
                                    <x-forms.camera-upload name="document_cut_location_photo"
                                        label="Foto Ubicación de Corte" :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_cut_location_photo ? media_url($pendingInstallation->document_cut_location_photo) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 flex gap-3">
                                    <button type="button" @click="goBack()"
                                        class="bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 w-1/3 rounded-lg p-3 text-sm font-medium transition-colors">
                                        Regresar
                                    </button>
                                    <button type="submit"
                                        class="bg-brand-500 hover:bg-brand-600 w-2/3 rounded-lg p-3 text-sm font-medium text-white transition-colors flex justify-center items-center"
                                        :disabled="isLoading">
                                        <span x-show="!isLoading">Guardar y Siguiente</span>
                                        <span x-show="isLoading">Guardando...</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- PASO 9 -->
            <div x-show="step === 9" x-transition style="display: none;">
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                    <div class="px-5 py-4 sm:px-6 sm:py-5">
                        <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                            9. Sensores
                        </h3>
                    </div>
                    <div class="space-y-6 border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
                        <p class="text-sm text-gray-500 mb-4">Opcional: Si no hay sensores, presiona Siguiente
                            directamente.</p>
                        <form @submit.prevent="submitStep($event, 9)">
                            <div class="space-y-4">
                                <template x-for="(sensor, index) in sensors" :key="index">
                                    <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700 relative">
                                        <button type="button" @click="removeSensor(index)"
                                            class="absolute top-2 right-2 text-red-500 hover:text-red-700 bg-red-50 dark:bg-red-500/10 dark:hover:bg-red-500/20 rounded-full p-1 transition-colors"
                                            title="Eliminar sensor">
                                            <svg class="size-5" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                        <div class="-mx-2.5 flex flex-wrap gap-y-5 mt-2">
                                            <div class="w-full px-2.5 xl:w-1/2">
                                                <input type="text" x-model="sensors[index].type"
                                                    :name="`sensors[${index}][sensor_type]`" :disabled="sensor.saved"
                                                    placeholder="Tipo de Sensor"
                                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 disabled:opacity-50"
                                                    required>
                                            </div>
                                            <div class="w-full px-2.5 xl:w-1/2">
                                                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Foto
                                                    del Sensor <span class="text-brand-500">*</span></label>
                                                <div x-data="{
                                                    photoName: null,
                                                    photoPreview: sensor.existing_url || null,
                                                    isDragging: false,
                                                    handleFileSelect(event) {
                                                        const file = event.target.files[0];
                                                        if (!file) return;
                                                        this.photoName = file.name;
                                                        if (file.type.startsWith('image/')) {
                                                            const reader = new FileReader();
                                                            reader.onload = (e) => { this.photoPreview = e.target.result; };
                                                            reader.readAsDataURL(file);
                                                        } else {
                                                            this.photoPreview = null;
                                                        }
                                                    },
                                                    handleDrop(event) {
                                                        this.isDragging = false;
                                                        const file = event.dataTransfer.files[0];
                                                        if (!file) return;
                                                        this.$refs.fileInput.files = event.dataTransfer.files;
                                                        this.$refs.fileInput.dispatchEvent(new Event('change'));
                                                    },
                                                    removeFile() {
                                                        this.photoName = null;
                                                        this.photoPreview = null;
                                                        this.$refs.fileInput.value = '';
                                                    }
                                                }" class="w-full">
                                                    <input type="file" :name="`sensors[${index}][photo]`"
                                                        accept="image/*" class="hidden" x-ref="fileInput"
                                                        @change="handleFileSelect" :required="!photoPreview"
                                                        :disabled="sensor.saved">

                                                    <div tabindex="0" @click="$refs.fileInput.click()"
                                                        @dragover.prevent="isDragging = true"
                                                        @dragleave.prevent="isDragging = false" @drop.prevent="handleDrop"
                                                        @keydown.enter.prevent="$refs.fileInput.click()"
                                                        :class="isDragging ?
                                                            'border-brand-500 bg-brand-50 dark:bg-brand-500/10' :
                                                            'border-gray-300 dark:border-gray-600 bg-gray-50 hover:bg-gray-100 dark:bg-gray-800 dark:hover:bg-gray-700'"
                                                        class="relative flex flex-col items-center justify-center w-full min-h-[140px] rounded-2xl border-2 border-dashed cursor-pointer transition-all duration-200 overflow-hidden group"
                                                        x-show="!photoPreview">
                                                        <div
                                                            class="flex flex-col items-center justify-center pt-5 pb-6 text-center px-4">
                                                            <div
                                                                class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-white dark:bg-gray-700 shadow-sm group-hover:scale-110 transition-transform">
                                                                <span
                                                                    class="material-symbols-outlined text-gray-500 dark:text-gray-400">photo_camera</span>
                                                            </div>
                                                            <p
                                                                class="mb-1 text-sm font-bold text-gray-700 dark:text-gray-300">
                                                                <span class="text-brand-600 dark:text-brand-400">Tomar
                                                                    foto</span> o seleccionar
                                                            </p>
                                                        </div>
                                                    </div>

                                                    <div x-show="photoPreview" style="display: none;"
                                                        class="relative w-full rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden bg-gray-50 dark:bg-gray-800">
                                                        <div class="aspect-video w-full relative">
                                                            <img :src="photoPreview"
                                                                class="absolute inset-0 w-full h-full object-contain bg-black/5 dark:bg-black/20"
                                                                alt="Preview">
                                                            <div
                                                                class="absolute inset-0 bg-black/40 opacity-0 hover:opacity-100 transition-opacity flex items-center justify-center gap-4">
                                                                <button type="button"
                                                                    @click.stop="$refs.fileInput.click()"
                                                                    x-show="!sensor.saved"
                                                                    class="flex items-center gap-2 rounded-xl bg-white/90 px-4 py-2 text-sm font-bold text-gray-800 hover:bg-white transition-colors">
                                                                    <span
                                                                        class="material-symbols-outlined text-[18px]">edit</span>
                                                                </button>
                                                                <button type="button" @click="removeFile"
                                                                    x-show="!sensor.saved"
                                                                    class="flex items-center gap-2 rounded-xl bg-red-500/90 px-4 py-2 text-sm font-bold text-white hover:bg-red-500 transition-colors">
                                                                    <span
                                                                        class="material-symbols-outlined text-[18px]">delete</span>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="w-full px-2.5 mt-4">
                                                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Fotos
                                                    de Configuración (Opcional - Máx 5)</label>
                                                <div x-data="{
                                                    configPhotos: [],
                                                    isDragging: false,
                                                    handleFileSelect(event) {
                                                        const files = Array.from(event.target.files);
                                                        if (this.configPhotos.length + files.length > 5) {
                                                            alert('Máximo 5 fotos de configuración permitidas.');
                                                            return;
                                                        }
                                                        files.forEach(file => {
                                                            if (file.type.startsWith('image/')) {
                                                                const reader = new FileReader();
                                                                reader.onload = (e) => {
                                                                    this.configPhotos.push({
                                                                        file: file,
                                                                        preview: e.target.result
                                                                    });
                                                                    this.syncFiles();
                                                                };
                                                                reader.readAsDataURL(file);
                                                            }
                                                        });
                                                    },
                                                    handleDrop(event) {
                                                        this.isDragging = false;
                                                        const files = Array.from(event.dataTransfer.files);
                                                        if (this.configPhotos.length + files.length > 5) {
                                                            alert('Máximo 5 fotos de configuración permitidas.');
                                                            return;
                                                        }
                                                        const dataTransfer = new DataTransfer();
                                                        files.forEach(file => dataTransfer.items.add(file));
                                                        this.$refs.configFileInput.files = dataTransfer.files;
                                                        this.$refs.configFileInput.dispatchEvent(new Event('change'));
                                                    },
                                                    removePhoto(index) {
                                                        this.configPhotos.splice(index, 1);
                                                        this.syncFiles();
                                                    },
                                                    syncFiles() {
                                                        const dataTransfer = new DataTransfer();
                                                        this.configPhotos.forEach(photo => {
                                                            dataTransfer.items.add(photo.file);
                                                        });
                                                        this.$refs.configFileInput.files = dataTransfer.files;
                                                    }
                                                }" class="w-full">
                                                    <input type="file" :name="`sensors[${index}][config_photos][]`"
                                                        multiple accept="image/*" class="hidden" x-ref="configFileInput"
                                                        @change="handleFileSelect" :disabled="sensor.saved">

                                                    <div tabindex="0" @click="$refs.configFileInput.click()"
                                                        @dragover.prevent="isDragging = true"
                                                        @dragleave.prevent="isDragging = false" @drop.prevent="handleDrop"
                                                        @keydown.enter.prevent="$refs.configFileInput.click()"
                                                        :class="isDragging ?
                                                            'border-brand-500 bg-brand-50 dark:bg-brand-500/10' :
                                                            'border-gray-300 dark:border-gray-600 bg-gray-50 hover:bg-gray-100 dark:bg-gray-800 dark:hover:bg-gray-700'"
                                                        class="relative flex flex-col items-center justify-center w-full min-h-[100px] rounded-2xl border-2 border-dashed cursor-pointer transition-all duration-200 overflow-hidden group mb-4"
                                                        x-show="configPhotos.length < 5 && !sensor.saved">
                                                        <div
                                                            class="flex flex-col items-center justify-center pt-4 pb-4 text-center px-4">
                                                            <div
                                                                class="mb-2 flex h-8 w-8 items-center justify-center rounded-full bg-white dark:bg-gray-700 shadow-sm group-hover:scale-110 transition-transform">
                                                                <span
                                                                    class="material-symbols-outlined text-gray-500 dark:text-gray-400">add_photo_alternate</span>
                                                            </div>
                                                            <p
                                                                class="mb-1 text-xs font-bold text-gray-700 dark:text-gray-300">
                                                                <span class="text-brand-600 dark:text-brand-400">Subir
                                                                    fotos</span> de configuración
                                                            </p>
                                                        </div>
                                                    </div>

                                                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3"
                                                        x-show="configPhotos.length > 0">
                                                        <template x-for="(photo, photoIndex) in configPhotos"
                                                            :key="photoIndex">
                                                            <div
                                                                class="relative aspect-square w-full rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden bg-gray-50 dark:bg-gray-800">
                                                                <img :src="photo.preview"
                                                                    class="absolute inset-0 w-full h-full object-cover"
                                                                    alt="Preview">
                                                                <div
                                                                    class="absolute inset-0 bg-black/40 opacity-0 hover:opacity-100 transition-opacity flex items-center justify-center">
                                                                    <button type="button"
                                                                        @click.stop="removePhoto(photoIndex)"
                                                                        x-show="!sensor.saved"
                                                                        class="flex h-8 w-8 items-center justify-center rounded-full bg-red-500/90 text-white hover:bg-red-500 transition-colors">
                                                                        <span
                                                                            class="material-symbols-outlined text-[16px]">delete</span>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <div class="w-full px-2.5">
                                    <button type="button" @click="addSensor"
                                        class="text-brand-500 font-medium text-sm">+ Añadir Sensor</button>
                                </div>
                                <div class="w-full px-2.5 mt-4 flex gap-3">
                                    <button type="button" @click="goBack()"
                                        class="bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 w-1/3 rounded-lg p-3 text-sm font-medium transition-colors">
                                        Regresar
                                    </button>
                                    <button type="submit"
                                        class="bg-brand-500 hover:bg-brand-600 w-2/3 rounded-lg p-3 text-sm font-medium text-white transition-colors flex justify-center items-center"
                                        :disabled="isLoading">
                                        <span x-show="!isLoading">Guardar y Siguiente</span>
                                        <span x-show="isLoading">Guardando...</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- PASO 10 -->
            <div x-show="step === 10" x-transition style="display: none;">
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                    <div class="px-5 py-4 sm:px-6 sm:py-5">
                        <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                            10. Fotos Finales del Vehículo
                        </h3>
                    </div>
                    <div class="space-y-6 border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
                        <form @submit.prevent="submitStep($event, 10)">
                            <div class="-mx-2.5 flex flex-wrap gap-y-5">
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <x-forms.camera-upload name="document_final_vehicle_front" label="Foto Final Frontal"
                                        :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_final_vehicle_front ? media_url($pendingInstallation->document_final_vehicle_front) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <x-forms.camera-upload name="document_final_vehicle_rear" label="Foto Final Trasera"
                                        :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_final_vehicle_rear ? media_url($pendingInstallation->document_final_vehicle_rear) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <x-forms.camera-upload name="document_final_vehicle_right" label="Foto Final Derecha"
                                        :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_final_vehicle_right ? media_url($pendingInstallation->document_final_vehicle_right) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <x-forms.camera-upload name="document_final_vehicle_left" label="Foto Final Izquierda"
                                        :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_final_vehicle_left ? media_url($pendingInstallation->document_final_vehicle_left) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <x-forms.camera-upload name="document_final_vehicle_cabin" label="Foto Final Cabina"
                                        :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_final_vehicle_cabin ? media_url($pendingInstallation->document_final_vehicle_cabin) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 xl:w-1/2">
                                    <x-forms.camera-upload name="document_final_vehicle_tachometer"
                                        label="Foto Final Tablero" :required="true"
                                        existing-url="{{ isset($pendingInstallation) && $pendingInstallation->document_final_vehicle_tachometer ? media_url($pendingInstallation->document_final_vehicle_tachometer) : '' }}" />
                                </div>
                                <div class="w-full px-2.5 flex gap-3">
                                    <button type="button" @click="goBack()"
                                        class="bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 w-1/3 rounded-lg p-3 text-sm font-medium transition-colors">
                                        Regresar
                                    </button>
                                    <button type="submit"
                                        class="bg-brand-500 hover:bg-brand-600 w-2/3 rounded-lg p-3 text-sm font-medium text-white transition-colors flex justify-center items-center"
                                        :disabled="isLoading">
                                        <span x-show="!isLoading">Guardar y Siguiente</span>
                                        <span x-show="isLoading">Guardando...</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- PASO 11 -->
            <div x-show="step === 11" x-transition style="display: none;">
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                    <div class="px-5 py-4 sm:px-6 sm:py-5">
                        <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                            11. Observaciones y Finalización
                        </h3>
                    </div>
                    <div class="space-y-6 border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
                        <form @submit.prevent="submitStep($event, 11)">
                            <div class="-mx-2.5 flex flex-wrap gap-y-5">
                                <div class="w-full px-2.5">
                                    <textarea name="document_observation_general" placeholder="Observaciones Generales" rows="4"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                                        style="height: auto;"></textarea>
                                </div>
                                <div class="w-full px-2.5 flex gap-3">
                                    <button type="button" @click="goBack()"
                                        class="bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 w-1/3 rounded-lg p-3 text-sm font-medium transition-colors">
                                        Regresar
                                    </button>
                                    <button type="submit"
                                        class="bg-green-500 hover:bg-green-600 w-2/3 rounded-lg p-3 text-sm font-medium text-white transition-colors flex justify-center items-center"
                                        :disabled="isLoading">
                                        <span x-show="!isLoading">Finalizar Acta</span>
                                        <span x-show="isLoading">Guardando...</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <script>
            function installationWizard() {
                @if (request()->has('new'))
                    localStorage.removeItem('install_wizard_step');
                    localStorage.removeItem('install_wizard_doc_id');
                    localStorage.removeItem('install_wizard_max_step');
                @endif
                return {
                    step: parseInt(localStorage.getItem('install_wizard_step')) || {{ isset($pendingInstallation) ? 2 : 1 }},
                    maxStepReached: parseInt(localStorage.getItem('install_wizard_max_step')) || ({{ isset($pendingInstallation) ? 11 : 1 }}),
                    documentId: localStorage.getItem('install_wizard_doc_id') ||
                        {{ isset($pendingInstallation) ? $pendingInstallation->id : 'null' }},
                    isLoading: false,
                    successMessage: false,
                    successTitle: '',
                    successText: '',
                    clientType: '{{ isset($pendingInstallation) && $pendingInstallation->client ? $pendingInstallation->client->client_type : 'personal' }}',
                    clients: [],
                    isNewClient: false,
                    workType: '{{ isset($pendingInstallation) && $pendingInstallation->document_work_type ? $pendingInstallation->document_work_type : 'new_installation' }}',
                    selectedClientId: '{{ isset($pendingInstallation) ? $pendingInstallation->client_id : '' }}',
                    clientUnits: [],
                    selectedUnitPlate: '{{ isset($pendingInstallation) ? $pendingInstallation->document_plate : '' }}',
                    imeiStatus: null,
                    isAwaitingAuth: false,
                    authPollingInterval: null,
                    sensors: {!! isset($pendingInstallation) && $pendingInstallation->sensors->count() > 0
                        ? json_encode(
                            $pendingInstallation->sensors->map(function ($sensor) {
                                return [
                                    'id' => $sensor->id,
                                    'type' => $sensor->sensor_type,
                                    'saved' => true,
                                    'existing_url' => asset($sensor->photo_path),
                                ];
                            }),
                        )
                        : '[]' !!},
                    goToStep(targetStep) {
                        if (targetStep <= this.maxStepReached && this.documentId) {
                            if (this.workType === 'sensores' && targetStep > 1 && targetStep < 9) {
                                return;
                            }
                            this.step = targetStep;
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                        }
                    },
                    goBack() {
                        if (this.step === 9 && this.workType === 'sensores') {
                            this.step = 1;
                            window.scrollTo(0, 0);
                        } else if (this.step === 11 && this.workType === 'sensores') {
                            this.step = 9;
                            window.scrollTo(0, 0);
                        } else if (this.step > 1) {
                            this.step--;
                            window.scrollTo(0, 0);
                        }
                    },
                    init() {
                        this.fetchClients();
                        this.$watch('clientType', val => {
                            this.fetchClients();
                        });
                        this.$watch('step', val => {
                            if (val) {
                                localStorage.setItem('install_wizard_step', val);
                                if (val > this.maxStepReached) {
                                    this.maxStepReached = val;
                                    localStorage.setItem('install_wizard_max_step', val);
                                }
                            }
                        });
                        this.$watch('documentId', val => {
                            if (val) localStorage.setItem('install_wizard_doc_id', val);
                        });
                    },
                    async fetchClients() {
                        try {
                            const url = '{{ route('tecnico-portal.installation.clients-by-type') }}' +
                                `?type=${this.clientType}`;
                            const res = await fetch(url);
                            if (res.ok) {
                                this.clients = await res.json();
                            }
                        } catch (e) {
                            console.error(e);
                        }
                    },
                    handleWorkTypeChange() {
                        if (this.workType === 'sensores') {
                            this.isNewClient = false;
                            if (this.selectedClientId) {
                                this.fetchClientUnits();
                            }
                        }
                    },
                    async fetchClientUnits() {
                        if (this.workType !== 'sensores' || !this.selectedClientId) return;
                        try {
                            const url = '{{ route('tecnico-portal.installation.client-units') }}' +
                                `?client_id=${this.selectedClientId}`;
                            const res = await fetch(url);
                            if (res.ok) {
                                this.clientUnits = await res.json();
                            }
                        } catch (e) {
                            console.error(e);
                        }
                    },
                    selectUnit(event) {
                        const query = (event?.target?.value || '').toUpperCase().trim();
                        if (!query) return;

                        const unit = this.clientUnits.find(u => 
                            (u.document_plate || '').toUpperCase().trim() === query ||
                            (u.document_name_alias_text || '').toUpperCase().trim() === query
                        );
                        if (unit) {
                            this.selectedUnitPlate = (unit.document_plate || '').toUpperCase().trim();
                            const plateInput = document.querySelector('input[name="document_plate"]');
                            if (plateInput) plateInput.value = unit.document_plate || '';

                            const typeInput = document.querySelector('input[name="document_type"]');
                            if (typeInput) typeInput.value = unit.document_type || '';

                            const brandInput = document.querySelector('input[name="document_brand"]');
                            if (brandInput) brandInput.value = unit.document_brand || '';

                            const modelInput = document.querySelector('input[name="document_model"]');
                            if (modelInput) modelInput.value = unit.document_model || '';

                            const yearInput = document.querySelector('input[name="document_year"]');
                            if (yearInput) yearInput.value = unit.document_year || '';

                            if (unit.document_name_alias_text) {
                                const aliasInput = document.querySelector('input[name="document_name_alias_text"]');
                                if (aliasInput) aliasInput.value = unit.document_name_alias_text;
                            }
                        }
                    },
                    async checkImei(event) {
                        let imei = event.target.value;
                        if (!imei) {
                            this.imeiStatus = null;
                            return;
                        }
                        try {
                            const res = await fetch('{{ route('tecnico-portal.installation.check-imei') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({
                                    imei
                                })
                            });
                            if (res.ok) {
                                this.imeiStatus = await res.json();
                            }
                        } catch (e) {
                            console.error(e);
                        }
                    },
                    startAuthPolling() {
                        this.authPollingInterval = setInterval(async () => {
                            if (!this.isAwaitingAuth) return;
                            try {
                                const authBaseUrl =
                                    '{{ route('tecnico-portal.installation.check-monitoring-auth', ['id' => ':id']) }}';
                                const res = await fetch(authBaseUrl.replace(':id', this.documentId));
                                const statusData = await res.json();

                                if (!statusData.requires_auth || statusData.authorized) {
                                    clearInterval(this.authPollingInterval);
                                    this.isAwaitingAuth = false;
                                    this.showSuccessToast('Autorización concedida');
                                    this.step = this.workType === 'sensores' ? 9 : this.step + 1;
                                } else if (statusData.status === 'cancelled') {
                                    clearInterval(this.authPollingInterval);
                                    this.isAwaitingAuth = false;
                                    typeof Swal !== 'undefined' ? Swal.fire('Rechazado',
                                        'Monitoreo ha rechazado la instalación.', 'error') : alert(
                                        'Instalación rechazada');
                                }
                            } catch (e) {
                                console.error(e);
                            }
                        }, 5000);
                    },
                    addSensor() {
                        this.sensors.push({
                            type: '',
                            saved: false
                        });
                    },
                    async removeSensor(index) {
                        const sensor = this.sensors[index];
                        if (sensor.saved && sensor.id) {
                            if (!confirm('¿Estás seguro de eliminar este sensor guardado?')) return;
                            try {
                                const baseUrl =
                                '{{ route('tecnico-portal.installation.sensor.delete', ['id' => ':id']) }}';
                                const url = baseUrl.replace(':id', sensor.id);
                                const res = await fetch(url, {
                                    method: 'DELETE',
                                    headers: {
                                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                    }
                                });
                                if (res.ok) {
                                    this.sensors.splice(index, 1);
                                    this.showSuccessToast('Sensor eliminado');
                                } else {
                                    typeof Swal !== 'undefined' ? Swal.fire('Error', 'No se pudo eliminar el sensor',
                                        'error') : alert('No se pudo eliminar el sensor');
                                }
                            } catch (e) {
                                console.error(e);
                            }
                        } else {
                            this.sensors.splice(index, 1);
                        }
                    },
                    showSuccessToast(msg) {
                        this.successTitle = '¡Paso Completado!';
                        this.successText = 'La información y fotos se guardaron exitosamente.';
                        this.successMessage = true;
                        setTimeout(() => {
                            this.successMessage = false;
                        }, 3000);
                        window.scrollTo({
                            top: 0,
                            behavior: 'smooth'
                        });
                    },
                    async submitStep(event, stepNumber) {
                        this.isLoading = true;
                        try {
                            let formData = new FormData(event.target);
                            let endpoint = '';

                            if (stepNumber === 1) {
                                if (this.documentId) formData.append('document_id', this.documentId);
                                endpoint = '{{ route('tecnico-portal.installation.step1') }}';
                            } else {
                                const stepRoutes = {
                                    2: '{{ route('tecnico-portal.installation.step2', ['id' => ':id']) }}',
                                    3: '{{ route('tecnico-portal.installation.step3', ['id' => ':id']) }}',
                                    4: '{{ route('tecnico-portal.installation.step4', ['id' => ':id']) }}',
                                    5: '{{ route('tecnico-portal.installation.step5', ['id' => ':id']) }}',
                                    6: '{{ route('tecnico-portal.installation.step6', ['id' => ':id']) }}',
                                    7: '{{ route('tecnico-portal.installation.step7', ['id' => ':id']) }}',
                                    8: '{{ route('tecnico-portal.installation.step8', ['id' => ':id']) }}',
                                    9: '{{ route('tecnico-portal.installation.step9', ['id' => ':id']) }}',
                                    10: '{{ route('tecnico-portal.installation.step10', ['id' => ':id']) }}',
                                    11: '{{ route('tecnico-portal.installation.step11', ['id' => ':id']) }}',
                                };
                                endpoint = stepRoutes[stepNumber].replace(':id', this.documentId);
                            }

                            const res = await fetch(endpoint, {
                                method: 'POST',
                                body: formData,
                                headers: {
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                }
                            });
                            const data = await res.json();

                            if ((stepNumber === 1 ? res.ok && data.success : data.success)) {
                                if (stepNumber === 1) {
                                    this.documentId = data.document_id;
                                    if (data.requires_auth) {
                                        this.isAwaitingAuth = true;
                                        this.startAuthPolling();
                                        return;
                                    }
                                    this.showSuccessToast('Guardado con éxito');
                                    this.step = this.workType === 'sensores' ? 9 : 2;
                                } else if (stepNumber === 11) {
                                    localStorage.removeItem('install_wizard_step');
                                    localStorage.removeItem('install_wizard_doc_id');
                                    localStorage.removeItem('install_wizard_max_step');
                                    if (typeof Swal !== 'undefined') {
                                        Swal.fire({
                                            icon: 'success',
                                            title: '¡Acta Finalizada!',
                                            text: 'El acta de instalación se ha guardado correctamente.',
                                            confirmButtonColor: '#3085d6',
                                            confirmButtonText: 'Continuar'
                                        }).then(() => {
                                            window.location.href = data.redirect;
                                        });
                                    } else {
                                        window.location.href = data.redirect;
                                    }
                                } else if (stepNumber === 9) {
                                    this.showSuccessToast('Guardado con éxito');
                                    this.sensors.forEach(s => s.saved = true);
                                    this.step = this.workType === 'sensores' ? 11 : 10;
                                } else {
                                    this.showSuccessToast('Guardado con éxito');
                                    this.step++;
                                }
                            } else {
                                if (stepNumber === 1) {
                                    console.error(data);
                                    let errMsg = 'Error en los datos guardados';
                                    if (data.message) errMsg = data.message;
                                    if (data.errors) errMsg += '\n' + Object.values(data.errors).flat().join('\n');
                                    typeof Swal !== 'undefined' ? Swal.fire({
                                        icon: 'error',
                                        title: 'Error de Validación',
                                        text: errMsg
                                    }) : alert(errMsg);
                                } else {
                                    typeof Swal !== 'undefined' ? Swal.fire({
                                        icon: 'warning',
                                        title: '¡Ups!',
                                        text: 'Al parecer sucedió algo, por favor intenta de nuevo.'
                                    }) : alert('Ups, por favor intenta de nuevo.');
                                }
                            }
                        } catch (e) {
                            console.error(e);
                        } finally {
                            this.isLoading = false;
                        }
                    },
                };
            }
        </script>
    </div>
@endsection
