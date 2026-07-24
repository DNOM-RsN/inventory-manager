@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    user_id: '',
    client_paid: '',
    status: '',
    start_date: '',
    end_date: '',
    applyFilters() {
        $('#table-commissions').DataTable().ajax.reload();
    }
}">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <x-common.page-breadcrumb pageTitle="Reporte de Comisiones" />
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Gestión y pago de comisiones a técnicos por referidos e instalaciones.</p>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center gap-3 text-emerald-600 dark:text-emerald-400 mb-3">
                <span class="material-symbols-outlined text-2xl">account_balance_wallet</span>
                <span class="text-xs font-bold uppercase tracking-wider">Desembolsado</span>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">{{ app_setting('currency_symbol', 'L.') }} {{ number_format($stats['total_paid'], 2) }}</p>
        </div>

        <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5 shadow-sm dark:border-blue-500/30 dark:bg-blue-500/10">
            <div class="flex items-center gap-3 text-blue-600 dark:text-blue-400 mb-3">
                <span class="material-symbols-outlined text-2xl">payments</span>
                <span class="text-xs font-bold uppercase tracking-wider">Listo para Pagar</span>
            </div>
            <p class="text-2xl font-black text-blue-900 dark:text-blue-100">{{ app_setting('currency_symbol', 'L.') }} {{ number_format($stats['total_pending'], 2) }}</p>
            <p class="text-[10px] mt-1 text-blue-600/70">Clientes ya pagaron su parte.</p>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 opacity-75">
            <div class="flex items-center gap-3 text-amber-600 dark:text-amber-400 mb-3">
                <span class="material-symbols-outlined text-2xl">hourglass_empty</span>
                <span class="text-xs font-bold uppercase tracking-wider">Pendiente de Cobro</span>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">{{ app_setting('currency_symbol', 'L.') }} {{ number_format($stats['total_unpaid_client'], 2) }}</p>
            <p class="text-[10px] mt-1 text-gray-400">Esperando pago del cliente.</p>
        </div>
    </div>

    {{-- Filtros --}}
    <x-common.component-card title="Filtros de Búsqueda">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Técnico</label>
                <select x-model="user_id" class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">Todos los técnicos</option>
                    @foreach($technicians as $tech)
                        <option value="{{ $tech->id }}">{{ $tech->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Estado Pago Cliente</label>
                <select x-model="client_paid" class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">Todos</option>
                    <option value="1">Cliente Pagó (Comisión Liberada)</option>
                    <option value="0">Cliente NO ha pagado</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Estado de Comisión</label>
                <select x-model="status" class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">Todos</option>
                    <option value="pending">Pendiente de Desembolso</option>
                    <option value="paid">Desembolsado</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Rango de Fechas</label>
                <div class="flex items-center gap-2">
                    <div class="relative w-full">
                        <input type="text" x-model="start_date"
                            x-init="flatpickr($el, { dateFormat: 'Y-m-d', allowInput: true, onChange: (d, s) => { start_date = s; } })" placeholder="Desde"
                            class="w-full rounded-xl border border-gray-300 bg-white px-2 py-2 text-sm focus:border-brand-500 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    </div>
                    <span class="text-gray-400">-</span>
                    <div class="relative w-full">
                        <input type="text" x-model="end_date"
                            x-init="flatpickr($el, { dateFormat: 'Y-m-d', allowInput: true, onChange: (d, s) => { end_date = s; } })" placeholder="Hasta"
                            class="w-full rounded-xl border border-gray-300 bg-white px-2 py-2 text-sm focus:border-brand-500 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    </div>
                </div>
            </div>
            <div class="flex items-end gap-2">
                <button type="button" @click="applyFilters()" class="w-full rounded-xl bg-brand-600 px-4 py-2 text-sm font-bold text-white hover:bg-brand-700">Filtrar</button>
                <button type="button" @click="user_id = ''; client_paid = ''; status = ''; start_date = ''; end_date = ''; applyFilters()" class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-bold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">Limpiar</button>
            </div>
        </div>
    </x-common.component-card>

    {{-- Tabla --}}
    <x-common.component-card title="Comisiones" desc="Listado de comisiones generadas.">
        <div class="overflow-x-auto">
            <table class="w-full text-left display" id="table-commissions">
                <thead class="bg-gray-50 text-xs font-black uppercase text-gray-700 dark:bg-gray-700 dark:text-gray-400">
                    <tr>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Fecha</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Técnico</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Cliente / Venta</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Placa</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Concepto</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 text-right whitespace-nowrap">Monto</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 text-center whitespace-nowrap">Estado</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 text-right whitespace-nowrap">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700 text-sm text-gray-500 dark:text-gray-400">
                </tbody>
            </table>
        </div>
    </x-common.component-card>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        var table = initTailwindDataTable('#table-commissions', {
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('reports.commissions.index') }}",
                data: function(d) {
                    d.user_id = $('select[x-model="user_id"]').val();
                    d.client_paid = $('select[x-model="client_paid"]').val();
                    d.status = $('select[x-model="status"]').val();
                    d.start_date = $('input[x-model="start_date"]').val();
                    d.end_date = $('input[x-model="end_date"]').val();
                }
            },
            columns: [
                { data: 'created_at', name: 'created_at' },
                { data: 'technician', name: 'user.name' },
                { data: 'client', name: 'sale.client.name' },
                { data: 'plate', name: 'plate', orderable: false, searchable: false },
                { data: 'concept', name: 'concept' },
                { data: 'amount', name: 'amount', className: 'text-right' },
                { data: 'status', name: 'status', className: 'text-center' },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' }
            ],
            order: [[0, 'desc']],
            drawCallback: function() {
                // Re-bind form submits for the action buttons within the table
                $('#table-commissions').find('.form-pay-commission').on('submit', function(e) {
                    if (!confirm('¿Confirmar que esta comisión ha sido desembolsada al técnico?')) {
                        e.preventDefault();
                    }
                });
            }
        });
    });
</script>
@endpush
