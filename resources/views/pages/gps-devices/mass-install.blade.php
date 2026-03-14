@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Carga Masiva (Instalado)" />
            <div class="flex items-center gap-3">
                <x-ui.button variant="outline" size="md" href="{{ route('gps-devices.index') }}">
                    <span class="material-symbols-outlined">arrow_back</span>
                    Volver al Listado
                </x-ui.button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Formulario Principal -->
            <div class="lg:col-span-8 space-y-6">
                <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                    <div class="border-b border-gray-100 p-6 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10">
                                <span class="material-symbols-outlined text-2xl">upload_file</span>
                            </div>
                            <div>
                                <h3 class="text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight">Procesar Listado de IMEIs</h3>
                                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Sube tu archivo para actualizar a "Instalado".</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-8">
                        <form action="{{ route('gps-devices.mass-install.process') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
                            @csrf
                            <div class="space-y-4">
                                <label class="block text-xs font-black uppercase tracking-widest text-gray-400">Seleccionar Archivo Excel o CSV</label>
                                <div class="relative group">
                                    <input type="file" name="excel_file" required
                                           class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                           onchange="if(this.files[0]) this.nextElementSibling.querySelector('.file-name').textContent = this.files[0].name"
                                    >
                                    <div class="border-2 border-dashed border-gray-200 dark:border-gray-700 rounded-2xl p-10 flex flex-col items-center justify-center gap-4 transition-all group-hover:border-brand-300 dark:group-hover:border-brand-500/30 group-hover:bg-brand-50/10 dark:group-hover:bg-brand-500/5">
                                        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-50 text-gray-400 dark:bg-gray-800 transition-colors group-hover:bg-brand-50 group-hover:text-brand-600 dark:group-hover:bg-brand-500/10">
                                            <span class="material-symbols-outlined text-4xl">cloud_upload</span>
                                        </div>
                                        <div class="text-center">
                                            <p class="text-sm font-black text-gray-700 dark:text-gray-300 file-name">Haz clic o arrastra tu archivo aquí</p>
                                            <p class="text-xs font-medium text-gray-400 mt-1">Máximo 20MB</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                                <a href="{{ route('gps-devices.index') }}"
                                   class="px-6 py-3 text-xs font-black uppercase tracking-widest text-gray-500 hover:text-gray-900 transition-colors">
                                    Cancelar
                                </a>
                                <button type="submit"
                                        class="inline-flex items-center gap-3 rounded-xl bg-brand-600 px-10 py-3 text-xs font-black uppercase tracking-widest text-white shadow-xl shadow-brand-500/25 hover:bg-brand-700 transition-all active:scale-95">
                                    <span class="material-symbols-outlined text-lg">rocket_launch</span>
                                    Iniciar Procesamiento
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Panel Lateral Instrucciones -->
            <div class="lg:col-span-4 space-y-6">
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="mb-4 flex items-center gap-3">
                        <div class="rounded-full bg-yellow-100 p-2 text-yellow-600 dark:bg-yellow-500/20 dark:text-yellow-400">
                            <span class="material-symbols-outlined">lightbulb</span>
                        </div>
                        <h3 class="font-black text-gray-900 dark:text-white uppercase tracking-tight">¿Cómo funciona?</h3>
                    </div>

                    <ul class="space-y-4 text-sm text-gray-600 dark:text-gray-300">
                        <li class="flex items-start gap-3">
                            <span class="material-symbols-outlined text-gray-400 text-lg shrink-0 mt-0.5">filter_1</span>
                            <span>Asegúrate de que tu archivo tenga el <strong class="text-brand-600 dark:text-brand-400">formato correcto</strong> (.xlsx, .xls o .csv).</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="material-symbols-outlined text-gray-400 text-lg shrink-0 mt-0.5">filter_2</span>
                            <span>El archivo <strong>debe contener una columna</strong> con el encabezado <span class="badge badge-amber uppercase">imei</span>.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="material-symbols-outlined text-gray-400 text-lg shrink-0 mt-0.5">filter_3</span>
                            <span>Los equipos encontrados pasarán automáticamente al estado <span class="badge badge-success uppercase">Instalado</span> conservando su historial.</span>
                        </li>
                    </ul>

                    <div class="mt-6 rounded-2xl bg-white p-4 border border-blue-100 shadow-sm dark:bg-gray-800 dark:border-blue-900/40">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400 flex items-center gap-1 mb-2">
                            <span class="material-symbols-outlined text-base">info</span>
                            Nota Importante
                        </h4>
                        <p class="text-[11px] leading-relaxed text-gray-500 dark:text-gray-400">
                            Si algún dispositivo de la lista <b>no existe</b> en el sistema, será omitido. Al procesar el archivo, se te notificará si hubieron IMEIs no encontrados.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.125rem 0.375rem;
            border-radius: 0.375rem;
            font-size: 0.65rem;
            font-weight: 800;
        }
        .badge-amber {
            background-color: rgba(245, 158, 11, 0.1);
            color: #d97706;
        }
        .badge-success {
            background-color: rgba(16, 185, 129, 0.1);
            color: #059669;
        }
    </style>
@endsection
