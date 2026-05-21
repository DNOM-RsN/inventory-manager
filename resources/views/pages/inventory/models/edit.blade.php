@extends('layouts.app')

@section('content')
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Editar Modelo: {{ $model->name }}" />
            <a href="{{ route('equipment-models.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-gray-100 px-4 py-2.5 text-sm font-bold text-gray-600 transition-all hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600">
                <span class="material-symbols-outlined text-sm">arrow_back</span> Volver a Modelos
            </a>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-500/30 dark:bg-rose-500/10 flex items-start gap-3 text-rose-700 dark:text-rose-400 shadow-sm">
                <span class="material-symbols-outlined mt-0.5">error</span>
                <div class="text-sm font-medium">
                    <p class="font-black mb-1">Por favor corrige los siguientes errores:</p>
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{-- Main Form Card --}}
        <div class="rounded-3xl border border-gray-200 bg-white p-4 sm:p-6 lg:p-8 shadow-sm dark:border-gray-700 dark:bg-gray-800 relative overflow-hidden">
            
            <!-- Decorative Background -->
            <div class="absolute top-0 right-0 w-64 sm:w-96 h-64 sm:h-96 bg-gradient-to-br from-indigo-50 to-transparent dark:from-indigo-900/10 rounded-full blur-3xl -z-0 pointer-events-none">
            </div>

            <form action="{{ route('equipment-models.update', $model) }}" method="POST" enctype="multipart/form-data" class="relative z-10 space-y-10">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">

                    {{-- Main Content Column (8/12) --}}
                    <div class="lg:col-span-8 space-y-10">

                        {{-- Section: General Information --}}
                        <div class="space-y-6">
                            <div class="flex items-center gap-3 border-b border-gray-100 dark:border-gray-700 pb-4">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10">
                                    <span class="material-symbols-outlined text-2xl">info</span>
                                </div>
                                <div>
                                    <h4 class="text-base font-black uppercase tracking-wider text-gray-900 dark:text-white">Información Básica</h4>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Datos principales e identificación del equipo.</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                {{-- Brand --}}
                                <div class="space-y-2">
                                    <label for="brand_id" class="flex items-center gap-2 text-xs font-black uppercase tracking-widest text-gray-600 dark:text-gray-400">
                                        <span class="material-symbols-outlined text-sm text-indigo-500">branding_watermark</span>
                                        Marca Asociada <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="relative group">
                                        <select name="brand_id" id="brand_id" required
                                            class="w-full h-12 rounded-2xl border-2 {{ $errors->has('brand_id') ? 'border-rose-400' : 'border-gray-100' }} bg-gray-50/30 px-4 text-sm font-bold shadow-sm transition-all focus:border-indigo-600 focus:bg-white dark:focus:bg-gray-800 focus:ring-4 focus:ring-indigo-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-white appearance-none cursor-pointer">
                                            @foreach ($brands as $brand)
                                                <option value="{{ $brand->id }}" {{ (old('brand_id') ?? $model->brand_id) == $brand->id ? 'selected' : '' }}>
                                                    {{ $brand->name }} ({{ strtoupper($brand->type) }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4 text-gray-400 group-focus-within:text-indigo-600 transition-colors">
                                            <span class="material-symbols-outlined text-sm">expand_more</span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Model Name --}}
                                <div class="space-y-2">
                                    <label for="name" class="flex items-center gap-2 text-xs font-black uppercase tracking-widest text-gray-600 dark:text-gray-400">
                                        <span class="material-symbols-outlined text-sm text-indigo-500">label</span>
                                        Nombre del Modelo <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="name" id="name" required
                                        value="{{ old('name') ?? $model->name }}"
                                        placeholder="Ej: GV300W, GT06N, TK303..."
                                        class="w-full h-12 rounded-2xl border-2 {{ $errors->has('name') ? 'border-rose-400' : 'border-gray-100' }} bg-gray-50/30 px-4 text-sm font-bold shadow-sm transition-all focus:border-indigo-600 focus:bg-white dark:focus:bg-gray-800 focus:ring-4 focus:ring-indigo-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                            </div>

                            {{-- Description --}}
                            <div class="space-y-2">
                                <label for="description" class="flex items-center gap-2 text-xs font-black uppercase tracking-widest text-gray-600 dark:text-gray-400">
                                    <span class="material-symbols-outlined text-sm text-indigo-500">subject</span>
                                    Descripción Comercial
                                </label>
                                <textarea name="description" id="description" rows="4"
                                    placeholder="Describe las ventajas, conectividad y características clave para el catálogo..."
                                    class="w-full rounded-3xl border-2 {{ $errors->has('description') ? 'border-rose-400' : 'border-gray-100' }} bg-gray-50/30 px-5 py-4 text-sm font-medium text-gray-700 shadow-sm transition-all focus:border-indigo-600 focus:bg-white dark:focus:bg-gray-800 focus:ring-4 focus:ring-indigo-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-white resize-none @error('description') border-rose-400 @enderror">{{ old('description') ?? $model->description }}</textarea>
                            </div>
                        </div>

                        {{-- Section: Pricing & Costs --}}
                        <div class="space-y-6">
                            <div class="flex items-center gap-3 border-b border-gray-100 dark:border-gray-700 pb-4">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10">
                                    <span class="material-symbols-outlined text-2xl">payments</span>
                                </div>
                                <div>
                                    <h4 class="text-base font-black uppercase tracking-wider text-gray-900 dark:text-white">Precios y Costos</h4>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Gestión financiera y catálogo comercial.</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                <div class="space-y-2">
                                    <label for="sale_price" class="flex items-center gap-2 text-xs font-black uppercase tracking-widest text-gray-600 dark:text-gray-400">
                                        Precio de Venta <span class="text-emerald-500 font-black ml-1">({{ $currencySymbol }})</span>
                                    </label>
                                    <div class="relative group">
                                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-black text-emerald-600">{{ $currencySymbol }}</span>
                                        <input type="number" name="sale_price" id="sale_price"
                                            step="0.01" min="0"
                                            value="{{ old('sale_price') ?? $model->sale_price }}"
                                            placeholder="0.00"
                                            class="w-full h-12 rounded-2xl border-2 border-gray-100 bg-gray-50/30 pl-10 pr-4 text-sm font-black text-emerald-700 shadow-sm transition-all focus:border-emerald-500 focus:bg-white dark:focus:bg-gray-800 focus:ring-4 focus:ring-emerald-500/5 dark:border-gray-700 dark:bg-gray-900 dark:text-emerald-400">
                                    </div>
                                    <p class="text-[10px] text-gray-500 font-medium px-1">Este precio será el visible para los clientes en el catálogo.</p>
                                </div>

                                <div class="space-y-2">
                                    <label for="cost_price" class="flex items-center gap-2 text-xs font-black uppercase tracking-widest text-gray-600 dark:text-gray-400">
                                        Costo Interno <span class="text-gray-400 font-black ml-1">({{ $currencySymbol }})</span>
                                    </label>
                                    <div class="relative group">
                                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-black text-gray-400">{{ $currencySymbol }}</span>
                                        <input type="number" name="cost_price" id="cost_price"
                                            step="0.01" min="0"
                                            value="{{ old('cost_price') ?? $model->cost_price }}"
                                            placeholder="0.00"
                                            class="w-full h-12 rounded-2xl border-2 border-gray-100 bg-gray-50/30 pl-10 pr-4 text-sm font-bold text-gray-700 shadow-sm transition-all focus:border-gray-400 focus:bg-white dark:focus:bg-gray-800 focus:ring-4 focus:ring-gray-400/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                                    </div>
                                    <p class="text-[10px] text-gray-500 font-medium px-1">Costo de adquisición para cálculos internos de rentabilidad.</p>
                                </div>
                            </div>
                        </div>

                    </div>

                    {{-- Sidebar Column: Image (4/12) --}}
                    <div class="lg:col-span-4">
                        <div class="lg:sticky lg:top-24 space-y-6">
                            <div class="flex items-center gap-3 border-b border-gray-100 dark:border-gray-700 pb-4">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10">
                                    <span class="material-symbols-outlined text-2xl">image</span>
                                </div>
                                <div>
                                    <h4 class="text-base font-black uppercase tracking-wider text-gray-900 dark:text-white">Identidad Visual</h4>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Imagen del producto.</p>
                                </div>
                            </div>

                            <div class="rounded-3xl border-2 border-dashed border-gray-200 bg-gray-50/50 p-6 dark:border-gray-700 dark:bg-gray-900/50 transition-all hover:border-indigo-300">
                                <div class="space-y-4">
                                    @if ($model->image_url)
                                        <div class="relative group aspect-square rounded-2xl overflow-hidden bg-white shadow-sm border border-gray-100 mb-4">
                                            <img src="{{ asset($model->image_url) }}" 
                                                alt="{{ $model->name }}" 
                                                class="w-full h-full object-contain p-4 transition-transform duration-500 group-hover:scale-110">
                                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                                <p class="text-white text-xs font-black uppercase tracking-widest">Imagen Actual</p>
                                            </div>
                                        </div>
                                    @endif

                                    <x-forms.file-upload 
                                        name="image" 
                                        label="{{ $model->image_url ? 'Cambiar Foto' : 'Foto del Equipo' }}" 
                                        required="false" 
                                    />

                                    <div class="p-4 rounded-2xl bg-white/50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-700 shadow-sm">
                                        <div class="flex items-start gap-3">
                                            <span class="material-symbols-outlined text-indigo-500 text-lg">folder_open</span>
                                            <div>
                                                <p class="text-[11px] font-black text-gray-700 dark:text-gray-300 uppercase">Almacenamiento</p>
                                                <p class="text-[10px] text-gray-500 dark:text-gray-400 leading-relaxed mt-0.5">
                                                    Los archivos se organizarán automáticamente en:
                                                    <code class="block mt-1 bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded text-indigo-600 dark:text-indigo-400 font-bold">equipos/{marca}/{modelo}</code>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- Footer Actions --}}
                <div class="flex flex-col sm:flex-row items-center justify-end gap-4 pt-10 border-t border-gray-100 dark:border-gray-700">
                    <a href="{{ route('equipment-models.index') }}"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl border-2 border-gray-100 bg-white px-8 py-4 text-sm font-black uppercase text-gray-500 transition-all hover:bg-gray-50 hover:border-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700">
                        Descartar Cambios
                    </a>
                    <button type="submit"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-3 rounded-2xl bg-indigo-600 px-12 py-4 text-sm font-black uppercase text-white shadow-xl shadow-indigo-600/20 transition-all hover:bg-indigo-700 hover:-translate-y-1 active:translate-y-0">
                        <span class="material-symbols-outlined">save</span>
                        Actualizar Modelo
                    </button>
                </div>

            </form>
        </div>
    </div>
@endsection
