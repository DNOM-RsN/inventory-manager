@extends('layouts.app')

@section('content')
    <div x-data="clientsManager()"
        class="main-content group-data-[sidebar-size=lg]:xl:ml-75 group-data-[sidebar-size=lg]:ltr:ml-75 group-data-[sidebar-size=lg]:rtl:mr-75 group-data-[sidebar-size=sm]:xl:ml-20 group-data-[sidebar-size=sm]:ltr:ml-20 group-data-[sidebar-size=sm]:rtl:mr-20 group-data-[sidebar-size=hidden]:xl:ml-0 transition-all duration-300">
        <div class="p-6">
            {{-- Encabezado --}}
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between mb-5">
                <div>
                    <h1 class="text-xl font-bold text-gray-800 dark:text-white">Directorio de Clientes</h1>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Gestión completa de cartera de clientes</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('clients.create') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-xs font-black uppercase tracking-widest text-white hover:bg-brand-700 shadow-lg shadow-brand-500/20 transition-all active:scale-95">
                        <span class="material-symbols-outlined text-sm">person_add</span>
                        Nuevo Cliente
                    </a>
                </div>
            </div>

            @if (session('success'))
                <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10 animate-fadeIn">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                        <p class="text-sm font-bold text-emerald-900 dark:text-emerald-100">{{ session('success') }}</p>
                    </div>
                </div>
            @endif

            {{-- Tabla Principal --}}
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800" x-data="{ search: '' }">
                <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-brand-500">grid_view</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Lista de Clientes</h3>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <div class="relative w-full sm:w-64">
                            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500">
                                <span class="material-symbols-outlined text-[18px]! block leading-none">search</span>
                            </span>
                            <input type="text" x-model="search"
                                @input="$('#clients-table').DataTable().search(search).draw()"
                                placeholder="Buscar clientes..."
                                class="h-10 w-full rounded-lg border border-gray-300 bg-white pl-10 pr-4 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-400 dark:focus:border-brand-800">
                        </div>
                    </div>
                </div>

                <div class="header-separator"></div>

                <div class="max-w-full overflow-x-auto rounded-b-2xl">
                    <table id="clients-table" class="w-full text-left display text-sm">
                        <thead>
                            <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                <th class="px-4 py-3 text-left">Nombre Cliente</th>
                                <th class="px-4 py-3 text-left">Tipo</th>
                                <th class="px-4 py-3 text-left">Identidad Número</th>
                                <th class="px-4 py-3 text-left">Contacto</th>
                                <th class="px-4 py-3 text-center">Servicios</th>
                                <th class="px-4 py-3 text-right no-export">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800"></tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Modal de Servicios Activos (DOM / AJAX Simulado) --}}
        <div x-show="showModal" 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-950/60 backdrop-blur-sm transition-all"
            x-transition x-cloak>
            <div @click.away="showModal = false" 
                class="w-full max-w-2xl rounded-3xl bg-white border border-gray-250 p-6 shadow-2xl dark:border-gray-700 dark:bg-gray-800 animate-scaleUp">
                
                <div class="flex items-center justify-between mb-5 pb-3 border-b border-gray-150 dark:border-gray-700">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                            <span class="material-symbols-outlined">inventory_2</span>
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-wider">Servicios Activos</h3>
                            <p class="text-xs text-gray-500 font-bold" x-text="selectedClientName"></p>
                        </div>
                    </div>
                    <button type="button" @click="showModal = false" class="text-gray-400 hover:text-gray-655 p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-all">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                {{-- Contenedor de Servicios Dinámico (DOM) --}}
                <div class="max-h-[60vh] overflow-y-auto pr-2 space-y-3" id="services-container">
                    <template x-for="service in activeServices" :key="service.id">
                        <div class="flex items-center justify-between p-4 rounded-2xl border border-gray-100 bg-gray-50/50 hover:bg-gray-50 transition-colors dark:border-gray-700 dark:bg-gray-900/50 dark:hover:bg-gray-800">
                            <div class="flex items-center gap-4">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white border border-gray-200 text-gray-400 shadow-sm dark:bg-gray-800 dark:border-gray-700">
                                    <span class="material-symbols-outlined">directions_car</span>
                                </div>
                                <div>
                                    <p class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-wide" x-text="service.plan"></p>
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="inline-flex items-center gap-1 rounded bg-gray-200/50 px-1.5 py-0.5 text-[10px] font-mono font-bold text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                            Placa: <span x-text="service.plate"></span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-4">
                                <div class="text-right">
                                    <p class="text-sm font-black text-indigo-600 dark:text-indigo-400">
                                        L. <span x-text="parseFloat(service.amount).toFixed(2)"></span>
                                    </p>
                                    <template x-if="service.months > 1">
                                        <p class="text-[10px] font-bold text-gray-400">
                                            (L. <span x-text="parseFloat(service.monthly_amount).toFixed(2)"></span> / mes)
                                        </p>
                                    </template>
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mt-0.5">
                                        Próx. Cobro: <span x-text="service.next_payment" class="text-gray-600 dark:text-gray-300"></span>
                                    </p>
                                </div>
                                <a :href="selectedClientCrmUrl" 
                                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 hover:bg-brand-100 transition-colors border border-brand-200 shadow-sm dark:bg-brand-500/10 dark:text-brand-400 dark:border-brand-500/30 dark:hover:bg-brand-500/20"
                                    title="Ir a Ficha CRM">
                                    <span class="material-symbols-outlined text-[20px]">manage_search</span>
                                </a>
                            </div>
                        </div>
                    </template>
                    
                    <div x-show="activeServices.length === 0" class="py-8 text-center">
                        <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600 mb-2">info</span>
                        <p class="text-sm font-bold text-gray-400 uppercase tracking-widest">No hay servicios activos</p>
                    </div>
                </div>

                <div class="pt-5 mt-5 border-t border-gray-150 dark:border-gray-700 flex justify-end">
                    <button type="button" @click="showModal = false"
                        class="px-5 py-2 text-xs font-black uppercase tracking-widest text-white bg-gray-900 hover:bg-black rounded-xl shadow-lg transition-all dark:bg-gray-700 dark:hover:bg-gray-600">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <x-datatable id="clients-table" ajaxUrl="{{ route('clients.data') }}" order="[[0, 'desc']]" pageLength="25">
            <x-slot name="columns">
                { 
                    data: 'name', 
                    name: 'name',
                    render: function(data, type, row) {
                        return '<div class="font-bold text-gray-900 dark:text-white text-xs">' + data + row.status_badge + '</div>';
                    }
                },
                { 
                    data: 'client_type_html', 
                    name: 'client_type',
                    orderable: true,
                    searchable: false,
                    className: 'whitespace-nowrap'
                },
                { 
                    data: 'tax_id', 
                    name: 'tax_id',
                    className: 'font-mono text-[11px] text-gray-600 dark:text-gray-400 whitespace-nowrap',
                    render: function(data) {
                        return data ? data : 'N/A';
                    }
                },
                {
                    data: 'contact',
                    name: 'contact',
                    orderable: false,
                    searchable: false,
                    className: 'whitespace-nowrap'
                },
                {
                    data: 'services_count',
                    name: 'services_count',
                    orderable: false,
                    searchable: false,
                    className: 'whitespace-nowrap text-center'
                },
                { 
                    data: 'actions', 
                    name: 'actions',
                    orderable: false, 
                    searchable: false,
                    className: 'text-right no-export whitespace-nowrap'
                }
            </x-slot>
        </x-datatable>
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('clientsManager', () => ({
                    showModal: false,
                    selectedClientName: '',
                    selectedClientCrmUrl: '',
                    activeServices: [],
                }));
            });

            window.viewClientServices = function(clientId, clientName, crmUrl, servicesDataJson) {
                const component = document.querySelector('[x-data="clientsManager()"]')._x_dataStack[0];
                component.selectedClientName = clientName;
                component.selectedClientCrmUrl = crmUrl;
                component.activeServices = JSON.parse(servicesDataJson);
                component.showModal = true;
            };
        </script>
    @endpush
@endsection
