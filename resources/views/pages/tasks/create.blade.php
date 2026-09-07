@extends('layouts.app')

@section('content')
    <div class="space-y-6" x-data="taskForm()">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Nueva Tarea" />
        </div>
            <form action="{{ route('tasks.store') }}" method="POST">
                @csrf
                
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    
                    <!-- Columna Izquierda: Datos de la Tarea -->
                    <div class="lg:col-span-1 space-y-6">
                        <x-common.component-card title="Información de la Tarea">
                            <div class="space-y-4">
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Título</label>
                                    <input type="text" name="title" required class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                </div>
                                
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipo de Tarea</label>
                                    <select name="type" required class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                        <option value="nueva_instalacion">Nueva Instalación</option>
                                        <option value="migracion">Migración</option>
                                        <option value="revision">Revisión</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Cliente (Opcional)</label>
                                    <select name="client_id" x-model="selectedClient" @change="loadClientInventory" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                        <option value="">-- Sin Cliente --</option>
                                        @foreach($clients as $client)
                                            <option value="{{ $client->id }}">{{ $client->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Descripción</label>
                                    <textarea name="description" rows="3" class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"></textarea>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Técnicos Asignados</label>
                                    <div x-data="{
                                        open: false,
                                        selected: [],
                                        options: [
                                            @foreach($technicians as $tech)
                                                { id: {{ $tech->id }}, name: '{{ addslashes($tech->name) }}' },
                                            @endforeach
                                        ],
                                        toggleOption(id) {
                                            if (this.selected.includes(id)) {
                                                this.selected = this.selected.filter(i => i !== id);
                                            } else {
                                                this.selected.push(id);
                                            }
                                        },
                                        isSelected(id) {
                                            return this.selected.includes(id);
                                        }
                                    }" class="relative" @click.away="open = false">
                                        
                                        <!-- Hidden inputs for form submission -->
                                        <template x-for="id in selected" :key="id">
                                            <input type="hidden" name="technicians[]" :value="id" />
                                        </template>

                                        <!-- Select Input with Selected Tags -->
                                        <div @click="open = !open"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 flex min-h-11 cursor-pointer gap-2 rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm transition dark:border-gray-700 dark:bg-gray-900">
                                            
                                            <!-- Selected Items as Tags -->
                                            <div class="flex flex-1 flex-wrap items-center gap-2">
                                                <template x-for="id in selected" :key="id">
                                                    <div class="group flex items-center justify-center rounded-full border-[0.7px] border-transparent bg-gray-100 py-1 pr-2 pl-2.5 text-xs text-gray-800 hover:border-gray-200 dark:bg-gray-800 dark:text-white/90 dark:hover:border-gray-800">
                                                        <span x-text="options.find(o => o.id === id).name"></span>
                                                        <button type="button" @click.stop="toggleOption(id)" class="ml-1 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300">
                                                            <svg class="fill-current" role="button" width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                                <path fill-rule="evenodd" clip-rule="evenodd" d="M3.40717 4.46881C3.11428 4.17591 3.11428 3.70104 3.40717 3.40815C3.70006 3.11525 4.17494 3.11525 4.46783 3.40815L6.99943 5.93975L9.53095 3.40822C9.82385 3.11533 10.2987 3.11533 10.5916 3.40822C10.8845 3.70112 10.8845 4.17599 10.5916 4.46888L8.06009 7.00041L10.5916 9.53193C10.8845 9.82482 10.8845 10.2997 10.5916 10.5926C10.2987 10.8855 9.82385 10.8855 9.53095 10.5926L6.99943 8.06107L4.46783 10.5927C4.17494 10.8856 3.70006 10.8856 3.40717 10.5927C3.11428 10.2998 3.11428 9.8249 3.40717 9.53201L5.93877 7.00041L3.40717 4.46881Z" fill="" />
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </template>
                                                <span x-show="selected.length === 0" class="text-sm text-gray-500 dark:text-gray-400">
                                                    Seleccionar técnicos...
                                                </span>
                                            </div>

                                            <!-- Dropdown Arrow -->
                                            <div class="flex items-start pt-1.5">
                                                <svg class="h-5 w-5 shrink-0 text-gray-500 transition-transform dark:text-gray-400" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </div>
                                        </div>

                                        <!-- Dropdown Options List -->
                                        <div x-show="open" class="absolute z-50 mt-1 w-full overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900" style="max-height: 16rem">
                                            <div class="overflow-y-auto" style="max-height: 16rem">
                                                <template x-for="option in options" :key="option.id">
                                                    <div @click="toggleOption(option.id)" class="cursor-pointer border-b border-gray-200 px-4 py-3 text-sm transition last:border-b-0 hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-gray-800">
                                                        <div class="flex items-center justify-between">
                                                            <span class="text-gray-800 dark:text-white/90" x-text="option.name"></span>
                                                            <svg x-show="isSelected(option.id)" class="h-4 w-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">Haz clic para agregar o remover técnicos de la tarea.</p>
                                </div>
                            </div>
                        </x-common.component-card>
                    </div>

                    <!-- Columna Derecha: Asignación de Inventario -->
                    <div class="lg:col-span-2 space-y-6">
                        <x-common.component-card title="Asignar Inventario">
                            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                                Selecciona los elementos que entregarás a los técnicos para realizar esta tarea.
                            </p>

                            <!-- Inventario del Cliente (Cargado Dinámicamente) -->
                            <div x-show="selectedClient" style="display: none;" class="mb-6 border border-brand-200 bg-brand-50 rounded-lg p-4 dark:border-brand-900/30 dark:bg-brand-900/10">
                                <h3 class="text-sm font-black text-brand-700 dark:text-brand-400 mb-3 uppercase tracking-tight">Equipos del Cliente</h3>
                                <div x-show="loadingInventory" class="text-sm text-gray-500 py-2">Cargando inventario...</div>
                                <div x-show="!loadingInventory && clientInventory.length === 0" class="text-sm text-gray-500 py-2">El cliente no tiene equipos en su inventario.</div>
                                
                                <div x-show="!loadingInventory && clientInventory.length > 0" class="space-y-2">
                                    <template x-for="item in clientInventory" :key="item.id">
                                        <label class="flex items-center space-x-3 bg-white dark:bg-gray-800 p-2 rounded border border-gray-200 dark:border-gray-700 cursor-pointer">
                                            <input type="checkbox" name="items[client_inventory][]" :value="item.id" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                                <span class="px-1.5 py-0.5 rounded text-xs bg-gray-100 dark:bg-gray-700 mr-1" x-text="item.type"></span>
                                                <span x-text="item.name"></span>
                                            </span>
                                        </label>
                                    </template>
                                </div>
                            </div>

                            <h3 class="text-sm font-black text-gray-900 dark:text-white mb-3 uppercase tracking-tight">O del Almacén General:</h3>

                            <!-- Materiales -->
                            <div class="mb-6 border-b border-gray-200 pb-4 dark:border-gray-700">
                                <h3 class="text-sm font-black text-gray-900 dark:text-white mb-3 uppercase tracking-tight">Materiales</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    @foreach($materials as $mat)
                                    <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                                        <span class="text-xs font-bold text-gray-700 dark:text-gray-300">{{ $mat->name }} <span class="text-gray-400">(Stock: {{ $mat->quantity }})</span></span>
                                        <input type="number" name="items[material][{{ $mat->id }}]" min="0" max="{{ $mat->quantity }}" placeholder="Cant." class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-8 w-20 rounded border border-gray-300 bg-transparent px-2 py-1 text-xs text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                    </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Accesorios -->
                            <div class="mb-6 border-b border-gray-200 pb-4 dark:border-gray-700">
                                <h3 class="text-sm font-black text-gray-900 dark:text-white mb-3 uppercase tracking-tight">Accesorios (Por Código)</h3>
                                <div>
                                    <div x-data="{
                                        open: false,
                                        selected: [],
                                        search: '',
                                        options: [
                                            @foreach($accessoryTypes as $acc)
                                                { id: {{ $acc->id }}, name: '{{ addslashes($acc->accessoryType->name) }} - {{ addslashes($acc->unique_code) }}' },
                                            @endforeach
                                        ],
                                        get filteredOptions() {
                                            if (this.search === '') {
                                                return this.options;
                                            }
                                            return this.options.filter(o => o.name.toLowerCase().includes(this.search.toLowerCase()));
                                        },
                                        toggleOption(id) {
                                            if (this.selected.includes(id)) {
                                                this.selected = this.selected.filter(i => i !== id);
                                            } else {
                                                this.selected.push(id);
                                            }
                                        },
                                        isSelected(id) {
                                            return this.selected.includes(id);
                                        }
                                    }" class="relative" @click.away="open = false">
                                        
                                        <!-- Hidden inputs for form submission -->
                                        <template x-for="id in selected" :key="id">
                                            <input type="hidden" name="items[accessory][]" :value="id" />
                                        </template>

                                        <!-- Select Input with Selected Tags -->
                                        <div @click="open = !open; if(open) $nextTick(() => $refs.searchInput.focus())"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 flex min-h-11 cursor-pointer gap-2 rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm transition dark:border-gray-700 dark:bg-gray-900">
                                            
                                            <!-- Selected Items as Tags -->
                                            <div class="flex flex-1 flex-wrap items-center gap-2">
                                                <template x-for="id in selected" :key="id">
                                                    <div class="group flex items-center justify-center rounded-full border-[0.7px] border-transparent bg-gray-100 py-1 pr-2 pl-2.5 text-xs text-gray-800 hover:border-gray-200 dark:bg-gray-800 dark:text-white/90 dark:hover:border-gray-800">
                                                        <span x-text="options.find(o => o.id === id).name"></span>
                                                        <button type="button" @click.stop="toggleOption(id)" class="ml-1 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300">
                                                            <svg class="fill-current" role="button" width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                                <path fill-rule="evenodd" clip-rule="evenodd" d="M3.40717 4.46881C3.11428 4.17591 3.11428 3.70104 3.40717 3.40815C3.70006 3.11525 4.17494 3.11525 4.46783 3.40815L6.99943 5.93975L9.53095 3.40822C9.82385 3.11533 10.2987 3.11533 10.5916 3.40822C10.8845 3.70112 10.8845 4.17599 10.5916 4.46888L8.06009 7.00041L10.5916 9.53193C10.8845 9.82482 10.8845 10.2997 10.5916 10.5926C10.2987 10.8855 9.82385 10.8855 9.53095 10.5926L6.99943 8.06107L4.46783 10.5927C4.17494 10.8856 3.70006 10.8856 3.40717 10.5927C3.11428 10.2998 3.11428 9.8249 3.40717 9.53201L5.93877 7.00041L3.40717 4.46881Z" fill="" />
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </template>
                                                <span x-show="selected.length === 0" class="text-sm text-gray-500 dark:text-gray-400">
                                                    Seleccionar accesorios...
                                                </span>
                                            </div>

                                            <div class="flex items-start pt-1.5">
                                                <svg class="h-5 w-5 shrink-0 text-gray-500 transition-transform dark:text-gray-400" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </div>
                                        </div>

                                        <!-- Dropdown Options List -->
                                        <div x-show="open" class="absolute z-50 mt-1 w-full overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900" style="max-height: 16rem">
                                            <!-- Search Input -->
                                            <div class="p-2 sticky top-0 bg-white dark:bg-gray-900 z-10 border-b border-gray-100 dark:border-gray-800">
                                                <input type="text" x-model="search" x-ref="searchInput" placeholder="Buscar accesorio..." class="w-full text-sm rounded-md border border-gray-300 px-3 py-1.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:focus:border-brand-500" @click.stop>
                                            </div>
                                            <div class="overflow-y-auto" style="max-height: 13rem">
                                                <template x-for="option in filteredOptions" :key="option.id">
                                                    <div @click="toggleOption(option.id)" class="cursor-pointer border-b border-gray-200 px-4 py-3 text-sm transition last:border-b-0 hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-gray-800">
                                                        <div class="flex items-center justify-between">
                                                            <span class="text-gray-800 dark:text-white/90" x-text="option.name"></span>
                                                            <svg x-show="isSelected(option.id)" class="h-4 w-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                        </div>
                                                    </div>
                                                </template>
                                                <div x-show="filteredOptions.length === 0" class="px-4 py-3 text-sm text-gray-500 text-center">
                                                    No se encontraron resultados
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Simcards -->
                            <div class="mb-6 border-b border-gray-200 pb-4 dark:border-gray-700">
                                <h3 class="text-sm font-black text-gray-900 dark:text-white mb-3 uppercase tracking-tight">Simcards (Por ICCID)</h3>
                                <div>
                                    <div x-data="{
                                        open: false,
                                        selected: [],
                                        search: '',
                                        options: [
                                            @foreach($simcards as $sim)
                                                { id: {{ $sim->id }}, name: '{{ addslashes($sim->batch->brand ?? 'Desconocida') }} - {{ addslashes($sim->iccid) }}', code: '{{ addslashes($sim->iccid) }}' },
                                            @endforeach
                                        ],
                                        get filteredOptions() {
                                            if (this.search === '') {
                                                return this.options;
                                            }
                                            return this.options.filter(o => o.name.toLowerCase().includes(this.search.toLowerCase()) || o.code.toLowerCase().includes(this.search.toLowerCase()));
                                        },
                                        handleScan() {
                                            let exactMatch = this.options.find(o => o.code === this.search.trim() || o.code.includes(this.search.trim()));
                                            if (exactMatch) {
                                                if (!this.selected.includes(exactMatch.id)) {
                                                    this.selected.push(exactMatch.id);
                                                }
                                                this.search = '';
                                            }
                                        },
                                        toggleOption(id) {
                                            if (this.selected.includes(id)) {
                                                this.selected = this.selected.filter(i => i !== id);
                                            } else {
                                                this.selected.push(id);
                                            }
                                        },
                                        isSelected(id) {
                                            return this.selected.includes(id);
                                        }
                                    }" class="relative" @click.away="open = false">
                                        
                                        <!-- Hidden inputs for form submission -->
                                        <template x-for="id in selected" :key="id">
                                            <input type="hidden" name="items[simcard][]" :value="id" />
                                        </template>

                                        <!-- Select Input with Selected Tags -->
                                        <div @click="open = !open; if(open) $nextTick(() => $refs.searchInput.focus())"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 flex min-h-11 cursor-pointer gap-2 rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm transition dark:border-gray-700 dark:bg-gray-900">
                                            
                                            <!-- Selected Items as Tags -->
                                            <div class="flex flex-1 flex-wrap items-center gap-2">
                                                <template x-for="id in selected" :key="id">
                                                    <div class="group flex items-center justify-center rounded-full border-[0.7px] border-transparent bg-gray-100 py-1 pr-2 pl-2.5 text-xs text-gray-800 hover:border-gray-200 dark:bg-gray-800 dark:text-white/90 dark:hover:border-gray-800">
                                                        <span x-text="options.find(o => o.id === id).name"></span>
                                                        <button type="button" @click.stop="toggleOption(id)" class="ml-1 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300">
                                                            <svg class="fill-current" role="button" width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                                <path fill-rule="evenodd" clip-rule="evenodd" d="M3.40717 4.46881C3.11428 4.17591 3.11428 3.70104 3.40717 3.40815C3.70006 3.11525 4.17494 3.11525 4.46783 3.40815L6.99943 5.93975L9.53095 3.40822C9.82385 3.11533 10.2987 3.11533 10.5916 3.40822C10.8845 3.70112 10.8845 4.17599 10.5916 4.46888L8.06009 7.00041L10.5916 9.53193C10.8845 9.82482 10.8845 10.2997 10.5916 10.5926C10.2987 10.8855 9.82385 10.8855 9.53095 10.5926L6.99943 8.06107L4.46783 10.5927C4.17494 10.8856 3.70006 10.8856 3.40717 10.5927C3.11428 10.2998 3.11428 9.8249 3.40717 9.53201L5.93877 7.00041L3.40717 4.46881Z" fill="" />
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </template>
                                                <span x-show="selected.length === 0" class="text-sm text-gray-500 dark:text-gray-400">
                                                    Seleccionar simcards...
                                                </span>
                                            </div>

                                            <div class="flex items-start pt-1.5">
                                                <svg class="h-5 w-5 shrink-0 text-gray-500 transition-transform dark:text-gray-400" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </div>
                                        </div>

                                        <!-- Dropdown Options List -->
                                        <div x-show="open" class="absolute z-50 mt-1 w-full overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900" style="max-height: 16rem">
                                            <!-- Search Input -->
                                            <div class="p-2 sticky top-0 bg-white dark:bg-gray-900 z-10 border-b border-gray-100 dark:border-gray-800">
                                                <input type="text" x-model="search" x-ref="searchInput" @keydown.enter.prevent="handleScan" placeholder="Buscar o Escanear ICCID..." class="w-full text-sm rounded-md border border-gray-300 px-3 py-1.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:focus:border-brand-500" @click.stop>
                                            </div>
                                            <div class="overflow-y-auto" style="max-height: 13rem">
                                                <template x-for="option in filteredOptions" :key="option.id">
                                                    <div @click="toggleOption(option.id)" class="cursor-pointer border-b border-gray-200 px-4 py-3 text-sm transition last:border-b-0 hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-gray-800">
                                                        <div class="flex items-center justify-between">
                                                            <span class="text-gray-800 dark:text-white/90" x-text="option.name"></span>
                                                            <svg x-show="isSelected(option.id)" class="h-4 w-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                        </div>
                                                    </div>
                                                </template>
                                                <div x-show="filteredOptions.length === 0" class="px-4 py-3 text-sm text-gray-500 text-center">
                                                    No se encontraron resultados
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- GPS Devices -->
                            <div class="mb-6">
                                <h3 class="text-sm font-black text-gray-900 dark:text-white mb-3 uppercase tracking-tight">Dispositivos GPS (Por IMEI)</h3>
                                <div>
                                    <div x-data="{
                                        open: false,
                                        selected: [],
                                        search: '',
                                        options: [
                                            @foreach($equipmentModels as $gps)
                                                { id: {{ $gps->id }}, name: '{{ addslashes($gps->equipmentModel->name ?? 'Desconocido') }} - {{ addslashes($gps->imei) }}', code: '{{ addslashes($gps->imei) }}' },
                                            @endforeach
                                        ],
                                        get filteredOptions() {
                                            if (this.search === '') {
                                                return this.options;
                                            }
                                            return this.options.filter(o => o.name.toLowerCase().includes(this.search.toLowerCase()) || o.code.toLowerCase().includes(this.search.toLowerCase()));
                                        },
                                        handleScan() {
                                            let exactMatch = this.options.find(o => o.code === this.search.trim() || o.code.includes(this.search.trim()));
                                            if (exactMatch) {
                                                if (!this.selected.includes(exactMatch.id)) {
                                                    this.selected.push(exactMatch.id);
                                                }
                                                this.search = '';
                                            }
                                        },
                                        toggleOption(id) {
                                            if (this.selected.includes(id)) {
                                                this.selected = this.selected.filter(i => i !== id);
                                            } else {
                                                this.selected.push(id);
                                            }
                                        },
                                        isSelected(id) {
                                            return this.selected.includes(id);
                                        }
                                    }" class="relative" @click.away="open = false">
                                        
                                        <!-- Hidden inputs for form submission -->
                                        <template x-for="id in selected" :key="id">
                                            <input type="hidden" name="items[gps_device][]" :value="id" />
                                        </template>

                                        <!-- Select Input with Selected Tags -->
                                        <div @click="open = !open; if(open) $nextTick(() => $refs.searchInput.focus())"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 flex min-h-11 cursor-pointer gap-2 rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm transition dark:border-gray-700 dark:bg-gray-900">
                                            
                                            <!-- Selected Items as Tags -->
                                            <div class="flex flex-1 flex-wrap items-center gap-2">
                                                <template x-for="id in selected" :key="id">
                                                    <div class="group flex items-center justify-center rounded-full border-[0.7px] border-transparent bg-gray-100 py-1 pr-2 pl-2.5 text-xs text-gray-800 hover:border-gray-200 dark:bg-gray-800 dark:text-white/90 dark:hover:border-gray-800">
                                                        <span x-text="options.find(o => o.id === id).name"></span>
                                                        <button type="button" @click.stop="toggleOption(id)" class="ml-1 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300">
                                                            <svg class="fill-current" role="button" width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                                <path fill-rule="evenodd" clip-rule="evenodd" d="M3.40717 4.46881C3.11428 4.17591 3.11428 3.70104 3.40717 3.40815C3.70006 3.11525 4.17494 3.11525 4.46783 3.40815L6.99943 5.93975L9.53095 3.40822C9.82385 3.11533 10.2987 3.11533 10.5916 3.40822C10.8845 3.70112 10.8845 4.17599 10.5916 4.46888L8.06009 7.00041L10.5916 9.53193C10.8845 9.82482 10.8845 10.2997 10.5916 10.5926C10.2987 10.8855 9.82385 10.8855 9.53095 10.5926L6.99943 8.06107L4.46783 10.5927C4.17494 10.8856 3.70006 10.8856 3.40717 10.5927C3.11428 10.2998 3.11428 9.8249 3.40717 9.53201L5.93877 7.00041L3.40717 4.46881Z" fill="" />
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </template>
                                                <span x-show="selected.length === 0" class="text-sm text-gray-500 dark:text-gray-400">
                                                    Seleccionar GPS...
                                                </span>
                                            </div>

                                            <!-- Dropdown Arrow -->
                                            <div class="flex items-start pt-1.5">
                                                <svg class="h-5 w-5 shrink-0 text-gray-500 transition-transform dark:text-gray-400" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </div>
                                        </div>

                                        <!-- Dropdown Options List -->
                                        <div x-show="open" class="absolute z-50 mt-1 w-full overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900" style="max-height: 16rem">
                                            <!-- Search Input -->
                                            <div class="p-2 sticky top-0 bg-white dark:bg-gray-900 z-10 border-b border-gray-100 dark:border-gray-800">
                                                <input type="text" x-model="search" x-ref="searchInput" @keydown.enter.prevent="handleScan" placeholder="Buscar o Escanear IMEI..." class="w-full text-sm rounded-md border border-gray-300 px-3 py-1.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:focus:border-brand-500" @click.stop>
                                            </div>
                                            <div class="overflow-y-auto" style="max-height: 13rem">
                                                <template x-for="option in filteredOptions" :key="option.id">
                                                    <div @click="toggleOption(option.id)" class="cursor-pointer border-b border-gray-200 px-4 py-3 text-sm transition last:border-b-0 hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-gray-800">
                                                        <div class="flex items-center justify-between">
                                                            <span class="text-gray-800 dark:text-white/90" x-text="option.name"></span>
                                                            <svg x-show="isSelected(option.id)" class="h-4 w-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                        </div>
                                                    </div>
                                                </template>
                                                <div x-show="filteredOptions.length === 0" class="px-4 py-3 text-sm text-gray-500 text-center">
                                                    No se encontraron resultados
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </x-common.component-card>
                        
                        <div class="flex justify-end gap-2 mt-4">
                            <x-ui.button variant="secondary" size="md" href="{{ route('tasks.index') }}">
                                Cancelar
                            </x-ui.button>
                            <x-ui.button type="submit" variant="grad-primary" size="md">
                                Crear Tarea y Asignar
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

    @push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('taskForm', () => ({
                selectedClient: '',
                clientInventory: [],
                loadingInventory: false,
                
                loadClientInventory() {
                    if (!this.selectedClient) {
                        this.clientInventory = [];
                        return;
                    }
                    
                    this.loadingInventory = true;
                    fetch(`/tasks/client-inventory/${this.selectedClient}`)
                        .then(res => res.json())
                        .then(data => {
                            this.clientInventory = data;
                            this.loadingInventory = false;
                        })
                        .catch(err => {
                            console.error('Error loading inventory:', err);
                            this.loadingInventory = false;
                        });
                }
            }))
        })
    </script>
    @endpush
@endsection
