@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Gestión de Almacenes" />
            <!-- Link back to logistics module, maybe inventory.reception or traslados -->
            <div class="flex items-center gap-3">
                <x-ui.button variant="outline" size="sm" href="{{ route('gps-batches.index') }}">
                    <span class="material-symbols-outlined mr-2">arrow_back</span>
                    Volver a Recepción
                </x-ui.button>
                <div class="flex items-center gap-2 border-l border-gray-100 pl-3 dark:border-gray-800">
                    <span class="flex h-2 w-2 animate-pulse rounded-full bg-brand-500"></span>
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Centros Logísticos</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Form Column -->
            <div class="lg:col-span-4 lg:sticky lg:top-6 h-fit">
                <div
                    class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div
                        class="border-b border-gray-100 p-5 dark:border-gray-800 flex items-center gap-3 bg-gray-50/50 dark:bg-gray-900/20">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-600 text-white shadow-lg shadow-brand-200 dark:shadow-none">
                            <span class="material-symbols-outlined">{{ $editingWarehouse ? 'edit' : 'add_business' }}</span>
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">
                                {{ $editingWarehouse ? 'Editar Almacén' : 'Nuevo Almacén' }}
                            </h3>
                            <p class="text-[10px] font-bold text-gray-400 uppercase">
                                {{ $editingWarehouse ? 'Actualiza los datos del punto' : 'Crea un nuevo punto lógico' }}
                            </p>
                        </div>
                    </div>

                    <form
                        action="{{ $editingWarehouse ? route('warehouses.update', $editingWarehouse) : route('warehouses.store') }}"
                        method="POST" class="p-6 space-y-5">
                        @csrf
                        @if ($editingWarehouse)
                            @method('PUT')
                        @endif

                        <div>
                            <label class="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-2">Nombre
                                del Almacén</label>
                            <div class="relative">
                                <span
                                    class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">warehouse</span>
                                <input type="text" name="name" required
                                    value="{{ old('name', $editingWarehouse->name ?? '') }}"
                                    class="block w-full rounded-xl border-gray-200 bg-gray-50 p-3 pl-10 text-sm font-bold text-gray-900 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                    placeholder="Ej. Almacén Central">
                            </div>
                            @error('name')
                                <p class="mt-1 text-[10px] font-bold text-error-500 uppercase">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label
                                class="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-2">Ubicación</label>
                            <div class="relative">
                                <span
                                    class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">location_on</span>
                                <input type="text" name="location"
                                    value="{{ old('location', $editingWarehouse->location ?? '') }}"
                                    class="block w-full rounded-xl border-gray-200 bg-gray-50 p-3 pl-10 text-sm font-bold text-gray-900 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                    placeholder="Ej. Ciudad de México, Norte">
                            </div>
                        </div>

                        <div>
                            <label
                                class="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-2">Descripción</label>
                            <textarea name="description" rows="3"
                                class="block w-full rounded-xl border-gray-200 bg-gray-50 p-3 text-sm font-bold text-gray-900 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                placeholder="Detalles operativos...">{{ old('description', $editingWarehouse->description ?? '') }}</textarea>
                        </div>

                        <div class="flex flex-col gap-3 pt-2">
                            <x-ui.button type="submit" variant="grad-primary" fullWidth="true" size="md">
                                <span class="material-symbols-outlined">save</span>
                                {{ $editingWarehouse ? 'Actualizar Almacén' : 'Guardar Almacén' }}
                            </x-ui.button>

                            @if ($editingWarehouse)
                                <x-ui.button variant="ghost" fullWidth="true" size="sm"
                                    href="{{ route('warehouses.index') }}">
                                    Cancelar Edición
                                </x-ui.button>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            <!-- Table Column -->
            <div class="lg:col-span-8">
                <div
                    class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 flex flex-col min-h-[600px]">
                    <div class="border-b border-gray-100 p-5 dark:border-gray-800 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-gray-400">list_alt</span>
                            <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Lista de
                                Almacenes</h3>
                        </div>
                        <span
                            class="rounded-full bg-gray-100 px-3 py-1 text-[10px] font-black text-gray-600 dark:bg-gray-700 dark:text-gray-300 uppercase tracking-widest">
                            {{ $warehouses->total() }} Sedes
                        </span>
                    </div>

                    <div class="flex-1 overflow-x-auto">
                        <table class="w-full text-left text-sm text-gray-500 dark:text-gray-400">
                            <thead
                                class="bg-gray-50/50 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:bg-gray-900/40">
                                <tr>
                                    <th class="px-6 py-4">ID</th>
                                    <th class="px-6 py-4">Información</th>
                                    <th class="px-6 py-4">Ubicación</th>
                                    <th class="px-6 py-4 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse($warehouses as $warehouse)
                                    <tr
                                        class="group hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors {{ $editingWarehouse && $editingWarehouse->id == $warehouse->id ? 'bg-brand-50/40 dark:bg-brand-500/5' : '' }}">
                                        <td class="px-6 py-4 text-xs font-black text-gray-400">#{{ $warehouse->id }}</td>
                                        <td class="px-6 py-4">
                                            <div class="flex flex-col">
                                                <span
                                                    class="font-black text-gray-900 dark:text-white">{{ $warehouse->name }}</span>
                                                @if ($warehouse->description)
                                                    <span
                                                        class="text-[10px] font-bold text-gray-400 truncate max-w-[200px] uppercase">{{ $warehouse->description }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-2">
                                                <div
                                                    class="flex h-7 w-7 items-center justify-center rounded-lg bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-500">
                                                    <span class="material-symbols-outlined text-xs">location_on</span>
                                                </div>
                                                <span
                                                    class="text-[11px] font-black uppercase text-gray-600 dark:text-gray-400">{{ $warehouse->location ?? 'Global' }}</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="flex justify-end gap-2">
                                                <x-ui.button
                                                    href="{{ route('warehouses.index', ['edit' => $warehouse->id]) }}"
                                                    variant="outline" size="xs" className="!rounded-xl !p-2"
                                                    title="Editar Almacén">
                                                    <span class="material-symbols-outlined !text-lg">edit</span>
                                                </x-ui.button>

                                                <form action="{{ route('warehouses.destroy', $warehouse) }}" method="POST"
                                                    id="delete-form-{{ $warehouse->id }}">
                                                    @csrf @method('DELETE')
                                                    <x-ui.button type="button" variant="ghost" size="xs"
                                                        className="!rounded-xl !p-2 text-error-500 hover:bg-error-50 hover:text-error-600 dark:hover:bg-error-500/10"
                                                        onclick="confirmDelete({{ $warehouse->id }})"
                                                        title="Eliminar Almacén">
                                                        <span class="material-symbols-outlined !text-lg">delete</span>
                                                    </x-ui.button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-6 py-20 text-center">
                                            <div class="flex flex-col items-center">
                                                <div
                                                    class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-50 dark:bg-gray-900">
                                                    <span
                                                        class="material-symbols-outlined text-3xl text-gray-200">business</span>
                                                </div>
                                                <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                                    Sin Almacenes Registrados</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($warehouses->hasPages())
                        <div class="p-6 border-t border-gray-100 dark:border-gray-800">
                            {{ $warehouses->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <!-- Floating Toast Feedback -->
    @if (session('success') || session('error'))
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-4 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-300"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 scale-95"
            class="fixed bottom-8 left-1/2 -translate-x-1/2 z-[9999] w-full max-w-sm px-4 sm:px-0 sm:left-auto sm:right-8 sm:translate-x-0">
            <div
                class="overflow-hidden rounded-2xl p-4 shadow-2xl backdrop-blur-md ring-1 {{ session('success') ? 'bg-emerald-600/95 ring-emerald-500 text-white' : 'bg-rose-600/95 ring-rose-500 text-white' }}">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/20">
                        <span class="material-symbols-outlined">{{ session('success') ? 'check' : 'warning' }}</span>
                    </div>
                    <div class="flex-1">
                        <p class="text-[10px] font-black uppercase tracking-widest opacity-80 leading-none mb-1">
                            {{ session('success') ? 'Operación Exitosa' : 'Aviso del Sistema' }}
                        </p>
                        <p class="text-sm font-bold leading-tight line-clamp-2 text-balance">
                            {{ session('success') ?? session('error') }}</p>
                    </div>
                    <button @click="show = false" class="text-white/50 hover:text-white transition-colors">
                        <span class="material-symbols-outlined text-sm">close</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: '¿Estás seguro?',
                text: "Esta acción no se puede deshacer y podría afectar el inventario asociado.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#10b981', // emerald-500
                cancelButtonColor: '#f43f5e', // rose-500
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
                color: document.documentElement.classList.contains('dark') ? '#fff' : '#1f2937',
                borderRadius: '1rem',
                customClass: {
                    popup: 'rounded-3xl border border-gray-100 dark:border-gray-800 shadow-2xl',
                    title: 'text-sm font-black uppercase tracking-tight',
                    htmlContainer: 'text-xs font-bold text-gray-500 dark:text-gray-400',
                    confirmButton: 'rounded-xl px-4 py-2 text-xs font-black uppercase tracking-widest',
                    cancelButton: 'rounded-xl px-4 py-2 text-xs font-black uppercase tracking-widest'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-' + id).submit();
                }
            })
        }
    </script>
@endpush
