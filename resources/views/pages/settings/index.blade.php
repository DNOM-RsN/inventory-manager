@extends('layouts.app')

@section('content')
    <div class="space-y-6" x-data="{
        previews: {
            app_logo: '{{ isset($settings['app_logo']) ? asset($settings['app_logo']) : '' }}',
            app_icon: '{{ isset($settings['app_icon']) ? asset($settings['app_icon']) : '' }}',
            login_logo: '{{ isset($settings['login_logo']) ? asset($settings['login_logo']) : '' }}',
            login_background: '{{ isset($settings['login_background']) ? asset($settings['login_background']) : '' }}'
        },
        updatePreview(field, event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = (e) => this.previews[field] = e.target.result;
                reader.readAsDataURL(file);
            }
        }
    }">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Configuración del Sistema" />
        </div>

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm dark:border-emerald-500/30 dark:bg-emerald-500/10">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                    <p class="text-sm font-bold text-emerald-900 dark:text-emerald-100 uppercase tracking-tight">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="space-y-6">
                <!-- Identidad Visual -->
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
                    <div class="flex items-center gap-3 mb-8 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-brand-500">palette</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Branding e Identidad Visual</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                        <!-- Logos/Icons Inputs -->
                        @foreach(['app_logo' => 'Logo Sidebar', 'app_icon' => 'Icono Sistema', 'login_logo' => 'Logo Login', 'login_background' => 'Fondo Login'] as $field => $label)
                            <div class="space-y-3">
                                <label class="px-1 text-[10px] font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">{{ $label }}</label>
                                <div class="relative group h-32 w-full rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900 flex flex-col items-center justify-center p-4 transition-all hover:border-brand-500 overflow-hidden">
                                    <template x-if="previews.{{ $field }}">
                                        <img :src="previews.{{ $field }}" class="{{ $field === 'login_background' ? 'w-full h-full object-cover' : 'max-w-full max-h-full object-contain' }}">
                                    </template>
                                    <template x-if="!previews.{{ $field }}">
                                        <span class="material-symbols-outlined text-gray-300 text-3xl">add_photo_alternate</span>
                                    </template>
                                    <input type="file" name="{{ $field }}" @change="updatePreview('{{ $field }}', $event)" class="absolute inset-0 opacity-0 cursor-pointer">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Información Corporativa -->
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
                    <div class="flex items-center gap-3 mb-8 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-brand-500">business</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Información Corporativa</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Nombre de la Empresa</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">corporate_fare</span>
                                <input type="text" name="app_name" value="{{ $settings['app_name'] ?? config('app.name') }}" class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">RTN / ID Fiscal</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">description</span>
                                <input type="text" name="company_id" value="{{ $settings['company_id'] ?? '' }}" placeholder="Ej: 0801-1990-123456" class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Correo de Soporte</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">mail</span>
                                <input type="email" name="app_email" value="{{ $settings['app_email'] ?? '' }}" placeholder="soporte@empresa.com" class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Teléfono</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">call</span>
                                <input type="text" name="app_phone" value="{{ $settings['app_phone'] ?? '' }}" placeholder="+504 2233-4455" class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <div class="space-y-1.5 md:col-span-2">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Dirección Física</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-4 text-gray-400">location_on</span>
                                <textarea name="app_address" rows="3" class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">{{ $settings['app_address'] ?? '' }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Preferencias del Sistema -->
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
                    <div class="flex items-center gap-3 mb-8 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-brand-500">settings_applications</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Preferencias y Configuración Regional</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Idioma</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 z-10">language</span>
                                <select name="app_locale" class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 appearance-none">
                                    @foreach($locales as $locale)
                                        <option value="{{ $locale['id'] }}" {{ ($settings['app_locale'] ?? config('app.locale')) == $locale['id'] ? 'selected' : '' }}>{{ $locale['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Zona Horaria</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 z-10">schedule</span>
                                <select name="timezone" class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 appearance-none">
                                    @foreach ($timezones as $tz)
                                        <option value="{{ $tz['id'] }}" {{ ($settings['timezone'] ?? config('app.timezone')) == $tz['id'] ? 'selected' : '' }}>{{ $tz['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Formato de Fecha</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 z-10">calendar_month</span>
                                <select name="date_format" class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 appearance-none">
                                    <option value="d/m/Y" {{ ($settings['date_format'] ?? 'd/m/Y') == 'd/m/Y' ? 'selected' : '' }}>31/12/2026</option>
                                    <option value="Y-m-d" {{ ($settings['date_format'] ?? 'd/m/Y') == 'Y-m-d' ? 'selected' : '' }}>2026-12-31</option>
                                    <option value="d M, Y" {{ ($settings['date_format'] ?? 'd/m/Y') == 'd M, Y' ? 'selected' : '' }}>31 Dic, 2026</option>
                                </select>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Moneda (Símbolo)</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">payments</span>
                                <input type="text" name="currency_symbol" value="{{ $settings['currency_symbol'] ?? 'L.' }}" class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Estilo del Menú</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 z-10">menu_open</span>
                                <select name="sidebar_display_style" class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 appearance-none">
                                    <option value="full" {{ ($settings['sidebar_display_style'] ?? 'full') === 'full' ? 'selected' : '' }}>Expandido (Logo + Nombre)</option>
                                    <option value="logo_only" {{ ($settings['sidebar_display_style'] ?? 'full') === 'logo_only' ? 'selected' : '' }}>Contraído (Solo Logo)</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex items-center justify-between p-4 rounded-2xl bg-gray-50/50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800">
                            <div class="space-y-0.5">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Pantalla de Carga</span>
                                <p class="text-[10px] text-gray-500 italic leading-tight">Activa animación preloader</p>
                            </div>
                            <div x-data="{ preloaderEnabled: {{ ($settings['preloader_enabled'] ?? '1') == '1' ? 'true' : 'false' }} }">
                                <label class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center">
                                    <input type="checkbox" name="preloader_enabled" value="1" class="sr-only" x-model="preloaderEnabled" />
                                    <div class="block h-6 w-11 rounded-full transition-colors duration-100 ease-linear"
                                        :class="preloaderEnabled ? 'bg-brand-500' : 'bg-gray-200 dark:bg-white/10'">
                                    </div>
                                    <div :class="preloaderEnabled ? 'translate-x-full' : 'translate-x-0'"
                                        class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-100 ease-linear">
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Configuración de Plataforma GPS -->
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
                    <div class="flex items-center gap-3 mb-8 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-brand-500">router</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Configuración de Plataforma GPS (Por Defecto)</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Compañía de Plataforma</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">corporate_fare</span>
                                <input type="text" name="platform_default_company" value="{{ $settings['platform_default_company'] ?? 'fleet.fchn' }}" placeholder="Ej: fleet.fchn" class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Nombre de la Plataforma</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">language</span>
                                <input type="text" name="platform_default_name" value="{{ $settings['platform_default_name'] ?? 'GPS Control' }}" placeholder="Ej: GPS Control" class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Enlace de Acceso PC (URL Web)</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">computer</span>
                                <input type="text" name="platform_default_pc_url" value="{{ $settings['platform_default_pc_url'] ?? 'https://gps.gpscontrol.com' }}" placeholder="https://..." class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Enlace de Acceso Móvil (URL App)</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">phone_iphone</span>
                                <input type="text" name="platform_default_mobile_url" value="{{ $settings['platform_default_mobile_url'] ?? 'https://m.gpscontrol.com' }}" placeholder="https://..." class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Acciones -->
                <div class="flex justify-end pt-4">
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-2xl bg-brand-600 px-8 py-4 text-xs font-black uppercase tracking-widest text-white shadow-xl shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95 group">
                        <span class="material-symbols-outlined text-sm group-hover:rotate-12 transition-transform">save</span>
                        Guardar Configuración
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection

