@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ activeTab: 'active' }">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <x-common.page-breadcrumb pageTitle="Mi Panel de Tickets" />
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Bienvenido, <strong>{{ auth()->user()->name }}</strong>. Gestiona tus tickets asignados.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('tecnico-portal.commissions') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-black text-brand-600 shadow-sm ring-1 ring-inset ring-brand-200 hover:bg-brand-50 dark:bg-brand-500/10 dark:text-brand-400 dark:ring-brand-500/30 transition-all">
                <span class="material-symbols-outlined text-sm">payments</span> Mis Comisiones
            </a>
            <button type="button" @click="$dispatch('open-modal', 'generate-ticket-modal')"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-black text-white hover:bg-brand-700 transition-all">
                <span class="material-symbols-outlined text-sm">add_circle</span> Generar Ticket
            </button>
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
        <a href="{{ route('tecnico-portal.tickets') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2 text-xs font-bold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700">
            <span class="material-symbols-outlined text-xs">close</span> Quitar Filtro
        </a>
    </div>
    @endif

    {{-- Tabs para Activos vs Completados --}}
    @if(!request('vehicle_plate'))
    <div class="flex gap-2 p-1 bg-gray-100 dark:bg-gray-800 rounded-2xl">
        <button @click="activeTab = 'active'"
            :class="activeTab === 'active' ? 'bg-white dark:bg-gray-700 text-brand-600 dark:text-brand-400 shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'"
            class="flex-1 flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-black transition-all">
            <span class="material-symbols-outlined text-lg">pending_actions</span>
            <span>Activos</span>
            <span class="bg-brand-100 dark:bg-brand-500/20 text-brand-600 dark:text-brand-400 rounded-full px-2 py-0.5 text-xs">{{ $stats['active'] }}</span>
        </button>
        <button @click="activeTab = 'completed'"
            :class="activeTab === 'completed' ? 'bg-white dark:bg-gray-700 text-brand-600 dark:text-brand-400 shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'"
            class="flex-1 flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-black transition-all">
            <span class="material-symbols-outlined text-lg">task_alt</span>
            <span>Completados</span>
            <span class="bg-gray-200 dark:bg-gray-600 text-gray-600 dark:text-gray-300 rounded-full px-2 py-0.5 text-xs">{{ $stats['completed'] }}</span>
        </button>
    </div>
    @endif

    {{-- Stats --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-5">
        @php $cards = [
            ['label' => 'Total', 'value' => $stats['total'], 'icon' => 'confirmation_number', 'color' => 'gray'],
            ['label' => 'Abiertos', 'value' => $stats['open'], 'icon' => 'lock_open', 'color' => 'blue'],
            ['label' => 'En Proceso', 'value' => $stats['in_progress'], 'icon' => 'pending', 'color' => 'amber'],
            ['label' => 'Urgentes', 'value' => $stats['urgent'], 'icon' => 'warning', 'color' => 'red'],
            ['label' => 'Completados', 'value' => $stats['completed'], 'icon' => 'task_alt', 'color' => 'emerald'],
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

    {{-- Sección de Tickets Activos --}}
    @if(!request('vehicle_plate'))
    <div x-show="activeTab === 'active'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
        @if($activeTickets->isEmpty())
        <div class="flex flex-col items-center justify-center rounded-3xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 py-20 text-center">
            <span class="material-symbols-outlined text-5xl text-gray-300 dark:text-gray-600 mb-3">check_circle</span>
            <p class="text-lg font-black text-gray-400">¡Todo al dí!a</p>
            <p class="text-sm text-gray-400 mt-1">No tienes tickets activos en este momento.</p>
        </div>
        @else
            @php
            $priorityConfig = [
                'urgent' => ['label' => 'Urgente', 'color' => 'red', 'icon' => 'priority_high'],
                'high'   => ['label' => 'Alta', 'color' => 'orange', 'icon' => 'arrow_upward'],
                'medium' => ['label' => 'Media', 'color' => 'yellow', 'icon' => 'remove'],
                'low'    => ['label' => 'Baja', 'color' => 'gray', 'icon' => 'arrow_downward'],
            ];
            @endphp
            @foreach($priorityConfig as $pKey => $pConf)
                @php $group = $activeTickets->where('priority', $pKey); @endphp
                @if($group->isNotEmpty())
                <div class="mb-6">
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
    @endif

    {{-- Sección de Tickets Completados --}}
    @if(!request('vehicle_plate'))
    <div x-show="activeTab === 'completed'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
        @if($completedTickets->isEmpty())
        <div class="flex flex-col items-center justify-center rounded-3xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 py-20 text-center">
            <span class="material-symbols-outlined text-5xl text-gray-300 dark:text-gray-600 mb-3">history</span>
            <p class="text-lg font-black text-gray-400">Sin historial</p>
            <p class="text-sm text-gray-400 mt-1">Aún no has completado ningún ticket.</p>
        </div>
        @else
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($completedTickets as $ticket)
                @php $sc = $ticket->statusColor(); $statusLabel = \App\Models\Ticket::STATUSES[$ticket->status] ?? $ticket->status; @endphp
                <a href="{{ route('tecnico-portal.show', $ticket) }}"
                    class="group relative flex flex-col rounded-3xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all overflow-hidden opacity-75 hover:opacity-100">
                    {{-- Priority stripe --}}
                    <div class="h-1.5 w-full bg-gray-300 dark:bg-gray-600"></div>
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
                        </div>

                        <div class="flex items-center justify-between text-xs text-gray-400 pt-2 border-t border-gray-50 dark:border-gray-700/50">
                            <span>{{ $ticket->resolved_at ? $ticket->resolved_at->diffForHumans() : $ticket->created_at->diffForHumans() }}</span>
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined !text-sm">chat</span>
                                {{ $ticket->messages_count ?? $ticket->messages->count() }}
                            </span>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>
        @endif
    </div>
    @endif

    {{-- Vista original cuando hay filtro de placa --}}
    @if(request('vehicle_plate'))
        @if($tickets->isEmpty())
        <div class="flex flex-col items-center justify-center rounded-3xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 py-20 text-center">
            <span class="material-symbols-outlined text-5xl text-gray-300 dark:text-gray-600 mb-3">task_alt</span>
            <p class="text-lg font-black text-gray-400">¡Sin !tickets</p>
            <p class="text-sm text-gray-400 mt-1">No se encontraron tickets para esta placa.</p>
        </div>
        @else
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
                <div class="mb-6">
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
                                    <span class="flex items-center gap-1 text-amber-600 dark:text-amber-400 font-bold">
                                        <span class="material-symbols-outlined !text-sm">engineering</span>
                                        {{ $ticket->assignedTo?->name ?? 'Otro Técnico' }}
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
    @endif
</div>

<x-ui.modal id="generate-ticket-modal" size="lg">
    <div x-data="generateTicketForm()" class="p-6 lg:p-10">
        <x-ui.modal-header 
            title="Generar Nuevo Ticket" 
            description="Verifica la placa para jalar datos de instalación automáticamente"
            icon="add_circle"
        />
        
        <form @submit.prevent="submitForm" class="space-y-6">
            {{-- Placa --}}
            <div>
                <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Placa del Vehículo</label>
                <div class="flex gap-3">
                    <div class="relative flex-1">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">directions_car</span>
                        <input type="text" x-model="plate" placeholder="Ej: JDC6570" required
                            @keydown.enter.prevent="checkPlate"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white pl-10 pr-4 py-3 text-sm font-bold focus:ring-2 focus:ring-brand-500 uppercase transition-all">
                    </div>
                    <button type="button" @click="checkPlate" :disabled="loading"
                        class="inline-flex items-center gap-2 rounded-xl bg-gray-100 dark:bg-gray-800 px-5 py-3 text-sm font-black text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 disabled:opacity-50 transition-all border border-gray-200 dark:border-gray-700">
                        <span class="material-symbols-outlined text-[20px]" :class="loading ? 'animate-spin' : ''">search</span>
                        <span x-text="loading ? 'Buscando...' : 'Verificar'"></span>
                    </button>
                </div>
            </div>

            {{-- Datos Autocompletados --}}
            <div x-show="found || notFound" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 -translate-y-4" class="space-y-6">
                <div x-show="found" class="grid grid-cols-2 gap-4 p-5 rounded-2xl bg-brand-50/50 dark:bg-brand-500/5 border border-brand-100 dark:border-brand-500/20">
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-brand-600 dark:text-brand-400 mb-1">Modelo</p>
                        <p class="text-sm font-black text-gray-900 dark:text-white" x-text="model || '—'"></p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-brand-600 dark:text-brand-400 mb-1">Financiera</p>
                        <p class="text-sm font-black text-gray-900 dark:text-white" x-text="financiera || '—'"></p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-brand-600 dark:text-brand-400 mb-1">Instalación</p>
                        <p class="text-sm font-black text-gray-900 dark:text-white" x-text="installed_at || '—'"></p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-brand-600 dark:text-brand-400 mb-1">IMEI GPS</p>
                        <p class="text-sm font-black text-gray-900 dark:text-white font-mono" x-text="imei || '—'"></p>
                    </div>
                </div>

                <div x-show="notFound" class="p-5 rounded-2xl bg-amber-50 dark:bg-amber-500/5 border border-amber-200 dark:border-amber-500/20 text-amber-800 dark:text-amber-400">
                    <div class="flex items-center gap-2 text-sm font-black uppercase tracking-tight">
                        <span class="material-symbols-outlined text-[20px]">warning</span>
                        <p>Placa no encontrada</p>
                    </div>
                    <p class="text-xs mt-1.5 font-medium leading-relaxed opacity-90">No hay registros de esta placa en el sistema. El personal de monitoreo completará los detalles técnicos una vez generado el ticket.</p>
                </div>

                {{-- Tipo de Revisión y Motivo --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Tipo de Revisión</label>
                        <select x-model="revisionType" required
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-brand-500 transition-all">
                            <option value="Domicilio">Domicilio</option>
                            <option value="Financiera">Financiera</option>
                        </select>
                    </div>
                    <div class="flex-1">
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Prioridad</label>
                        <div class="flex items-center gap-4 py-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" x-model="priority" value="medium" class="text-brand-600 focus:ring-brand-500">
                                <span class="text-sm font-bold text-gray-700 dark:text-gray-300">Media</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" x-model="priority" value="urgent" class="text-rose-600 focus:ring-rose-500">
                                <span class="text-sm font-bold text-gray-700 dark:text-gray-300">Urgente</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Motivo de la Revisión / Falla Reportada</label>
                    <textarea x-model="reason" required rows="4" placeholder="Describe detalladamente el motivo de la revisión..."
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500 resize-none transition-all placeholder:text-gray-400"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" @click="open = false" 
                        class="px-6 py-3 text-sm font-black uppercase tracking-wider text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 transition-colors">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="submitting"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-8 py-3 text-sm font-black text-white hover:bg-brand-700 disabled:opacity-50 transition-all uppercase tracking-widest">
                        <span class="material-symbols-outlined text-[20px]" x-show="!submitting">check_circle</span>
                        <span class="material-symbols-outlined text-[20px] animate-spin" x-show="submitting">sync</span>
                        <span x-text="submitting ? 'Procesando...' : 'Generar Ticket'"></span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-ui.modal>


@push('scripts')
<script>
function generateTicketForm() {
    return {
        plate: '',
        loading: false,
        submitting: false,
        found: false,
        notFound: false,
        model: '',
        financiera: '',
        installed_at: '',
        imei: '',
        reason: '',
        revisionType: 'Domicilio',
        priority: 'urgent',

        async checkPlate() {
            if (!this.plate || this.plate.trim().length < 3) return;
            
            this.loading = true;
            this.found = false;
            this.notFound = false;

            try {
                const response = await fetch(`{{ route('tecnico-portal.check-installation-plate') }}?plate=${encodeURIComponent(this.plate)}`);
                const data = await response.json();

                if (data.exists) {
                    this.found = true;
                    this.model = data.model;
                    this.financiera = data.financiera;
                    this.installed_at = data.installed_at;
                    this.imei = data.imei;
                } else {
                    this.notFound = true;
                    this.model = '';
                    this.financiera = '';
                    this.installed_at = '';
                    this.imei = '';
                }
            } catch (error) {
                console.error("Error checking plate:", error);
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudo verificar la placa.' });
                }
            } finally {
                this.loading = false;
            }
        },

        async submitForm() {
            this.submitting = true;

            try {
                const response = await fetch(`{{ route('tecnico-portal.generate-ticket') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        plate: this.plate,
                        model: this.model,
                        financiera: this.financiera,
                        imei: this.imei,
                        reason: this.reason,
                        revision_type: this.revisionType,
                        priority: this.priority
                    })
                });

                const data = await response.json();

                if (data.success) {
                    if (window.Swal) {
                        await Swal.fire({
                            icon: 'success',
                            title: 'Ticket Generado',
                            text: 'Se ha creado el ticket correctamente.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                    window.location.href = data.redirect;
                } else {
                    throw new Error(data.message || 'Error al generar el ticket');
                }
            } catch (error) {
                console.error("Error submitting ticket:", error);
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Error', text: error.message || 'No se pudo generar el ticket.' });
                }
            } finally {
                this.submitting = false;
            }
        }
    }
}
</script>
@endpush
@endsection

