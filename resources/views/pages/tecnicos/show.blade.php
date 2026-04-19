@extends('layouts.app')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.min.css" rel="stylesheet">
@endpush

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb pageTitle="Perfil del Técnico" />
        <div class="flex gap-3">
            @canany(['users.view', 'tecnicos.lista'])
            <a href="{{ route('tecnicos.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 transition-all dark:bg-gray-800 dark:text-gray-200 dark:ring-gray-700">
                <span class="material-symbols-outlined text-sm">arrow_back</span>
                Todos los Técnicos
            </a>
            @endcanany
            
            @canany(['users.view', 'tecnicos.asignar'])
            <a href="{{ route('tecnicos.assign', $user) }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2 text-sm font-black text-white shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-700 hover:-translate-y-0.5 transition-all">
                <span class="material-symbols-outlined text-sm">add_circle</span>
                Nueva Asignación
            </a>
            @endcanany
        </div>
    </div>

    {{-- Profile Card --}}
    <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
        <div class="p-6 flex flex-col sm:flex-row items-start sm:items-center gap-6">
            {{-- Avatar --}}
            @if($user->avatar)
                <img src="{{ asset('storage/'.$user->avatar) }}"
                    class="h-20 w-20 rounded-2xl object-cover ring-4 ring-brand-100 shadow-lg dark:ring-gray-700"
                    alt="{{ $user->name }}">
            @else
                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white font-black text-3xl shadow-lg shadow-brand-200 dark:shadow-none">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
            @endif

            <div class="flex-1">
                <h2 class="text-2xl font-black text-gray-900 dark:text-white">{{ $user->name }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $user->email }}</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 dark:bg-gray-700 px-3 py-1 text-xs font-black uppercase text-gray-600 dark:text-gray-300">
                        <span class="material-symbols-outlined text-xs">badge</span>
                        {{ $user->role->name ?? '—' }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full {{ $user->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400' : 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-400' }} px-3 py-1 text-xs font-black uppercase">
                        <span class="flex h-1.5 w-1.5 rounded-full {{ $user->is_active ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                        {{ $user->is_active ? 'Activo' : 'Inactivo' }}
                    </span>
                </div>
            </div>

            {{-- Counters --}}
            <div class="flex gap-6 text-center ml-auto">
                <div>
                    <p class="text-2xl font-black text-blue-600 dark:text-blue-400">{{ $gpsItems->count() }}</p>
                    <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">GPS</p>
                </div>
                <div>
                    <p class="text-2xl font-black text-purple-600 dark:text-purple-400">{{ $simItems->count() }}</p>
                    <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">SIMs</p>
                </div>
                <div>
                    <p class="text-2xl font-black text-amber-600 dark:text-amber-400">{{ $materialItems->count() }}</p>
                    <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">Materiales</p>
                </div>
                <div>
                    <p class="text-2xl font-black text-rose-600 dark:text-rose-400">{{ $assignedTickets->count() }}</p>
                    <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">Tickets</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Equipment Tabs --}}
    <div x-data="{ tab: 'gps' }" class="space-y-4">

        {{-- Tab Nav --}}
        <div class="flex gap-2 overflow-x-auto pb-1">
            <button @click="tab = 'gps'" :class="tab === 'gps' ? 'bg-blue-600 text-white shadow-lg shadow-blue-200' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700'" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-black uppercase tracking-tight transition-all whitespace-nowrap">
                <span class="material-symbols-outlined text-sm">satellite_alt</span>
                GPS Asignados ({{ $gpsItems->count() }})
            </button>
            <button @click="tab = 'sim'" :class="tab === 'sim' ? 'bg-purple-600 text-white shadow-lg shadow-purple-200' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700'" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-black uppercase tracking-tight transition-all whitespace-nowrap">
                <span class="material-symbols-outlined text-sm">sim_card</span>
                SIM Cards ({{ $simItems->count() }})
            </button>
            <button @click="tab = 'material'" :class="tab === 'material' ? 'bg-amber-500 text-white shadow-lg shadow-amber-200' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700'" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-black uppercase tracking-tight transition-all whitespace-nowrap">
                <span class="material-symbols-outlined text-sm">inventory_2</span>
                Materiales ({{ $materialItems->count() }})
            </button>
            <button @click="tab = 'tickets'" :class="tab === 'tickets' ? 'bg-rose-600 text-white shadow-lg shadow-rose-200' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700'" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-black uppercase tracking-tight transition-all whitespace-nowrap">
                <span class="material-symbols-outlined text-sm">confirmation_number</span>
                Tickets Activos ({{ $assignedTickets->count() }})
            </button>
            <button @click="tab = 'history'" :class="tab === 'history' ? 'bg-gray-700 text-white shadow-lg shadow-gray-300 dark:shadow-none' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700'" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-black uppercase tracking-tight transition-all whitespace-nowrap">
                <span class="material-symbols-outlined text-sm">history</span>
                Historial
            </button>
        </div>

        {{-- GPS Tab --}}
        <div x-show="tab === 'gps'" class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
            <div class="border-b border-gray-100 dark:border-gray-700 p-5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 dark:bg-blue-500/10">
                        <span class="material-symbols-outlined text-sm text-blue-600 dark:text-blue-400">satellite_alt</span>
                    </div>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Dispositivos GPS</h3>
                </div>
                <span class="rounded-full bg-blue-50 dark:bg-blue-500/10 px-3 py-1 text-[10px] font-black text-blue-600 dark:text-blue-400 uppercase">{{ $gpsItems->count() }} equipos</span>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($gpsItems as $item)
                    <div class="flex items-center justify-between px-6 py-4 hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 dark:bg-blue-500/10 text-blue-600">
                                <span class="material-symbols-outlined text-sm">satellite_alt</span>
                            </div>
                            <div>
                                <p class="text-sm font-black text-gray-900 dark:text-white font-mono">{{ $item->resolved?->imei ?? 'ID: '.$item->item_id }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $item->resolved?->equipmentModel?->name ?? $item->resolved?->model ?? 'Sin modelo' }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-[10px] font-black text-gray-400">{{ format_date($item->created_at, false) }}</span>
                            @canany(['users.view', 'tecnicos.asignar'])
                            <form action="{{ route('tecnicos.item.return', $item) }}" method="POST" class="inline" onsubmit="return confirm('¿Devolver este GPS al inventario?')">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 dark:border-rose-500/30 dark:bg-rose-500/10 px-3 py-1.5 text-xs font-black text-rose-600 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-500/20 transition-all">
                                    <span class="material-symbols-outlined text-xs">keyboard_return</span>
                                    Devolver
                                </button>
                            </form>
                            @endcanany
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center justify-center py-12 text-center">
                        <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600 mb-2">satellite_alt</span>
                        <p class="text-xs font-black uppercase text-gray-400">Sin GPS Asignados</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Tickets Tab --}}
        <div x-show="tab === 'tickets'" style="display: none;" class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
            <div class="border-b border-gray-100 dark:border-gray-700 p-5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 dark:bg-rose-500/10">
                        <span class="material-symbols-outlined text-sm text-rose-600 dark:text-rose-400">confirmation_number</span>
                    </div>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Tickets Asignados</h3>
                </div>
                <span class="rounded-full bg-rose-50 dark:bg-rose-500/10 px-3 py-1 text-[10px] font-black text-rose-600 dark:text-rose-400 uppercase">{{ $assignedTickets->count() }} abiertos</span>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($assignedTickets as $ticket)
                    <div class="flex items-center justify-between px-6 py-4 hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 dark:bg-rose-500/10 text-rose-600">
                                <span class="material-symbols-outlined text-sm">sell</span>
                            </div>
                            <div>
                                <a href="{{ auth()->user()->isAdmin() ? route('tickets.show', $ticket) : route('tecnico-portal.show', $ticket) }}" class="text-sm font-black text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 transition-colors">#{{ substr($ticket->uuid, 0, 8) }} - {{ $ticket->subject }}</a>
                                <div class="flex items-center gap-2 mt-1">
                                    <p class="text-[10px] font-black uppercase text-gray-500 dark:text-gray-400">{{ \App\Models\Ticket::PRIORITIES[$ticket->priority] ?? $ticket->priority }}</p>
                                    <span class="h-1 w-1 rounded-full bg-gray-300"></span>
                                    <p class="text-[10px] font-bold text-gray-400">Creado hace {{ $ticket->created_at->diffForHumans() }}</p>
                                </div>
                                <div class="mt-1">
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-brand-600 dark:text-brand-400 bg-brand-50 dark:bg-brand-500/10 px-2 py-0.5 rounded-md">
                                        <span class="material-symbols-outlined !text-[12px]">engineering</span>
                                        Resp: {{ $ticket->assignedTo?->name ?? 'Técnico' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            @php echo \App\Helpers\StatusBadge::render($ticket->status); @endphp
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center justify-center py-12 text-center">
                        <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600 mb-2">confirmation_number</span>
                        <p class="text-xs font-black uppercase text-gray-400">Sin Tickets Asignados</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- SIM Tab --}}
        <div x-show="tab === 'sim'" class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
            <div class="border-b border-gray-100 dark:border-gray-700 p-5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-purple-50 dark:bg-purple-500/10">
                        <span class="material-symbols-outlined text-sm text-purple-600 dark:text-purple-400">sim_card</span>
                    </div>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">SIM Cards</h3>
                </div>
                <span class="rounded-full bg-purple-50 dark:bg-purple-500/10 px-3 py-1 text-[10px] font-black text-purple-600 dark:text-purple-400 uppercase">{{ $simItems->count() }} SIMS</span>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($simItems as $item)
                    <div class="flex items-center justify-between px-6 py-4 hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-purple-50 dark:bg-purple-500/10 text-purple-600">
                                <span class="material-symbols-outlined text-sm">sim_card</span>
                            </div>
                            <div>
                                <p class="text-sm font-black text-gray-900 dark:text-white font-mono">{{ $item->resolved?->iccid ?? 'ID: '.$item->item_id }}</p>
                                <p class="text-xs text-gray-500">Caja: {{ $item->resolved?->box_no ?? '—' }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-[10px] font-black text-gray-400">{{ format_date($item->created_at, false) }}</span>
                            @canany(['users.view', 'tecnicos.asignar'])
                            <form action="{{ route('tecnicos.item.return', $item) }}" method="POST" class="inline" onsubmit="return confirm('¿Devolver esta SIM al inventario?')">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 dark:border-rose-500/30 dark:bg-rose-500/10 px-3 py-1.5 text-xs font-black text-rose-600 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-500/20 transition-all">
                                    <span class="material-symbols-outlined text-xs">keyboard_return</span>
                                    Devolver
                                </button>
                            </form>
                            @endcanany
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center justify-center py-12 text-center">
                        <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600 mb-2">sim_card</span>
                        <p class="text-xs font-black uppercase text-gray-400">Sin SIM Cards Asignadas</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Materials Tab --}}
        <div x-show="tab === 'material'" class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
            <div class="border-b border-gray-100 dark:border-gray-700 p-5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 dark:bg-amber-500/10">
                        <span class="material-symbols-outlined text-sm text-amber-600 dark:text-amber-400">inventory_2</span>
                    </div>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Materiales</h3>
                </div>
                <span class="rounded-full bg-amber-50 dark:bg-amber-500/10 px-3 py-1 text-[10px] font-black text-amber-600 dark:text-amber-400 uppercase">{{ $materialItems->count() }} ítems</span>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($materialItems as $item)
                    <div class="flex items-center justify-between px-6 py-4 hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 dark:bg-amber-500/10 text-amber-600">
                                <span class="material-symbols-outlined text-sm">inventory_2</span>
                            </div>
                            <div>
                                <p class="text-sm font-black text-gray-900 dark:text-white">{{ $item->resolved?->name ?? 'Material #'.$item->item_id }}</p>
                                <p class="text-xs text-gray-500">Cantidad: <strong class="text-amber-600">{{ $item->quantity }}</strong></p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-[10px] font-black text-gray-400">{{ format_date($item->created_at, false) }}</span>
                            @canany(['users.view', 'tecnicos.asignar'])
                            <form action="{{ route('tecnicos.item.return', $item) }}" method="POST" class="inline" onsubmit="return confirm('¿Devolver este material?')">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 dark:border-rose-500/30 dark:bg-rose-500/10 px-3 py-1.5 text-xs font-black text-rose-600 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-500/20 transition-all">
                                    <span class="material-symbols-outlined text-xs">keyboard_return</span>
                                    Devolver
                                </button>
                            </form>
                            @endcanany
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center justify-center py-12 text-center">
                        <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600 mb-2">inventory_2</span>
                        <p class="text-xs font-black uppercase text-gray-400">Sin Materiales Asignados</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- History Tab --}}
        <div x-show="tab === 'history'" class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
            <div class="border-b border-gray-100 dark:border-gray-700 p-5 flex items-center gap-3">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-700">
                    <span class="material-symbols-outlined text-sm text-gray-500">history</span>
                </div>
                <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Historial de Asignaciones</h3>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($history as $assignment)
                    <div class="px-6 py-4 hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-black text-gray-900 dark:text-white">Asignación #{{ $assignment->id }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Entregado/Asignado por: <strong>{{ $assignment->assignedByUser?->name ?? 'Sistema' }}</strong> · {{ format_date($assignment->created_at) }}</p>
                                @if($assignment->notes)
                                    <p class="mt-1 text-xs italic text-gray-400 dark:text-gray-500">"{{ $assignment->notes }}"</p>
                                @endif
                            </div>
                            <div class="text-right">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-black uppercase
                                    {{ $assignment->status === 'active' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400' }}">
                                    {{ $assignment->status === 'active' ? 'Activa' : 'Devuelta' }}
                                </span>
                                <p class="mt-1 text-[10px] font-black text-gray-400">{{ $assignment->items->count() }} ítem(s)</p>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center justify-center py-12 text-center">
                        <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600 mb-2">history</span>
                        <p class="text-xs font-black uppercase text-gray-400">Sin Historial Aún</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

</div>

{{-- Toast --}}
@if(session('success') || session('error'))
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 scale-95"
        class="fixed bottom-8 right-8 z-[9999] w-full max-w-sm">
        <div class="overflow-hidden rounded-2xl p-4 shadow-2xl ring-1 {{ session('success') ? 'bg-emerald-600/95 ring-emerald-500' : 'bg-rose-600/95 ring-rose-500' }} text-white">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/20">
                    <span class="material-symbols-outlined">{{ session('success') ? 'check' : 'warning' }}</span>
                </div>
                <p class="text-sm font-bold flex-1">{{ session('success') ?? session('error') }}</p>
                <button @click="show = false" class="text-white/60 hover:text-white">
                    <span class="material-symbols-outlined text-sm">close</span>
                </button>
            </div>
        </div>
    </div>
@endif
@endsection
