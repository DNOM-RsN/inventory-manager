@extends('layouts.app')

@push('styles')
    <style>
        [x-cloak] { display: none !important; }
    </style>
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
    <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800" x-data="ticketFilters({ routes: { index: '{{ route('api.tickets.data') }}', checkUpdates: '{{ route('tickets.check-index-updates', [], false) }}' } })">
        <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-brand-500">grid_view</span>
                <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Listado de Tickets</h3>
                
                <template x-if="filters.vehicle_plate">
                    <span class="inline-flex items-center gap-1 bg-yellow-100 text-yellow-800 dark:bg-yellow-500/20 dark:text-yellow-400 text-xs font-bold px-2.5 py-1.5 rounded-lg border border-yellow-200 dark:border-yellow-700/50">
                        Historial Placa: <span class="font-black" x-text="filters.vehicle_plate"></span>
                        <button type="button" @click="filters.vehicle_plate = ''; reload(); window.history.replaceState({}, '', window.location.pathname);" class="hover:text-red-500 flex items-center ml-1"><span class="material-symbols-outlined !text-[14px]">close</span></button>
                    </span>
                </template>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                    <input type="text" x-model="search"
                        @input="$('#ticketsTable').DataTable().search(search).draw()"
                        placeholder="Buscar tickets..."
                        class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                </div>

                <div class="relative" @click.away="filtersOpen = false">
                    <button @click="filtersOpen = !filtersOpen"
                        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 transition-all">
                        <span class="material-symbols-outlined text-base">filter_list</span>
                        Columnas / Filtros
                    </button>

                    <div x-show="filtersOpen" x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                        class="absolute right-0 mt-2 w-64 max-h-100 overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-800 z-50">
                        
                        <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Filtrar</p>
                        <div class="px-3 py-2 space-y-2">
                            <select x-model="filters.status" @change="reload()" class="w-full rounded-lg border-gray-200 dark:border-gray-600 dark:bg-gray-700 text-xs font-bold px-3 py-2">
                                <option value="">Todos los estados</option>
                                @foreach($statuses as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <select x-model="filters.priority" @change="reload()" class="w-full rounded-lg border-gray-200 dark:border-gray-600 dark:bg-gray-700 text-xs font-bold px-3 py-2">
                                <option value="">Todas las prioridades</option>
                                @foreach($priorities as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <select x-model="filters.assigned_to" @change="reload()" class="w-full rounded-lg border-gray-200 dark:border-gray-600 dark:bg-gray-700 text-xs font-bold px-3 py-2">
                                <option value="">Todos los técnicos</option>
                                @foreach($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="border-t border-gray-100 dark:border-gray-700 my-2"></div>

                        <p class="px-3 py-2 text-[10px] font-black uppercase tracking-widest text-gray-400">Columnas Visibles</p>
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
            <table id="ticketsTable" class="w-full text-left display text-sm">
                <thead>
                    <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                        <th class="px-4 py-3 text-left">#ID</th>
                        <th class="px-4 py-3 text-left">Asunto</th>
                        <th class="px-4 py-3 text-left">Placa / Vehículo</th>
                        <th class="px-4 py-3 text-left">Solicitante</th>
                        <th class="px-4 py-3 text-left">Técnico</th>
                        <th class="px-4 py-3 text-left">Tipo Revisión</th>
                        <th class="px-4 py-3 text-left">Prioridad</th>
                        <th class="px-4 py-3 text-left">Estado</th>
                        <th class="px-4 py-3 text-left">Fecha</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800"></tbody>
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
    <script src="{{ asset('js/tickets/index.js') }}?v={{ filemtime(public_path('js/tickets/index.js')) }}"></script>
    <x-datatable 
        id="ticketsTable" 
        ajaxUrl="{{ route('api.tickets.data') }}"
        order="[[9, 'desc']]"
        ajaxData="if(window.getTicketFilters) Object.assign(d, window.getTicketFilters());"
        columns="
            { data: 'id_hash', name: 'id', orderable: false, className: 'text-left font-bold text-gray-900 dark:text-white' },
            { data: 'subject_fmt', name: 'subject', orderable: true, className: 'text-left' },
            { data: 'vehicle_plate_fmt', name: 'vehicle_plate', orderable: true, className: 'text-left' },
            { data: 'requested_by', name: 'requested_by', orderable: false, className: 'text-left' },
            { data: 'assigned_fmt', name: 'assigned_to', orderable: false, className: 'text-left' },
            { data: 'revision_type_badge', name: 'revision_type', orderable: false, className: 'text-left' },
            { data: 'priority_badge', name: 'priority', orderable: false, className: 'text-center' },
            { data: 'status_badge', name: 'status', orderable: false, className: 'text-center' },
            { data: 'created_at_fmt', name: 'created_at', orderable: true, className: 'text-left text-xs' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right no-export' }
        "
    />
@endpush
