@extends('layouts.app')

@push('styles')
    {{-- DataTables Core --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    {{-- Buttons Extension --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">

    <style>
        /* UIS DataTables Styling - Matching Materials Style */
        .dataTables_wrapper {
            padding: 1.5rem !important;
            padding-top: 0.5rem !important;
        }

        /* Gradient Separator Line */
        .header-separator {
            height: 1px;
            width: 100%;
            background: linear-gradient(to right, transparent, #e5e7eb, transparent);
        }

        .dark .header-separator {
            background: linear-gradient(to right, transparent, #374151, transparent);
        }

        .dataTables_filter {
            color: #4b5563 !important;
            font-size: 0.875rem !important;
            font-weight: 500 !important;
            margin-bottom: 1rem !important;
        }

        .dark .dataTables_filter {
            color: #9ca3af !important;
        }

        .dataTables_filter input {
            border-radius: 0.75rem !important;
            border: 1px solid #e5e7eb !important;
            padding: 0.5rem 1rem !important;
            background: #f9fafb !important;
            font-weight: 600 !important;
            font-size: 0.875rem !important;
            outline: none !important;
            margin-left: 0.5rem !important;
        }

        .dark .dataTables_filter input {
            background: #111827 !important;
            border-color: #374151 !important;
            color: #fff !important;
        }

        table.dataTable {
            border-bottom: none !important;
            border-collapse: collapse !important;
        }

        table.dataTable thead th {
            border-bottom: 1px solid #f3f4f6 !important;
            padding: 1rem 1.5rem !important;
            background: #f9fafb !important;
            color: #4b5563 !important;
        }

        .dark table.dataTable thead th {
            background: rgba(17, 24, 39, 0.4) !important;
            border-color: #1f2937 !important;
            color: #9ca3af !important;
        }

        table.dataTable tbody td {
            padding: 1rem 1.5rem !important;
            border-bottom: 1px solid #f3f4f6 !important;
        }

        .dark table.dataTable tbody td {
            border-color: #374151 !important;
            color: #9ca3af !important;
        }

        .dt-buttons {
            display: flex !important;
            gap: 0.5rem !important;
            margin-bottom: 1.5rem !important;
        }

        .dt-button {
            border-radius: 0.75rem !important;
            border: 1px solid #e5e7eb !important;
            background: #fff !important;
            padding: 0.5rem 1rem !important;
            font-size: 0.75rem !important;
            font-weight: 800 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.05em !important;
            color: #4b5563 !important;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
            transition: all 0.2s !important;
        }

        .dark .dt-button {
            background: #1f2937 !important;
            border-color: #374151 !important;
            color: #d1d5db !important;
        }

        .dt-button:hover {
            background: #f3f4f6 !important;
            border-color: #d1d5db !important;
        }

        .dark .dt-button:hover {
            background: #374151 !important;
            border-color: #4b5563 !important;
        }

        .dataTables_info {
            color: #6b7280 !important;
            font-size: 0.875rem !important;
            font-weight: 500 !important;
            margin-top: 1rem !important;
        }

        .dark .dataTables_info {
            color: #9ca3af !important;
        }

        .dataTables_paginate {
            margin-top: 1rem !important;
        }

        .dataTables_paginate .paginate_button {
            border-radius: 0.5rem !important;
            font-weight: 600 !important;
            padding: 0.4rem 0.8rem !important;
        }

        .dark .dataTables_paginate .paginate_button {
            color: #9ca3af !important;
        }

        .dataTables_paginate .paginate_button.current {
            background: #3b82f6 !important;
            border-color: #3b82f6 !important;
            color: #fff !important;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(107, 114, 128, 0.2);
            border-radius: 20px;
        }

        .dark .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(156, 163, 175, 0.2);
        }
    </style>
@endpush

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Gestión de Usuarios" />
            <div class="flex items-center gap-3">
                <x-ui.button variant="grad-primary" size="md" href="{{ route('users.create') }}">
                    <span class="material-symbols-outlined">person_add</span>
                    Nuevo Usuario
                </x-ui.button>
            </div>
        </div>

        <div x-data="{
            search: '',
            filtersOpen: false,
            columns: [
                { id: 0, name: 'Usuario', visible: true },
                { id: 1, name: 'Rol', visible: true },
                { id: 2, name: 'Estado', visible: true },
                { id: 3, name: 'Registro', visible: true }
            ],
            toggleColumn(col) {
                col.visible = !col.visible;
                const dt = $('#users-table').DataTable();
                dt.column(col.id).visible(col.visible);
            }
        }"
            class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

            <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">group</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Directorio de
                        Usuarios del Sistema</h3>
                </div>

                <div class="flex items-center gap-3">
                    <div class="relative">
                        <span
                            class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" x-model="search" @input="$('#users-table').DataTable().search(search).draw()"
                            placeholder="Buscar usuario o email..."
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
                <table id="users-table" class="w-full text-left display">
                    <thead>
                        <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                            <th>Usuario</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>Registro</th>
                            <th class="text-right">Gestión</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($users as $user)
                            <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/2 transition-colors">
                                <td>
                                    <div class="flex items-center gap-3">
                                        <div class="h-10 w-10 shrink-0">
                                            @if ($user->avatar)
                                                <img src="{{ asset('storage/' . $user->avatar) }}" alt="{{ $user->name }}"
                                                    class="h-full w-full rounded-full object-cover border-2 border-brand-100 dark:border-brand-900/30">
                                            @else
                                                <div
                                                    class="flex h-full w-full items-center justify-center rounded-full bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 font-bold text-lg">
                                                    {{ substr($user->name, 0, 1) }}
                                                </div>
                                            @endif
                                        </div>
                                        <div>
                                            <div class="text-sm font-black text-gray-900 dark:text-white">
                                                {{ $user->name }}</div>
                                            <div class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter">
                                                {{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($user->role && $user->role->name === 'Admin')
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full bg-purple-50 px-2.5 py-0.5 text-[10px] font-black uppercase text-purple-700 ring-1 ring-inset ring-purple-600/20 dark:bg-purple-500/10 dark:text-purple-400 dark:ring-purple-400/20">
                                            {{ $user->role->name }}
                                        </span>
                                    @elseif($user->role)
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-[10px] font-black uppercase text-blue-700 ring-1 ring-inset ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-400/20">
                                            {{ $user->role->name }}
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center rounded-full bg-gray-50 px-2.5 py-0.5 text-[10px] font-black uppercase text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                            Sin Rol
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div x-data="{
                                        switcherToggle: {{ $user->is_active ? 'true' : 'false' }},
                                        loading: false,
                                        async toggleStatus() {
                                            if (this.loading) return;
                                            this.loading = true;

                                            try {
                                                const response = await fetch('{{ route('users.toggle', $user) }}', {
                                                    method: 'PATCH',
                                                    headers: {
                                                        'Content-Type': 'application/json',
                                                        'Accept': 'application/json',
                                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                                        'X-Requested-With': 'XMLHttpRequest'
                                                    }
                                                });

                                                const data = await response.json();

                                                if (data.success) {
                                                    window.showToast('success', data.message);
                                                } else {
                                                    this.switcherToggle = !this.switcherToggle; // Revertir si hay error
                                                    window.showToast('error', data.message || 'Error al actualizar el estado.');
                                                }
                                            } catch (error) {
                                                this.switcherToggle = !this.switcherToggle; // Revertir si hay error
                                                window.showToast('error', 'Error de conexión con el servidor.');
                                            } finally {
                                                this.loading = false;
                                            }
                                        }
                                    }">
                                        <label for="toggle-{{ $user->id }}"
                                            class="flex cursor-pointer select-none items-center">
                                            <div class="relative">
                                                <input type="checkbox" id="toggle-{{ $user->id }}" class="sr-only"
                                                    x-model="switcherToggle" @change="toggleStatus()"
                                                    :disabled="loading" />
                                                <div class="block h-6 w-11 rounded-full transition-colors"
                                                    :class="switcherToggle ? 'bg-brand-500' : 'bg-gray-200 dark:bg-white/10'">
                                                </div>
                                                <div :class="switcherToggle ? 'translate-x-full' : 'translate-x-0'"
                                                    class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-200 ease-in-out">
                                                </div>
                                                <!-- Spinner indicando carga -->
                                                <div x-show="loading"
                                                    class="absolute inset-0 flex items-center justify-center">
                                                    <svg class="animate-spin h-3 w-3 text-brand-600 dark:text-brand-400"
                                                        xmlns="http://www.w3.org/2000/svg" fill="none"
                                                        viewBox="0 0 24 24">
                                                        <circle class="opacity-25" cx="12" cy="12" r="10"
                                                            stroke="currentColor" stroke-width="4"></circle>
                                                        <path class="opacity-75" fill="currentColor"
                                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                                        </path>
                                                    </svg>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                </td>
                                <td>
                                    <span class="text-xs font-black text-gray-400">
                                        {{ $user->created_at->format('Y/m/d') }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <div class="flex justify-end gap-2">
                                        <x-ui.button href="{{ route('users.edit', $user) }}" variant="outline"
                                            size="xs"
                                            className="rounded-lg! px-3! font-black uppercase tracking-tighter">
                                            <span class="material-symbols-outlined text-sm!">edit</span>
                                            Editar
                                        </x-ui.button>

                                        @if ($user->id !== auth()->id())
                                            <button type="button"
                                                onclick="confirmDelete('{{ $user->id }}', '{{ $user->name }}')"
                                                class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-red-600 shadow-sm transition-all hover:bg-red-50 hover:border-red-300 dark:bg-gray-800 dark:border-red-900/30 dark:text-red-400 dark:hover:bg-red-900/20">
                                                <span class="material-symbols-outlined text-sm!">delete</span>
                                                Eliminar
                                            </button>
                                            <form id="delete-form-{{ $user->id }}"
                                                action="{{ route('users.destroy', $user) }}" method="POST"
                                                class="hidden">
                                                @csrf
                                                @method('DELETE')
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    {{-- Dependencies --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>

    {{-- Extensions --}}
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Delete Confirmation
        function confirmDelete(id, name) {
            Swal.fire({
                title: '¿Eliminar Usuario?',
                text: `Se eliminará al usuario "${name}" permanentemente. Esta acción no se puede deshacer.`,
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

            var exportFormatter = {
                body: function(data, row, column, node) {
                    var $node = $(node);
                    var $clone = $node.clone();
                    $clone.find('.material-symbols-outlined, .material-icons, img').remove();
                    return $clone.text().replace(/\s+/g, ' ').trim();
                }
            };

            var table = $('#users-table').DataTable({
                dom: '<"flex justify-start mb-4"B>rt<"flex justify-between items-center mt-4"ip>',
                buttons: [{
                        extend: 'csv',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                        exportOptions: {
                            columns: ':visible',
                            format: exportFormatter
                        }
                    },
                    {
                        extend: 'excel',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                        exportOptions: {
                            columns: ':visible',
                            format: exportFormatter
                        }
                    },
                    {
                        extend: 'pdf',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                        orientation: 'portrait',
                        pageSize: 'A4',
                        exportOptions: {
                            columns: ':visible',
                            format: exportFormatter
                        }
                    },
                    {
                        extend: 'print',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                        exportOptions: {
                            columns: ':visible',
                            format: exportFormatter
                        }
                    }
                ],
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
                },
                pageLength: 15,
                columnDefs: [{
                    targets: 4,
                    orderable: false
                }],
                order: [
                    [0, 'asc']
                ]
            });
        });
    </script>
@endpush
