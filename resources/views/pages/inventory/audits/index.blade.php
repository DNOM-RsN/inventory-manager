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
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb pageTitle="Auditorías de Inventario Físico" />
        <a href="{{ route('inventory-audits.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-linear-to-r from-brand-600 to-indigo-600 px-5 py-2.5 text-sm font-black text-white shadow-lg hover:from-brand-500 hover:to-indigo-500 transition-all">
            <span class="material-symbols-outlined text-sm">add_circle</span>
            Nueva Auditoría
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10 flex items-center gap-3 text-emerald-700 dark:text-emerald-400">
            <span class="material-symbols-outlined">check_circle</span>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03] lg:p-6">
        
        <div class="p-6 border-b border-gray-50 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 rounded-xl bg-brand-50 dark:bg-brand-500/10 flex items-center justify-center text-brand-600 dark:text-brand-400 shadow-sm">
                    <span class="material-symbols-outlined">inventory_2</span>
                </div>
                <div>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Registro General de Auditorías</h3>
                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mt-0.5">Control físico de almacenes (Server-Side)</p>
                </div>
            </div>
            <div id="export-buttons-container"></div>
        </div>

        <div class="max-w-full overflow-x-auto mt-4">
            <table class="w-full text-left display" id="audits-table">
                <thead>
                    <tr>
                        <th class="pb-4 pr-4 text-left font-black uppercase tracking-widest text-gray-400">Auditoría</th>
                        <th class="pb-4 pr-4 text-left font-black uppercase tracking-widest text-gray-400">Almacén</th>
                        <th class="pb-4 pr-4 text-left font-black uppercase tracking-widest text-gray-400">Estado</th>
                        <th class="pb-4 pr-4 text-left font-black uppercase tracking-widest text-gray-400">Progreso</th>
                        <th class="pb-4 pr-4 text-left font-black uppercase tracking-widest text-gray-400">Creada</th>
                        <th class="pb-4 text-center font-black uppercase tracking-widest text-gray-400">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                </tbody>
            </table>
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
        $(document).ready(function() {
            var table = $('#audits-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('inventory-audits.index') }}',
                columns: [
                    { data: 'name', name: 'name', className: 'font-bold text-gray-800 dark:text-gray-200' },
                    { data: 'warehouse_html', name: 'warehouse.name', orderable: false },
                    { data: 'status_html', name: 'status', orderable: false },
                    { data: 'progress_html', name: 'progress', orderable: false, searchable: false },
                    { data: 'created_at_fmt', name: 'created_at', orderable: false },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-center' }
                ],
                order: [[4, 'desc']],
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
