@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Configuración del Sistema" />
        </div>

        @if (session('success'))
            <div
                class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 mb-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                    <p class="text-sm font-bold text-emerald-800 dark:text-emerald-400">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 mb-4 dark:border-red-500/30 dark:bg-red-500/10">
                <div class="flex flex-col gap-2">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-red-600">error</span>
                        <p class="text-sm font-bold text-red-800 dark:text-red-400">Hay problemas con su solicitud:</p>
                    </div>
                    <ul class="list-disc list-inside text-sm text-red-700 dark:text-red-400 ml-9">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">settings</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Región y Horario
                    </h3>
                </div>
            </div>

            <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data"
                class="p-6 space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <label for="app_name"
                                class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                Nombre de Compañía
                            </label>
                            <input type="text" name="app_name" id="app_name"
                                value="{{ $settings['app_name'] ?? config('app.name') }}"
                                class="w-full h-11 rounded-lg border border-gray-300 bg-white px-4 text-sm font-semibold shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                        </div>

                        <div class="space-y-2">
                            <label for="timezone"
                                class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                Zona Horaria (Región)
                            </label>
                            <div class="relative">
                                <select name="timezone" id="timezone"
                                    class="w-full h-11 rounded-lg border border-gray-300 bg-white pl-4 pr-10 text-sm font-semibold shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all appearance-none">
                                    @foreach ($timezones as $tz)
                                        <option value="{{ $tz['id'] }}"
                                            {{ ($settings['timezone'] ?? config('app.timezone')) == $tz['id'] ? 'selected' : '' }}>
                                            {{ $tz['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <span
                                    class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">expand_more</span>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label for="sidebar_display_style"
                                class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                Estilo de Visualización del Menú
                            </label>
                            <div class="relative">
                                <select name="sidebar_display_style" id="sidebar_display_style"
                                    class="w-full h-11 rounded-lg border border-gray-300 bg-white pl-4 pr-10 text-sm font-semibold shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all appearance-none">
                                    <option value="full" {{ ($settings['sidebar_display_style'] ?? 'full') === 'full' ? 'selected' : '' }}>Logo + Nombre de Compañía</option>
                                    <option value="logo_only" {{ ($settings['sidebar_display_style'] ?? 'full') === 'logo_only' ? 'selected' : '' }}>Solo Logo (Centrado)</option>
                                </select>
                                <span
                                    class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">expand_more</span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="space-y-2" x-data="{ preview: '{{ isset($settings['app_logo']) ? asset($settings['app_logo']) : '' }}' }">
                            <label class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                Logo de Cabecera (Sidebar Expandido)
                            </label>
                            <div class="flex items-center gap-4">
                                <div x-show="preview"
                                    class="w-16 h-16 bg-gray-100 rounded-lg flex items-center justify-center border border-gray-200 p-1">
                                    <img :src="preview" alt="Logo Preview"
                                        class="max-w-full max-h-full object-contain">
                                </div>
                                <div class="flex-1">
                                    <label
                                        class="block w-full cursor-pointer rounded-lg border border-dashed border-gray-300 bg-gray-50 p-4 text-center hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:hover:bg-gray-700 transition-colors">
                                        <span class="text-xs font-bold text-gray-500 dark:text-gray-400">
                                            <i class="fa-solid fa-cloud-arrow-up text-lg mb-1"></i><br>
                                            Subir Logo
                                        </span>
                                        <input type="file" name="app_logo" class="hidden"
                                            accept="image/png, image/jpeg, image/jpg"
                                            @change="const file = $event.target.files[0]; if(file){ const reader = new FileReader(); reader.onload = (e) => preview = e.target.result; reader.readAsDataURL(file); }">
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2" x-data="{ preview: '{{ isset($settings['app_icon']) ? asset($settings['app_icon']) : '' }}' }">
                            <label class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                Icono del Sistema (Favicon y Sidebar Contraído)
                            </label>
                            <div class="flex items-center gap-4">
                                <div x-show="preview"
                                    class="w-16 h-16 bg-gray-100 rounded-lg flex items-center justify-center border border-gray-200 p-1">
                                    <img :src="preview" alt="Icon Preview"
                                        class="max-w-full max-h-full object-contain">
                                </div>
                                <div class="flex-1">
                                    <label
                                        class="block w-full cursor-pointer rounded-lg border border-dashed border-gray-300 bg-gray-50 p-4 text-center hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:hover:bg-gray-700 transition-colors">
                                        <span class="text-xs font-bold text-gray-500 dark:text-gray-400">
                                            <i class="fa-solid fa-square-plus text-lg mb-1"></i><br>
                                            Subir Icono
                                        </span>
                                        <input type="file" name="app_icon" class="hidden"
                                            accept="image/png, image/jpeg, image/jpg"
                                            @change="const file = $event.target.files[0]; if(file){ const reader = new FileReader(); reader.onload = (e) => preview = e.target.result; reader.readAsDataURL(file); }">
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2" x-data="{ preview: '{{ isset($settings['login_logo']) ? asset($settings['login_logo']) : '' }}' }">
                            <label class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                Logo para Inicio de Sesión
                            </label>
                            <div class="flex items-center gap-4">
                                <div x-show="preview"
                                    class="w-16 h-16 bg-gray-100 rounded-lg flex items-center justify-center border border-gray-200 p-1">
                                    <img :src="preview" alt="Login Logo Preview"
                                        class="max-w-full max-h-full object-contain">
                                </div>
                                <div class="flex-1">
                                    <label
                                        class="block w-full cursor-pointer rounded-lg border border-dashed border-gray-300 bg-gray-50 p-4 text-center hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:hover:bg-gray-700 transition-colors">
                                        <span class="text-xs font-bold text-gray-500 dark:text-gray-400">
                                            <i class="fa-solid fa-cloud-arrow-up text-lg mb-1"></i><br>
                                            Subir Logo Login
                                        </span>
                                        <input type="file" name="login_logo" class="hidden"
                                            accept="image/png, image/jpeg, image/jpg"
                                            @change="const file = $event.target.files[0]; if(file){ const reader = new FileReader(); reader.onload = (e) => preview = e.target.result; reader.readAsDataURL(file); }">
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2" x-data="{ preview: '{{ isset($settings['login_background']) ? asset($settings['login_background']) : '' }}' }">
                            <label class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                Fondo de Inicio de Sesión
                            </label>
                            <div class="flex items-center gap-4">
                                <div x-show="preview"
                                    class="w-16 h-16 bg-gray-100 rounded-lg flex items-center justify-center border border-gray-200 p-1 overflow-hidden">
                                    <img :src="preview" alt="Background Preview"
                                        class="w-full h-full object-cover rounded-md">
                                </div>
                                <div class="flex-1">
                                    <label
                                        class="block w-full cursor-pointer rounded-lg border border-dashed border-gray-300 bg-gray-50 p-4 text-center hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:hover:bg-gray-700 transition-colors">
                                        <span class="text-xs font-bold text-gray-500 dark:text-gray-400">
                                            <i class="fa-solid fa-image text-lg mb-1"></i><br>
                                            Subir Fondo
                                        </span>
                                        <input type="file" name="login_background" class="hidden"
                                            accept="image/png, image/jpeg, image/jpg"
                                            @change="const file = $event.target.files[0]; if(file){ const reader = new FileReader(); reader.onload = (e) => preview = e.target.result; reader.readAsDataURL(file); }">
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-4 border-t border-gray-100 dark:border-gray-700">
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-6 py-3 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                        <span class="material-symbols-outlined text-sm">save</span>
                        Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
