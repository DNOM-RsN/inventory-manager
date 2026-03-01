@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Perfil de Usuario" />
        </div>

        @php
            $successMessage = session('success');
            if (session('status') == 'profile-information-updated') {
                $successMessage = 'Información de perfil actualizada correctamente.';
            } elseif (session('status') == 'password-updated') {
                $successMessage = 'Contraseña actualizada correctamente.';
            } elseif (session('status') == 'two-factor-authentication-enabled') {
                $successMessage = 'Autenticación de dos pasos habilitada. Por favor, confirme el código QR.';
            } elseif (session('status') == 'two-factor-authentication-confirmed') {
                $successMessage = 'Autenticación de dos pasos confirmada exitosamente.';
            } elseif (session('status') == 'two-factor-authentication-disabled') {
                $successMessage = 'La autenticación de dos pasos ha sido deshabilitada.';
            } elseif (session('status') == 'recovery-codes-generated') {
                $successMessage = 'Códigos de recuperación regenerados exitosamente.';
            }
        @endphp

        @if ($successMessage)
            <div
                class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                    <p class="text-sm font-bold text-emerald-800 dark:text-emerald-400">{{ $successMessage }}</p>
                </div>
            </div>
        @endif

        @if ($errors->any() || $errors->updateProfileInformation->any() || $errors->updatePassword->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-500/30 dark:bg-red-500/10">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-red-600">error</span>
                    <div>
                        <p class="text-sm font-bold text-red-800 dark:text-red-400">Error al actualizar perfil</p>
                        <ul class="mt-1 list-inside list-disc text-xs text-red-700 dark:text-red-300">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                            @foreach ($errors->updateProfileInformation->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                            @foreach ($errors->updatePassword->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-start">

                <!-- Avatar Section (Editable) -->
                <div class="flex flex-col items-center gap-4 lg:w-1/3" x-data="{
                    preview: '{{ $user->avatar ? asset('storage/' . $user->avatar) : '' }}',
                    handleFileChange(event) {
                        const file = event.target.files[0];
                        if (file) {
                            this.preview = URL.createObjectURL(file);
                            this.$refs.form.submit();
                        }
                    }
                }">
                    <div
                        class="relative h-40 w-40 overflow-hidden rounded-full border-4 border-gray-100 shadow-inner dark:border-gray-700 bg-gray-100 dark:bg-gray-800">
                        <!-- Image Preview -->
                        <template x-if="preview">
                            <img :src="preview" alt="{{ $user->name }}" class="h-full w-full object-cover"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" />
                        </template>

                        <!-- Fallback / No Image State -->
                        <div class="absolute inset-0 flex items-center justify-center bg-gray-100 text-gray-400 dark:bg-gray-700 dark:text-gray-500"
                            :class="{ 'hidden': preview && !preview.includes('error') }">
                            <span class="material-symbols-outlined text-6xl">person</span>
                        </div>
                    </div>

                    <form x-ref="form" action="{{ route('profile.update-avatar') }}" method="POST"
                        enctype="multipart/form-data" class="flex flex-col items-center gap-3 w-full max-w-xs">
                        @csrf
                        <label class="cursor-pointer">
                            <span
                                class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2 text-sm font-bold text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                                <span class="material-symbols-outlined text-lg">photo_camera</span>
                                Cambiar Foto
                            </span>
                            <input type="file" name="avatar" class="hidden" accept="image/png, image/jpeg, image/jpg"
                                @change="handleFileChange($event)">
                        </label>
                        <p class="text-[10px] text-gray-400 font-medium italic text-center">
                            Click para subir nueva imagen (Max 2MB)<br>PNG, JPG, JPEG
                        </p>
                    </form>
                </div>

                <div class="flex-1 flex flex-col gap-8 lg:border-l lg:border-gray-100 lg:pl-8 dark:lg:border-gray-700">
                    <!-- Personal Info Section -->
                    <form action="{{ route('user-profile-information.update') }}" method="POST" class="space-y-6">
                        @csrf
                        @method('PUT')

                        <div>
                            <h3 class="text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight mb-1">
                                Información Personal</h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400">El teléfono puede ser editado por usted. El resto de datos son gestionados por el administrador.</p>
                        </div>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div class="space-y-2">
                                <label class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                    Nombre Completo
                                </label>
                                <input type="text" value="{{ $user->name }}" readonly disabled
                                    class="w-full h-11 rounded-lg border border-gray-200 bg-gray-50 px-4 text-sm font-bold text-gray-600 shadow-sm dark:border-gray-700 dark:bg-gray-900/50 dark:text-gray-400 cursor-not-allowed select-all">
                            </div>

                            <div class="space-y-2">
                                <label class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                    Correo Electrónico (Usuario)
                                </label>
                                <input type="text" value="{{ $user->email }}" readonly disabled
                                    class="w-full h-11 rounded-lg border border-gray-200 bg-gray-50 px-4 text-sm font-bold text-gray-600 shadow-sm dark:border-gray-700 dark:bg-gray-900/50 dark:text-gray-400 cursor-not-allowed select-all">
                            </div>

                            <div class="space-y-2">
                                <label for="phone"
                                    class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                    Teléfono
                                </label>
                                <input type="text" name="phone" id="phone" value="{{ $user->phone }}"
                                    class="w-full h-11 rounded-lg border border-gray-300 bg-transparent px-4 text-sm font-bold text-gray-900 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white placeholder:italic placeholder:font-normal focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none transition-all"
                                    placeholder="No registrado. Haz clic para agregar.">
                            </div>

                            <div class="space-y-2">
                                <label class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                    Rol Asignado
                                </label>
                                <div
                                    class="flex items-center h-11 rounded-lg border border-gray-200 bg-gray-50 px-4 dark:border-gray-700 dark:bg-gray-900/50 cursor-not-allowed">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded bg-brand-100 px-2.5 py-0.5 text-xs font-bold text-brand-800 dark:bg-brand-500/20 dark:text-brand-300 uppercase">
                                        <span class="material-symbols-outlined text-[14px]">verified_user</span>
                                        {{ $user->role->name ?? 'Sin Rol' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-4">
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                                <span class="material-symbols-outlined text-lg">save</span>
                                Guardar Cambios
                            </button>
                        </div>
                    </form>

                    <hr class="border-gray-100 dark:border-gray-700/60 w-full" />

                    <!-- Password Update Section -->
                    <form action="{{ route('user-password.update') }}" method="POST" class="space-y-6">
                        @csrf
                        @method('PUT')

                        <div>
                            <h3 class="text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight mb-1">
                                Seguridad de la Cuenta</h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Actualice su contraseña para mantener su cuenta segura utilizando validación encriptada.</p>
                        </div>

                        <div class="space-y-4">
                            <div class="space-y-2">
                                <label for="current_password"
                                    class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                    Contraseña Actual
                                </label>
                                <input type="password" name="current_password" id="current_password" required
                                    class="w-full h-11 rounded-lg border border-gray-300 bg-transparent px-4 text-sm font-bold text-gray-900 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white placeholder:italic placeholder:font-normal focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none transition-all">
                                @error('current_password', 'updatePassword')
                                    <span class="text-xs text-red-500">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <label for="password"
                                        class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                        Nueva Contraseña
                                    </label>
                                    <input type="password" name="password" id="password" required
                                        class="w-full h-11 rounded-lg border border-gray-300 bg-transparent px-4 text-sm font-bold text-gray-900 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white placeholder:italic placeholder:font-normal focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none transition-all">
                                    @error('password', 'updatePassword')
                                        <span class="text-xs text-red-500">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="space-y-2">
                                    <label for="password_confirmation"
                                        class="text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">
                                        Confirmar Contraseña
                                    </label>
                                    <input type="password" name="password_confirmation" id="password_confirmation" required
                                        class="w-full h-11 rounded-lg border border-gray-300 bg-transparent px-4 text-sm font-bold text-gray-900 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white placeholder:italic placeholder:font-normal focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none transition-all">
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-4">
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-gray-800 dark:bg-gray-700 px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-gray-500/20 hover:bg-gray-900 dark:hover:bg-gray-600 transition-all active:scale-95">
                                <span class="material-symbols-outlined text-lg">key</span>
                                Actualizar Contraseña
                            </button>
                        </div>
                    </form>
                    
                    <hr class="border-gray-100 dark:border-gray-700/60 w-full" />
                    
                    <!-- 2FA Section -->
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight mb-1">
                                Autenticación de Dos Pasos (2FA)</h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Añada seguridad adicional a su cuenta solicitando una contraseña adicional cifrada temporal.</p>
                        </div>

                        <div class="space-y-4">
                            @if(! $user->two_factor_secret)
                                <p class="text-sm text-gray-600 dark:text-gray-400 mb-6">Cuando la autenticación de dos factores está habilitada, se le pedirá un token seguro y aleatorio durante la autenticación. Puede recuperar este token de la aplicación Google Authenticator de su teléfono.</p>
                                <form action="{{ route('two-factor.enable') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                                        <span class="material-symbols-outlined text-lg">shield</span>
                                        Habilitar 2FA
                                    </button>
                                </form>
                            @else
                                @if(! $user->two_factor_confirmed_at)
                                    <div class="mb-6">
                                        <p class="text-sm text-gray-600 dark:text-gray-400 font-bold mb-4 border-l-4 border-brand-500 pl-4">
                                            Para terminar de habilitar la autenticación de dos factores, escanee el siguiente código QR usando la aplicación de autenticación de su teléfono (o ingrese la clave manualmente) y proporcione el código PIN actual generado.
                                        </p>
                                        <div class="mt-4 mb-4 p-4 bg-white inline-block rounded-xl shadow-sm border border-gray-100">
                                            {!! $user->twoFactorQrCodeSvg() !!}
                                        </div>
                                    </div>
                                    
                                    <form action="{{ route('two-factor.confirm') }}" method="POST" class="mt-4 w-full flex flex-col md:flex-row gap-4 items-start md:items-center">
                                        @csrf
                                        <div class="flex-1 w-full relative">
                                            <input type="text" name="code" placeholder="Código PIN (Ej. 123456)" required
                                                class="w-full h-11 rounded-lg border border-gray-300 bg-transparent px-4 text-sm font-bold text-gray-900 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white placeholder:italic placeholder:font-normal focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none transition-all tracking-widest">
                                            @error('code', 'confirmTwoFactorAuthentication')
                                                <span class="absolute -bottom-5 left-0 text-xs text-red-500 mt-1 block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95 shrink-0 h-11">
                                            <span class="material-symbols-outlined text-lg">check_circle</span>
                                            Confirmar Activación
                                        </button>
                                    </form>
                                    
                                    <form action="{{ route('two-factor.disable') }}" method="POST" class="mt-8">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:text-red-800 font-bold underline underline-offset-4">
                                            Cancelar Configuración
                                        </button>
                                    </form>
                                @else
                                    <div class="mb-6">
                                        <p class="text-sm text-emerald-600 dark:text-emerald-400 font-bold mb-4 flex items-center gap-2">
                                            <span class="material-symbols-outlined">verified</span>
                                            Ha habilitado satisfactoriamente la autenticación de dos factores.
                                        </p>
                                        
                                        <div class="bg-gray-50 dark:bg-gray-800 p-6 rounded-2xl border border-gray-200 dark:border-gray-700 mb-6 relative overflow-hidden">
                                            <div class="absolute -right-4 -top-4 opacity-5 pointer-events-none">
                                                <span class="material-symbols-outlined text-[150px]">vpn_key</span>
                                            </div>
                                            <p class="text-sm font-black text-gray-900 dark:text-white mb-2 uppercase tracking-widest relative z-10">Códigos de Recuperación</p>
                                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-6 max-w-xl relative z-10">
                                                Guarde estos códigos de recuperación en un administrador de contraseñas seguro. Pueden usarse para recuperar el acceso a su cuenta si pierde su dispositivo o su teléfono.
                                            </p>
                                            <div class="grid grid-cols-2 gap-3 max-w-lg bg-white dark:bg-gray-900 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm relative z-10">
                                                @foreach (json_decode(decrypt($user->two_factor_recovery_codes), true) as $code)
                                                    <div class="font-mono text-sm font-bold text-gray-700 dark:text-gray-300 tracking-wider">{{ $code }}</div>
                                                @endforeach
                                            </div>
                                        </div>
                                        
                                        <div class="flex flex-wrap gap-4 items-center">
                                            <form action="{{ route('two-factor.recovery-codes') }}" method="POST">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gray-200 hover:bg-gray-300 dark:bg-gray-800 dark:hover:bg-gray-700 text-gray-800 dark:text-white font-bold py-2.5 px-6 text-sm transition-all active:scale-95 shadow-sm">
                                                    <span class="material-symbols-outlined text-lg">refresh</span>
                                                    Regenerar Códigos
                                                </button>
                                            </form>
                                            
                                            <form action="{{ route('two-factor.disable') }}" method="POST" onsubmit="return confirm('¿Está seguro de que desea deshabilitar la Autenticación de Dos Pasos? Esto reducirá la seguridad de su cuenta.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-red-500 hover:bg-red-600 text-white font-bold py-2.5 px-6 text-sm transition-all active:scale-95 shadow-lg shadow-red-500/20">
                                                    <span class="material-symbols-outlined text-lg">power_settings_new</span>
                                                    Deshabilitar 2FA
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
