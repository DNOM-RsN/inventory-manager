 @extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h4 class="text-xl font-semibold text-gray-800 dark:text-white/90">Registrar Lote de Accesorios</h4>
        <a href="{{ route('accessory-batches.index') }}" class="flex items-center gap-2 text-sm font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 transition-colors">
            <span class="material-symbols-outlined">arrow_back</span> Volver
        </a>
    </div>

    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-700 dark:bg-gray-800 lg:p-10">
        
        @if ($errors->any())
            <div class="mb-6 rounded-lg bg-red-50 p-4 text-red-800 dark:bg-red-900/30 dark:text-red-400">
                <ul class="list-disc pl-5 text-sm font-medium">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if (session('error'))
            <div class="mb-6 rounded-lg bg-red-50 p-4 text-sm font-medium text-red-800 dark:bg-red-900/30 dark:text-red-400">
                {{ session('error') }}
            </div>
        @endif

        <form action="{{ route('accessory-batches.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <!-- Name -->
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Identificador/Nombre del Lote</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-lg border-gray-300 dark:bg-gray-900 dark:border-gray-700 dark:text-white px-4 py-2">
                </div>

                <!-- Received At -->
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Fecha de Recepción</label>
                    <input type="date" name="received_at" value="{{ old('received_at', date('Y-m-d')) }}" required class="w-full rounded-lg border-gray-300 dark:bg-gray-900 dark:border-gray-700 dark:text-white px-4 py-2">
                </div>

                <!-- Type -->
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipo de Accesorio</label>
                    <select name="accessory_type_id" required class="w-full rounded-lg border-gray-300 dark:bg-gray-900 dark:border-gray-700 dark:text-white px-4 py-2">
                        <option value="">Seleccione un tipo...</option>
                        @foreach($types as $type)
                            <option value="{{ $type->id }}" {{ old('accessory_type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Warehouse -->
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Almacén de Ingreso</label>
                    <select name="warehouse_id" required class="w-full rounded-lg border-gray-300 dark:bg-gray-900 dark:border-gray-700 dark:text-white px-4 py-2">
                        <option value="">Seleccione un almacén...</option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" {{ old('warehouse_id') == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-span-1 sm:col-span-2 border-t border-gray-200 dark:border-gray-700 pt-6 mt-2">
                    <h5 class="font-semibold text-gray-800 dark:text-gray-200 mb-4">Ingreso de Códigos Únicos</h5>
                    <p class="text-sm text-gray-500 mb-4">Puedes ingresar los códigos pegándolos separados por comas, un salto de línea, o subiendo un archivo (txt/csv) con una lista de códigos.</p>
                </div>

                <!-- Text Area -->
                <div class="col-span-1 sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Pegar Códigos Manualmente</label>
                    <textarea name="codes_text" rows="5" placeholder="Ej: SELLO-001, SELLO-002, SELLO-003&#10;O pegados por columnas desde Excel..." class="w-full rounded-lg border-gray-300 dark:bg-gray-900 dark:border-gray-700 dark:text-white px-4 py-2">{{ old('codes_text') }}</textarea>
                </div>

                <!-- File Upload -->
                <div class="col-span-1 sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">O Subir Archivo (.txt, .csv)</label>
                    <input type="file" name="codes_file" accept=".txt,.csv" class="w-full block text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-gray-700 dark:file:text-gray-300">
                </div>

                <!-- Submit Button -->
                <div class="col-span-1 flex items-center justify-end w-full gap-3 mt-4 sm:col-span-2 border-t border-gray-200 dark:border-gray-700 pt-6">
                    <a href="{{ route('accessory-batches.index') }}" class="px-4 py-2 rounded-lg border bg-white text-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 hover:bg-gray-50">Cancelar</a>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-brand-500 text-white hover:bg-brand-600">Registrar Lote y Accesorios</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
