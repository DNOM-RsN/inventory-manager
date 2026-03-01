@extends('layouts.app')

@section('content')
    <div class="h-full w-full p-4 sm:p-6 lg:p-8">
        <!-- Breadcrumbs & Header -->
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Registrar GPS Desconocido" />
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-xl border-l-4 border-red-500 bg-red-50 p-4 dark:bg-red-500/10">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <span class="material-symbols-outlined text-red-500">error</span>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-red-800 dark:text-red-400">Hay errores en el formulario</h3>
                        <div class="mt-2 text-sm text-red-700 dark:text-red-300">
                            <ul class="list-disc space-y-1 pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <form action="{{ route('gps-devices.review.register-unknown', $distReturn->id) }}" method="POST" class="space-y-6">
            @csrf

            <div
                class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                <!-- Context Banner -->
                <div
                    class="bg-amber-50/50 dark:bg-amber-900/10 border-b border-amber-100 dark:border-amber-900/50 p-6 sm:p-8">
                    <h4 class="text-sm font-black uppercase tracking-wider text-amber-800 dark:text-amber-500 mb-4 sm:mb-3">
                        Detalles del Retorno Origen
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div
                            class="bg-white dark:bg-gray-900 rounded-xl p-4 sm:p-5 border border-amber-100 dark:border-gray-700 shadow-sm flex flex-col justify-center">
                            <span
                                class="block text-[11px] sm:text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-2">Reportado
                                Como</span>
                            <span
                                class="font-mono font-bold text-gray-900 dark:text-white break-words sm:text-base">{{ $distReturn->notes ?? 'Sin detalle específico' }}</span>
                        </div>
                        <div
                            class="bg-white dark:bg-gray-900 rounded-xl p-4 sm:p-5 border border-amber-100 dark:border-gray-700 shadow-sm flex flex-col justify-center">
                            <span
                                class="block text-[11px] sm:text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-2">Punto
                                Origen</span>
                            <div class="flex items-center flex-wrap gap-3">
                                <span
                                    class="font-bold text-gray-900 dark:text-white sm:text-base">{{ $distReturn->drop->location_name ?? 'N/A' }}</span>
                                @if ($distReturn->drop && $distReturn->drop->distribution_id)
                                    <a href="{{ route('inventory.distributions.show', $distReturn->drop->distribution_id) }}"
                                        target="_blank"
                                        class="inline-flex items-center gap-1.5 text-[11px] sm:text-xs font-black uppercase text-brand-600 hover:text-brand-500 bg-brand-50 hover:bg-brand-100 dark:bg-brand-500/10 dark:hover:bg-brand-500/20 px-3 py-1.5 rounded-lg transition-colors">
                                        Ver Guía <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                    <p
                        class="mt-5 text-[11px] sm:text-xs font-black text-amber-600 flex items-start sm:items-center gap-2 uppercase tracking-widest">
                        <span class="material-symbols-outlined text-[18px] shrink-0">info</span>
                        <span>Se asignará automáticamente al lote de recuperados del día actual.</span>
                    </p>
                </div>

                <!-- Form Fields -->
                <div class="p-6 sm:p-8 space-y-6 lg:space-y-8">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8">
                        <!-- Columna 1 -->
                        <div class="space-y-6 lg:space-y-8">
                            <div x-data="{ imei: '{{ old('imei') }}' }">
                                <label
                                    class="block text-xs font-black uppercase tracking-widest text-gray-700 dark:text-gray-300 mb-2.5">
                                    IMEI Real del Equipo <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="imei" required placeholder="Ej. 861234567890123" autofocus
                                    minlength="15" maxlength="15" pattern="[0-9]{15}" x-model="imei"
                                    @input="imei = $event.target.value.replace(/[^0-9]/g, '').substring(0, 15)"
                                    class="w-full h-12 rounded-xl border border-gray-300 bg-white px-4 text-base font-bold font-mono shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 dark:border-gray-600 dark:bg-gray-900 dark:text-white transition-all">
                                <p class="mt-2 text-xs"
                                    :class="imei.length === 15 ? 'text-green-600 dark:text-green-400 font-bold' :
                                        'text-gray-500 dark:text-gray-400'">
                                    <span x-show="imei.length === 15"
                                        class="material-symbols-outlined text-[14px] align-middle mr-1">check_circle</span>
                                    Asegúrate de teclear el IMEI de 15 dígitos que viene en la etiqueta del dispositivo.
                                    <span x-text="imei.length + '/15'"></span>
                                </p>
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-black uppercase tracking-widest text-gray-700 dark:text-gray-300 mb-2.5">
                                    Almacén Destino <span class="text-red-500">*</span>
                                </label>
                                <select name="warehouse_id" required
                                    class="w-full h-12 rounded-xl border border-gray-300 bg-white px-4 text-sm font-semibold shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 dark:border-gray-600 dark:bg-gray-900 dark:text-white transition-all cursor-pointer">
                                    <option value="">Selecciona el almacén donde quedará el equipo...</option>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}"
                                            {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                            {{ $warehouse->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">El equipo se ingresará al
                                    inventario y se le asignará a un lote en este almacén.</p>
                            </div>
                        </div>

                        <!-- Columna 2 -->
                        <div class="space-y-6 lg:space-y-8">
                            <div>
                                <label
                                    class="block text-xs font-black uppercase tracking-widest text-gray-700 dark:text-gray-300 mb-2.5">
                                    Modelo <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="model" required value="{{ old('model') }}"
                                    placeholder="Ej. FMB920"
                                    class="w-full h-12 rounded-xl border border-gray-300 bg-white px-4 text-sm font-semibold shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 dark:border-gray-600 dark:bg-gray-900 dark:text-white transition-all">
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-black uppercase tracking-widest text-gray-700 dark:text-gray-300 mb-2.5">
                                    Marca
                                </label>
                                <input type="text" name="brand" value="{{ old('brand') }}"
                                    placeholder="Ej. Teltonika"
                                    class="w-full h-12 rounded-xl border border-gray-300 bg-white px-4 text-sm font-semibold shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 dark:border-gray-600 dark:bg-gray-900 dark:text-white transition-all">
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    class="bg-gray-50 dark:bg-gray-800/50 px-6 sm:px-8 py-5 border-t border-gray-100 dark:border-gray-700 flex flex-col-reverse sm:flex-row items-center justify-end gap-3 sm:gap-4">
                    <a href="{{ route('gps-devices.review.index') }}"
                        class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl bg-white px-6 py-2.5 text-sm font-bold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-600 dark:hover:bg-gray-700 transition-colors">
                        <span class="material-symbols-outlined mr-2 text-[20px]">close</span>
                        Cancelar
                    </a>
                    <button type="submit"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-amber-500 px-8 py-2.5 text-sm font-bold text-white shadow-sm shadow-amber-500/30 hover:bg-amber-400 transition-all focus:ring-4 focus:ring-amber-500/20 active:scale-95">
                        <span class="material-symbols-outlined text-[20px]">how_to_reg</span>
                        Validar e Integrar
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection
