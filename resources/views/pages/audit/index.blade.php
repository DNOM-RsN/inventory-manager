@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <style>
        .dataTables_wrapper { padding: 0 !important; }
        table.dataTable { border-bottom: none !important; border-collapse: collapse !important; width: 100% !important; margin: 0 !important; }
        table.dataTable thead th { 
            padding: 1rem 1.5rem !important; 
            background: #f9fafb !important; 
            font-size: 10px !important; 
            font-weight: 900 !important; 
            text-transform: uppercase !important; 
            letter-spacing: 0.1em !important;
            border-bottom: 1px solid #f3f4f6 !important;
        }
        .dark table.dataTable thead th { background: rgba(17, 24, 39, 0.4) !important; border-color: #1f2937 !important; color: #9ca3af !important; }
        table.dataTable tbody td { padding: 1rem 1.5rem !important; border-bottom: 1px solid #f3f4f6 !important; font-size: 0.8125rem !important; }
        .dark table.dataTable tbody td { border-color: #374151 !important; color: #9ca3af !important; }
        .dt-buttons { display: flex !important; gap: 0.5rem !important; margin-bottom: 1.5rem !important; }
        .dt-button { 
            border-radius: 0.75rem !important; 
            border: 1px solid #e5e7eb !important; 
            background: #fff !important; 
            padding: 0.5rem 1rem !important; 
            font-size: 0.75rem !important; 
            font-weight: 800 !important; 
            text-transform: uppercase !important; 
            color: #4b5563 !important;
            box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05) !important;
            transition: all 0.2s !important;
        }
        .dark .dt-button { background: #1f2937 !important; border-color: #374151 !important; color: #d1d5db !important; }
        .dt-button:hover { background: #f3f4f6 !important; }
        .dataTables_filter { display: none !important; }
        .header-separator { height: 1px; width: 100%; background: linear-gradient(to right, transparent, #e5e7eb, transparent); margin: 1.5rem 0; }
        .dark .header-separator { background: linear-gradient(to right, transparent, #374151, transparent); }
        
        /* Dark Mode Fixes for DataTables info and pagination */
        .dark .dataTables_info { color: #9ca3af !important; font-weight: 600 !important; font-size: 0.75rem !important; }
        .dark .dataTables_paginate .paginate_button { color: #9ca3af !important; border: none !important; }
        .dark .dataTables_paginate .paginate_button.current { background: #3b82f6 !important; color: white !important; border-radius: 0.75rem !important; }
        .dark .dataTables_paginate .paginate_button.disabled { color: #4b5563 !important; }
        .dark .dataTables_paginate .paginate_button:hover:not(.current) { background: rgba(255,255,255,0.05) !important; color: white !important; }
        .dark .dataTables_paginate .ellipsis { color: #6b7280 !important; }
    </style>
@endpush

@section('content')
    <div class="space-y-6" x-data="{
        user_id: '{{ request('user_id') }}',
        module: '{{ request('module') }}',
        start_date: '{{ request('start_date') }}',
        end_date: '{{ request('end_date') }}',
        applyFilters() {
            $('#table-audit').DataTable().ajax.reload();
        }
    }">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Auditoría de Actividad" />
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] lg:p-6">
            <!-- Filters Form (Restored Design) -->
            <div class="mb-8">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4 items-end">
                    <!-- User Filter -->
                    <div class="space-y-2">
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider text-[10px]">Usuario</label>
                        <select x-model="user_id"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm font-medium text-gray-700 transition-all focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:focus:border-brand-500">
                            <option value="">Todos los usuarios</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Module Filter -->
                    <div class="space-y-2">
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider text-[10px]">Módulo</label>
                        <select x-model="module"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm font-medium text-gray-700 transition-all focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:focus:border-brand-500">
                            <option value="">Todos los módulos</option>
                            @foreach ($modules as $mod)
                                <option value="{{ $mod }}">{{ $mod }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Date Range Filter -->
                    <div class="space-y-2">
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider text-[10px]">Rango de Fechas</label>
                        <div class="flex items-center gap-2">
                            <div class="relative w-full">
                                <input type="text" x-model="start_date"
                                    x-init="flatpickr($el, { dateFormat: 'Y-m-d', allowInput: true, onChange: (d, s) => { start_date = s; } })" placeholder="Desde"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3 py-3 text-sm font-medium text-gray-700 transition-all focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:focus:border-brand-500">
                            </div>
                            <span class="text-gray-400">-</span>
                            <div class="relative w-full">
                                <input type="text" x-model="end_date"
                                    x-init="flatpickr($el, { dateFormat: 'Y-m-d', allowInput: true, onChange: (d, s) => { end_date = s; } })" placeholder="Hasta"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3 py-3 text-sm font-medium text-gray-700 transition-all focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:focus:border-brand-500">
                            </div>
                        </div>
                    </div>

                    <!-- Filter Button -->
                    <div>
                        <button type="button" @click="applyFilters()"
                            class="group relative flex w-full items-center justify-center gap-2 overflow-hidden rounded-xl bg-brand-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-brand-500/30 transition-all hover:bg-brand-700 hover:shadow-brand-500/50 focus:outline-none focus:ring-4 focus:ring-brand-500/20 active:scale-[0.98]">
                            <span class="material-symbols-outlined text-lg">filter_alt</span>
                            <span>Aplicar Filtros</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="p-6 border-b border-gray-50 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-xl bg-brand-50 dark:bg-brand-500/10 flex items-center justify-center text-brand-600 dark:text-brand-400 shadow-sm">
                        <span class="material-symbols-outlined">security</span>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Registro General de Actividad</h3>
                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mt-0.5">Trazabilidad de todos los módulos (Server-Side)</p>
                    </div>
                </div>
                <div id="export-buttons-container"></div>
            </div>

            <div class="max-w-full overflow-x-auto mt-4">
                <table class="w-full text-left display" id="table-audit">
                    <thead>
                        <tr>
                            <th>Fecha/Hora</th>
                            <th>Usuario</th>
                            <th>Acción</th>
                            <th>Módulo</th>
                            <th>Descripción</th>
                            <th>IP</th>
                            <th class="text-center">Detalles</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Details Modal -->
        <div x-data="{ 
            isOpen: false, 
            log: null,
            formatKey(key) {
                const keys = { 'name': 'Nombre', 'email': 'Correo', 'phone': 'Teléfono', 'is_active': 'Estado' };
                return keys[key] || key.charAt(0).toUpperCase() + key.slice(1).replace('_', ' ');
            }
        }" @open-audit-modal.window="isOpen = true; log = $event.detail.log" x-show="isOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" x-cloak>
            <div x-show="isOpen" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" @click="isOpen = false"></div>
            <div x-show="isOpen" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" class="relative w-full max-w-2xl bg-white dark:bg-gray-900 rounded-2xl shadow-2xl p-6 border border-gray-100 dark:border-gray-800">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight">Detalles del Movimiento</h3>
                        <p class="text-xs text-gray-400 dark:text-gray-500 font-bold uppercase tracking-widest mt-1" x-text="log ? log.module + ' - ' + log.action : ''"></p>
                    </div>
                    <button @click="isOpen = false" class="text-gray-400 hover:text-gray-600 transition-colors"><span class="material-symbols-outlined">close</span></button>
                </div>
                <div class="space-y-4 max-h-[60vh] overflow-y-auto no-scrollbar">
                    <template x-if="log && log.action === 'update'">
                        <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-gray-50 dark:bg-white/[0.02] text-gray-500 font-black uppercase tracking-widest">
                                    <tr><th class="px-4 py-2">Campo</th><th class="px-4 py-2">Anterior</th><th class="px-4 py-2">Nuevo</th></tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    <template x-for="(value, key) in log.properties.attributes" :key="key">
                                        <tr>
                                            <td class="px-4 py-3 font-bold text-gray-700 dark:text-gray-300" x-text="formatKey(key)"></td>
                                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-red-50 dark:bg-red-500/10 text-red-700 dark:text-red-400 line-through" x-text="log.properties.old[key] ?? '(vacío)'"></span></td>
                                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-green-50 dark:bg-green-500/10 text-green-700 dark:text-green-400 font-bold" x-text="value ?? '(vacío)'"></span></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                    <template x-if="log && log.action === 'create'">
                        <div class="grid grid-cols-2 gap-3">
                            <template x-for="(value, key) in log.properties.attributes" :key="key">
                                <div class="p-3 rounded-xl border border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-white/[0.02]">
                                    <span class="block text-[10px] font-black uppercase tracking-widest text-gray-400" x-text="formatKey(key)"></span>
                                    <span class="block mt-1 text-xs font-bold text-gray-700 dark:text-gray-200" x-text="value ?? 'N/A'"></span>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

    <script>
        window.openAuditModal = function(log) {
            window.dispatchEvent(new CustomEvent('open-audit-modal', { detail: { log: log } }));
        };

        $(document).ready(function() {
            var table = $('#table-audit').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('audit.index') }}",
                    data: function(d) {
                        d.user_id = $('select[x-model="user_id"]').val();
                        d.module = $('select[x-model="module"]').val();
                        d.start_date = $('input[x-model="start_date"]').val();
                        d.end_date = $('input[x-model="end_date"]').val();
                    },
                    error: function(xhr, error, thrown) {
                        console.error('DataTable AJAX error:', xhr.responseText);
                    }
                },
                columns: [
                    { data: 'created_at', name: 'created_at' },
                    { data: 'user_name', name: 'user.name' },
                    { data: 'action', name: 'action', orderable: false },
                    { data: 'module', name: 'module' },
                    { data: 'description', name: 'description' },
                    { data: 'ip_address', name: 'ip_address' },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-center' }
                ],
                order: [[0, 'desc']],
                language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
                dom: 'Brtip',
                buttons: [
                    { extend: 'excel', text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel', className: 'dt-button' },
                    { extend: 'pdf', text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF', className: 'dt-button' },
                    { extend: 'csv', text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV', className: 'dt-button' }
                ]
            });

            table.buttons().container().appendTo('#export-buttons-container');
        });
    </script>
@endpush
