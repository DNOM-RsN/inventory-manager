@extends('layouts.app')


@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Explorador de Lotes de Materiales" />
            @can('materials.create')
                <div class="flex items-center gap-3">
                    <x-ui.button variant="grad-primary" size="md" href="{{ route('material-batches.create') }}">
                        <span class="material-symbols-outlined">add</span>
                        Recibir Nuevo Lote
                    </x-ui.button>
                </div>
            @endcan
        </div>
        <!-- Filtros -->
        <!-- Tabla -->
        <div x-data="{
            search: '',
            filtersOpen: false,
            columns: [
                { id: 0, name: '#', visible: true },
                { id: 1, name: 'Fecha', visible: true },
                { id: 2, name: 'Referencia', visible: true },
                { id: 3, name: 'Material', visible: true },
                { id: 4, name: 'Cantidad', visible: true },
                { id: 5, name: 'Costo (Ref)', visible: true }
            ],
            toggleColumn(col) {
                col.visible = !col.visible;
                const dt = $('#batches-table').DataTable();
                dt.column(col.id).visible(col.visible);
            }
        }"
            class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

            <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">inventory_2</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Reporte Maestro de
                        Lotes de Materiales</h3>
                </div>

                <div class="flex items-center gap-3">
                    <div class="relative">
                        <span
                            class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" x-model="search"
                            @input="$('#batches-table').DataTable().search(search).draw()"
                            placeholder="Buscar lote o material..."
                            class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                    </div>

                    <div class="relative" @click.away="filtersOpen = false">
                        <button @click="filtersOpen = !filtersOpen"
                            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                            <span class="material-symbols-outlined text-base">filter_list</span>
                            Filtros
                        </button>

                        <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                            class="absolute right-0 mt-2 w-64 max-h-[300px] overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                            <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Columnas
                                Visibles</p>
                            <div class="space-y-1">
                                <template x-for="col in columns" :key="col.id">
                                    <label
                                        class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors">
                                        <input type="checkbox" x-model="col.visible" @change="toggleColumn(col)"
                                            class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                        <span class="text-xs font-bold text-gray-700 dark:text-gray-300"
                                            x-text="col.name"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="header-separator"></div>

            <div class="max-w-full overflow-x-auto rounded-b-2xl">
                <table id="batches-table" class="w-full text-left display">
                    <thead>
                        <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                            <th class="index-column text-center text-gray-400" style="width: 40px !important">#</th>
                            <th>Fecha</th>
                            <th>Referencia Lote</th>
                            <th>Material</th>
                            <th>Cantidad</th>
                            <th>Costo (Ref)</th>
                            @canany(['materials.edit', 'materials.delete'])
                                <th class="text-right">Gestión</th>
                            @endcanany
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($batches as $batch)
                            <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/2 transition-colors">
                                <td class="text-center font-black text-gray-400 text-xs"></td>
                                <td class="text-xs font-black text-gray-400">
                                    {{ format_date($batch->received_at) }}
                                </td>
                                <td>
                                    <div class="flex items-center gap-3 font-black text-gray-900 dark:text-gray-100">
                                        <div
                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-400">
                                            <span class="material-symbols-outlined">inventory_2</span>
                                        </div>
                                        <span>{{ $batch->name }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="text-xs font-black uppercase text-gray-900 dark:text-gray-300">
                                        {{ $batch->material->name }}
                                    </span>
                                </td>
                                <td>
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-black text-blue-600 ring-1 ring-inset ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-400/20">
                                        +{{ $batch->quantity }} Unidades
                                    </span>
                                </td>
                                <td>
                                    <span class="text-sm font-black text-emerald-600">
                                        {{ $batch->cost ? format_currency($batch->cost) : '-' }}
                                    </span>
                                </td>
                                @canany(['materials.edit', 'materials.delete'])
                                    <td class="text-right">
                                        <div class="flex justify-end gap-2 text-right">
                                            @can('materials.edit')
                                                <x-ui.button href="{{ route('material-batches.edit', $batch) }}" variant="outline"
                                                    size="xs"
                                                    className="rounded-lg! px-3! font-black uppercase tracking-tighter">
                                                    <span class="material-symbols-outlined text-sm!">edit</span>
                                                    Editar
                                                </x-ui.button>
                                            @endcan

                                            @can('materials.delete')
                                                <button type="button"
                                                    onclick="confirmDelete('{{ $batch->id }}', '{{ $batch->name }}')"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-red-600 shadow-sm transition-all hover:bg-red-50 hover:border-red-300 dark:bg-gray-800 dark:border-red-900/30 dark:text-red-400 dark:hover:bg-red-900/20">
                                                    <span class="material-symbols-outlined text-sm!">delete</span>
                                                    Eliminar
                                                </button>
                                            @endcan
                                            <form id="delete-form-{{ $batch->id }}"
                                                action="{{ route('material-batches.destroy', $batch) }}" method="POST"
                                                class="hidden">
                                                @csrf
                                                @method('DELETE')
                                            </form>
                                        </div>
                                    </td>
                                @endcanany
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Delete Confirmation
        function confirmDelete(id, name) {
            Swal.fire({
                title: '¿Eliminar Lote?',
                text: `Se eliminará el lote "${name}" y se ajustará el stock del material. Esta acción es irreversible.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
                color: document.documentElement.classList.contains('dark') ? '#f3f4f6' : '#111827',
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-' + id).submit();
                }
            });
        }

        $(document).ready(function() {

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: '{{ session('error') }}',
                    background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
                    color: document.documentElement.classList.contains('dark') ? '#f3f4f6' : '#111827',
                });
            @endif

            @if ($errors->any())
                Swal.fire({
                    icon: 'error',
                    title: 'Errores Detectados',
                    html: `
                        <ul class="text-left text-sm">
                            @foreach ($errors->all() as $error)
                                <li>• {{ $error }}</li>
                            @endforeach
                        </ul>
                    `,
                    background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
                    color: document.documentElement.classList.contains('dark') ? '#f3f4f6' : '#111827',
                });
            @endif

            var table = initTailwindDataTable('#batches-table', {
                pdfOrientation: 'landscape',
                @canany(['materials.edit', 'materials.delete'])
                    columnDefs: [{
                        targets: 6, // Gestión (Shifted +1)
                        orderable: false
                    }],
                @endcanany
                order: [
                    [1, 'desc'] // Fecha (Shifted +1)
                ],
                columnDefs: [{
                    targets: 0,
                    render: function(data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                }]
            });
        });
    </script>
@endpush
