@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Sincronización Inteligente" />
            <div class="flex items-center gap-3">
                <x-ui.button variant="secondary" size="md" href="{{ route('reports.installations.index') }}">
                    <span class="material-symbols-outlined">analytics</span>
                    Ver Historial de Instalación
                </x-ui.button>
                <x-ui.button variant="outline" size="md" href="{{ route('gps-devices.index') }}">
                    <span class="material-symbols-outlined">arrow_back</span>
                    Volver al Inventario
                </x-ui.button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Formulario Principal -->
            <div class="lg:col-span-8 space-y-6">
                <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                    <div class="p-5 flex items-center gap-3">
                        <span class="material-symbols-outlined text-brand-500">sync_saved_locally</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Carga de Reporte Maestro</h3>
                    </div>

                    <div class="header-separator"></div>

                    <div class="p-8">
                        <form action="{{ route('gps-devices.sync.preview') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
                            @csrf
                             <div class="space-y-4">
                                <p class="text-[11px] font-black uppercase tracking-widest text-gray-400">Seleccionar Reporte de Plataforma</p>
                                <div class="relative group">
                                    <input type="file" name="report_file" required
                                           class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                           onchange="if(this.files[0]) this.nextElementSibling.querySelector('.file-name').textContent = this.files[0].name"
                                    >
                                    <div class="border-2 border-dashed border-gray-200 dark:border-gray-700 rounded-2xl p-10 flex flex-col items-center justify-center gap-4 transition-all group-hover:border-brand-300 dark:group-hover:border-brand-500/30 group-hover:bg-brand-50/10 dark:group-hover:bg-brand-500/5">
                                        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-50 text-gray-400 dark:bg-gray-800 transition-colors group-hover:bg-brand-50 group-hover:text-brand-600 dark:group-hover:bg-brand-500/10">
                                            <span class="material-symbols-outlined text-4xl">cloud_upload</span>
                                        </div>
                                        <div class="text-center">
                                            <p class="text-sm font-black text-gray-700 dark:text-gray-300 file-name uppercase tracking-tight">Haz clic o arrastra tu reporte aquí</p>
                                            <p class="text-xs font-medium text-gray-400 mt-1">Formatos aceptados: .xlsx, .xls, .csv</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Toggle para Warehouse Sync --}}
                            <div class="rounded-3xl border border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50 p-6" x-data="{ syncWarehouse: false }">
                                <div class="mb-4 flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="rounded-full bg-brand-100 p-2 text-brand-600 dark:bg-brand-500/20 dark:text-brand-400">
                                            <span class="material-symbols-outlined text-lg">warehouse</span>
                                        </div>
                                        <h3 class="font-black text-gray-900 dark:text-white uppercase tracking-tight text-sm">Regularizar Equipos en Almacén</h3>
                                    </div>
                                </div>
                                <p class="mb-4 text-[11px] leading-relaxed text-gray-500 dark:text-gray-400 uppercase font-bold tracking-tight">
                                    Si el equipo aparece en plataforma pero sigue en "Almacén", se moverá automáticamente al PD detectado y pasará a Instalado.
                                </p>
                                <label class="flex cursor-pointer select-none items-center justify-center gap-4 p-3 border border-gray-200 rounded-2xl dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <span class="text-xs font-black uppercase transition-colors" :class="!syncWarehouse ? 'text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-600'">No</span>
                                    <div class="relative">
                                        <input type="checkbox" name="sync_warehouse" value="1" class="sr-only" x-model="syncWarehouse" />
                                        <div class="block h-6 w-11 rounded-full border border-transparent transition-colors"
                                            :class="syncWarehouse ? 'bg-brand-500' : 'bg-gray-200 dark:bg-white/10'">
                                        </div>
                                        <div :class="syncWarehouse ? 'translate-x-full' : 'translate-x-0'"
                                            class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200 ease-in-out">
                                        </div>
                                    </div>
                                    <span class="text-xs font-black uppercase transition-colors" :class="syncWarehouse ? 'text-brand-600 dark:text-brand-400' : 'text-gray-400 dark:text-gray-600'">Sí</span>
                                </label>
                            </div>

                            {{-- Toggle: Proteger Estado (No Desinstalar) --}}
                            <div class="rounded-3xl border border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50 p-6" x-data="{ skipUninstall: false }">
                                <div class="mb-4 flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="rounded-full bg-rose-100 p-2 text-rose-600 dark:bg-rose-500/20 dark:text-rose-400">
                                            <span class="material-symbols-outlined text-lg">shield_lock</span>
                                        </div>
                                        <h3 class="font-black text-gray-900 dark:text-white uppercase tracking-tight text-sm">Proteger Estado (No Desinstalar)</h3>
                                    </div>
                                </div>
                                <p class="mb-4 text-[11px] leading-relaxed text-gray-500 dark:text-gray-400 uppercase font-bold tracking-tight">
                                    Los equipos instalados que no aparezcan en el reporte <span class="text-rose-600 dark:text-rose-400">NO</span> serán marcados como desinstalados. Útil para reportes parciales.
                                </p>
                                <label class="flex cursor-pointer select-none items-center justify-center gap-4 p-3 border border-gray-200 rounded-2xl dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <span class="text-xs font-black uppercase transition-colors" :class="!skipUninstall ? 'text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-600'">No</span>
                                    <div class="relative">
                                        <input type="checkbox" name="skip_uninstall" value="1" class="sr-only" x-model="skipUninstall" />
                                        <div class="block h-6 w-11 rounded-full border border-transparent transition-colors"
                                            :class="skipUninstall ? 'bg-rose-500' : 'bg-gray-200 dark:bg-white/10'">
                                        </div>
                                        <div :class="skipUninstall ? 'translate-x-full' : 'translate-x-0'"
                                            class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200 ease-in-out">
                                        </div>
                                    </div>
                                    <span class="text-xs font-black uppercase transition-colors" :class="skipUninstall ? 'text-rose-600 dark:text-rose-400' : 'text-gray-400 dark:text-gray-600'">Sí</span>
                                </label>
                            </div>

                            <div class="flex items-center justify-end gap-4">
                                <x-ui.button type="submit" variant="grad-primary" size="lg" class="px-10">
                                    <span class="material-symbols-outlined text-lg">analytics</span>
                                    Analizar y Previsualizar
                                </x-ui.button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Panel Lateral -->
            <div class="lg:col-span-4 space-y-6">
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="mb-5 flex items-center gap-3">
                        <div class="rounded-xl bg-blue-50 p-2 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                            <span class="material-symbols-outlined">help_center</span>
                        </div>
                        <h3 class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-widest">Guía de Pulse Sync</h3>
                    </div>

                    <div class="space-y-5">
                        <div class="flex gap-4">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                <span class="material-symbols-outlined text-base">directions_car</span>
                            </div>
                            <div>
                                <p class="text-[11px] font-black text-gray-900 dark:text-white uppercase tracking-tight">Vínculo de Vehículos</p>
                                <p class="text-[10px] text-gray-500 leading-relaxed mt-0.5">Sincroniza placa, modelo y fecha de instalación real desde el reporte.</p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                                <span class="material-symbols-outlined text-base">location_home</span>
                            </div>
                            <div>
                                <p class="text-[11px] font-black text-gray-900 dark:text-white uppercase tracking-tight">Smart Distribution</p>
                                <p class="text-[10px] text-gray-500 leading-relaxed mt-0.5">Mueve los equipos a sus Puntos de Distribución mediante lógica difusa de nombres.</p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                                <span class="material-symbols-outlined text-base">leak_remove</span>
                            </div>
                            <div>
                                <p class="text-[11px] font-black text-gray-900 dark:text-white uppercase tracking-tight">Auto-Limpieza</p>
                                <p class="text-[10px] text-gray-500 leading-relaxed mt-0.5">Dispositivos ausentes en el reporte pasan automáticamente a <b class="text-rose-600">Desinstalado</b>.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

