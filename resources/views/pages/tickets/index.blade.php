@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
@endpush

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb pageTitle="Gestión de Tickets" />
        <div class="flex items-center gap-3">
            {{-- PDF Report --}}
            <button onclick="document.getElementById('reportModal').classList.remove('hidden'); document.getElementById('reportModal').classList.add('flex');"
                class="inline-flex items-center gap-2 rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 px-4 py-2.5 text-sm font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-all">
                <span class="material-symbols-outlined text-sm">picture_as_pdf</span> Reporte PDF
            </button>
            <a href="{{ route('tickets.create') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-black text-white shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-700 transition-all">
                <span class="material-symbols-outlined text-sm">add_circle</span> Nuevo Ticket
            </a>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        @php $cards = [
            ['label' => 'Total', 'value' => $stats['total'], 'icon' => 'confirmation_number', 'color' => 'brand'],
            ['label' => 'Abiertos', 'value' => $stats['open'], 'icon' => 'lock_open', 'color' => 'blue'],
            ['label' => 'En Proceso', 'value' => $stats['active'], 'icon' => 'pending', 'color' => 'amber'],
            ['label' => 'Resueltos', 'value' => $stats['resolved'], 'icon' => 'task_alt', 'color' => 'emerald'],
        ]; @endphp
        @foreach($cards as $card)
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between mb-3">
                <div class="h-10 w-10 rounded-xl bg-{{ $card['color'] }}-50 dark:bg-{{ $card['color'] }}-500/10 flex items-center justify-center text-{{ $card['color'] }}-600 dark:text-{{ $card['color'] }}-400">
                    <span class="material-symbols-outlined">{{ $card['icon'] }}</span>
                </div>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">{{ $card['value'] }}</p>
            <p class="text-xs font-bold uppercase tracking-wider text-gray-400 mt-1">{{ $card['label'] }}</p>
        </div>
        @endforeach
    </div>

    {{-- Filters + Table --}}
    <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800" x-data="ticketFilters()">
        <div class="border-b border-gray-100 dark:border-gray-700 p-5 flex flex-wrap items-center gap-3">
            <h3 class="text-sm font-black uppercase tracking-wider text-gray-700 dark:text-gray-200 mr-auto">Listado de Tickets</h3>
            
            <template x-if="filters.vehicle_plate">
                <span class="inline-flex items-center gap-1 bg-yellow-100 text-yellow-800 dark:bg-yellow-500/20 dark:text-yellow-400 text-xs font-bold px-2.5 py-1.5 rounded-lg border border-yellow-200 dark:border-yellow-700/50">
                    Historial Placa: <span class="font-black" x-text="filters.vehicle_plate"></span>
                    <button type="button" @click="filters.vehicle_plate = ''; reload(); window.history.replaceState({}, '', window.location.pathname);" class="hover:text-red-500 flex items-center ml-1"><span class="material-symbols-outlined !text-[14px]">close</span></button>
                </span>
            </template>

            <select x-model="filters.status" @change="reload()" class="rounded-xl border-gray-200 dark:border-gray-600 dark:bg-gray-700 text-xs font-bold px-3 py-2">
                <option value="">Todos los estados</option>
                @foreach($statuses as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <select x-model="filters.priority" @change="reload()" class="rounded-xl border-gray-200 dark:border-gray-600 dark:bg-gray-700 text-xs font-bold px-3 py-2">
                <option value="">Todas las prioridades</option>
                @foreach($priorities as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <select x-model="filters.assigned_to" @change="reload()" class="rounded-xl border-gray-200 dark:border-gray-600 dark:bg-gray-700 text-xs font-bold px-3 py-2">
                <option value="">Todos los técnicos</option>
                @foreach($users as $u)
                <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="p-5 overflow-x-auto">
            <table id="ticketsTable" class="w-full text-sm" style="width:100%">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-xs font-bold uppercase text-gray-500 dark:text-gray-400">
                    <tr>
                        <th class="px-4 py-3 text-left rounded-l-xl">#ID</th>
                        <th class="px-4 py-3 text-left">Asunto</th>
                        <th class="px-4 py-3 text-left">Cliente</th>
                        <th class="px-4 py-3 text-left">Placa / Vehículo</th>
                        <th class="px-4 py-3 text-left">Solicitante</th>
                        <th class="px-4 py-3 text-left">Técnico</th>
                        <th class="px-4 py-3 text-left">Prioridad</th>
                        <th class="px-4 py-3 text-left">Estado</th>
                        <th class="px-4 py-3 text-left">Fecha</th>
                        <th class="px-4 py-3 text-right rounded-r-xl">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    {{-- PDF Report Modal --}}
    <div id="reportModal" class="hidden fixed inset-0 z-50 items-center justify-center bg-black/50 backdrop-blur-sm" x-data="dateRangeSelector()">
        <div class="relative w-full max-w-md rounded-3xl bg-white dark:bg-gray-800 p-6 shadow-2xl">
            <button type="button" onclick="document.getElementById('reportModal').classList.add('hidden'); document.getElementById('reportModal').classList.remove('flex');" class="absolute right-4 top-4 text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                <span class="material-symbols-outlined">close</span>
            </button>
            <h3 class="text-lg font-black text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-red-500">picture_as_pdf</span> Reporte Ejecutivo
            </h3>
            
            <form action="{{ route('tickets.report.pdf') }}" method="GET" target="_blank" class="space-y-5">
                
                <!-- Quick Selectors -->
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Selección Rápida</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="setRange('this_month')" :class="activeRange === 'this_month' ? 'bg-blue-100 text-blue-700 border-blue-300' : 'bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300'" class="px-3 py-2 text-xs font-bold rounded-lg border transition-colors">Este Mes</button>
                        <button type="button" @click="setRange('last_month')" :class="activeRange === 'last_month' ? 'bg-blue-100 text-blue-700 border-blue-300' : 'bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300'" class="px-3 py-2 text-xs font-bold rounded-lg border transition-colors">Mes Pasado</button>
                        <button type="button" @click="setRange('this_year')" :class="activeRange === 'this_year' ? 'bg-blue-100 text-blue-700 border-blue-300' : 'bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300'" class="px-3 py-2 text-xs font-bold rounded-lg border transition-colors">Este Año</button>
                        <button type="button" @click="setRange('all_time')" :class="activeRange === 'all_time' ? 'bg-blue-100 text-blue-700 border-blue-300' : 'bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300'" class="px-3 py-2 text-xs font-bold rounded-lg border transition-colors">Histórico</button>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Desde</label>
                        <input type="text" name="from_date" x-model="fromDate"
                            x-init="let fp = flatpickr($el, { dateFormat: 'Y-m-d', allowInput: true, onChange: (d, s) => { fromDate = s; activeRange = 'custom'; } }); $watch('fromDate', val => fp.setDate(val))"
                            required placeholder="Seleccione una fecha"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50/50 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Hasta</label>
                        <input type="text" name="to_date" x-model="toDate"
                            x-init="let fp = flatpickr($el, { dateFormat: 'Y-m-d', allowInput: true, onChange: (d, s) => { toDate = s; activeRange = 'custom'; } }); $watch('toDate', val => fp.setDate(val))"
                            required placeholder="Seleccione una fecha"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50/50 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Filtrar por Estado (Opcional)</label>
                    <select name="status" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2.5 text-sm focus:ring-2 focus:ring-blue-500">
                        <option value="">Todos los Estados</option>
                        @foreach($statuses as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 py-3 text-sm font-black text-white hover:bg-red-700 transition-all shadow-lg hover:shadow-xl hover:-translate-y-0.5 mt-2">
                    <span class="material-symbols-outlined text-sm">print</span> Generar Reporte PDF
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script>
function ticketFilters() {
    const urlParams = new URLSearchParams(window.location.search);
    return {
        filters: { 
            status: '', priority: '', assigned_to: '',
            vehicle_plate: urlParams.get('vehicle_plate') || ''
        },
        table: null,
        init() {
            this.table = $('#ticketsTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('tickets.index') }}',
                    data: (d) => Object.assign(d, this.filters)
                },
                columns: [
                    { data: 'id_hash', orderable: false },
                    { data: 'subject_fmt', orderable: true, name: 'subject' },
                    { data: 'client_fmt', orderable: false, name: 'client_type' },
                    { data: 'vehicle_plate_fmt', orderable: true, name: 'vehicle_plate' },
                    { data: 'requested_by', orderable: false },
                    { data: 'assigned_fmt', orderable: false },
                    { data: 'priority_badge', orderable: false },
                    { data: 'status_badge', orderable: false },
                    { data: 'created_at_fmt', orderable: true },
                    { data: 'actions', orderable: false, className: 'text-right' },
                ],
                order: [[6, 'desc']],
                language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
                dom: '<"flex justify-between items-center mb-4"lf>rt<"flex justify-between items-center mt-4"ip>',
            });

            this.startPolling();
        },
        reload() { this.table?.ajax.reload(null, false); },
        startPolling() {
            let lastChecked = new Date().toISOString().slice(0, 19).replace('T', ' ');
            const endpoint = '{{ route("tickets.check-index-updates", [], false) }}';
            let timeoutId = null;

            const poll = async () => {
                // Buena Práctica 1: Pausar si la pestaña está oculta (ahorra recursos del servidor)
                if (document.hidden) {
                    timeoutId = setTimeout(poll, 10000);
                    return;
                }

                try {
                    const url = new URL(endpoint, window.location.origin);
                    url.searchParams.append('last_checked', lastChecked);

                    const response = await fetch(url.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    
                    // Buena Práctica 2: Detectar caducidad de sesión
                    if (response.status === 401 || response.status === 419) {
                        window.location.reload();
                        return; // Detiene el polling
                    }

                    if (response.ok) {
                        const data = await response.json();
                        if (data.has_updates) {
                            this.reload();
                        }
                        if (data.timestamp) {
                            lastChecked = data.timestamp;
                        }
                    }
                } catch (err) {
                    // Ignoramos silenciosamente errores de red para reintentar luego
                    console.error("Error polling index updates:", err);
                }

                // Buena Práctica 3: setTimeout recursivo en lugar de setInterval evita cuello de botella si el servidor está lento
                timeoutId = setTimeout(poll, 10000);
            };

            // Iniciar el polling
            poll();
        }
    };
}
</script>
<script>
    function dateRangeSelector() {
        return {
            fromDate: '',
            toDate: '',
            activeRange: 'this_month',
            
            init() {
                this.setRange('this_month');
            },
            
            setRange(range) {
                this.activeRange = range;
                const today = new Date();
                let start, end;
                
                switch(range) {
                    case 'this_month':
                        start = new Date(today.getFullYear(), today.getMonth(), 1);
                        end = new Date(today.getFullYear(), today.getMonth() + 1, 0);
                        break;
                    case 'last_month':
                        start = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                        end = new Date(today.getFullYear(), today.getMonth(), 0);
                        break;
                    case 'this_year':
                        start = new Date(today.getFullYear(), 0, 1);
                        end = new Date(today.getFullYear(), 11, 31);
                        break;
                    case 'all_time':
                        start = new Date(2020, 0, 1); // Or appropriate early date
                        end = today;
                        break;
                }
                
                if (start && end) {
                    this.fromDate = start.toISOString().split('T')[0];
                    this.toDate = end.toISOString().split('T')[0];
                }
            }
        }
    }
</script>
@endpush
