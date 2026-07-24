@extends('layouts.app')

@section('content')
    <div x-data="clientsManager()"
        class="main-content group-data-[sidebar-size=lg]:xl:ml-[300px] group-data-[sidebar-size=lg]:ltr:ml-[300px] group-data-[sidebar-size=lg]:rtl:mr-[300px] group-data-[sidebar-size=sm]:xl:ml-[80px] group-data-[sidebar-size=sm]:ltr:ml-[80px] group-data-[sidebar-size=sm]:rtl:mr-[80px] group-data-[sidebar-size=hidden]:xl:ml-0 transition-all duration-300">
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
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                <div class="overflow-x-auto">
                    <table id="clients-table" class="w-full text-left text-sm display">
                        <thead class="bg-gray-50 dark:bg-gray-900/50 text-[10px] uppercase tracking-widest text-gray-400 font-bold border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-4 py-2.5 whitespace-nowrap">#</th>
                                <th class="px-4 py-2.5 whitespace-nowrap">Nombre Cliente</th>
                                <th class="px-4 py-2.5 whitespace-nowrap">Identidad Número</th>
                                <th class="px-4 py-2.5 whitespace-nowrap">Correo</th>
                                <th class="px-4 py-2.5 whitespace-nowrap">Teléfono</th>
                                <th class="px-4 py-2.5 whitespace-nowrap text-center">Servicios</th>
                                <th class="px-4 py-2.5 whitespace-nowrap text-right no-export">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-750">
                            @foreach ($clients as $client)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                                    <td class="px-4 py-2.5 font-mono text-[11px] text-gray-500 whitespace-nowrap">
                                        {{ str_pad($client->id, 4, '0', STR_PAD_LEFT) }}
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        <div class="font-bold text-gray-900 dark:text-white text-xs">
                                            {{ $client->name }}
                                            @if(!$client->is_active)
                                                <span class="ml-2 inline-flex items-center rounded bg-red-100 px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-red-800 dark:bg-red-500/20 dark:text-red-400">Inactivo</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-2.5 font-mono text-[11px] text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                        {{ $client->tax_id ?: 'N/A' }}
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        @if($client->email)
                                            <div class="flex items-center gap-1.5 text-[11px] text-gray-600 dark:text-gray-300 font-bold">
                                                <span class="material-symbols-outlined text-[13px] text-brand-500">mail</span>
                                                {{ $client->email }}
                                            </div>
                                        @else
                                            <span class="text-[11px] text-gray-400 font-medium">N/A</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        @if($client->phone || $client->whatsapp_number)
                                            <div class="flex items-center gap-1.5 text-[11px] text-gray-500 font-bold">
                                                <span class="material-symbols-outlined text-[13px]">call</span>
                                                {{ $client->phone ?: $client->whatsapp_number }}
                                            </div>
                                        @else
                                            <span class="text-[11px] text-gray-400 font-medium">N/A</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-3">
                                            @php
                                                $activeContractsCount = $client->contracts->count();
                                            @endphp
                                            <span class="font-black text-sm {{ $activeContractsCount > 0 ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-400' }}">
                                                {{ $activeContractsCount }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-2.5 text-right no-export whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-2">
                                            @if($activeContractsCount > 0)
                                                <button type="button" 
                                                    @click="viewServices({{ $client->id }}, '{{ addslashes($client->name) }}', '{{ route('crm.show', $client) }}')"
                                                    data-services="{{ json_encode($client->contracts->map(function($c) {
                                                        return [
                                                            'id' => $c->id,
                                                            'plan' => $c->contractType->name ?? 'N/A',
                                                            'plate' => $c->gpsDevice ? $c->gpsDevice->vehicle_plate : ($c->externalDevice ? $c->externalDevice->vehicle_plate : 'N/A'),
                                                            'amount' => $c->amount,
                                                            'next_payment' => \Carbon\Carbon::parse($c->next_payment_date)->format('d/m/Y')
                                                        ];
                                                    })) }}"
                                                    id="btn-services-{{ $client->id }}"
                                                    class="flex h-7 w-7 items-center justify-center rounded bg-indigo-50 text-indigo-600 hover:bg-indigo-100 transition-colors dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20 shadow-sm border border-indigo-100 dark:border-indigo-500/20"
                                                    title="Ver Detalles">
                                                    <span class="material-symbols-outlined text-[16px]">visibility</span>
                                                </button>
                                            @endif
                                            <a href="{{ route('clients.edit', $client) }}"
                                                class="flex h-7 w-7 items-center justify-center rounded bg-gray-50 text-gray-500 hover:bg-blue-50 hover:text-blue-600 transition-colors border border-gray-200 dark:bg-gray-800 dark:border-gray-700 dark:hover:bg-gray-700 shadow-sm"
                                                title="Editar Cliente">
                                                <span class="material-symbols-outlined text-[16px]">edit</span>
                                            </a>
                                            <form action="{{ route('clients.destroy', $client) }}" method="POST"
                                                onsubmit="return confirm('¿Está seguro de eliminar a este cliente?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="flex h-7 w-7 items-center justify-center rounded bg-gray-50 text-gray-500 hover:bg-red-50 hover:text-red-600 transition-colors border border-gray-200 dark:bg-gray-800 dark:border-gray-700 dark:hover:bg-red-900/30 dark:hover:text-red-400 shadow-sm"
                                                    title="Eliminar">
                                                    <span class="material-symbols-outlined text-[16px]">delete</span>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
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
                        <div class="flex items-center justify-between p-4 rounded-2xl border border-gray-100 bg-gray-50/50 hover:bg-gray-50 transition-colors dark:border-gray-700 dark:bg-gray-900/50">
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
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mt-0.5">
                                        Próx. Cobro: <span x-text="service.next_payment" class="text-gray-600 dark:text-gray-300"></span>
                                    </p>
                                </div>
                                <a :href="selectedClientCrmUrl" 
                                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 hover:bg-brand-100 transition-colors border border-brand-200 shadow-sm dark:bg-brand-500/10 dark:text-brand-400 dark:border-brand-500/30"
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
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('clientsManager', () => ({
                    showModal: false,
                    selectedClientName: '',
                    selectedClientCrmUrl: '',
                    activeServices: [],

                    viewServices(clientId, clientName, crmUrl) {
                        const btn = document.getElementById('btn-services-' + clientId);
                        const servicesData = JSON.parse(btn.getAttribute('data-services'));
                        
                        this.selectedClientName = clientName;
                        this.selectedClientCrmUrl = crmUrl;
                        this.activeServices = servicesData;
                        this.showModal = true;
                    }
                }));
            });

            $(document).ready(function() {
                const commonButtons = [
                    { extend: 'csv', text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV', className: 'inline-flex items-center px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs font-bold text-gray-700 hover:bg-gray-50 transition-all shadow-sm dark:bg-gray-800 dark:border-gray-750 dark:text-gray-300', exportOptions: { columns: ':visible:not(.no-export)' } },
                    { extend: 'excel', text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel', className: 'inline-flex items-center px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs font-bold text-gray-700 hover:bg-gray-50 transition-all shadow-sm dark:bg-gray-800 dark:border-gray-750 dark:text-gray-300', exportOptions: { columns: ':visible:not(.no-export)' } },
                    { extend: 'print', text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir', className: 'inline-flex items-center px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs font-bold text-gray-700 hover:bg-gray-50 transition-all shadow-sm dark:bg-gray-800 dark:border-gray-750 dark:text-gray-300', exportOptions: { columns: ':visible:not(.no-export)' } }
                ];

                if (typeof window.initTailwindDataTable === 'function') {
                    window.initTailwindDataTable('#clients-table', {
                        disableAutoIndex: true,
                        pageLength: 25,
                        buttons: commonButtons,
                        language: {
                            emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                            <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600">group_off</span>
                                            <p class="font-bold text-gray-400 dark:text-gray-500 uppercase tracking-tighter">No hay clientes registrados</p>
                                         </div>`
                        }
                    });
                }
            });
        </script>
    @endpush
@endsection
