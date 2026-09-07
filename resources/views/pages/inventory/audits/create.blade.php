@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb pageTitle="Nueva Auditoría de Inventario" />
        <a href="{{ route('inventory-audits.index') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-gray-100 px-4 py-2.5 text-sm font-bold text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300">
            <span class="material-symbols-outlined text-sm">arrow_back</span>
            Ver Listado
        </a>
    </div>

    @if($errors->any())
        <div class="rounded-2xl border border-red-200 bg-red-50 p-5 dark:border-red-500/30 dark:bg-red-500/10">
            <div class="flex items-center gap-2 text-red-600 dark:text-red-400 mb-2">
                <span class="material-symbols-outlined">report</span>
                <h4 class="font-bold">Se encontraron errores:</h4>
            </div>
            <ul class="list-inside list-disc text-sm text-red-600 dark:text-red-400">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Formulario Principal -->
        <div class="lg:col-span-8 space-y-6">
            <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8 relative overflow-hidden">
                <div class="relative z-10 flex items-center justify-between mb-8">
                    <div>
                        <h2 class="text-xl font-black text-gray-900 dark:text-white flex items-center gap-3">
                            <span class="material-symbols-outlined text-brand-600 rounded-lg bg-brand-50 p-2 dark:bg-brand-500/10">fact_check</span>
                            Configurar Auditoría
                        </h2>
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                            Inicia una congelación táctica de almacén para verificar consistencias entre sistema y stock físico.
                        </p>
                    </div>
                </div>

                <form action="{{ route('inventory-audits.store') }}" method="POST" class="space-y-6 relative z-10">
                    @csrf

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div class="space-y-2">
                            <label class="text-xs font-bold uppercase tracking-widest text-gray-400">Nombre de la Auditoría</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">label</span>
                                <input type="text" name="name" value="{{ old('name') }}" required
                                    placeholder="Ej: Auditoría Mensual Almacén Central"
                                    class="w-full appearance-none rounded-2xl border border-gray-200 bg-gray-50 px-4 py-3 pl-12 text-sm font-medium text-gray-900 transition-all focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white placeholder:text-gray-400">
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="text-xs font-bold uppercase tracking-widest text-gray-400">Almacén a Auditar</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 z-10 text-gray-400 pointer-events-none">warehouse</span>
                                <select name="warehouse_id" required
                                    class="w-full appearance-none rounded-2xl border border-gray-200 bg-gray-50 px-4 py-3 pl-12 text-sm font-medium text-gray-900 transition-all focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    <option value="">Selecciona un almacén</option>
                                    @foreach($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                            {{ $warehouse->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 flex items-center px-1 text-gray-400">
                                    <span class="material-symbols-outlined text-xl">expand_more</span>
                                </div>
                            </div>
                        </div>

                        <!-- Tipos de Dispositivos a Auditar -->
                        <div class="space-y-3 md:col-span-2 mt-2">
                            <label class="text-xs font-bold uppercase tracking-widest text-gray-400">¿Qué componentes deseas auditar?</label>
                            <div class="flex flex-col gap-3">

                                {{-- GPS: Encabezado de sección --}}
                                <div class="rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                                    <div class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 flex items-center gap-2 border-b border-gray-200 dark:border-gray-700">
                                        <span class="material-symbols-outlined text-lg text-gray-500">satellite_alt</span>
                                        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">Dispositivos GPS</span>
                                    </div>
                                    <div class="flex flex-col sm:flex-row divide-y sm:divide-y-0 sm:divide-x divide-gray-100 dark:divide-gray-700">

                                        {{-- Sub-opción: En Stock --}}
                                        <label class="relative flex cursor-pointer items-start gap-3 p-4 transition-all hover:bg-gray-50 has-[:checked]:bg-brand-50/50 dark:hover:bg-gray-700/50 dark:has-[:checked]:bg-brand-500/10 flex-1">
                                            <div class="flex h-5 items-center pt-0.5">
                                                <input type="checkbox" name="audit_gps_stock" value="1"
                                                    {{ old('audit_gps_stock', '1') ? 'checked' : '' }}
                                                    class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-600 dark:border-gray-600 dark:bg-gray-700">
                                            </div>
                                            <div class="flex flex-col">
                                                <span class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-900/40">
                                                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                                    </span>
                                                    GPS en Stock
                                                </span>
                                                <span class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Equipos en almacén físico (stock, revisión, dañados).</span>
                                            </div>
                                        </label>

                                        {{-- Sub-opción: Programados --}}
                                        <label class="relative flex cursor-pointer items-start gap-3 p-4 transition-all hover:bg-gray-50 has-[:checked]:bg-brand-50/50 dark:hover:bg-gray-700/50 dark:has-[:checked]:bg-brand-500/10 flex-1">
                                            <div class="flex h-5 items-center pt-0.5">
                                                <input type="checkbox" name="audit_gps_programmed" value="1"
                                                    {{ old('audit_gps_programmed') ? 'checked' : '' }}
                                                    class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-600 dark:border-gray-600 dark:bg-gray-700">
                                            </div>
                                            <div class="flex flex-col">
                                                <span class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/40">
                                                        <span class="h-2 w-2 rounded-full bg-blue-500"></span>
                                                    </span>
                                                    GPS Programados
                                                </span>
                                                <span class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Equipos listos para instalar (programados y en tránsito).</span>
                                            </div>
                                        </label>

                                    </div>
                                </div>

                                {{-- SIM Cards --}}
                                <label class="relative flex cursor-pointer items-start gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm transition-all hover:bg-gray-50 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/50 has-[:checked]:ring-1 has-[:checked]:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700/50 dark:has-[:checked]:border-brand-500 dark:has-[:checked]:bg-brand-500/10">
                                    <div class="flex h-6 items-center">
                                        <input type="checkbox" name="audit_sims" value="1" checked class="h-5 w-5 rounded border-gray-300 text-brand-600 focus:ring-brand-600 dark:border-gray-600 dark:bg-gray-700">
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                            <span class="material-symbols-outlined text-gray-400 text-lg">sim_card</span> Tarjetas SIM
                                        </span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">Líneas de conectividad M2M (ICCIDs).</span>
                                    </div>
                                </label>

                            </div>
                        </div>
                    </div>

                    <div class="pt-6 border-t border-gray-100 dark:border-gray-800 flex justify-end">
                        <button type="submit"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-brand-600 px-8 py-4 text-sm font-black uppercase tracking-widest text-white shadow-xl shadow-brand-200 transition-all hover:bg-brand-700 hover:-translate-y-0.5 focus:outline-none focus:ring-4 focus:ring-brand-500/30 dark:shadow-none">
                            <span class="material-symbols-outlined">play_circle</span>
                            INICIAR AUDITORÍA
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Panel Lateral Instrucciones -->
        <div class="lg:col-span-4 space-y-6">
            <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-4 flex items-center gap-3">
                    <div class="rounded-full bg-yellow-100 p-2 text-yellow-600 dark:bg-yellow-500/20 dark:text-yellow-400">
                        <span class="material-symbols-outlined">lightbulb</span>
                    </div>
                    <h3 class="font-black text-gray-900 dark:text-white uppercase tracking-tight">¿Qué ocurre al iniciar?</h3>
                </div>

                <ul class="space-y-4 text-sm text-gray-600 dark:text-gray-300">
                    <li class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-gray-400 text-lg shrink-0 mt-0.5">filter_1</span>
                        <span>El sistema tomará una <strong>foto instantánea</strong> de todos los dispositivos que se encuentran actualmente registrados en el almacén seleccionado.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-gray-400 text-lg shrink-0 mt-0.5">filter_2</span>
                        <span>Todos los equipos aparecerán listados como <strong>"Faltantes"</strong> de forma predeterminada, a la espera de ser hallados y confirmados.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-gray-400 text-lg shrink-0 mt-0.5">filter_3</span>
                        <span>Podrás verificar el stock físico usando dos métodos: <strong>Escaner de celular</strong> (integrado) o subida masiva de data mediante <strong>plantilla Excel</strong>.</span>
                    </li>
                </ul>

                <div class="mt-6 rounded-2xl bg-white p-4 border border-blue-100 shadow-sm dark:bg-gray-800 dark:border-blue-900/40 flex items-start gap-3">
                    <span class="material-symbols-outlined text-blue-500 shrink-0">info</span>
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400 mb-1">
                            Dispositivos Sobrantes
                        </h4>
                        <p class="text-[11px] leading-relaxed text-gray-500 dark:text-gray-400">
                            Si el sistema lee un dispositivo que <b>no estaba en el almacén elegido</b> (o estaba en otra base), te lo marcará automáticamente como un equipo "Sobrante".
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
