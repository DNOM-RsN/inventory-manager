@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Historial de Distribución" />
            @can('distributions.create')
                <a href="{{ route('inventory.distributions.create') }}" class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 text-sm font-bold text-white shadow-lg shadow-brand-200 transition-all hover:bg-brand-700 hover:shadow-brand-300 dark:shadow-none">
                    <span class="material-symbols-outlined text-sm">add</span> Nuevo Despacho
                </a>
            @endcan
        </div>

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white pt-4 dark:border-white/[0.05] dark:bg-gray-800">
            <div class="flex flex-col gap-4 px-6 mb-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Registros de Distribución</h3>
                </div>
            </div>

            <div class="max-w-full overflow-x-auto rounded-b-2xl">
                <table id="distributions-table" class="w-full text-center display">
                    <thead>
                        <tr>
                            <th>Fecha / Hora</th>
                            <th>Receptor (Técnico)</th>
                            <th>Punto de Entrega</th>
                            <th>Artículos</th>
                            <th>Autorizado por</th>
                            <th>Estado / Proceso</th>
                            @can('distributions.view')
                            <th>Acciones</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800"></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            var table = initTailwindDataTable('#distributions-table', {
                processing: true,
                serverSide: true,
                ajax: '{{ route('inventory.distributions.index') }}',
                pdfOrientation: 'landscape',
                buttons: [
                    { extend: 'csv', text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV', exportOptions: { format: window.getExportFormatter() } },
                    { extend: 'excel', text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel', exportOptions: { format: window.getExportFormatter() } },
                    { extend: 'pdf', text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF', orientation: 'landscape', exportOptions: { format: window.getExportFormatter() } },
                    { extend: 'print', text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir', exportOptions: { format: window.getExportFormatter() } }
                ],
                columns: [
                    { data: 'created_at_fmt', name: 'created_at' },
                    { data: 'recipient', name: 'recipient.name' },
                    { data: 'dest', name: 'destination' },
                    { data: 'items_html', name: 'items_count', searchable: false },
                    { data: 'issuer', name: 'issuer.name' },
                    { data: 'progress_html', name: 'progress', orderable: false, searchable: false },
                    @can('distributions.view')
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                    @endcan
                ],
                createdRow: function(row, data, dataIndex) {
                    $(row).addClass('group hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors');
                    $(row).find('td').addClass('text-center whitespace-nowrap align-middle');
                },
                pageLength: 10,
                order: [[0, 'desc']]
            });
        });
    </script>
@endpush
