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

    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
        <form action="{{ route('inventory-audits.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="space-y-1.5">
                    <label class="px-1 text-xs font-bold uppercase tracking-wider text-gray-400">Nombre de la Auditoría</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">label</span>
                        <input type="text" name="name" value="{{ old('name') }}" required
                            placeholder="Ej: Auditoría Mensual Almacén Central"
                            class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="px-1 text-xs font-bold uppercase tracking-wider text-gray-400">Almacén a Auditar</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 z-10 text-gray-400">warehouse</span>
                        <select name="warehouse_id" required
                            class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
                            <option value="">Selecciona un almacén</option>
                            @foreach($warehouses as $warehouse)
                                <option value="{{ $warehouse->id }}" {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                    {{ $warehouse->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-amber-100 bg-amber-50/50 p-5 dark:border-amber-500/20 dark:bg-amber-500/5 flex items-start gap-3">
                <span class="material-symbols-outlined text-amber-500 shrink-0">info</span>
                <div>
                    <p class="text-sm font-bold text-amber-800 dark:text-amber-300">¿Qué ocurre al iniciar?</p>
                    <p class="text-xs text-amber-700 dark:text-amber-400 mt-1">
                        Al crear la auditoría, el sistema tomará una <strong>foto instantánea</strong> de todos los dispositivos GPS
                        que se encuentran actualmente en el almacén seleccionado. Todos aparecerán como "Faltantes" hasta que
                        vayas confirmando su presencia física mediante escaneo o Excel.
                    </p>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-2xl bg-brand-600 px-10 py-4 text-sm font-black text-white shadow-lg hover:bg-brand-700 transition-all">
                    <span class="material-symbols-outlined">play_circle</span>
                    INICIAR AUDITORÍA
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
