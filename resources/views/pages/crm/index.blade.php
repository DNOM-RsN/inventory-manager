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
                            <th class="px-6 py-4">Cliente</th>
                            <th class="px-6 py-4">WhatsApp</th>
                            <th class="px-6 py-4">Estado CRM</th>
                            <th class="px-6 py-4">Técnico Referidor</th>
                            <th class="px-6 py-4">Promesa de Pago</th>
                            <th class="px-6 py-4 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($clients as $client)
                            @php $st = $client->crm_status; @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors crm-row"
                                data-status="{{ $st?->value }}"
                                data-tech="{{ $client->referred_by }}">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-900 dark:text-white">{{ $client->name }}</div>
                                    <div class="text-xs text-gray-400">{{ $client->email }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    @if ($client->whatsapp_number)
                                        <a href="https://wa.me/{{ preg_replace('/\D/', '', $client->whatsapp_number) }}" target="_blank"
                                            class="inline-flex items-center gap-1 text-xs font-medium text-green-600 hover:underline dark:text-green-400">
                                            <span class="material-symbols-outlined text-sm">whatsapp</span>
                                            {{ $client->whatsapp_number }}
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-400 italic">Sin número</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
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
                                <td class="px-6 py-4">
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
                                <td class="px-6 py-4">
                                    @if ($client->payment_promise_date)
                                        <span class="text-xs font-medium {{ $client->payment_promise_date->isPast() ? 'text-red-500' : 'text-gray-700 dark:text-gray-300' }}">
                                            {{ $client->payment_promise_date->format('d/m/Y') }}
                                            @if ($client->payment_promise_date->isPast())
                                                <span class="text-[9px] text-red-400">(vencida)</span>
                                            @endif
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('crm.show', $client) }}"
                                            class="inline-flex items-center gap-1 rounded-xl border border-brand-200 bg-brand-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-wide text-brand-700 hover:bg-brand-100 transition-colors dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-400">
                                            <span class="material-symbols-outlined text-sm">manage_search</span>
                                            Ver Detalle
                                        </a>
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
<script>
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
