@extends('layouts.app')


@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb pageTitle="Detalle de Ubicación" />
        <div class="flex flex-wrap items-center gap-2">
            @can('distributions.create_from_point')
                <x-ui.button variant="brand" size="sm" href="{{ route('inventory.distributions.create', ['source_id' => $distributionPoint->id]) }}">
                    <span class="material-symbols-outlined !text-sm">share</span>
                    Distribuir desde aquí
                </x-ui.button>
            @endcan
            <x-ui.button variant="outline" size="sm" href="{{ route('distribution-points.index') }}">
                <span class="material-symbols-outlined !text-sm">arrow_back</span>
                Regresar a la Lista
            </x-ui.button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Sidebar Hub -->
        <div class="lg:col-span-1 space-y-6">
            <!-- Point Card -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 relative overflow-hidden">
                <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-brand-500/5 dark:bg-brand-500/10 blur-2xl"></div>

                <div class="relative z-10">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="h-12 w-12 rounded-xl bg-brand-50 dark:bg-brand-900/30 flex items-center justify-center text-brand-600 dark:text-brand-400">
                            <span class="material-symbols-outlined text-3xl">store</span>
                        </div>
                        <div>
                            <h2 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight">{{ $distributionPoint->name }}</h2>
                            <span class="px-2 py-0.5 rounded-md bg-brand-100 dark:bg-brand-500/20 text-[10px] font-black uppercase text-brand-800 dark:text-brand-300 tracking-widest">
                                {{ $distributionPoint->type }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-4 pt-4 border-t border-gray-100 dark:border-gray-700/60">
                        <div class="flex items-start gap-3">
                            <span class="material-symbols-outlined text-gray-400 text-sm mt-0.5">location_on</span>
                            <p class="text-xs font-medium text-gray-600 dark:text-gray-400 leading-relaxed">{{ $distributionPoint->address ?: 'Sin dirección registrada' }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-gray-400 text-sm">person</span>
                            <p class="text-xs font-bold text-gray-700 dark:text-gray-300">{{ $distributionPoint->contact_name ?: 'Sin contacto' }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-gray-400 text-sm">call</span>
                            <p class="text-xs font-black text-gray-900 dark:text-white">{{ $distributionPoint->contact_phone ?: 'Sin teléfono' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Real-time Stats -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <h3 class="text-[10px] items-center gap-2 flex font-black uppercase tracking-[2px] text-gray-400 mb-6">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    Inventario Activo
                </h3>

                <div class="grid grid-cols-1 gap-4">
                    <div class="p-4 rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/50">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[10px] font-black text-gray-500 uppercase tracking-widest">Dispositivos GPS</span>
                            <span class="material-symbols-outlined text-emerald-500">router</span>
                        </div>
                        <p class="text-3xl font-black text-gray-900 dark:text-white">{{ $activeGps->count() }}</p>
                    </div>

                    @can('distribution_points.view_materials')
                    <div class="p-4 rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/50">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[10px] font-black text-gray-500 uppercase tracking-widest">Tipos Material</span>
                            <span class="material-symbols-outlined text-blue-500">inventory_2</span>
                        </div>
                        <p class="text-3xl font-black text-gray-900 dark:text-white">{{ $activeMaterials->count() }}</p>
                    </div>
                    @endcan
                </div>
            </div>
        </div>

        <!-- Inventory List and History -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Tabs Navigation -->
            <div x-data="{ tab: 'history' }" class="space-y-6">
                <div class="flex items-center p-1 rounded-xl bg-gray-100 dark:bg-gray-900 w-fit">
                    <button @click="tab = 'history'" :class="tab === 'history' ? 'bg-white dark:bg-gray-800 shadow-sm text-brand-600 dark:text-white' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'" class="px-6 py-2 rounded-lg text-xs font-black uppercase tracking-widest transition-all">
                        Historial Entregas
                    </button>
                    <button @click="tab = 'gps'" :class="tab === 'gps' ? 'bg-white dark:bg-gray-800 shadow-sm text-brand-600 dark:text-white' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'" class="px-6 py-2 rounded-lg text-xs font-black uppercase tracking-widest transition-all">
                        Listado GPS
                    </button>
                    <button @click="tab = 'returns'" :class="tab === 'returns' ? 'bg-white dark:bg-gray-800 shadow-sm text-brand-600 dark:text-white' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'" class="px-6 py-2 rounded-lg text-xs font-black uppercase tracking-widest transition-all">
                        Salidas / Retornos
                    </button>
                    @can('distribution_points.view_materials')
                    <button @click="tab = 'materials'" :class="tab === 'materials' ? 'bg-white dark:bg-gray-800 shadow-sm text-brand-600 dark:text-white' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'" class="px-6 py-2 rounded-lg text-xs font-black uppercase tracking-widest transition-all">
                        Materiales
                    </button>
                    @endcan
                </div>

                <!-- History List -->
                <div x-show="tab === 'history'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2"
                     x-data="{
                        search: '',
                        filtersOpen: false,
                        columns: [
                            { id: 0, name: 'Cód. Entrega', visible: true },
                            { id: 1, name: 'Cód. Verificación', visible: true },
                            { id: 2, name: 'Fecha', visible: true },
                            { id: 3, name: 'Contenido', visible: true },
                            { id: 4, name: 'Estado', visible: true }
                        ],
                        toggleColumn(col) {
                            const dt = $('#table-history').DataTable();
                            dt.column(col.id).visible(col.visible);
                        }
                     }">
                    <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                        <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-3">
                                <span class="material-symbols-outlined text-brand-500">receipt_long</span>
                                <h3 class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-widest">Relación de Entregas y Despachos</h3>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                                    <input type="text" x-model="search"
                                        @input="$('#table-history').DataTable().search(search).draw()"
                                        placeholder="Buscar entrega..."
                                        class="h-10 rounded-lg border border-gray-300 bg-white dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 outline-none transition-all">
                                </div>

                                <div class="relative" @click.away="filtersOpen = false">
                                    <button @click="filtersOpen = !filtersOpen"
                                        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                                        <span class="material-symbols-outlined text-base">filter_list</span>
                                        Filtros
                                    </button>

                                    <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                                        class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                                        <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Columnas Visibles</p>
                                        <div class="space-y-1">
                                            <template x-for="col in columns" :key="col.id">
                                                <label class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                                    <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                                        class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300" x-text="col.name"></span>
                                                </label>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="header-separator"></div>

                        <div class="max-w-full overflow-x-auto">
                            <table class="w-full text-left display" id="table-history">
                                <thead>
                                    <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                        <th>Guía de Entrega</th>
                                        <th>Verificación</th>
                                        <th>Fecha</th>
                                        <th>Contenido</th>
                                        <th>Estado</th>
                                        <th class="text-right">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- GPS Inventory List -->
                <div x-show="tab === 'gps'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2"
                     x-data="{
                        search: '',
                        filtersOpen: false,
                        selectedGps: [],
                        showTransferModal: false,
                        targetPointId: '',
                        transferType: 'individual',
                        boxCode: '',
                        isProcessing: false,
                        columns: [
                            { id: 0, name: 'Check', visible: true },
                            { id: 1, name: 'IMEI', visible: true },
                            { id: 2, name: 'Modelo', visible: true },
                            { id: 3, name: 'Estado', visible: true }
                        ],
                        toggleAll(e) {
                            if (e.target.checked) {
                                const checkboxes = document.querySelectorAll('.gps-checkbox');
                                this.selectedGps = Array.from(checkboxes).map(cb => cb.value);
                            } else {
                                this.selectedGps = [];
                            }
                        },
                        toggleColumn(col) {
                            const dt = $('#table-active-gps').DataTable();
                            dt.column(col.id).visible(col.visible);
                        },
                        async processTransfer() {
                            if (!this.targetPointId) {
                                Swal.fire('Error', 'Seleccione una ubicación de destino', 'error');
                                return;
                            }
                            if (this.transferType === 'individual' && this.selectedGps.length === 0) {
                                Swal.fire('Error', 'No hay equipos seleccionados', 'error');
                                return;
                            }
                            if (this.transferType === 'box' && !this.boxCode) {
                                Swal.fire('Error', 'Ingrese el código de la caja', 'error');
                                return;
                            }

                            this.isProcessing = true;
                            try {
                                const response = await fetch('{{ route('distribution-points.mass-transfer', $distributionPoint->id) }}', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                    },
                                    body: JSON.stringify({
                                        type: this.transferType,
                                        target_point_id: this.targetPointId,
                                        gps_ids: this.selectedGps,
                                        box_code: this.boxCode
                                    })
                                });
                                const result = await response.json();
                                if (result.success) {
                                    Swal.fire('Éxito', result.success, 'success').then(() => {
                                        window.location.reload();
                                    });
                                } else {
                                    Swal.fire('Error', result.error, 'error');
                                }
                            } catch (error) {
                                Swal.fire('Error', 'Ocurrió un error inesperado', 'error');
                            } finally {
                                this.isProcessing = false;
                            }
                        }
                     }">
                    <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                        <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-3">
                                <span class="material-symbols-outlined text-brand-500">router</span>
                                <h3 class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-widest">Equipos en Posesión</h3>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                                    <input type="text" x-model="search"
                                        @input="$('#table-active-gps').DataTable().search(search).draw()"
                                        placeholder="Buscar equipo..."
                                        class="h-10 rounded-lg border border-gray-300 bg-white dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 outline-none transition-all">
                                </div>

                                <div class="relative" @click.away="filtersOpen = false">
                                    <button @click="filtersOpen = !filtersOpen"
                                        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                                        <span class="material-symbols-outlined text-base">filter_list</span>
                                        Filtros
                                    </button>

                                    <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                                        class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                                        <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Columnas Visibles</p>
                                        <div class="space-y-1">
                                            <template x-for="col in columns" :key="col.id">
                                                <label class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                                    <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                                        class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300" x-text="col.name"></span>
                                                </label>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                <button @click="showTransferModal = true; transferType = 'box'" class="inline-flex items-center gap-2 rounded-lg bg-gray-900 px-4 py-2.5 text-xs font-black uppercase text-white shadow-lg hover:bg-black transition-all">
                                    <span class="material-symbols-outlined text-base">inventory_2</span>
                                    Traslado por Caja
                                </button>
                            </div>
                        </div>

                        <div class="header-separator"></div>

                        <div class="max-w-full overflow-x-auto">
                            <table class="w-full text-left display" id="table-active-gps">
                                <thead>
                                    <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                        <th class="px-5 py-3 w-10">
                                            <input type="checkbox" @change="toggleAll($event)" class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                        </th>
                                        <th class="px-5 py-3">IMEI</th>
                                        <th class="px-5 py-3">Modelo</th>
                                        <th class="px-5 py-3 text-right">Estado</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                                    @foreach($activeGps as $gps)
                                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/2 transition-colors">
                                            <td class="px-5 py-3.5">
                                                <input type="checkbox" value="{{ $gps->id }}" x-model="selectedGps" class="gps-checkbox h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                            </td>
                                            <td class="px-5 py-3.5 text-xs font-bold font-mono text-gray-900 dark:text-white">{{ $gps->imei }}</td>
                                            <td class="px-5 py-3.5 text-xs font-medium text-gray-600 dark:text-gray-400">{{ $gps->model }}</td>
                                            <td class="px-5 py-3.5 text-right">
                                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] font-black uppercase tracking-tighter bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-400">
                                                    En Ubicación
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Mass Actions Bar -->
                        <div x-show="selectedGps.length > 0" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-y-full" x-transition:leave="transition ease-in duration-300" x-transition:leave-end="translate-y-full"
                            class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 bg-gray-900 dark:bg-brand-600 text-white px-6 py-4 rounded-2xl shadow-2xl flex items-center gap-6 border border-white/10 backdrop-blur-md">
                            <div class="flex items-center gap-2">
                                <span class="bg-white/20 h-8 w-8 rounded-lg flex items-center justify-center font-black text-sm" x-text="selectedGps.length"></span>
                                <span class="text-xs font-bold uppercase tracking-widest">Equipos Seleccionados</span>
                            </div>
                            <div class="h-8 w-px bg-white/10"></div>
                            <button @click="showTransferModal = true" class="flex items-center gap-2 bg-white text-gray-900 px-4 py-2 rounded-xl text-xs font-black uppercase tracking-tight hover:bg-gray-100 transition-colors">
                                <span class="material-symbols-outlined text-base">move_up</span>
                                Trasladar
                            </button>
                            <button @click="selectedGps = []" class="text-xs font-bold uppercase tracking-widest opacity-60 hover:opacity-100 transition-opacity">Cancelar</button>
                        </div>

                        <!-- Transfer Modal -->
                        <div x-show="showTransferModal" class="fixed inset-0 z-[60] overflow-y-auto" style="display: none;">
                            <div class="flex items-center justify-center min-h-screen p-4">
                                <div @click="showTransferModal = false" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity"></div>

                                <div class="relative bg-white dark:bg-gray-900 rounded-3xl shadow-2xl max-w-md w-full p-8 overflow-hidden">
                                    <div class="absolute -right-10 -top-10 h-32 w-32 rounded-full bg-brand-500/10 blur-3xl"></div>

                                    <div class="relative shrink-0 flex items-center gap-4 mb-6">
                                        <div class="h-14 w-14 rounded-2xl bg-brand-50 dark:bg-brand-900/30 flex items-center justify-center text-brand-600 dark:text-brand-400">
                                            <span class="material-symbols-outlined text-3xl">move_to_inbox</span>
                                        </div>
                                        <div>
                                            <h3 class="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight">Traslado Masivo</h3>
                                            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mt-0.5">Mover a otra ubicación</p>
                                        </div>
                                    </div>

                                    <div class="space-y-6">
                                        <!-- Mode Toggle -->
                                        <div class="flex p-1 rounded-xl bg-gray-100 dark:bg-gray-800">
                                            <button @click="transferType = 'individual'" :class="transferType === 'individual' ? 'bg-white dark:bg-gray-700 shadow-sm text-brand-600 dark:text-white' : 'text-gray-500'" class="flex-1 py-2 rounded-lg text-[10px] font-black uppercase tracking-widest transition-all">Individual</button>
                                            <button @click="transferType = 'box'" :class="transferType === 'box' ? 'bg-white dark:bg-gray-700 shadow-sm text-brand-600 dark:text-white' : 'text-gray-500'" class="flex-1 py-2 rounded-lg text-[10px] font-black uppercase tracking-widest transition-all">Por Caja</button>
                                        </div>

                                        <div x-show="transferType === 'individual'">
                                            <label class="block text-[10px] font-black uppercase text-gray-400 tracking-widest mb-2">Equipos Seleccionados</label>
                                            <div class="bg-gray-50 dark:bg-gray-800 rounded-xl p-3 border border-gray-100 dark:border-gray-700 text-xs font-bold text-gray-600 dark:text-gray-300">
                                                <span x-text="selectedGps.length"></span> equipos marcados en la tabla.
                                            </div>
                                        </div>

                                        <div x-show="transferType === 'box'">
                                            <label class="block text-[10px] font-black uppercase text-gray-400 tracking-widest mb-2">Código de Caja</label>
                                            <input type="text" x-model="boxCode" placeholder="Ingrese el código de caja" class="w-full rounded-2xl border-2 border-gray-100 bg-gray-50 p-4 text-xs font-bold text-gray-800 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 dark:border-gray-800 dark:bg-gray-800 dark:text-white transition-all uppercase">
                                        </div>

                                        <div>
                                            <label class="block text-[10px] font-black uppercase text-gray-400 tracking-widest mb-2">Ubicación de Destino</label>
                                            <select x-model="targetPointId" class="w-full rounded-2xl border-2 border-gray-100 bg-gray-50 p-4 text-xs font-bold text-gray-800 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 dark:border-gray-800 dark:bg-gray-800 dark:text-white transition-all">
                                                <option value="">Seleccione destino...</option>
                                                @foreach($authorizedPoints as $point)
                                                    <option value="{{ $point->id }}">{{ $point->name }} ({{ $point->type }})</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="rounded-2xl bg-amber-50 dark:bg-amber-500/10 p-4 border border-amber-100 dark:border-amber-500/20">
                                            <div class="flex gap-3">
                                                <span class="material-symbols-outlined text-amber-600 text-xl">warning</span>
                                                <p class="text-[11px] font-medium text-amber-800 dark:text-amber-400 leading-relaxed">
                                                    Esta acción moverá los equipos de forma inmediata a la nueva ubicación. Verifique los datos antes de confirmar.
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex flex-col gap-3 pt-2">
                                            <button @click="processTransfer()" :disabled="isProcessing"
                                                class="w-full bg-brand-600 text-white rounded-2xl py-4 text-sm font-black uppercase tracking-widest shadow-xl shadow-brand-500/20 hover:bg-brand-700 transition-all flex items-center justify-center gap-3 disabled:opacity-50">
                                                <template x-if="isProcessing">
                                                    <span class="h-4 w-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                                                </template>
                                                <span x-text="isProcessing ? 'Procesando...' : 'Confirmar Traslado'"></span>
                                            </button>
                                            <button @click="showTransferModal = false" class="w-full py-4 text-xs font-black uppercase text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 tracking-widest">
                                                Cancelar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Returns List -->
                <div x-show="tab === 'returns'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2">
                    <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                        <div class="p-5 flex items-center gap-3 border-b border-gray-100 dark:border-gray-700/60">
                            <span class="material-symbols-outlined text-amber-500">logout</span>
                            <h3 class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-widest">Historial de Salidas y Equipos Retornados</h3>
                        </div>
                        <div class="max-w-full overflow-x-auto">
                            <table class="w-full text-left">
                                <thead>
                                    <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                        <th class="px-5 py-3">Equipo / Material</th>
                                        <th class="px-5 py-3">Fecha Salida</th>
                                        <th class="px-5 py-3">Motivo</th>
                                        <th class="px-5 py-3 text-right">Estado Bodega</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    @forelse($returns as $return)
                                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/2 transition-colors">
                                            <td class="px-5 py-3.5">
                                                <div class="flex flex-col">
                                                    <span class="text-xs font-bold text-gray-900 dark:text-white">
                                                        {{ $return->type === 'gps' && $return->gps ? $return->gps->imei : ($return->type === 'gps' ? 'GPS Desconocido' : 'Material') }}
                                                    </span>
                                                    <span class="text-[10px] text-gray-500 uppercase font-black">Ref: #{{ str_pad($return->distribution_drop_id, 6, '0', STR_PAD_LEFT) }}</span>
                                                </div>
                                            </td>
                                            <td class="px-5 py-3.5">
                                                <span class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ format_date($return->created_at) }}</span>
                                            </td>
                                            <td class="px-5 py-3.5">
                                                <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-gray-600 uppercase dark:bg-gray-700 dark:text-gray-300">
                                                    {{ $return->reason }}
                                                </span>
                                            </td>
                                            <td class="px-5 py-3.5 text-right">
                                                @if($return->confirmed_at)
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-black uppercase text-emerald-600 dark:text-emerald-400">
                                                        <span class="material-symbols-outlined text-sm">check_circle</span>
                                                        Recibido
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-black uppercase text-amber-500">
                                                        <span class="material-symbols-outlined text-sm">schedule</span>
                                                        En Camino
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-5 py-10 text-center text-gray-400">
                                                <p class="text-xs font-black uppercase tracking-widest">No hay registros de salida para esta ubicación</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @can('distribution_points.view_materials')
                <!-- Materials List -->
                <div x-show="tab === 'materials'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @forelse($activeMaterials as $name => $qty)
                            <div class="p-5 rounded-2xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800 shadow-sm flex items-center gap-4 group hover:border-brand-500/30 transition-colors">
                                <div class="h-12 w-12 rounded-xl bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center text-blue-600 dark:text-blue-400 group-hover:scale-110 transition-transform">
                                    <span class="material-symbols-outlined text-2xl">box</span>
                                </div>
                                <div class="flex-1">
                                    <p class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-tight">{{ $name }}</p>
                                    <p class="text-[10px] font-black text-gray-500 uppercase tracking-widest mt-0.5">Disponibles: <span class="text-blue-600 dark:text-blue-400">{{ $qty }}</span></p>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full p-10 rounded-2xl border border-dashed border-gray-300 dark:border-gray-700 flex flex-col items-center justify-center text-gray-400">
                                <span class="material-symbols-outlined text-4xl mb-2">inventory_2</span>
                                <p class="text-xs font-black uppercase tracking-widest">Sin materiales registrados</p>
                            </div>
                        @endforelse
                    </div>
                </div>
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            const tableHistory = initTailwindDataTable('#table-history', {
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('api.distribution-points.history', $distributionPoint->id) }}',
                    type: 'GET'
                },
                columns: [
                    { data: 'guide_html', name: 'guide_id' },
                    { data: 'verification_html', name: 'verification_code' },
                    { data: 'date_html', name: 'created_at' },
                    { data: 'content_html', orderable: false },
                    { data: 'status_html', name: 'status' },
                    { data: 'actions_html', orderable: false, className: 'text-right' }
                ],
                pdfOrientation: 'landscape',
                buttons: [
                    {
                        extend: 'csv',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                        exportOptions: { columns: ':visible', format: window.getExportFormatter() }
                    },
                    {
                        extend: 'excel',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                        exportOptions: { columns: ':visible', format: window.getExportFormatter() }
                    },
                    {
                        extend: 'pdf',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                        orientation: 'landscape',
                        exportOptions: { columns: ':visible', format: window.getExportFormatter() }
                    },
                    {
                        extend: 'print',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                        exportOptions: { columns: ':visible', format: window.getExportFormatter() }
                    }
                ],
                pageLength: 10,
                order: [[2, "desc"]]
            });

            const tableGps = initTailwindDataTable('#table-active-gps', {
                disableAutoIndex: true,
                pdfOrientation: 'landscape',
                buttons: [
                    {
                        extend: 'csv',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                        exportOptions: { columns: ':visible', format: window.getExportFormatter() }
                    },
                    {
                        extend: 'excel',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                        exportOptions: { columns: ':visible', format: window.getExportFormatter() }
                    },
                    {
                        extend: 'pdf',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                        orientation: 'landscape',
                        exportOptions: { columns: ':visible', format: window.getExportFormatter() }
                    },
                    {
                        extend: 'print',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                        exportOptions: { columns: ':visible', format: window.getExportFormatter() }
                    }
                ],
                pageLength: 10,
                order: [[1, "asc"]]
            });
        });
    </script>
@endpush
