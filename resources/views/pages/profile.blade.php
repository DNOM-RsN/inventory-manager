@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Perfil de Usuario" />
        </div>

        @if (session('success'))
            <div
                class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                    <p class="text-sm font-bold text-emerald-800 dark:text-emerald-400">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-500/30 dark:bg-red-500/10">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-red-600">error</span>
                    <div>
                        <p class="text-sm font-bold text-red-800 dark:text-red-400">Error al actualizar perfil</p>
                        <ul class="mt-1 list-inside list-disc text-xs text-red-700 dark:text-red-300">
                            @foreach ($errors->all() as $error)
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

                <!-- Personal Info Section -->
                <form action="{{ route('profile.update-info') }}" method="POST"
                    class="flex-1 space-y-6 lg:border-l lg:border-gray-100 lg:pl-8 dark:lg:border-gray-700">
                    @csrf
                    @method('PUT')

                    <div>
                        <h3 class="text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight mb-1">
                            Información Personal</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">El teléfono puede ser editado por usted. El
                            resto de datos son gestionados por el administrador.</p>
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
            </div>
        </div>
    </div>
@endsection
