@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <x-common.page-breadcrumb pageTitle="Mi Panel de Tickets" />
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Bienvenido, <strong>{{ auth()->user()->name }}</strong>. Estos son tus tickets asignados.</p>
        </div>
        <div class="flex items-center gap-3">
            <form method="GET" action="" class="flex gap-2">
                <select name="status" onchange="this.form.submit()" class="rounded-xl border-gray-200 dark:border-gray-600 dark:bg-gray-700 text-xs font-bold px-3 py-2">
                    <option value="">Todos los estados</option>
                    @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" {{ request('status') == $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="priority" onchange="this.form.submit()" class="rounded-xl border-gray-200 dark:border-gray-600 dark:bg-gray-700 text-xs font-bold px-3 py-2">
                    <option value="">Toda prioridad</option>
                    @foreach($priorities as $key => $label)
                    <option value="{{ $key }}" {{ request('priority') == $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>
    {{-- HISTORIAL DE PLACA --}}
    @if(request('vehicle_plate'))
    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-500/30 dark:bg-amber-500/10 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm mb-6">
        <div class="flex items-center gap-3 text-amber-800 dark:text-amber-400">
            <span class="material-symbols-outlined text-2xl">history</span>
            <div>
                <h3 class="text-sm font-black">Modo Historial de Vehículo</h3>
                <p class="text-xs mt-0.5 opacity-90">Viendo todos los tickets de la placa: <strong>{{ request('vehicle_plate') }}</strong> (Incluye tickets atendidos por otros técnicos).</p>
            </div>
        </div>
        <a href="{{ route('tecnico-portal.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2 text-xs font-bold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700">
            <span class="material-symbols-outlined text-xs">close</span> Quitar Filtro
        </a>
    </div>
    @endif

    {{-- Stats --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        @php $cards = [
            ['label' => 'Total', 'value' => $stats['total'], 'icon' => 'confirmation_number', 'color' => 'gray'],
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

    {{-- Kanban-style boards --}}
    @if($tickets->isEmpty())
    <div class="flex flex-col items-center justify-center rounded-3xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 py-20 text-center">
        <span class="material-symbols-outlined text-5xl text-gray-300 dark:text-gray-600 mb-3">task_alt</span>
        <p class="text-lg font-black text-gray-400">¡Sin tickets asignados!</p>
        <p class="text-sm text-gray-400 mt-1">No tienes ningún ticket activo en este momento.</p>
    </div>
    @else

    {{-- Priority-ordered cards --}}
    @php
    $priorityConfig = [
        'urgent' => ['label' => 'Urgente', 'color' => 'red', 'icon' => 'priority_high'],
        'high'   => ['label' => 'Alta', 'color' => 'orange', 'icon' => 'arrow_upward'],
        'medium' => ['label' => 'Media', 'color' => 'yellow', 'icon' => 'remove'],
        'low'    => ['label' => 'Baja', 'color' => 'gray', 'icon' => 'arrow_downward'],
    ];
    @endphp

    @foreach($priorityConfig as $pKey => $pConf)
        @php $group = $tickets->where('priority', $pKey); @endphp
        @if($group->isNotEmpty())
        <div>
            <div class="flex items-center gap-2 mb-3">
                <span class="material-symbols-outlined text-{{ $pConf['color'] }}-500">{{ $pConf['icon'] }}</span>
                <h3 class="text-xs font-black uppercase tracking-wider text-{{ $pConf['color'] }}-600 dark:text-{{ $pConf['color'] }}-400">
                    Prioridad {{ $pConf['label'] }} ({{ $group->count() }})
                </h3>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($group as $ticket)
                @php $sc = $ticket->statusColor(); $statusLabel = \App\Models\Ticket::STATUSES[$ticket->status] ?? $ticket->status; @endphp
                <a href="{{ route('tecnico-portal.show', $ticket) }}"
                    class="group relative flex flex-col rounded-3xl border {{ "border-{$pConf['color']}-100 dark:border-{$pConf['color']}-500/20" }} bg-white dark:bg-gray-800 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all overflow-hidden">
                    {{-- Priority stripe --}}
                    <div class="h-1.5 w-full bg-{{ $pConf['color'] }}-400 dark:bg-{{ $pConf['color'] }}-500"></div>
                    <div class="p-5 flex-1 flex flex-col gap-3">
                        <div class="flex items-start justify-between gap-3">
                            <h4 class="text-sm font-black text-gray-900 dark:text-white leading-snug group-hover:text-brand-600 dark:group-hover:text-brand-400 transition-colors">
                                {{ Str::limit($ticket->subject, 65) }}
                            </h4>
                            @php echo \App\Helpers\StatusBadge::render($ticket->status); @endphp
                        </div>

                        <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-400">
                            @if($ticket->vehicle_plate || $ticket->license_plate)
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined !text-sm">directions_car</span>
                                {{ $ticket->vehicle_plate ?? $ticket->license_plate }}
                            </span>
                            @endif
                            @if($ticket->imei)
                            <span class="flex items-center gap-1 font-mono">
                                <span class="material-symbols-outlined !text-sm">satellite_alt</span>
                                {{ $ticket->imei }}
                            </span>
                            @endif
                            @if($ticket->assigned_to != auth()->id())
                            <span class="flex items-center gap-1 text-amber-600 dark:text-amber-400 font-bold" title="Atendido por otro técnico">
                                <span class="material-symbols-outlined !text-sm">engineering</span>
                                {{ $ticket->assignedTo?->name ?? 'Otro Técnico' }}
                            </span>
                            @else
                            <span class="flex items-center gap-1 text-brand-600 dark:text-brand-400 font-bold">
                                <span class="material-symbols-outlined !text-sm">person</span>
                                Tú ({{ $ticket->assignedTo?->name ?? auth()->user()->name }})
                            </span>
                            @endif
                        </div>

                        <div class="flex items-center justify-between text-xs text-gray-400 pt-2 border-t border-gray-50 dark:border-gray-700/50">
                            <span>{{ $ticket->created_at->diffForHumans() }}</span>
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined !text-sm">chat</span>
                                {{ $ticket->messages_count ?? $ticket->messages->count() }}
                            </span>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>
        </div>
        @endif
    @endforeach
    @endif
</div>
@endsection
