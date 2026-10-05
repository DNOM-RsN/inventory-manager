@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
            <x-common.page-breadcrumb pageTitle="Registrar Lote de Accesorios" />
        </div>

        <div class="flex items-center gap-3">
            <x-ui.button variant="ghost" size="sm" href="{{ route('accessory-batches.index') }}">
                <span class="material-symbols-outlined text-sm">arrow_back</span>
                <span class="hidden sm:inline">Volver</span>
            </x-ui.button>
        </div>
    </div>

    <!-- Errors -->
    @if ($errors->any())
        <x-ui.alert variant="error" title="Se encontraron errores:">
            <ul class="list-inside list-disc text-sm text-red-600 dark:text-red-400">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif
    
    @if (session('error'))
        <x-ui.alert variant="error" title="Error:" message="{{ session('error') }}" />
    @endif

    <form action="{{ route('accessory-batches.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <!-- Left Column: Detalles Generales -->
            <div class="space-y-6">
                <x-common.component-card title="Detalles del Lote">
                    <div class="space-y-6">
                        <!-- Name -->
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                Identificador / Nombre <span class="text-error-500">*</span>
                            </label>
                            <input type="text" name="name" value="{{ old('name') }}" required
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                        </div>

                        <!-- Received At -->
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                Fecha de Recepción <span class="text-error-500">*</span>
                            </label>
                            <x-form.date-picker 
                                id="received_at" 
                                name="received_at"
                                defaultDate="{{ old('received_at', date('Y-m-d')) }}" 
                            />
                        </div>

                        <!-- Type -->
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                Tipo de Accesorio <span class="text-error-500">*</span>
                            </label>
                            <div x-data="{ isOptionSelected: {{ old('accessory_type_id') ? 'true' : 'false' }} }" class="relative z-20 bg-transparent">
                                <select name="accessory_type_id" required
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                                    :class="isOptionSelected && 'text-gray-800 dark:text-white/90'" @change="isOptionSelected = true">
                                    <option value="" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Seleccione un tipo...</option>
                                    @foreach($types as $type)
                                        <option value="{{ $type->id }}" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400" {{ old('accessory_type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                                    <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </div>
                        </div>

                        <!-- Warehouse -->
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                Almacén de Ingreso <span class="text-error-500">*</span>
                            </label>
                            <div x-data="{ isOptionSelected: {{ old('warehouse_id') ? 'true' : 'false' }} }" class="relative z-20 bg-transparent">
                                <select name="warehouse_id" required
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                                    :class="isOptionSelected && 'text-gray-800 dark:text-white/90'" @change="isOptionSelected = true">
                                    <option value="" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Seleccione un almacén...</option>
                                    @foreach($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400" {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                                    <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </div>
                        </div>
                    </div>
                </x-common.component-card>
            </div>

            <!-- Right Column: Códigos Únicos -->
            <div class="space-y-6">
                <x-common.component-card title="Ingreso de Códigos Únicos">
                    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
                        Puedes pegar los códigos separados por comas, un salto de línea, o subir un archivo txt/csv.
                    </p>
                    <div class="space-y-6">
                        <!-- Text Area -->
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                Pegar Códigos Manualmente
                            </label>
                            <textarea name="codes_text" rows="5" placeholder="Ej: SELLO-001, SELLO-002, SELLO-003&#10;O pegados por columnas desde Excel..."
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">{{ old('codes_text') }}</textarea>
                        </div>

                        <!-- File Input -->
                        <div class="space-y-4">
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                O Subir Archivo (.txt, .csv)
                            </label>
                            <div class="relative group">
                                <input type="file" name="codes_file" accept=".txt,.csv"
                                       class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                       onchange="if(this.files[0]) this.nextElementSibling.querySelector('.file-name').textContent = this.files[0].name"
                                >
                                <div class="border-2 border-dashed border-gray-200 dark:border-gray-700 rounded-2xl p-10 flex flex-col items-center justify-center gap-4 transition-all group-hover:border-brand-300 dark:group-hover:border-brand-500/30 group-hover:bg-brand-50/10 dark:group-hover:bg-brand-500/5">
                                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-50 text-gray-400 dark:bg-gray-800 transition-colors group-hover:bg-brand-50 group-hover:text-brand-600 dark:group-hover:bg-brand-500/10">
                                        <span class="material-symbols-outlined text-4xl">cloud_upload</span>
                                    </div>
                                    <div class="text-center flex flex-col items-center">
                                        <h4 class="mb-3 font-semibold text-gray-800 text-theme-xl dark:text-white/90 file-name">Haz clic o arrastra tu archivo aquí</h4>
                                        <span class="text-center mb-5 block w-full text-sm text-gray-700 dark:text-gray-400">Formatos aceptados: .txt, .csv</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </x-common.component-card>
            </div>
            
            <div class="col-span-1 xl:col-span-2">
                <div class="flex items-center justify-end gap-3">
                    <x-ui.button type="submit" variant="primary" size="md">
                        Registrar Lote
                    </x-ui.button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
