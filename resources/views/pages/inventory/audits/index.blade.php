@extends('layouts.app')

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

    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <table id="audits-table" class="w-full text-sm">
            <thead>
                <tr class="text-left text-[10px] font-black uppercase tracking-widest text-gray-400">
                    <th class="pb-4 pr-4">Auditoría</th>
                    <th class="pb-4 pr-4">Almacén</th>
                    <th class="pb-4 pr-4">Estado</th>
                    <th class="pb-4 pr-4">Progreso</th>
                    <th class="pb-4 pr-4">Creada</th>
                    <th class="pb-4 text-right">Acciones</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    $('#audits-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('inventory-audits.index') }}',
        language: { url: '/vendor/datatables/spanish.json' },
        columns: [
            { data: 'name', title: 'Auditoría', className: 'font-bold text-gray-800 dark:text-gray-200' },
            { data: 'warehouse_html', title: 'Almacén', orderable: false },
            { data: 'status_html', title: 'Estado', orderable: false },
            { data: 'progress_html', title: 'Progreso', orderable: false },
            { data: 'created_at_fmt', title: 'Creada', orderable: false },
            { data: 'actions', title: '', orderable: false, className: 'text-right' },
        ],
        order: [[4, 'desc']],
    });
});
</script>
@endpush
