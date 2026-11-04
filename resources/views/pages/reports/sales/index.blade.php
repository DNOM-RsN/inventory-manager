@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    start_date: '{{ $startDate }}',
    end_date: '{{ $endDate }}',
    sale_type: '',
    user_id: '',
    client_id: '',
    status: '',
    setPreset(type) {
        const today = new Date();
        const formatDate = (d) => d.toISOString().split('T')[0];

        if (type === 'today') {
            this.start_date = formatDate(today);
            this.end_date = formatDate(today);
        } else if (type === 'this_week') {
            const first = today.getDate() - today.getDay() + (today.getDay() === 0 ? -6 : 1);
            const mon = new Date(today.setDate(first));
            const sun = new Date(mon);
            sun.setDate(mon.getDate() + 6);
            this.start_date = formatDate(mon);
            this.end_date = formatDate(sun);
        } else if (type === 'this_month') {
            const y = today.getFullYear(), m = today.getMonth();
            this.start_date = formatDate(new Date(y, m, 1));
            this.end_date = formatDate(new Date(y, m + 1, 0));
        } else if (type === 'last_month') {
            const y = today.getFullYear(), m = today.getMonth() - 1;
            this.start_date = formatDate(new Date(y, m, 1));
            this.end_date = formatDate(new Date(y, m + 1, 0));
        } else if (type === 'this_year') {
            const y = today.getFullYear();
            this.start_date = `${y}-01-01`;
            this.end_date = `${y}-12-31`;
        }
        this.applyFilters();
    },
    applyFilters() {
        if (typeof window.$ !== 'undefined' && $('#table-sales-report').length) {
            $('#table-sales-report').DataTable().ajax.reload();
        }
    },
    exportReport() {
        const params = new URLSearchParams({
            start_date: this.start_date,
            end_date: this.end_date,
            sale_type: this.sale_type,
            user_id: this.user_id,
            client_id: this.client_id,
            status: this.status
        });
        window.location.href = `{{ route('reports.sales.export') }}?${params.toString()}`;
    }
}">
    {{-- Encabezado y Acciones --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <x-common.page-breadcrumb pageTitle="Reporte de Ventas" />
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Análisis integral de ventas facturadas, planes contratados, comisiones y rendimiento.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="exportReport()"
                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-sm hover:bg-emerald-700 transition-colors">
                <span class="material-symbols-outlined text-base">download</span>
                Exportar CSV / Excel
            </button>
        </div>
    </div>

    {{-- Tarjetas de KPIs Financieros --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center gap-2 text-indigo-600 dark:text-indigo-400 mb-2">
                <span class="material-symbols-outlined text-xl">payments</span>
                <span class="text-[10px] font-black uppercase tracking-wider">Total Facturado</span>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">
                {{ app_setting('currency_symbol', 'L.') }} {{ number_format($totalAmount, 2) }}
            </p>
            <p class="text-[10px] text-gray-400 mt-1">Ventas válidas activas</p>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center gap-2 text-blue-600 dark:text-blue-400 mb-2">
                <span class="material-symbols-outlined text-xl">receipt_long</span>
                <span class="text-[10px] font-black uppercase tracking-wider">Cantidad Ventas</span>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">
                {{ number_format($totalSalesCount) }}
            </p>
            <p class="text-[10px] text-gray-400 mt-1">Transacciones totales</p>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center gap-2 text-emerald-600 dark:text-emerald-400 mb-2">
                <span class="material-symbols-outlined text-xl">trending_up</span>
                <span class="text-[10px] font-black uppercase tracking-wider">Ticket Promedio</span>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">
                {{ app_setting('currency_symbol', 'L.') }} {{ number_format($averageTicket, 2) }}
            </p>
            <p class="text-[10px] text-gray-400 mt-1">Por venta completada</p>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center gap-2 text-purple-600 dark:text-purple-400 mb-2">
                <span class="material-symbols-outlined text-xl">handshake</span>
                <span class="text-[10px] font-black uppercase tracking-wider">Comisiones</span>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">
                {{ app_setting('currency_symbol', 'L.') }} {{ number_format($totalCommissions, 2) }}
            </p>
            <p class="text-[10px] text-gray-400 mt-1">Generadas en el período</p>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center gap-2 text-red-500 mb-2">
                <span class="material-symbols-outlined text-xl">cancel</span>
                <span class="text-[10px] font-black uppercase tracking-wider">Anuladas</span>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">
                {{ number_format($voidedCount) }}
            </p>
            <p class="text-[10px] text-gray-400 mt-1">Ventas canceladas</p>
        </div>
    </div>

    {{-- Filtros Interactivos --}}
    <x-common.component-card title="Filtros del Reporte">
        <div class="space-y-4">
            {{-- Botones de acceso rápido de fechas --}}
            <div class="flex flex-wrap items-center gap-2 pb-3 border-b border-gray-100 dark:border-gray-700">
                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider mr-1">Rango Rápido:</span>
                <button type="button" @click="setPreset('today')"
                    class="px-2.5 py-1 text-xs font-bold rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 transition-colors">
                    Hoy
                </button>
                <button type="button" @click="setPreset('this_week')"
                    class="px-2.5 py-1 text-xs font-bold rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 transition-colors">
                    Esta Semana
                </button>
                <button type="button" @click="setPreset('this_month')"
                    class="px-2.5 py-1 text-xs font-bold rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 transition-colors">
                    Este Mes
                </button>
                <button type="button" @click="setPreset('last_month')"
                    class="px-2.5 py-1 text-xs font-bold rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 transition-colors">
                    Mes Anterior
                </button>
                <button type="button" @click="setPreset('this_year')"
                    class="px-2.5 py-1 text-xs font-bold rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 transition-colors">
                    Este Año
                </button>
            </div>

            {{-- Controles de Filtros en Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase text-gray-700 dark:text-gray-300 mb-1">Fecha Desde</label>
                    <input type="date" x-model="start_date" @change="applyFilters()"
                        class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs font-semibold focus:border-indigo-600 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-gray-700 dark:text-gray-300 mb-1">Fecha Hasta</label>
                    <input type="date" x-model="end_date" @change="applyFilters()"
                        class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs font-semibold focus:border-indigo-600 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-gray-700 dark:text-gray-300 mb-1">Tipo de Venta</label>
                    <select x-model="sale_type" @change="applyFilters()"
                        class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs font-semibold focus:border-indigo-600 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                        <option value="">Todos los tipos</option>
                        <option value="venta">Venta de Equipo</option>
                        <option value="servicio">Servicio GPS</option>
                        <option value="venta_especial">Venta Especial</option>
                        <option value="prospecto">Prospecto</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-gray-700 dark:text-gray-300 mb-1">Registrado Por</label>
                    <select x-model="user_id" @change="applyFilters()"
                        class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs font-semibold focus:border-indigo-600 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                        <option value="">Todos los usuarios</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-gray-700 dark:text-gray-300 mb-1">Cliente</label>
                    <select x-model="client_id" @change="applyFilters()"
                        class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs font-semibold focus:border-indigo-600 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                        <option value="">Todos los clientes</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}">{{ $client->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-gray-700 dark:text-gray-300 mb-1">Estado</label>
                    <select x-model="status" @change="applyFilters()"
                        class="w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs font-semibold focus:border-indigo-600 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                        <option value="">Todos los estados</option>
                        <option value="completed">Completadas</option>
                        <option value="active">Activas</option>
                        <option value="voided">Anuladas</option>
                    </select>
                </div>
            </div>
        </div>
    </x-common.component-card>

    {{-- Tabla de Ventas --}}
    <x-common.component-card title="Historial Detallado de Ventas" desc="Listado filtrado en tiempo real con detalle de facturación.">
        <div class="overflow-x-auto">
            <table class="w-full text-left display" id="table-sales-report">
                <thead class="bg-gray-50 text-[10px] font-black uppercase tracking-wider text-gray-600 dark:bg-gray-750 dark:text-gray-300">
                    <tr>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Factura</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Fecha</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Tipo</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Cliente</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Placa</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Plan / Concepto</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Registrado Por</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-4 whitespace-nowrap">Técnico / Referente</th>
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
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof window.initTailwindDataTable === 'function') {
            window.initTailwindDataTable('#table-sales-report', {
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('reports.sales.index') }}",
                    data: function(d) {
                        d.start_date = $('input[x-model="start_date"]').val();
                        d.end_date = $('input[x-model="end_date"]').val();
                        d.sale_type = $('select[x-model="sale_type"]').val();
                        d.user_id = $('select[x-model="user_id"]').val();
                        d.client_id = $('select[x-model="client_id"]').val();
                        d.status = $('select[x-model="status"]').val();
                    }
                },
                columns: [
                    { data: 'invoice_number', name: 'id' },
                    { data: 'created_at', name: 'created_at' },
                    { data: 'sale_type_badge', name: 'sale_type', orderable: false },
                    { data: 'client_name', name: 'client.name' },
                    { data: 'plate', name: 'plate', orderable: false, searchable: false },
                    { data: 'plan_concept', name: 'plan_concept', orderable: false },
                    { data: 'seller_name', name: 'user.name' },
                    { data: 'technician_name', name: 'client.referrer.name', orderable: false },
                    { data: 'total_amount', name: 'total_amount', className: 'text-right' },
                    { data: 'status', name: 'status', className: 'text-center' },
                    { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' }
                ],
                order: [[1, 'desc']],
                language: {
                    emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                    <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600">info</span>
                                    <p class="font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">No se encontraron ventas con los filtros aplicados</p>
                                 </div>`
                }
            });
        }
    });
</script>
@endpush
