@extends('layouts.app')

@section('content')
    <div class="space-y-6" x-data="crmDashboard()">

        {{-- Encabezado --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Control de Servicios, Ventas y Cobros" />
            <div class="flex items-center gap-3">
                <a href="{{ route('clients.create') }}"
                    class="inline-flex items-center gap-2 rounded-2xl bg-white border border-gray-200 px-5 py-2.5 text-xs font-black uppercase tracking-widest text-gray-750 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 transition-all active:scale-95">
                    <span class="material-symbols-outlined text-sm font-bold">person_add</span>
                    Nuevo Cliente
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                    <p class="text-sm font-bold text-emerald-900 dark:text-emerald-100">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        {{-- ── Tarjetas de Indicadores Financieros (KPIs) ─────────────────────────── --}}
        <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
            <!-- MRR -->
            <div class="rounded-3xl border border-gray-200 dark:border-gray-700 bg-white p-5 shadow-sm dark:bg-gray-800 flex items-center gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                    <span class="material-symbols-outlined text-2xl font-bold">payments</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Ingreso Mensual (MRR)</span>
                    <span class="text-lg font-black text-gray-900 dark:text-white">
                        {{ app_setting('currency_symbol', 'L.') }} {{ number_format($totalMRR, 2) }}
                    </span>
                </div>
            </div>

            <!-- Mora / Vencido -->
            <div class="rounded-3xl border border-gray-200 dark:border-gray-700 bg-white p-5 shadow-sm dark:bg-gray-800 flex items-center gap-4 border-l-4 border-l-red-500">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400">
                    <span class="material-symbols-outlined text-2xl font-bold">warning</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Mora / Cobros Vencidos</span>
                    <span class="text-lg font-black text-red-650 dark:text-red-400">
                        {{ app_setting('currency_symbol', 'L.') }} {{ number_format($totalOverdueAmount, 2) }}
                    </span>
                </div>
            </div>

            <!-- Total Clientes -->
            <div class="rounded-3xl border border-gray-200 dark:border-gray-700 bg-white p-5 shadow-sm dark:bg-gray-800 flex items-center gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <span class="material-symbols-outlined text-2xl font-bold">groups</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Total de Clientes</span>
                    <span class="text-lg font-black text-emerald-650 dark:text-emerald-400">
                        {{ $totalClientsCount }} Activos
                    </span>
                </div>
            </div>

            <!-- Promesas Activas -->
            <div class="rounded-3xl border border-gray-200 dark:border-gray-700 bg-white p-5 shadow-sm dark:bg-gray-800 flex items-center gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                    <span class="material-symbols-outlined text-2xl font-bold">event_repeat</span>
                </div>
                <div>
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Promesas de Pago</span>
                    <span class="text-lg font-black text-amber-650 dark:text-amber-400">
                        {{ $activePromisesCount }} Clientes
                    </span>
                </div>
            </div>
        </div>

        {{-- ── Menú de Pestañas (Tab Navigation) ─────────────────────────── --}}
        <div class="border-b border-gray-200 dark:border-gray-700">
            <nav class="-mb-px flex space-x-8 overflow-x-auto no-scrollbar" aria-label="Pestañas">
                <button @click="activeTab = 'alerts'"
                    :class="activeTab === 'alerts' ? 'border-red-500 text-red-650 dark:text-red-400' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                    class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-bold flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-lg">notifications_active</span>
                    Alertas de Cobro ({{ $overdueContracts->count() + $upcomingContracts->count() }})
                </button>

                <button @click="activeTab = 'promises'"
                    :class="activeTab === 'promises' ? 'border-amber-500 text-amber-650 dark:text-amber-400' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                    class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-bold flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-lg">event_upcoming</span>
                    Promesas Activas ({{ $paymentPromises->count() }})
                </button>

                <button @click="activeTab = 'contracts'"
                    :class="activeTab === 'contracts' ? 'border-blue-500 text-blue-650 dark:text-blue-400' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                    class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-bold flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-lg">description</span>
                    Servicios / Contratos ({{ $allContracts->count() }})
                </button>

                <button @click="activeTab = 'payments'"
                    :class="activeTab === 'payments' ? 'border-purple-500 text-purple-650 dark:text-purple-400' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                    class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-bold flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-lg">history</span>
                    Historial de Pagos ({{ $allPayments->count() }})
                </button>

                <button @click="activeTab = 'clients'"
                    :class="activeTab === 'clients' ? 'border-indigo-500 text-indigo-650 dark:text-indigo-400' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                    class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-bold flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-lg">contacts</span>
                    Clientes y Plataformas
                </button>

                <button @click="activeTab = 'cancelled'"
                    :class="activeTab === 'cancelled' ? 'border-red-500 text-red-650 dark:text-red-400' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                    class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-bold flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-lg">cancel</span>
                    Clientes de Baja ({{ $cancelledContracts->count() }})
                </button>
            </nav>
        </div>

        {{-- ── Pestaña 1: Alertas de Cobro (Vencidos / Por Vencer) ─────────── --}}
        <div x-show="activeTab === 'alerts'" class="space-y-6">
            @php
                $alertContracts = $overdueContracts->merge($upcomingContracts)->sortBy('next_payment_date');
            @endphp
            <!-- Alertas Activas -->
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700 bg-indigo-50/10 dark:bg-indigo-500/5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-indigo-500">notification_important</span>
                        <div>
                            <h3 class="text-sm font-black text-indigo-900 dark:text-indigo-400 uppercase tracking-wider">Alertas de Cobro Activas</h3>
                            <p class="text-[10px] text-gray-400 leading-tight">Servicios con pago vencido o próximo a vencer (próximos 7 días).</p>
                        </div>
                    </div>
                    {{-- Buscador Local --}}
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" @input="$('#table-alerts').DataTable().search($event.target.value).draw()" placeholder="Buscar cobro..."
                            class="h-9 rounded-xl border border-gray-200 bg-white pl-9 pr-4 text-xs font-semibold focus:border-indigo-600 outline-none transition-all dark:border-gray-700 dark:bg-gray-900">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table id="table-alerts" class="w-full text-left text-sm display">
                        <thead class="bg-gray-50 dark:bg-gray-900/50 text-[10px] uppercase tracking-widest text-gray-400 font-bold border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-6 py-4">Cliente / Teléfono</th>
                                <th class="px-6 py-4">Vehículo / Placa</th>
                                <th class="px-6 py-4">Servicio / Plan</th>
                                <th class="px-6 py-4">Monto Cuota</th>
                                <th class="px-6 py-4">Estado / Vencimiento</th>
                                <th class="px-6 py-4 text-right no-export">Acciones de Cobro</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-750">
                            @foreach ($alertContracts as $contract)
                                @php
                                    $pendingOverduePayments = $contract->relationLoaded('payments')
                                        ? $contract->payments->where('status', 'pendiente')->filter(fn($p) => $p->due_date && $p->due_date->copy()->startOfDay()->isBefore(now()->startOfDay()))
                                        : $contract->payments()->where('status', 'pendiente')->whereDate('due_date', '<', now())->get();

                                    $hasPendingOverdue = $pendingOverduePayments->isNotEmpty();
                                    $firstOverduePayment = $pendingOverduePayments->sortBy('due_date')->first();

                                    $contractDateOverdue = $contract->next_payment_date && $contract->next_payment_date->copy()->startOfDay()->isBefore(now()->startOfDay());
                                    $isOverdue = $hasPendingOverdue || $contractDateOverdue;

                                    $isToday = (!$isOverdue) && (
                                        ($contract->next_payment_date && $contract->next_payment_date->copy()->startOfDay()->isSameDay(now()->startOfDay()))
                                        || ($contract->relationLoaded('payments') && $contract->payments->where('status', 'pendiente')->contains(fn($p) => $p->due_date && $p->due_date->copy()->startOfDay()->isSameDay(now()->startOfDay())))
                                    );

                                    $displayAmount = $hasPendingOverdue ? $pendingOverduePayments->sum('amount') : $contract->amount;
                                    $effectiveDueDate = $hasPendingOverdue ? $firstOverduePayment->due_date : $contract->next_payment_date;
                                    $cuotaPeriodo = $hasPendingOverdue ? $firstOverduePayment->period : null;
                                    $isSuspended = $contract->status === 'suspended';
                                @endphp
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-gray-900 dark:text-white text-sm flex items-center gap-1.5">
                                            {{ $contract->client->name }}
                                            @if($isSuspended)
                                                <span class="inline-flex items-center rounded bg-red-100 px-1.5 py-0.5 text-[9px] font-black uppercase text-red-700 dark:bg-red-900/30 dark:text-red-400">Suspendido</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-gray-400 mt-1 flex items-center gap-1.5">
                                            @if ($contract->client->whatsapp_number)
                                                <a href="https://wa.me/{{ preg_replace('/\D/', '', $contract->client->whatsapp_number) }}" target="_blank"
                                                    class="inline-flex items-center gap-1 text-[10px] font-black text-emerald-600 hover:underline dark:text-emerald-400 uppercase tracking-widest">
                                                    <span class="material-symbols-outlined text-[10px]">chat</span>
                                                    {{ $contract->client->whatsapp_number }}
                                                </a>
                                            @else
                                                <span class="text-[9px] text-gray-400 italic">Sin WhatsApp</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="inline-flex items-center gap-1.5 rounded-lg bg-gray-150 dark:bg-gray-700 px-2.5 py-0.5 text-xs font-mono font-bold text-gray-800 dark:text-gray-200 border border-gray-250 dark:border-gray-650">
                                            <span class="material-symbols-outlined text-[14px] text-gray-400">directions_car</span>
                                            {{ $contract->gpsDevice?->vehicle_plate ?: ($contract->externalDevice?->vehicle_plate ?: 'Sin Placa') }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-xs text-gray-800 dark:text-gray-200">{{ $contract->contractType->name }}</div>
                                        @if($cuotaPeriodo)
                                            <div class="text-[9px] font-bold text-red-500 uppercase mt-0.5">{{ $cuotaPeriodo }}</div>
                                        @else
                                            <div class="text-[9px] font-bold text-gray-400 uppercase mt-0.5">Ciclo: {{ $contract->contractType->billing_period_months }} Mes(es)</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 font-black {{ $isOverdue ? 'text-red-650 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">
                                        {{ app_setting('currency_symbol', 'L.') }} {{ number_format($displayAmount, 2) }}
                                    </td>
                                    <td class="px-6 py-4 text-xs font-bold {{ $isOverdue ? 'text-red-500' : 'text-gray-700 dark:text-gray-300' }}">
                                        @if($effectiveDueDate)
                                            <span class="hidden">{{ $effectiveDueDate->format('Ymd') }}</span>
                                            {{ $effectiveDueDate->format('d/m/Y') }}

                                            @if($isOverdue)
                                                <span class="block text-[9px] font-medium text-red-400 mt-0.5">Vencido ({{ $effectiveDueDate->diffForHumans() }})</span>
                                            @elseif($isToday)
                                                <span class="inline-flex items-center bg-amber-100 text-amber-800 text-[9px] font-black uppercase px-1 rounded ml-1 animate-pulse">Vence Hoy</span>
                                            @else
                                                <span class="block text-[9px] font-medium text-gray-400 mt-0.5">Próximo Vencimiento</span>
                                            @endif
                                        @else
                                            <span class="text-gray-400">Sin fecha</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right no-export">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            @if($contract->client->whatsapp_number)
                                                <button type="button" 
                                                    @click="cobrarContrato({{ $contract->client->id }}, '{{ addslashes($contract->client->name) }}', '{{ number_format($displayAmount, 2) }}')"
                                                    class="inline-flex items-center gap-1 rounded-xl border border-emerald-250 bg-emerald-50 px-3 py-1.5 text-[10px] font-black uppercase text-emerald-700 hover:bg-emerald-100 transition-colors dark:border-emerald-555/30 dark:bg-emerald-500/10 dark:text-emerald-400"
                                                    title="Enviar recordatorio por WhatsApp">
                                                    <span class="material-symbols-outlined text-sm font-bold">send</span>
                                                    {{ $isOverdue ? 'Cobrar' : 'Avisar' }}
                                                </button>
                                            @endif
                                            <button type="button" @click="openPaymentModal({{ $contract->id }}, '{{ addslashes($contract->client->name) }}', '{{ $displayAmount }}')"
                                                class="inline-flex items-center gap-1 rounded-xl bg-indigo-655 px-3 py-1.5 text-[10px] font-black uppercase text-white shadow hover:bg-indigo-700 transition-colors">
                                                <span class="material-symbols-outlined text-sm">add_card</span>
                                                Registrar Pago
                                            </button>
                                            @if($isOverdue)
                                            <button type="button" @click="openPromiseModal({{ $contract->client->id }}, '{{ addslashes($contract->client->name) }}')"
                                                class="inline-flex items-center gap-1 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-[10px] font-black uppercase text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition-colors">
                                                <span class="material-symbols-outlined text-sm text-amber-500">handshake</span>
                                                Promesa
                                            </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ── Pestaña 2: Promesas de Pago Activas ─────────────────────────── --}}
        <div x-show="activeTab === 'promises'" class="space-y-6">
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700 bg-amber-50/20 dark:bg-amber-500/5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-amber-500">handshake</span>
                        <div>
                            <h3 class="text-sm font-black text-amber-900 dark:text-amber-400 uppercase tracking-wider">Control de Promesas de Pago</h3>
                            <p class="text-[10px] text-gray-400 leading-tight">Clientes con prórrogas activas. Al cumplirse la fecha límite, se debe exigir el comprobante de pago.</p>
                        </div>
                    </div>
                    {{-- Buscador Local --}}
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" @input="$('#table-promises').DataTable().search($event.target.value).draw()" placeholder="Buscar promesa..."
                            class="h-9 rounded-xl border border-gray-200 bg-white pl-9 pr-4 text-xs font-semibold focus:border-indigo-600 outline-none transition-all dark:border-gray-700 dark:bg-gray-900">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table id="table-promises" class="w-full text-left text-sm display">
                        <thead class="bg-gray-50 dark:bg-gray-900/50 text-[10px] uppercase tracking-widest text-gray-400 font-bold border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-6 py-4">Cliente / Contacto</th>
                                <th class="px-6 py-4">Vehículo</th>
                                <th class="px-6 py-4">Plan / Ciclo</th>
                                <th class="px-6 py-4">Fecha Promesa</th>
                                <th class="px-6 py-4">Monto</th>
                                <th class="px-6 py-4 font-bold">Nota / Comentario</th>
                                <th class="px-6 py-4 text-right no-export">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-750">
                            @foreach ($paymentPromises as $client)
                                @php
                                    $contract = $client->contracts->first();
                                    $plate = $contract?->gpsDevice?->vehicle_plate ?: ($contract?->externalDevice?->vehicle_plate ?: 'N/A');
                                    $plan = $contract?->contractType?->name ?? 'N/A';
                                    $amount = $contract?->amount ?? 0;
                                    $isPast = $client->payment_promise_date?->isPast();
                                    $latestLog = $client->statusHistories()->where('new_status', \App\CrmStatus::PromesaPago->value)->first();
                                @endphp
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-gray-900 dark:text-white text-sm">{{ $client->name }}</div>
                                        @if($client->whatsapp_number)
                                            <a href="https://wa.me/{{ preg_replace('/\D/', '', $client->whatsapp_number) }}" target="_blank"
                                                class="inline-flex items-center gap-1 text-[10px] font-black text-emerald-600 hover:underline mt-1 dark:text-emerald-400 uppercase tracking-widest">
                                                <span class="material-symbols-outlined text-[10px]">chat</span>
                                                {{ $client->whatsapp_number }}
                                            </a>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-xs font-mono font-bold text-gray-800 dark:text-gray-200 border border-gray-200 dark:border-gray-700 px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-900 uppercase">
                                            {{ $plate }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-bold text-gray-700 dark:text-gray-300">
                                        {{ $plan }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-xs font-bold {{ $isPast ? 'text-red-500' : 'text-amber-600' }}">
                                            <span class="hidden">{{ $client->payment_promise_date?->format('Ymd') }}</span>
                                            {{ $client->payment_promise_date?->format('d/m/Y') }}
                                            @if($isPast)
                                                <span class="block text-[9px] font-black uppercase text-red-500">Promesa Vencida</span>
                                            @else
                                                <span class="block text-[9px] font-medium text-gray-400">{{ $client->payment_promise_date?->diffForHumans() }}</span>
                                            @endif
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-gray-900 dark:text-white">
                                        {{ app_setting('currency_symbol', 'L.') }} {{ number_format($amount, 2) }}
                                    </td>
                                    <td class="px-6 py-4 text-xs text-gray-600 dark:text-gray-400 max-w-xs truncate" title="{{ $latestLog?->notes }}">
                                        {{ $latestLog?->notes ?: 'Sin comentarios registrados.' }}
                                    </td>
                                    <td class="px-6 py-4 text-right no-export">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            @if($client->whatsapp_number)
                                                <button type="button" 
                                                    @click="cobrarContrato({{ $client->id }}, '{{ addslashes($client->name) }}', '{{ number_format($amount, 2) }}')"
                                                    class="inline-flex items-center gap-1 rounded-xl border border-emerald-250 bg-emerald-50 px-3 py-1.5 text-[10px] font-black uppercase text-emerald-700 hover:bg-emerald-100 transition-colors dark:border-emerald-555/30 dark:bg-emerald-500/10 dark:text-emerald-400">
                                                    <span class="material-symbols-outlined text-sm font-bold">send</span>
                                                    Cobrar
                                                </button>
                                            @endif
                                            @if($contract)
                                                <button type="button" @click="openPaymentModal({{ $contract->id }}, '{{ addslashes($client->name) }}', '{{ $amount }}')"
                                                    class="inline-flex items-center gap-1 rounded-xl bg-indigo-650 px-3 py-1.5 text-[10px] font-black uppercase text-white shadow hover:bg-indigo-700 transition-colors">
                                                    <span class="material-symbols-outlined text-sm">add_card</span>
                                                    Registrar Pago
                                                </button>
                                            @endif
                                            <button type="button" @click="openPromiseModal({{ $client->id }}, '{{ addslashes($client->name) }}', '{{ $client->payment_promise_date?->format('Y-m-d') }}')"
                                                class="inline-flex items-center gap-1 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-[10px] font-black uppercase text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition-colors">
                                                <span class="material-symbols-outlined text-sm text-amber-500">edit</span>
                                                Modificar
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ── Pestaña 3: Control de Contratos / Servicios ─────────────────── --}}
        <div x-show="activeTab === 'contracts'" class="space-y-6">
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700 bg-blue-50/10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-blue-500">description</span>
                        <div>
                            <h3 class="text-sm font-black text-blue-900 dark:text-blue-400 uppercase tracking-wider">Control de Servicios y Contratos Activos</h3>
                            <p class="text-[10px] text-gray-400 leading-tight">Lista de servicios asignados a los vehículos. Administre estados, renovaciones y suspensiones.</p>
                        </div>
                    </div>
                </div>

                <x-crm.contracts-datatable :contracts="$allContracts" />
            </div>
        </div>

        {{-- ── Pestaña 4: Historial de Pagos ──────────────────────────────── --}}
        <div x-show="activeTab === 'payments'" class="space-y-6">
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700 bg-purple-50/10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-purple-500">history</span>
                        <div>
                            <h3 class="text-sm font-black text-purple-900 dark:text-purple-400 uppercase tracking-wider">Historial de Cobros y Pagos Procesados</h3>
                            <p class="text-[10px] text-gray-400 leading-tight">Lista cronológica de mensualidades recaudadas y verificadas.</p>
                        </div>
                    </div>
                    {{-- Buscador Local --}}
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" @input="$('#table-payments').DataTable().search($event.target.value).draw()" placeholder="Buscar pago..."
                            class="h-9 rounded-xl border border-gray-200 bg-white pl-9 pr-4 text-xs font-semibold focus:border-indigo-600 outline-none transition-all dark:border-gray-700 dark:bg-gray-900">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table id="table-payments" class="w-full text-left text-sm display">
                        <thead class="bg-gray-50 dark:bg-gray-900/50 text-[10px] uppercase tracking-widest text-gray-400 font-bold border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-6 py-4">Fecha Pago</th>
                                <th class="px-6 py-4">Cliente</th>
                                <th class="px-6 py-4">Mensualidad / Período</th>
                                <th class="px-6 py-4">Monto Cobrado</th>
                                <th class="px-6 py-4">Método</th>
                                <th class="px-6 py-4">N° Factura</th>
                                <th class="px-6 py-4">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-750">
                            @foreach ($allPayments as $payment)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/20 transition-colors">
                                    <td class="px-6 py-4 text-xs font-bold text-gray-600 dark:text-gray-400">
                                        <span class="hidden">{{ $payment->payment_date ? $payment->payment_date->format('Ymd') : $payment->created_at->format('Ymd') }}</span>
                                        {{ $payment->payment_date ? $payment->payment_date->format('d/m/Y') : $payment->created_at->format('d/m/Y') }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold">
                                        {{ $payment->client->name }}
                                    </td>
                                    <td class="px-6 py-4 text-xs font-medium text-gray-700 dark:text-gray-300">
                                        <div class="font-bold text-gray-800 dark:text-gray-200">{{ $payment->period }}</div>
                                        @if ($payment->notes)
                                            <div class="mt-1 flex items-start gap-1 text-[11px] text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800 p-1.5 rounded border border-gray-150 dark:border-gray-700">
                                                <span class="material-symbols-outlined text-xs text-amber-500 shrink-0 mt-0.5">sticky_note_2</span>
                                                <span class="break-words">{{ $payment->notes }}</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 font-black text-emerald-650 dark:text-emerald-450">
                                        {{ app_setting('currency_symbol', 'L.') }} {{ number_format($payment->amount, 2) }}
                                    </td>
                                    <td class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-gray-500">
                                        {{ $payment->payment_method }}
                                    </td>
                                    <td class="px-6 py-4 text-xs font-mono font-bold text-gray-700 dark:text-gray-300">
                                        {{ $payment->invoice_number ?: 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($payment->status === 'validated')
                                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[9px] font-black uppercase text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400">Validado</span>
                                        @elseif ($payment->status === 'rejected')
                                            <span class="inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-[9px] font-black uppercase text-red-800 dark:bg-red-500/20 dark:text-emerald-400">Rechazado</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[9px] font-black uppercase text-amber-800 dark:bg-amber-500/20 dark:text-amber-400">Pendiente</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ── Pestaña 5: Clientes y Plataformas ───────────────────────────── --}}
        <div x-show="activeTab === 'clients'" class="space-y-6">
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                
                {{-- Filtros y Buscador --}}
                <div class="p-5 border-b border-gray-100 dark:border-gray-700 bg-gray-50/20 dark:bg-gray-900/10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <form action="{{ route('crm.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
                        {{-- Filtro de Estado CRM --}}
                        <select name="crm_status"
                            class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                            <option value="">Todos los Estados</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" {{ request('crm_status') === $status->value ? 'selected' : '' }}>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Filtro de Técnico --}}
                        <select name="referred_by"
                            class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                            <option value="">Todos los Técnicos</option>
                            @foreach ($technicians as $tech)
                                <option value="{{ $tech->id }}" {{ request('referred_by') == $tech->id ? 'selected' : '' }}>
                                    {{ $tech->name }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit"
                            class="rounded-xl bg-indigo-650 px-4 py-2 text-xs font-black uppercase tracking-widest text-white shadow hover:bg-indigo-700 transition-all">
                            Filtrar Base
                        </button>
                        @if (request()->hasAny(['crm_status', 'referred_by']))
                            <a href="{{ route('crm.index') }}"
                                class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-black uppercase tracking-widest text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 transition-all">
                                Limpiar
                            </a>
                        @endif
                    </form>

                    {{-- Buscador Local instantáneo del DOM --}}
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" @input="$('#table-clients').DataTable().search($event.target.value).draw()" placeholder="Buscar cliente..."
                            class="h-9 rounded-xl border border-gray-200 bg-white pl-9 pr-4 text-xs font-semibold focus:border-indigo-600 outline-none transition-all dark:border-gray-700 dark:bg-gray-900">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table id="table-clients" class="w-full text-left text-sm display">
                        <thead class="bg-gray-50 dark:bg-gray-900/50 text-[10px] uppercase tracking-widest text-gray-400 font-bold border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-4 py-2.5 whitespace-nowrap">Cliente / Contacto</th>
                                <th class="px-4 py-2.5 whitespace-nowrap">Tipo</th>
                                <th class="px-4 py-2.5 whitespace-nowrap">Vehículo / Plan</th>
                                <th class="px-4 py-2.5 whitespace-nowrap">Credenciales GPS</th>
                                <th class="px-4 py-2.5 whitespace-nowrap">Estado CRM</th>
                                <th class="px-4 py-2.5 whitespace-nowrap text-right no-export">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-750">
                            @foreach ($clients as $client)
                                @php 
                                    $st = $client->crm_status; 
                                    $firstContract = $client->contracts->first();
                                    $planName = $firstContract?->contractType?->name ?? 'Sin Plan';
                                    $plate = $firstContract?->gpsDevice?->vehicle_plate ?? ($firstContract?->externalDevice?->vehicle_plate ?? 'Sin Placa');
                                @endphp
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        <div class="font-black text-gray-900 dark:text-white text-sm leading-tight">{{ $client->name }}</div>
                                        <div class="text-xs text-gray-450 mt-0.5">{{ $client->email }}</div>
                                        <div class="flex items-center gap-2 mt-0.5">
                                            @if ($client->whatsapp_number)
                                                <span class="hidden">{{ preg_replace('/\D/', '', $client->whatsapp_number) }}</span>
                                                <a href="https://wa.me/{{ preg_replace('/\D/', '', $client->whatsapp_number) }}" target="_blank"
                                                    class="inline-flex items-center gap-1 text-[10px] font-black text-emerald-600 hover:text-emerald-700 transition-colors dark:text-emerald-400 uppercase tracking-widest">
                                                    <span class="material-symbols-outlined text-[10px]">chat</span>
                                                    {{ $client->whatsapp_number }}
                                                </a>
                                            @else
                                                <span class="text-[9px] text-gray-400 italic font-bold uppercase tracking-wider">Sin WhatsApp</span>
                                            @endif
                                            
                                            @if($client->referrer)
                                                <span class="text-gray-300 dark:text-gray-600">•</span>
                                                <div class="inline-flex items-center gap-1 text-[9px] bg-indigo-50 text-indigo-700 px-1.5 py-0.5 rounded-md font-bold uppercase tracking-wider dark:bg-indigo-500/10 dark:text-indigo-400" title="Técnico Referidor">
                                                    <span class="material-symbols-outlined text-[10px]">engineering</span>
                                                    {{ $client->referrer->name }}
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        @if(strtolower($client->client_type) === 'empresarial')
                                            <span class="inline-flex items-center gap-1 rounded-lg bg-blue-50 px-2 py-1 text-[10px] font-black uppercase tracking-widest text-blue-700 dark:bg-blue-500/10 dark:text-blue-400 border border-blue-200/50 dark:border-blue-500/20 shadow-3xs w-fit">
                                                <span class="material-symbols-outlined text-[13px]">domain</span>
                                                Empresarial
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2 py-1 text-[10px] font-black uppercase tracking-widest text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400 border border-emerald-200/50 dark:border-emerald-500/20 shadow-3xs w-fit">
                                                <span class="material-symbols-outlined text-[13px]">person</span>
                                                Personal
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        <div class="flex flex-col gap-0.5">
                                            <div class="inline-flex items-center gap-1.5 rounded-lg bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-xs font-mono font-bold text-gray-800 dark:text-gray-200 border border-gray-200 dark:border-gray-600 shadow-3xs w-fit">
                                                <span class="material-symbols-outlined text-[13px] text-gray-400">directions_car</span>
                                                {{ $plate }}
                                            </div>
                                            <div class="text-[11px] text-gray-650 dark:text-gray-400 font-bold uppercase tracking-wide">
                                                {{ $planName }}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        @if($client->platform_username)
                                            <div class="space-y-1">
                                                <div class="flex items-center gap-1 text-xs">
                                                    <span class="text-gray-400 font-bold uppercase tracking-wider text-[8px] w-3">U:</span>
                                                    <span class="font-mono font-bold text-gray-700 dark:text-gray-300">{{ $client->platform_username }}</span>
                                                    <button onclick="copyRawText('{{ $client->platform_username }}')" class="text-gray-400 hover:text-indigo-650 p-0.5 transition-colors" title="Copiar Usuario">
                                                        <span class="material-symbols-outlined text-xs">content_copy</span>
                                                    </button>
                                                </div>
                                                <div class="flex items-center gap-1 text-xs">
                                                    <span class="text-gray-400 font-bold uppercase tracking-wider text-[8px] w-3">P:</span>
                                                    <span class="font-mono font-bold text-gray-700 dark:text-gray-300">{{ $client->platform_password }}</span>
                                                    <button onclick="copyRawText('{{ $client->platform_password }}')" class="text-gray-400 hover:text-indigo-655 p-0.5 transition-colors" title="Copiar Contraseña">
                                                        <span class="material-symbols-outlined text-xs">content_copy</span>
                                                    </button>
                                                </div>
                                            </div>
                                        @else
                                            <span class="inline-flex items-center rounded-lg bg-gray-100 dark:bg-gray-800 px-2.5 py-1 text-[9px] font-black uppercase tracking-wider text-gray-400 dark:text-gray-500">
                                                Sin Credenciales
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">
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
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wide {{ $badgeColors[$st->value] ?? '' }}">
                                                {{ $st->label() }}
                                            </span>
                                        @else
                                            <span class="text-xs text-gray-405">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap text-right no-export">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            <a href="{{ route('crm.show', $client) }}"
                                                class="inline-flex items-center gap-1 rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-wide text-indigo-700 hover:bg-indigo-100 transition-colors dark:border-indigo-550/30 dark:bg-indigo-500/10 dark:text-indigo-400"
                                                title="Ver Ficha Detallada">
                                                <span class="material-symbols-outlined text-sm">manage_search</span>
                                                Seguimiento
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ── Pestaña 6: Clientes Cancelados / De Baja ─────────── --}}
        <div x-show="activeTab === 'cancelled'" class="space-y-6" x-cloak>
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700 bg-red-50/10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-red-500">cancel</span>
                        <div>
                            <h3 class="text-sm font-black text-red-900 dark:text-red-400 uppercase tracking-wider">Clientes de Baja</h3>
                            <p class="text-[10px] text-gray-400 leading-tight">Listado de contratos y servicios que han sido cancelados o dados de baja.</p>
                        </div>
                    </div>
                    {{-- Buscador Local --}}
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" @input="$('#table-cancelled').DataTable().search($event.target.value).draw()" placeholder="Buscar cliente dado de baja..."
                            class="h-9 rounded-xl border border-gray-200 bg-white pl-9 pr-4 text-xs font-semibold focus:border-red-500 outline-none transition-all dark:border-gray-700 dark:bg-gray-900">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table id="table-cancelled" class="w-full text-left text-sm display">
                        <thead class="bg-gray-50 dark:bg-gray-900/50 text-[10px] uppercase tracking-widest text-gray-400 font-bold border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-6 py-4">Cliente / Contacto</th>
                                <th class="px-6 py-4">Vehículo / Placa</th>
                                <th class="px-6 py-4">Plan Cancelado</th>
                                <th class="px-6 py-4 text-right no-export">Seguimiento</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-750">
                            @foreach ($cancelledContracts as $contract)
                                <tr class="hover:bg-red-50/30 dark:hover:bg-red-900/10 transition-colors opacity-75 hover:opacity-100">
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-gray-900 dark:text-white text-sm">{{ $contract->client->name }}</div>
                                        <div class="text-xs text-gray-400 mt-1 flex items-center gap-1.5">
                                            @if ($contract->client->whatsapp_number)
                                                <span class="inline-flex items-center gap-1 text-[10px] font-black text-gray-500 uppercase tracking-widest">
                                                    <span class="material-symbols-outlined text-[10px]">call</span>
                                                    {{ $contract->client->whatsapp_number }}
                                                </span>
                                            @else
                                                <span class="text-[9px] text-gray-400 italic">Sin Contacto</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="inline-flex items-center gap-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 px-2.5 py-0.5 text-xs font-mono font-bold text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700">
                                            <span class="material-symbols-outlined text-[14px]">directions_car</span>
                                            {{ $contract->gpsDevice?->vehicle_plate ?: ($contract->externalDevice?->vehicle_plate ?: 'Sin Placa') }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-xs text-gray-600 dark:text-gray-400">{{ $contract->contractType->name }}</div>
                                        <div class="text-[9px] font-bold text-red-400 uppercase mt-0.5 flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[10px]">block</span>
                                            Dado de Baja
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right no-export">
                                        <a href="{{ route('crm.show', $contract->client) }}"
                                            class="inline-flex items-center gap-1 rounded-xl border border-gray-200 bg-gray-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-wide text-gray-700 hover:bg-gray-100 transition-colors dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700"
                                            title="Ver Ficha Detallada">
                                            <span class="material-symbols-outlined text-sm">history</span>
                                            Ver Historial
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ── Modales Basados en Alpine.js ─────────────────────────────── --}}

        <!-- Modal 1: Registrar Pago de Contrato -->
        <div x-show="showPaymentModal" 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-950/60 backdrop-blur-sm transition-all"
            x-transition x-cloak>
            <div @click.away="showPaymentModal = false" 
                class="w-full max-w-lg rounded-3xl bg-white border border-gray-250 p-6 shadow-2xl dark:border-gray-700 dark:bg-gray-800 animate-scaleUp">
                
                <div class="flex items-center justify-between mb-5 pb-3 border-b border-gray-150 dark:border-gray-700">
                    <div class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-indigo-650 dark:text-indigo-400 font-bold">add_card</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-wider">Registrar Pago Directo</h3>
                    </div>
                    <button type="button" @click="showPaymentModal = false" class="text-gray-400 hover:text-gray-655">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form :action="'/crm/contratos/' + paymentContractId + '/payment'" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <p class="text-xs text-gray-500 mb-1">Cliente:</p>
                        <p class="text-sm font-black text-gray-905 dark:text-white" x-text="paymentClientName"></p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Monto del Pago (L.)</label>
                            <input type="number" name="amount" x-model="paymentAmount" required step="0.01" min="0"
                                class="w-full rounded-xl border border-gray-250 bg-gray-50/50 px-3 py-2.5 text-sm font-bold text-gray-900 dark:text-white dark:bg-gray-900 focus:border-indigo-600">
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Período / Mensualidad</label>
                            <input type="text" name="period" x-model="paymentPeriod" required
                                class="w-full rounded-xl border border-gray-250 bg-gray-50/50 px-3 py-2.5 text-sm font-semibold text-gray-900 dark:text-white dark:bg-gray-900 focus:border-indigo-600">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Método de Pago</label>
                            <select name="payment_method"
                                class="w-full rounded-xl border border-gray-250 bg-white px-3 py-2.5 text-sm font-semibold text-gray-900 dark:text-white dark:bg-gray-900 focus:border-indigo-600">
                                <option value="transferencia">Transferencia Bancaria</option>
                                <option value="efectivo">Efectivo</option>
                                <option value="tarjeta">Tarjeta de Crédito/Débito</option>
                                <option value="deposito">Depósito</option>
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-400">N° Factura (Opcional)</label>
                            <input type="text" name="invoice_number" placeholder="000-001-01-xxxx"
                                class="w-full rounded-xl border border-gray-250 bg-gray-50/50 px-3 py-2.5 text-sm font-semibold text-gray-900 dark:text-white dark:bg-gray-900 focus:border-indigo-600">
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Notas / Observaciones del Pago</label>
                        <textarea name="notes" rows="2" placeholder="Observaciones sobre el pago, número de depósito, banco, etc."
                            class="w-full rounded-xl border border-gray-250 bg-gray-50/50 p-2.5 text-xs text-gray-900 dark:text-white dark:bg-gray-900 focus:border-indigo-600 outline-none"></textarea>
                    </div>

                    <div class="space-y-3" x-data="{ separateInvoice: false }">
                        <div class="space-y-1.5">
                            <label class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Foto / Comprobante de Pago o Factura</label>
                            <input type="file" name="voucher" accept="image/*,application/pdf"
                                class="w-full text-xs text-gray-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            <p class="text-[10px] text-gray-400">Sube el comprobante bancario o foto/PDF de la factura.</p>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Factura Independiente</label>
                                <label class="text-[10px] text-indigo-600 dark:text-indigo-400 cursor-pointer flex items-center gap-1 font-semibold">
                                    <input type="checkbox" x-model="separateInvoice" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                    <span>¿Archivo por separado?</span>
                                </label>
                            </div>
                            <div x-show="separateInvoice" x-transition>
                                <input type="file" name="invoice_file" accept="image/*,application/pdf"
                                    class="w-full text-xs text-gray-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            </div>
                            <div x-show="!separateInvoice" class="flex items-center gap-2 text-[10px] text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800/40 p-2 rounded-lg border border-dashed border-gray-200 dark:border-gray-700">
                                <span class="material-symbols-outlined text-xs text-indigo-500">check_circle</span>
                                <span>Se usará el mismo comprobante/foto adjunto como respaldo.</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-gray-150 dark:border-gray-700 flex justify-end gap-2.5">
                        <button type="button" @click="showPaymentModal = false"
                            class="px-4 py-2 text-xs font-black uppercase tracking-widest text-gray-650 hover:bg-gray-100 rounded-xl transition-all">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="px-5 py-2 rounded-xl bg-indigo-650 hover:bg-indigo-700 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-indigo-500/10">
                            Registrar Pago
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal 2: Registrar / Modificar Promesa de Pago -->
        <div x-show="showPromiseModal" 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-950/60 backdrop-blur-sm transition-all"
            x-transition x-cloak>
            <div @click.away="showPromiseModal = false" 
                class="w-full max-w-md rounded-3xl bg-white border border-gray-250 p-6 shadow-2xl dark:border-gray-700 dark:bg-gray-800 animate-scaleUp">
                
                <div class="flex items-center justify-between mb-5 pb-3 border-b border-gray-150 dark:border-gray-700">
                    <div class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-amber-500 font-bold">handshake</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-wider">Pactar Promesa de Pago</h3>
                    </div>
                    <button type="button" @click="showPromiseModal = false" class="text-gray-400 hover:text-gray-655">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form :action="'/crm/' + promiseClientId + '/status'" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="crm_status" value="promesa_pago">
                    <input type="hidden" name="redirect_to_dashboard" value="1">
                    
                    <div>
                        <p class="text-xs text-gray-500 mb-1">Cliente:</p>
                        <p class="text-sm font-black text-gray-905 dark:text-white" x-text="promiseClientName"></p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Fecha Límite Comprometida</label>
                        <input type="date" name="payment_promise_date" x-model="promiseDate" required
                            class="w-full rounded-xl border border-gray-250 bg-gray-50/50 px-3 py-2.5 text-sm font-bold text-gray-900 dark:text-white dark:bg-gray-900 focus:border-amber-500 focus:ring-amber-500/10">
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Observación / Acuerdo</label>
                        <textarea name="notes" x-model="promiseNotes" rows="3" required placeholder="Escribir la razón de la prórroga o los detalles acordados..."
                            class="w-full rounded-xl border border-gray-250 bg-gray-50/50 px-3 py-2.5 text-sm font-medium text-gray-900 dark:text-white dark:bg-gray-900 focus:border-amber-500 focus:ring-amber-500/10 resize-none"></textarea>
                    </div>

                    <div class="pt-3 border-t border-gray-150 dark:border-gray-700 flex justify-end gap-2.5">
                        <button type="button" @click="showPromiseModal = false"
                            class="px-4 py-2 text-xs font-black uppercase tracking-widest text-gray-650 hover:bg-gray-100 rounded-xl transition-all">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-amber-500/10">
                            Guardar Promesa
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function copyRawText(text) {
            navigator.clipboard.writeText(text).then(() => {
                Swal.fire({
                    title: '¡Copiado!',
                    text: 'Copiado al portapapeles: ' + text,
                    icon: 'success',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 1500,
                    timerProgressBar: true
                });
            });
        }

        function cobrarContrato(clientId, clientName, amount) {
            Swal.fire({
                title: '¿Enviar recordatorio por WhatsApp?',
                html: `Se enviará un mensaje de recordatorio de cobro por WhatsApp a:<br><b>${clientName}</b> por un monto de <b>L. ${amount}</b>.`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sí, enviar ahora',
                cancelButtonText: 'Cancelar',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return fetch(`/crm/${clientId}/send-payment-notification`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        }
                    })
                    .then(response => {
                        if (!response.ok) {
                            return response.json().then(err => { 
                                throw new Error(err.message || 'Error en el envío del mensaje');
                            });
                        }
                        return response.json();
                    })
                    .catch(error => {
                        Swal.showValidationMessage(`Fallo: ${error.message}`);
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    Swal.fire({
                        title: '¡Enviado!',
                        text: result.value.message || 'El cobro y recordatorio ha sido enviado con éxito.',
                        icon: 'success',
                        timer: 3500,
                        showConfirmButton: false
                    });
                }
            });
        }

        function crmDashboard() {
            return {
                activeTab: 'alerts',

                init() {
                    this.$watch('activeTab', () => {
                        setTimeout(() => {
                            if (typeof $ !== 'undefined' && $.fn.dataTable) {
                                $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust().responsive.recalc();
                            }
                        }, 50);
                    });
                },

                // Modal Pago
                showPaymentModal: false,
                paymentContractId: '',
                paymentClientName: '',
                paymentAmount: '',
                paymentPeriod: '',

                // Modal Promesa
                showPromiseModal: false,
                promiseClientId: '',
                promiseClientName: '',
                promiseDate: '',
                promiseNotes: '',

                openPaymentModal(contractId, clientName, amount) {
                    this.paymentContractId = contractId;
                    this.paymentClientName = clientName;
                    this.paymentAmount = amount;
                    // Auto-rellenar periodo con mes/año actual
                    const now = new Date();
                    const month = String(now.getMonth() + 1).padStart(2, '0');
                    const year = now.getFullYear();
                    this.paymentPeriod = `Mensualidad ${month}/${year}`;
                    this.showPaymentModal = true;
                },

                openPromiseModal(clientId, clientName, currentDate) {
                    this.promiseClientId = clientId;
                    this.promiseClientName = clientName;
                    this.promiseDate = currentDate || '';
                    this.promiseNotes = '';
                    this.showPromiseModal = true;
                }
            };
        }

        $(document).ready(function() {
            // Configurar botones de exportación DataTable globales
            const exportFormatter = window.getExportFormatter ? window.getExportFormatter() : null;
            const commonButtons = [
                { extend: 'csv', text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV', className: 'inline-flex items-center px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs font-bold text-gray-700 hover:bg-gray-50 transition-all shadow-sm dark:bg-gray-800 dark:border-gray-750 dark:text-gray-300', exportOptions: { columns: ':visible:not(.no-export)', format: exportFormatter } },
                { extend: 'excel', text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel', className: 'inline-flex items-center px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs font-bold text-gray-700 hover:bg-gray-50 transition-all shadow-sm dark:bg-gray-800 dark:border-gray-750 dark:text-gray-300', exportOptions: { columns: ':visible:not(.no-export)', format: exportFormatter } },
                { extend: 'pdf', text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF', className: 'inline-flex items-center px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs font-bold text-gray-700 hover:bg-gray-50 transition-all shadow-sm dark:bg-gray-800 dark:border-gray-750 dark:text-gray-300', orientation: 'landscape', exportOptions: { columns: ':visible:not(.no-export)', format: exportFormatter } },
                { extend: 'print', text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir', className: 'inline-flex items-center px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs font-bold text-gray-700 hover:bg-gray-50 transition-all shadow-sm dark:bg-gray-800 dark:border-gray-750 dark:text-gray-300', exportOptions: { columns: ':visible:not(.no-export)', format: exportFormatter } }
            ];

            const datatableConfig = (emptyMsg = 'No hay datos') => ({
                disableAutoIndex: true,
                buttons: commonButtons,
                pageLength: 25,
                scrollX: false,
                scrollY: '', // Disable DataTables split-header scrolling globally to fix misalignment
                responsive: false,
                language: {
                    emptyTable: `<div class="flex flex-col items-center gap-2 py-8">
                                    <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600">info</span>
                                    <p class="font-bold text-gray-400 dark:text-gray-500 uppercase tracking-tighter">${emptyMsg}</p>
                                 </div>`
                }
            });

            if (typeof window.initTailwindDataTable === 'function') {
                window.initTailwindDataTable('#table-alerts', datatableConfig('¡Al dí!a No se registran alertas de cobro o vencimientos'));
                window.initTailwindDataTable('#table-promises', datatableConfig('No hay promesas de pago activas en el sistema actualmente'));
                window.initTailwindDataTable('#table-payments', datatableConfig('No se registran pagos procesados en el historial'));
                window.initTailwindDataTable('#table-clients', datatableConfig('No se encontraron clientes'));
                window.initTailwindDataTable('#table-cancelled', datatableConfig('No hay clientes dados de baja en el sistema'));

                window.initTailwindDataTable('#table-contracts', datatableConfig('No se encontraron contratos activos'));
            }
        });
    </script>
@endpush
