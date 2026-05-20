@extends('layouts.app')

@section('content')
    <div class="space-y-6" x-data="crmBoard()">

        {{-- Encabezado --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Tablero CRM — Seguimiento de Ventas" />
            <a href="{{ route('clients.create') }}"
                class="inline-flex items-center gap-2 rounded-2xl bg-brand-600 px-5 py-2.5 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                <span class="material-symbols-outlined text-sm">person_add</span>
                Nuevo Prospecto
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                    <p class="text-sm font-bold text-emerald-900 dark:text-emerald-100">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        {{-- ── Tarjetas Kanban (Conteos por Estado) ─────────────────────────── --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-8 gap-3">
            @foreach ($statuses as $status)
                @php
                    $colors = [
                        'prospecto'              => ['bg' => 'bg-gray-100 dark:bg-gray-800',   'text' => 'text-gray-600 dark:text-gray-400',   'dot' => 'bg-gray-400'],
                        'promesa_pago'           => ['bg' => 'bg-amber-50 dark:bg-amber-500/10', 'text' => 'text-amber-700 dark:text-amber-400', 'dot' => 'bg-amber-400'],
                        'pago_pendiente'         => ['bg' => 'bg-red-50 dark:bg-red-500/10',   'text' => 'text-red-700 dark:text-red-400',      'dot' => 'bg-red-400'],
                        'comprobante_recibido'   => ['bg' => 'bg-sky-50 dark:bg-sky-500/10',   'text' => 'text-sky-700 dark:text-sky-400',      'dot' => 'bg-sky-400'],
                        'proceso_creacion'       => ['bg' => 'bg-indigo-50 dark:bg-indigo-500/10', 'text' => 'text-indigo-700 dark:text-indigo-400', 'dot' => 'bg-indigo-400'],
                        'entregado'              => ['bg' => 'bg-emerald-50 dark:bg-emerald-500/10', 'text' => 'text-emerald-700 dark:text-emerald-400', 'dot' => 'bg-emerald-500'],
                        'seguimiento_postventa'  => ['bg' => 'bg-teal-50 dark:bg-teal-500/10', 'text' => 'text-teal-700 dark:text-teal-400',   'dot' => 'bg-teal-400'],
                        'no_interesado'          => ['bg' => 'bg-zinc-100 dark:bg-zinc-800',   'text' => 'text-zinc-500 dark:text-zinc-400',   'dot' => 'bg-zinc-400'],
                    ];
                    $c = $colors[$status->value] ?? $colors['prospecto'];
                @endphp
                <div class="rounded-2xl {{ $c['bg'] }} p-4 flex flex-col gap-1.5 cursor-pointer transition-transform hover:scale-105"
                    @click="filterByStatus('{{ $status->value }}')">
                    <div class="flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full {{ $c['dot'] }}"></span>
                        <span class="text-[10px] font-black uppercase tracking-widest {{ $c['text'] }} truncate">{{ $status->label() }}</span>
                    </div>
                    <span class="text-2xl font-black {{ $c['text'] }}"
                        x-text="counts['{{ $status->value }}'] ?? {{ $counts[$status->value] }}">
                        {{ $counts[$status->value] }}
                    </span>
                </div>
            @endforeach
        </div>

        {{-- ── Tabla de Clientes ─────────────────────────────────────────────── --}}
        <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">

            {{-- Barra de Filtros --}}
            <div class="p-5 border-b border-gray-100 dark:border-gray-700 flex flex-wrap items-center gap-3">
                <div class="relative flex-1 min-w-48">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">search</span>
                    <input type="text" id="crm-search" placeholder="Buscar cliente..."
                        class="w-full rounded-xl border border-gray-200 bg-gray-50/50 pl-9 pr-4 py-2.5 text-sm transition-all focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10 dark:border-gray-700 dark:bg-gray-900">
                </div>

                <select id="crm-status-filter" x-model="activeFilter"
                    @change="filterByStatus(activeFilter)"
                    class="rounded-xl border border-gray-200 bg-gray-50/50 px-3 py-2.5 text-sm transition-all focus:border-brand-600 dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Todos los estados</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>

                <select id="crm-tech-filter"
                    class="rounded-xl border border-gray-200 bg-gray-50/50 px-3 py-2.5 text-sm transition-all focus:border-brand-600 dark:border-gray-700 dark:bg-gray-900">
                    <option value="">Todos los técnicos</option>
                    @foreach ($technicians as $tech)
                        <option value="{{ $tech->id }}">{{ $tech->name }}</option>
                    @endforeach
                </select>

                <div class="flex items-center gap-1.5 text-[10px] text-gray-400">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-green-500"></span>
                    </span>
                    Tiempo real
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm" id="crm-table">
                    <thead class="bg-gray-50 dark:bg-gray-900/50 text-[10px] uppercase tracking-widest text-gray-400 font-black">
                        <tr>
                            <th class="px-6 py-4">Placa</th>
                            <th class="px-6 py-4">Cliente</th>
                            <th class="px-6 py-4">WhatsApp</th>
                            <th class="px-6 py-4">Estado CRM</th>
                            <th class="px-6 py-4">Técnico Referidor</th>
                            <th class="px-6 py-4 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($clients as $client)
                            @php 
                                $st = $client->crm_status; 
                                $plate = $client->contracts->first()?->gpsDevice?->vehicle_plate ?? 'Sin Placa';
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors crm-row"
                                data-status="{{ $st?->value }}"
                                data-tech="{{ $client->referred_by }}">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5 rounded-lg bg-gray-100 dark:bg-gray-700 px-2.5 py-1 text-xs font-mono font-bold text-gray-800 dark:text-gray-200 border border-gray-200 dark:border-gray-600 shadow-2xs">
                                        <span class="material-symbols-outlined text-[14px] text-gray-400">directions_car</span>
                                        {{ $plate }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-gray-900 dark:text-white">{{ $client->name }}</div>
                                    <div class="text-xs text-gray-400">{{ $client->email }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($client->whatsapp_number)
                                        <a href="https://wa.me/{{ preg_replace('/\D/', '', $client->whatsapp_number) }}" target="_blank"
                                            class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-600 hover:text-emerald-700 transition-colors dark:text-emerald-400">
                                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                                            {{ $client->whatsapp_number }}
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-400 italic">Sin número</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($st)
                                        @php
                                            $badgeColors = [
                                                'prospecto'              => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
                                                'promesa_pago'           => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400',
                                                'pago_pendiente'         => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400',
                                                'comprobante_recibido'   => 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-400',
                                                'proceso_creacion'       => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/20 dark:text-indigo-400',
                                                'entregado'              => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400',
                                                'seguimiento_postventa'  => 'bg-teal-100 text-teal-800 dark:bg-teal-500/20 dark:text-teal-400',
                                                'no_interesado'          => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-400',
                                            ];
                                        @endphp
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-wide {{ $badgeColors[$st->value] ?? '' }}">
                                            {{ $st->label() }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($client->referrer)
                                        <div class="flex items-center gap-2">
                                            <div class="h-6 w-6 rounded-full bg-brand-500/20 flex items-center justify-center text-brand-600 text-[10px] font-black">
                                                {{ strtoupper(substr($client->referrer->name, 0, 1)) }}
                                            </div>
                                            <span class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $client->referrer->name }}</span>
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('crm.show', $client) }}"
                                            class="inline-flex items-center gap-1 rounded-xl border border-brand-200 bg-brand-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-wide text-brand-700 hover:bg-brand-100 transition-colors dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-400 tooltip"
                                            title="Ver Detalle del Cliente">
                                            <span class="material-symbols-outlined text-sm">manage_search</span>
                                            Ver Detalle
                                        </a>
                                        <button onclick="sendPaymentNotification({{ $client->id }})" 
                                            class="inline-flex items-center gap-1 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-wide text-emerald-700 hover:bg-emerald-100 transition-colors dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-400 tooltip"
                                            title="Enviar Notificación de Cobro por WhatsApp">
                                            <span class="material-symbols-outlined text-sm">send_to_mobile</span>
                                            Cobrar
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-center">
                                    <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600">group_off</span>
                                    <p class="mt-2 text-sm text-gray-400">No hay clientes en el CRM aún.</p>
                                </td>
                             </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($clients->hasPages())
                <div class="p-5 border-t border-gray-100 dark:border-gray-700">
                    {{ $clients->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function sendPaymentNotification(clientId) {
    Swal.fire({
        title: '¿Enviar notificación de pago?',
        text: "Se enviará el recordatorio de cobro / pago correspondiente por WhatsApp mediante el Bot.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Sí, enviar ahora',
        cancelButtonText: 'Cancelar',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            return fetch(`/crm/${clientId}/send-payment-notification`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(response => {
                if (!response.ok) throw new Error(response.statusText);
                return response.json();
            })
            .catch(error => {
                Swal.showValidationMessage(`Error: ${error}`);
            });
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: '¡Enviado!',
                text: result.value.message,
                icon: 'success',
                timer: 3000,
                showConfirmButton: false
            });
        }
    });
}

function crmBoard() {
    return {
        counts: @json($counts),
        activeFilter: '',

        init() {
            // Polling cada 5 segundos para actualizar conteos
            setInterval(() => this.fetchCounts(), 5000);
            // Filtro de búsqueda en tiempo real
            document.getElementById('crm-search').addEventListener('input', (e) => {
                this.filterByText(e.target.value);
            });
            document.getElementById('crm-tech-filter').addEventListener('change', (e) => {
                this.filterByTech(e.target.value);
            });
        },

        async fetchCounts() {
            try {
                const res = await fetch('{{ route('crm.counts') }}');
                this.counts = await res.json();
            } catch (e) {
                // Silencioso en caso de error de red
            }
        },

        filterByStatus(status) {
            this.activeFilter = status;
            document.querySelectorAll('.crm-row').forEach(row => {
                if (!status || row.dataset.status === status) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        },

        filterByText(text) {
            const lower = text.toLowerCase();
            document.querySelectorAll('.crm-row').forEach(row => {
                const match = row.textContent.toLowerCase().includes(lower);
                row.style.display = match ? '' : 'none';
            });
        },

        filterByTech(techId) {
            document.querySelectorAll('.crm-row').forEach(row => {
                if (!techId || row.dataset.tech === techId) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        },
    };
}
</script>
@endpush
