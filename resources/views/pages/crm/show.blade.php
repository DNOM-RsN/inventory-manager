@extends('layouts.app')

@section('content')
    @php
        $allContracts = $client->contracts()->latest()->get();
    @endphp
    <div class="space-y-8 animate-fadeIn" x-data="{ 
        showPaymentModal: 0, 
        hasInvoice: false, 
        selectedContract: {{ $allContracts->first()->id ?? 0 }},
        contractCodes: {{ Js::from($allContracts->pluck('platform_code', 'id')) }}
    }">

        {{-- ── Encabezado Premium ────────────────────────────────────────────── --}}
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <div
                    class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-600 text-white shadow-lg shadow-brand-500/20">
                    <span class="material-symbols-outlined text-2xl">account_circle</span>
                </div>
                <div>
                    <x-common.page-breadcrumb pageTitle="Gestión CRM: {{ $client->name }}" />
                    <div class="flex items-center gap-3 mt-1">
                        <span
                            class="flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest text-emerald-600 dark:text-emerald-400">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                                <path
                                    d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
                            </svg>
                            {{ $client->whatsapp_number ?? 'Sin WhatsApp' }}
                        </span>
                        <span class="h-1 w-1 rounded-full bg-gray-300 dark:bg-gray-700"></span>
                        <span class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                            ID #{{ str_pad($client->id, 5, '0', STR_PAD_LEFT) }}
                        </span>
                    </div>
                </div>
            </div>
            <a href="{{ route('crm.index') }}"
                class="group inline-flex items-center gap-2 rounded-xl bg-white border border-gray-200 px-4 py-2.5 text-xs font-bold text-gray-500 hover:text-brand-600 transition-all shadow-sm dark:bg-gray-900 dark:border-gray-800 dark:text-gray-400">
                <span
                    class="material-symbols-outlined text-base transition-transform group-hover:-translate-x-1">arrow_back</span>
                Tablero CRM
            </a>
        </div>

        @if (session('success'))
            <div
                class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4 backdrop-blur-sm dark:border-emerald-500/30 dark:bg-emerald-500/10 animate-fadeIn">
                <div class="flex items-center gap-3 text-emerald-900 dark:text-emerald-100">
                    <span class="material-symbols-outlined">check_circle</span>
                    <p class="text-sm font-bold">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-8 items-start">

            {{-- ── Columna Izquierda: Información y Estado ──────────────────── --}}
            <div class="xl:col-span-1 space-y-8">

                <x-common.component-card title="Información del Cliente" desc="Datos de contacto y comerciales.">
                    <div class="space-y-6">
                        @php
                            $st = $client->crm_status;
                            $badgeColors = [
                                'prospecto' => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
                                'promesa_pago' =>
                                    'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400',
                                'pago_pendiente' => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400',
                                'comprobante_recibido' =>
                                    'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-400',
                                'proceso_creacion' =>
                                    'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/20 dark:text-indigo-400',
                                'entregado' =>
                                    'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400',
                                'seguimiento_postventa' =>
                                    'bg-teal-100 text-teal-800 dark:bg-teal-500/20 dark:text-teal-400',
                                'no_interesado' => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-400',
                            ];
                        @endphp

                        <div
                            class="flex items-center justify-between p-3 rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800">
                            <span class="text-[10px] font-black uppercase tracking-widest text-gray-400">Estado
                                Actual</span>
                            @if ($st)
                                <span
                                    class="inline-flex items-center rounded-lg px-3 py-1.5 text-[10px] font-black uppercase tracking-wider shadow-sm {{ $badgeColors[$st->value] ?? '' }}">
                                    {{ $st->label() }}
                                </span>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 gap-5">
                            @foreach (['name' => ['label' => 'Nombre Completo', 'icon' => 'badge'], 'email' => ['label' => 'Correo Electrónico', 'icon' => 'mail'], 'phone' => ['label' => 'Teléfono Llamadas', 'icon' => 'call'], 'tax_id' => ['label' => 'RTN / ID Fiscal', 'icon' => 'description']] as $field => $meta)
                                @if ($client->{$field})
                                    <div class="flex items-start gap-4">
                                        <div
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-400">
                                            <span class="material-symbols-outlined text-lg">{{ $meta['icon'] }}</span>
                                        </div>
                                        <div class="overflow-hidden">
                                            <p class="text-[9px] font-black uppercase tracking-widest text-gray-400 mb-0.5">
                                                {{ $meta['label'] }}</p>
                                            <p class="text-sm font-bold text-gray-800 dark:text-gray-200 truncate">
                                                {{ $client->{$field} }}</p>
                                        </div>
                                    </div>
                                @endif
                            @endforeach

                            @if ($client->referrer)
                                <div
                                    class="flex items-start gap-4 p-3 rounded-xl bg-indigo-50/50 dark:bg-indigo-500/5 border border-indigo-100/50 dark:border-indigo-500/20">
                                    <div
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-500 text-white shadow-sm">
                                        <span class="material-symbols-outlined text-lg">engineering</span>
                                    </div>
                                    <div>
                                        <p class="text-[9px] font-black uppercase tracking-widest text-indigo-400 mb-0.5">
                                            Técnico Referidor</p>
                                        <p class="text-sm font-black text-indigo-900 dark:text-indigo-100">
                                            {{ $client->referrer->name }}</p>
                                    </div>
                                </div>
                            @endif
                        </div>

                        @if ($client->payment_promise_date)
                            <div
                                class="mt-4 p-4 rounded-xl bg-amber-50 border border-amber-100 dark:bg-amber-500/5 dark:border-amber-500/20 animate-pulse">
                                <div class="flex items-center gap-3">
                                    <span class="material-symbols-outlined text-amber-500">event_upcoming</span>
                                    <div>
                                        <p
                                            class="text-[10px] font-black uppercase tracking-widest text-amber-700 dark:text-amber-400">
                                            Promesa de Pago</p>
                                        <p
                                            class="text-sm font-black {{ $client->payment_promise_date->isPast() ? 'text-red-500' : 'text-amber-900 dark:text-amber-100' }}">
                                            {{ $client->payment_promise_date->format('d/m/Y') }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @foreach ($allContracts as $latestContract)
                            <div @click="selectedContract = {{ $latestContract->id }}"
                                class="mt-4 p-4 rounded-xl border cursor-pointer transition-all"
                                :class="selectedContract === {{ $latestContract->id }} ?
                                    'bg-indigo-50 border-indigo-200 dark:bg-indigo-900/20 dark:border-indigo-800 ring-2 ring-indigo-500/50' :
                                    'bg-gray-50 border-gray-150 dark:bg-gray-900/30 dark:border-gray-800 hover:border-indigo-300'">
                                <div
                                    class="flex items-center justify-between mb-3 pb-2 border-b border-gray-150 dark:border-gray-800">
                                    <span
                                        class="text-[10px] font-black uppercase tracking-widest text-gray-400">Contrato</span>
                                    @php
                                        $badgeColors = [
                                            'active' =>
                                                'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400',
                                            'suspended' =>
                                                'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400',
                                            'cancelled' =>
                                                'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400',
                                        ];
                                        $labels = [
                                            'active' => 'Activo',
                                            'suspended' => 'Suspendido',
                                            'cancelled' => 'Cancelado',
                                        ];
                                    @endphp
                                    <span
                                        class="inline-flex items-center rounded px-2 py-0.5 text-[9px] font-black uppercase tracking-wider {{ $badgeColors[$latestContract->status] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $labels[$latestContract->status] ?? $latestContract->status }}
                                    </span>
                                </div>
                                <div class="space-y-2 text-xs">
                                    <div class="flex justify-between">
                                        <span class="text-gray-400 font-bold">Plan:</span>
                                        <span
                                            class="font-bold text-gray-700 dark:text-gray-300">{{ $latestContract->contractType?->name ?: 'N/A' }}</span>
                                    </div>
                                    @if ($latestContract->gpsDevice)
                                        <div class="flex justify-between">
                                            <span class="text-gray-400 font-bold">Placa:</span>
                                            <span
                                                class="font-bold text-indigo-600 dark:text-indigo-400">{{ $latestContract->gpsDevice->vehicle_plate ?: 'N/A' }}</span>
                                        </div>
                                        @if ($latestContract->gpsDevice->vehicle_alias)
                                            <div class="flex justify-between">
                                                <span class="text-gray-400 font-bold">Alias:</span>
                                                <span
                                                    class="font-bold text-indigo-700 dark:text-indigo-300">{{ $latestContract->gpsDevice->vehicle_alias }}</span>
                                            </div>
                                        @endif
                                        <div class="flex justify-between">
                                            <span class="text-gray-400 font-bold">Vehículo:</span>
                                            <span
                                                class="font-bold text-gray-700 dark:text-gray-300">{{ $latestContract->gpsDevice->vehicle_model ?: 'N/A' }}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-400 font-bold">Chasis / VIN:</span>
                                            <span
                                                class="font-bold font-mono text-gray-700 dark:text-gray-200 uppercase">{{ $latestContract->vehicle_vin ?: 'No registrado' }}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-400 font-bold">IMEI (Stock):</span>
                                            <span
                                                class="font-bold text-gray-500 font-mono text-[10px]">{{ $latestContract->gpsDevice->imei }}</span>
                                        </div>
                                    @elseif ($latestContract->externalDevice)
                                        <div class="flex justify-between">
                                            <span class="text-gray-400 font-bold">Placa:</span>
                                            <span
                                                class="font-bold text-indigo-600 dark:text-indigo-400">{{ $latestContract->externalDevice->vehicle_plate ?: 'N/A' }}</span>
                                        </div>
                                        @if ($latestContract->externalDevice->vehicle_alias)
                                            <div class="flex justify-between">
                                                <span class="text-gray-400 font-bold">Alias:</span>
                                                <span
                                                    class="font-bold text-indigo-700 dark:text-indigo-300">{{ $latestContract->externalDevice->vehicle_alias }}</span>
                                            </div>
                                        @endif
                                        <div class="flex justify-between">
                                            <span class="text-gray-400 font-bold">Vehículo:</span>
                                            <span
                                                class="font-bold text-gray-700 dark:text-gray-300">{{ $latestContract->externalDevice->vehicle_model ?: 'N/A' }}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-400 font-bold">Chasis / VIN:</span>
                                            <span
                                                class="font-bold font-mono text-gray-700 dark:text-gray-200 uppercase">{{ $latestContract->vehicle_vin ?: 'No registrado' }}</span>
                                        </div>
                                        @if ($latestContract->externalDevice->gps_imei)
                                            <div class="flex justify-between">
                                                <span class="text-gray-400 font-bold">IMEI (Ext):</span>
                                                <span
                                                    class="font-bold text-gray-500 font-mono text-[10px]">{{ $latestContract->externalDevice->gps_imei }}</span>
                                            </div>
                                        @endif
                                        @if ($latestContract->externalDevice->sim_iccid)
                                            <div class="flex justify-between">
                                                <span class="text-gray-400 font-bold">SIM ICCID:</span>
                                                <span
                                                    class="font-bold text-gray-500 font-mono text-[10px]">{{ $latestContract->externalDevice->sim_iccid }}</span>
                                            </div>
                                        @endif
                                    @elseif ($latestContract->vehicle_vin)
                                        <div class="flex justify-between">
                                            <span class="text-gray-400 font-bold">Chasis / VIN:</span>
                                            <span
                                                class="font-bold font-mono text-gray-700 dark:text-gray-200 uppercase">{{ $latestContract->vehicle_vin }}</span>
                                        </div>
                                    @endif
                                    <div class="flex justify-between items-center bg-gray-100 dark:bg-gray-800/50 p-2 rounded-lg mt-2 mb-2 border border-gray-200 dark:border-gray-700">
                                        <span class="text-gray-500 font-bold uppercase text-[9px] tracking-widest">Código de Dispositivo:</span>
                                        <span class="font-bold text-indigo-600 dark:text-indigo-400 font-mono tracking-widest">{{ $latestContract->platform_code ?: 'Sin Asignar' }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-400 font-bold">Total Plan:</span>
                                        <span class="font-bold text-gray-800 dark:text-gray-200 text-right">
                                            {{ app_setting('currency_symbol', 'L.') }} {{ number_format($latestContract->total_plan_amount, 2) }}
                                            @if(($latestContract->contractType?->billing_period_months ?: 1) > 1)
                                                <span class="text-[10px] text-gray-400 font-medium block">
                                                    ({{ app_setting('currency_symbol', 'L.') }} {{ number_format($latestContract->monthly_amount, 2) }}/mes)
                                                </span>
                                            @endif
                                        </span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-400 font-bold">Próximo Cobro:</span>
                                        <span class="font-bold text-gray-800 dark:text-gray-200">
                                            @if ($latestContract->status === 'cancelled')
                                                <span
                                                    class="text-red-400 text-[10px] uppercase tracking-widest">Cancelado</span>
                                            @else
                                                {{ \Carbon\Carbon::parse($latestContract->next_payment_date)->format('d/m/Y') }}
                                            @endif
                                        </span>
                                    </div>
                                    @if ($latestContract->notes)
                                        <div
                                            class="mt-2 p-2 rounded-xl bg-gray-100 dark:bg-gray-800/50 text-[10px] text-gray-500 dark:text-gray-400 whitespace-pre-line border border-gray-200/50 dark:border-gray-800">
                                            {{ str_replace(['\\r\\n', '\\n'], "\n", $latestContract->notes) }}
                                        </div>
                                    @endif
                                </div>
                                <div class="mt-4 pt-3 border-t border-gray-200 dark:border-gray-800 flex flex-col gap-2">
                                    <a href="{{ route('crm.contratos.certificate', $latestContract) }}"
                                        class="w-full flex items-center justify-center gap-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-[10px] font-black uppercase tracking-widest text-sky-700 py-2 transition-all dark:bg-sky-500/10 dark:text-sky-400 dark:hover:bg-sky-500/20">
                                        <span class="material-symbols-outlined text-sm">workspace_premium</span>
                                        Constancia de Servicio GPS
                                    </a>
                                    <a href="{{ route('crm.contratos.renew', $latestContract) }}"
                                        class="w-full flex items-center justify-center gap-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-[10px] font-black uppercase tracking-widest text-emerald-700 py-2 transition-all dark:bg-emerald-500/10 dark:text-emerald-400 dark:hover:bg-emerald-500/20">
                                        <span class="material-symbols-outlined text-sm">autorenew</span>
                                        Renovar / Cambiar Plan
                                    </a>
                                    <a href="{{ route('crm.contratos.edit', $latestContract) }}"
                                        class="w-full flex items-center justify-center gap-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-[10px] font-black uppercase tracking-widest text-indigo-600 py-2 transition-all dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20">
                                        <span class="material-symbols-outlined text-sm">edit</span>
                                        Editar Contrato
                                    </a>
                                    @if ($latestContract->status === 'active')
                                        <form action="{{ route('crm.contratos.cancel', $latestContract) }}" method="POST"
                                            onsubmit="return confirm('¿Está seguro de dar de baja este contrato? Esto liberará el GPS y la SIM y cancelará los cobros pendientes.');"
                                            class="w-full">
                                            @csrf
                                            <button type="submit"
                                                class="w-full flex items-center justify-center gap-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-[10px] font-black uppercase tracking-widest text-red-600 py-2 transition-all dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20">
                                                <span class="material-symbols-outlined text-sm">cancel</span>
                                                Dar de Baja de Servicio
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-common.component-card>

                @if (empty($client->platform_username))
                    <x-common.component-card title="Acciones de Seguimiento" desc="Actualice el estado de la operación.">
                        <form action="{{ route('crm.update-status', $client) }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">Cambiar
                                    Estado</label>
                                <div class="relative group">
                                    <select name="crm_status"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 pr-11 text-sm font-bold text-gray-700 dark:text-white transition-all">
                                        @foreach (\App\CrmStatus::cases() as $status)
                                            <option value="{{ $status->value }}"
                                                {{ $client->crm_status === $status ? 'selected' : '' }}>
                                                {{ $status->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <span
                                        class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600 transition-colors">
                                        <span class="material-symbols-outlined">unfold_more</span>
                                    </span>
                                </div>
                            </div>

                            <div>
                                <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">Nueva
                                    Promesa (Opcional)</label>
                                <input type="date" name="payment_promise_date"
                                    value="{{ $client->payment_promise_date ? $client->payment_promise_date->format('Y-m-d') : '' }}"
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 h-11 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 text-sm font-bold text-gray-700 dark:text-white transition-all">
                            </div>

                            <button type="submit"
                                class="w-full flex items-center justify-center gap-2 rounded-xl bg-brand-600 py-3 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                                <span class="material-symbols-outlined text-lg">sync_alt</span>
                                Actualizar Estado
                            </button>
                        </form>
                    </x-common.component-card>
                @endif
            </div>

            {{-- ── Columna Derecha: Bitácora y Pagos ────────────────────────── --}}
            <div class="xl:col-span-2 space-y-8">

                {{-- ── Credenciales y Accesos Directos ────────────────────────── --}}
                @php
                    // Check if at least one contract is NOT cancelled to show credentials
                    $hasNonCancelledContract = $client->contracts()->where('status', '!=', 'cancelled')->exists();
                @endphp
                @if ($hasNonCancelledContract)
                    <x-common.component-card title="Credenciales de Acceso GPS"
                        desc="Información de plataforma única para el cliente.">
                        <form action="{{ route('crm.update-credentials', $client) }}" method="POST" class="space-y-6">
                            @csrf

                            <!-- Información Global de la Plataforma (Informativo) -->
                            <div
                                class="rounded-2xl bg-gray-50 dark:bg-gray-900/50 p-4 border border-gray-100 dark:border-gray-800 grid grid-cols-2 md:grid-cols-4 gap-4 text-xs">
                                <div>
                                    <span
                                        class="block text-gray-400 font-bold uppercase tracking-wider text-[9px] mb-0.5"><span class="material-symbols-outlined text-[12px] align-middle text-gray-400">corporate_fare</span> Compañía</span>
                                    <span
                                        class="font-bold text-gray-700 dark:text-gray-300">{{ $client->platform_company }}</span>
                                </div>
                                <div>
                                    <span
                                        class="block text-gray-400 font-bold uppercase tracking-wider text-[9px] mb-0.5"><span class="material-symbols-outlined text-[12px] align-middle text-gray-400">language</span> Plataforma</span>
                                    <span
                                        class="font-bold text-gray-700 dark:text-gray-300">{{ $client->platform_url }}</span>
                                </div>
                                <div class="col-span-2 overflow-hidden truncate" title="{{ $client->platform_pc_url }}">
                                    <span
                                        class="block text-gray-400 font-bold uppercase tracking-wider text-[9px] mb-0.5"><span class="material-symbols-outlined text-[12px] align-middle text-gray-400">laptop</span> Enlace PC</span>
                                    <a href="{{ $client->platform_pc_url }}" target="_blank"
                                        class="font-bold text-brand-600 hover:underline flex items-center gap-1">
                                        {{ Str::limit($client->platform_pc_url, 30) }}
                                        <span class="material-symbols-outlined text-[10px]">open_in_new</span>
                                    </a>
                                </div>
                            </div>

                            <input type="hidden" name="contract_id" x-bind:value="selectedContract">

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500"><span class="material-symbols-outlined text-[14px] align-middle text-gray-400">person</span> Usuario</label>
                                    <div class="relative flex items-center">
                                        <input type="text" name="platform_username" id="platform_username"
                                            value="{{ $client->platform_username }}" required
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 h-11 w-full rounded-xl border border-gray-200 bg-transparent pl-4 pr-10 py-2.5 text-sm font-bold text-gray-700 dark:text-white transition-all">
                                        <button type="button" onclick="copyToClipboard('platform_username')"
                                            class="absolute right-2 text-gray-400 hover:text-brand-600 flex items-center h-8 w-8 justify-center rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition-all"
                                            title="Copiar Usuario">
                                            <span class="material-symbols-outlined text-lg">content_copy</span>
                                        </button>
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500"><span class="material-symbols-outlined text-[14px] align-middle text-gray-400">key</span> Contraseña</label>
                                    <div class="relative flex items-center">
                                        <input type="text" name="platform_password" id="platform_password"
                                            value="{{ $client->platform_password }}" required
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 h-11 w-full rounded-xl border border-gray-200 bg-transparent pl-4 pr-10 py-2.5 text-sm font-bold text-gray-700 dark:text-white transition-all font-mono">
                                        <button type="button" onclick="copyToClipboard('platform_password')"
                                            class="absolute right-2 text-gray-400 hover:text-brand-600 flex items-center h-8 w-8 justify-center rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition-all"
                                            title="Copiar Contraseña">
                                            <span class="material-symbols-outlined text-lg">content_copy</span>
                                        </button>
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500" title="Código para registrar el dispositivo GPS (Placa o VIN)"><span class="material-symbols-outlined text-[14px] align-middle text-gray-400">pin</span> Código Disp.</label>
                                    <div class="relative flex items-center">
                                        <input type="text" name="platform_code" id="platform_code"
                                            x-model="contractCodes[selectedContract]" required
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 h-11 w-full rounded-xl border border-gray-200 bg-transparent pl-4 pr-10 py-2.5 text-sm font-bold text-gray-700 dark:text-white transition-all font-mono tracking-widest placeholder-gray-400"
                                            placeholder="Sin Asignar">
                                        <button type="button" onclick="copyToClipboard('platform_code')"
                                            class="absolute right-2 text-gray-400 hover:text-brand-600 flex items-center h-8 w-8 justify-center rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition-all"
                                            title="Copiar Código">
                                            <span class="material-symbols-outlined text-lg">content_copy</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-2">
                                @if ($client->whatsapp_number)
                                    <button type="button" @click="sendCredentials(selectedContract)"
                                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-xs font-black uppercase tracking-widest text-white shadow-lg hover:bg-emerald-700 transition-all active:scale-95">
                                        <span class="material-symbols-outlined text-base">send_to_mobile</span>
                                        Enviar Credenciales por WhatsApp
                                    </button>
                                @else
                                    <span class="text-xs text-gray-400 italic">Registre un número de WhatsApp para poder
                                        enviar las credenciales.</span>
                                @endif

                                <button type="submit"
                                    class="flex items-center gap-2 rounded-xl bg-gray-900 px-6 py-3 text-xs font-black uppercase tracking-widest text-white shadow-lg hover:bg-black transition-all active:scale-95 dark:bg-brand-600">
                                    <span class="material-symbols-outlined text-sm">save</span>
                                    Guardar Credenciales
                                </button>
                            </div>
                        </form>
                    </x-common.component-card>
                @endif

                {{-- ── Calendario de Pagos Premium ────────────────────────── --}}
                @foreach ($allContracts as $activeContract)
                    <div x-show="selectedContract === {{ $activeContract->id }}" x-transition x-cloak class="space-y-8">
                        @php
                            $nextPendingPayment = $activeContract
                                ->payments()
                                ->where('status', 'pendiente')
                                ->orderBy('due_date', 'asc')
                                ->first();
                            $defaultPeriod = $nextPendingPayment ? $nextPendingPayment->period : now()->format('m/Y');
                            $defaultAmount = $nextPendingPayment
                                ? $nextPendingPayment->amount
                                : $activeContract->amount;

                            $totalAmount = $activeContract->contractType?->price ?? 0;
                            $paidAmount = $activeContract->payments()->where('status', 'validated')->sum('amount');
                            $pendingAmount = $activeContract->payments()->where('status', 'pendiente')->sum('amount');

                            $progressPercentage = 0;
                            if ($totalAmount > 0) {
                                $progressPercentage = round(($paidAmount / $totalAmount) * 100);
                                if ($progressPercentage > 100) {
                                    $progressPercentage = 100;
                                }
                            }

                            $placaName = $activeContract->gpsDevice
                                ? $activeContract->gpsDevice->vehicle_plate
                                : ($activeContract->externalDevice
                                    ? $activeContract->externalDevice->vehicle_plate
                                    : 'N/A');
                        @endphp
                        <x-common.component-card title="Calendario de Pagos ({{ $placaName }})"
                            desc="Cronograma de cuotas y servicio: {{ $activeContract->contractType?->name ?: 'N/A' }}">

                            {{-- Resumen de Cobros --}}
                            @if ($totalAmount > 0 || $paidAmount > 0 || $pendingAmount > 0)
                                <div
                                    class="mb-6 rounded-2xl bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800 p-5 shadow-xs">
                                    <div class="flex items-center justify-between mb-4">
                                        <h4
                                            class="text-xs font-black uppercase tracking-widest text-gray-500 flex items-center gap-2">
                                            <span
                                                class="material-symbols-outlined text-brand-500 text-lg">account_balance_wallet</span>
                                            Resumen de Cobros
                                        </h4>
                                        @if ($activeContract->status === 'active')
                                            <button type="button" @click="$dispatch('open-modal', 'paymentModal_{{ $activeContract->id }}')"
                                                class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2 text-xs font-black uppercase tracking-widest text-white shadow-md hover:bg-brand-700 transition-colors">
                                                <span class="material-symbols-outlined text-sm">add_card</span>
                                                Registrar Pago
                                            </button>
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-3 gap-4 mb-4">
                                        <div>
                                            <span
                                                class="block text-[10px] font-black uppercase tracking-widest text-gray-400 mb-1">Precio
                                                del Plan</span>
                                            <span
                                                class="text-lg font-black text-gray-900 dark:text-white">{{ app_setting('currency_symbol', 'L.') }}
                                                {{ number_format($totalAmount, 2) }}</span>
                                        </div>
                                        <div>
                                            <span
                                                class="block text-[10px] font-black uppercase tracking-widest text-emerald-500 mb-1">Monto
                                                Pagado</span>
                                            <span
                                                class="text-lg font-black text-emerald-600 dark:text-emerald-400">{{ app_setting('currency_symbol', 'L.') }}
                                                {{ number_format($paidAmount, 2) }}</span>
                                        </div>
                                        <div>
                                            <span
                                                class="block text-[10px] font-black uppercase tracking-widest text-amber-500 mb-1">Saldo
                                                Pendiente</span>
                                            <span
                                                class="text-lg font-black text-amber-600 dark:text-amber-400">{{ app_setting('currency_symbol', 'L.') }}
                                                {{ number_format($pendingAmount, 2) }}</span>
                                        </div>
                                    </div>

                                    {{-- Barra de Progreso --}}
                                    <div
                                        class="w-full bg-gray-200 dark:bg-gray-800 rounded-full h-2.5 mb-1 shadow-inner overflow-hidden">
                                        <div class="bg-emerald-500 h-2.5 rounded-full transition-all duration-1000 ease-out"
                                            style="width: {{ $progressPercentage }}%"></div>
                                    </div>
                                    <div class="flex justify-end">
                                        <span class="text-[10px] font-black text-gray-400">{{ $progressPercentage }}%
                                            Completado</span>
                                    </div>
                                </div>
                            @else
                                @if ($activeContract->status === 'active')
                                    <div class="flex justify-end mb-4">
                                        <button type="button" @click="$dispatch('open-modal', 'paymentModal_{{ $activeContract->id }}')"
                                            class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2 text-xs font-black uppercase tracking-widest text-white shadow-md hover:bg-brand-700 transition-colors">
                                            <span class="material-symbols-outlined text-sm">add_card</span>
                                            Registrar Pago
                                        </button>
                                    </div>
                                @endif
                            @endif
                            <div class="overflow-x-auto rounded-2xl border border-gray-100 dark:border-gray-800 shadow-xs">
                                <table class="w-full text-left text-sm min-w-200">
                                    <thead
                                        class="bg-gray-50 dark:bg-gray-900/50 text-[10px] uppercase tracking-widest text-gray-400 font-black">
                                        <tr>
                                            <th class="px-6 py-4">Fecha Venc.</th>
                                            <th class="px-6 py-4">Concepto</th>
                                            <th class="px-6 py-4">Monto ($)</th>
                                            <th class="px-6 py-4">Factura</th>
                                            <th class="px-6 py-4">Estado</th>
                                            <th class="px-6 py-4 text-center">Archivos</th>
                                            <th class="px-6 py-4 text-center">Bot</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                        @forelse ($activeContract->payments()->orderBy('due_date')->get() as $payment)
                                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                                                <td class="px-6 py-4 whitespace-nowrap">
                                                    <div class="flex items-center gap-2">
                                                        <span
                                                            class="material-symbols-outlined text-gray-400 text-sm">calendar_month</span>
                                                        <span
                                                            class="font-black text-gray-900 dark:text-white">{{ $payment->due_date ? $payment->due_date->format('d M, Y') : 'Sin fecha' }}</span>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <div class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                                        {{ $payment->period ?: $payment->concept ?? 'Cuota de Servicio' }}
                                                    </div>
                                                    @if ($payment->notes)
                                                        <div class="mt-1 flex items-start gap-1 text-[11px] text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-850 p-1.5 rounded border border-gray-150 dark:border-gray-700">
                                                            <span class="material-symbols-outlined text-[13px] text-amber-500 shrink-0 mt-0.5">sticky_note_2</span>
                                                            <span class="break-words">{{ $payment->notes }}</span>
                                                        </div>
                                                    @endif
                                                    @if ($payment->payment_method)
                                                        <div
                                                            class="text-[9px] text-gray-400 uppercase font-bold tracking-tight">
                                                            Método: {{ $payment->payment_method }}</div>
                                                    @endif
                                                </td>
                                                <td class="px-6 py-4">
                                                    <span
                                                        class="font-black text-brand-600 dark:text-brand-400">{{ app_setting('currency_symbol', 'L.') }}
                                                        {{ number_format($payment->amount, 2) }}</span>
                                                </td>
                                                <td class="px-6 py-4">
                                                    @if ($payment->invoice_number)
                                                        <span
                                                            class="inline-flex items-center gap-1 bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-400 px-2 py-0.5 rounded text-[10px] font-bold">
                                                            <span
                                                                class="material-symbols-outlined text-[10px]">receipt</span>
                                                            {{ $payment->invoice_number }}
                                                        </span>
                                                    @else
                                                        <span class="text-gray-400 italic text-[10px]">Sin Factura</span>
                                                    @endif
                                                </td>
                                                <td class="px-6 py-4">
                                                    @php
                                                        $pStatus = $payment->status;
                                                        $isOverdue =
                                                            $payment->due_date &&
                                                            $payment->due_date
                                                                ->copy()
                                                                ->startOfDay()
                                                                ->isBefore(now()->startOfDay()) &&
                                                            $payment->status !== 'validated';
                                                        $isToday =
                                                            $payment->due_date &&
                                                            $payment->due_date
                                                                ->copy()
                                                                ->startOfDay()
                                                                ->isSameDay(now()->startOfDay()) &&
                                                            $payment->status !== 'validated';
                                                    @endphp
                                                    <div class="flex flex-col gap-1">
                                                        <span
                                                            class="inline-flex items-center w-max rounded-lg px-2.5 py-1 text-[10px] font-black uppercase tracking-wider {{ $isOverdue ? 'bg-red-100 text-red-700' : ($isToday ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400') }}">
                                                            {{ $payment->status === 'validated' ? 'Validado' : ($isOverdue ? 'Vencido' : ($isToday ? 'Hoy' : 'Pendiente')) }}
                                                        </span>
                                                        @if ($payment->status === 'validated' && $payment->validated_at)
                                                            <span class="text-[9px] text-gray-400 font-bold tracking-tight">Pagado el: {{ $payment->validated_at->format('d/m/Y') }}</span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                                    <div class="flex items-center justify-center gap-1.5">
                                                        @if ($payment->voucher_path)
                                                            <a href="{{ media_url($payment->voucher_path) }}"
                                                                target="_blank"
                                                                class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600"
                                                                title="Ver Comprobante">
                                                                <span
                                                                    class="material-symbols-outlined text-sm">receipt_long</span>
                                                            </a>
                                                        @endif
                                                        @if ($payment->invoice_path)
                                                            <a href="{{ media_url($payment->invoice_path) }}"
                                                                target="_blank"
                                                                class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20"
                                                                title="Ver Factura PDF">
                                                                <span
                                                                    class="material-symbols-outlined text-sm">picture_as_pdf</span>
                                                            </a>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 text-center">
                                                    @if ($client->whatsapp_number && $payment->status !== 'validated')
                                                        <button onclick="sendPaymentNotification()"
                                                            class="h-8 w-8 inline-flex items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-500 hover:text-white transition-all shadow-sm tooltip"
                                                            title="Enviar Recordatorio de Pago (WhatsApp)">
                                                            <span
                                                                class="material-symbols-outlined text-lg">notifications_active</span>
                                                        </button>
                                                    @else
                                                        <span class="text-xs text-gray-400 italic">—</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="px-6 py-10 text-center">
                                                    <div class="flex flex-col items-center gap-2 text-gray-400">
                                                        <span class="material-symbols-outlined text-4xl">payments</span>
                                                        <p class="text-xs font-bold uppercase tracking-widest">No hay pagos
                                                            programados</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </x-common.component-card>
                        <x-common.component-card title="Bitácora de Actividad ({{ $placaName }})"
                            desc="Registro de interacciones y cambios de estado para este servicio.">
                            <form action="{{ route('crm.add-log', $client) }}" method="POST" class="mb-8">
                                @csrf
                                <input type="hidden" name="client_contract_id" value="{{ $activeContract->id }}">
                                <div class="flex flex-col sm:flex-row gap-3">
                                    <input type="text" name="notes" placeholder="Registrar una nueva observación..."
                                        required
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 h-11 flex-1 rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-2.5 text-sm text-gray-700 dark:text-white transition-all">
                                    <button type="submit"
                                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-gray-900 px-6 text-xs font-black uppercase tracking-widest text-white shadow-lg hover:bg-black transition-all active:scale-95 dark:bg-brand-600">
                                        <span class="material-symbols-outlined text-sm">add_comment</span>
                                        Registrar
                                    </button>
                                </div>
                            </form>

                            <div
                                class="space-y-6 relative before:absolute before:left-5 before:top-2 before:bottom-2 before:w-px before:bg-gray-100 dark:before:bg-gray-800">
                                @foreach ($activeContract->statusHistories as $log)
                                    <div class="relative pl-12">
                                        <div
                                            class="absolute left-3 top-0 flex h-4 w-4 items-center justify-center rounded-full bg-white dark:bg-gray-800 ring-4 ring-gray-50 dark:ring-gray-900">
                                            <div class="h-2 w-2 rounded-full bg-brand-500 shadow-sm shadow-brand-500/50">
                                            </div>
                                        </div>
                                        <div
                                            class="rounded-2xl border border-gray-100 bg-gray-50/30 p-4 dark:border-gray-700/50 dark:bg-gray-900/30">
                                            <div
                                                class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-2">
                                                <p
                                                    class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-tight">
                                                    {{ $log->changer?->name ?? 'Sistema' }}</p>
                                                <span
                                                    class="text-[10px] font-bold text-gray-400">{{ $log->created_at->diffForHumans() }}</span>
                                            </div>
                                            <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                                                {{ $log->notes }}</p>
                                            @if ($log->old_status && $log->new_status && $log->old_status !== $log->new_status)
                                                <div
                                                    class="inline-flex items-center gap-2 mt-3 p-2 rounded-lg bg-white/50 dark:bg-white/5 border border-gray-100 dark:border-gray-800">
                                                    <span
                                                        class="text-[9px] font-black uppercase tracking-widest text-gray-400">{{ \App\CrmStatus::tryFrom($log->old_status)?->label() ?? $log->old_status }}</span>
                                                    <span
                                                        class="material-symbols-outlined text-gray-300 text-sm">arrow_forward</span>
                                                    <span
                                                        class="text-[9px] font-black uppercase tracking-widest text-brand-600">{{ \App\CrmStatus::tryFrom($log->new_status)?->label() ?? $log->new_status }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </x-common.component-card>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Modal Registrar Pago -->
        @foreach ($allContracts as $activeContract)
            @if ($activeContract->status === 'active')
                @php
                    $nextPendingPayment = $activeContract
                        ->payments()
                        ->where('status', 'pendiente')
                        ->orderBy('due_date', 'asc')
                        ->first();
                    $defaultPeriod = $nextPendingPayment ? $nextPendingPayment->period : now()->format('m/Y');
                    $defaultAmount = $nextPendingPayment ? $nextPendingPayment->amount : $activeContract->amount;
                    $placaName = $activeContract->gpsDevice
                        ? $activeContract->gpsDevice->vehicle_plate
                        : ($activeContract->externalDevice
                            ? $activeContract->externalDevice->vehicle_plate
                            : 'N/A');
                @endphp
                <!-- Modal Registrar Pago -->
                <x-ui.modal id="paymentModal_{{ $activeContract->id }}" size="md">
                    <div class="p-6 sm:p-8" x-data="{ 
                        months: 1, 
                        baseAmount: {{ $defaultAmount ?? 0 }},
                        isSubmitting: false,
                        periodStart: '{{ $activeContract->next_payment_date ? \Carbon\Carbon::parse($activeContract->next_payment_date)->format('Y-m-d') : now()->format('Y-m-d') }}',
                        periodEnd: '{{ $activeContract->next_payment_date ? \Carbon\Carbon::parse($activeContract->next_payment_date)->addMonth()->format('Y-m-d') : now()->addMonth()->format('Y-m-d') }}',
                        updatePeriodEnd() {
                            if (!this.periodStart) return;
                            const d = new Date(this.periodStart + 'T00:00:00');
                            d.setMonth(d.getMonth() + parseInt(this.months || 1));
                            const y = d.getFullYear();
                            const m = String(d.getMonth() + 1).padStart(2, '0');
                            const day = String(d.getDate()).padStart(2, '0');
                            this.periodEnd = `${y}-${m}-${day}`;
                        }
                    }">
                        <x-ui.modal-header title="Registrar Pago de Servicio" description="Cliente y Plan: {{ $placaName }} | {{ $activeContract->contractType?->name ?: 'N/A' }}" icon="add_card" iconVariant="primary" />
                        
                        <x-ui.modal-body>
                            <form action="{{ route('crm.contratos.payment.store', $activeContract) }}" method="POST" enctype="multipart/form-data" class="space-y-4"
                                  @submit="if (isSubmitting) { $event.preventDefault(); return false; } isSubmitting = true;">
                                @csrf
                                <input type="hidden" name="period" :value="months == 1 ? '{{ $defaultPeriod }}' : 'Pago de ' + months + ' cuotas'">

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Monto del Pago ({{ app_setting('currency_symbol', 'L.') }})</label>
                                        <input type="number" name="amount" required step="0.01" min="0" readonly :value="(months * baseAmount).toFixed(2)"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm text-gray-500 placeholder:text-gray-400 focus:outline-hidden dark:border-gray-700 dark:text-gray-400 cursor-not-allowed">
                                    </div>

                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Período a Pagar</label>
                                        <div class="relative z-20 bg-transparent">
                                            @php
                                                $pendingCount = \App\Models\Payment::where('client_contract_id', $activeContract->id)
                                                            ->where('status', 'pendiente')
                                                            ->count();
                                                $maxMonths = $pendingCount > 0 ? $pendingCount : 1;
                                            @endphp
                                            <input type="number" x-model.number="months" @input="updatePeriodEnd()" min="1" max="{{ $maxMonths }}" required
                                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:text-white/90"
                                                placeholder="Ej: 1">
                                            @if($pendingCount > 0)
                                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Debe {{ $pendingCount }} mes(es).</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Método de Pago</label>
                                        <div class="relative z-20 bg-transparent">
                                            <select name="payment_method" required
                                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                                <option value="transferencia" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Transferencia Bancaria</option>
                                                <option value="efectivo" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Efectivo</option>
                                                <option value="tarjeta" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Tarjeta de Crédito/Débito</option>
                                                <option value="cheque" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Cheque</option>
                                            </select>
                                            <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-700 dark:text-gray-400">
                                                <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </span>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">N° Factura (Opcional)</label>
                                        <input type="text" name="invoice_number" placeholder="000-001-01-xxxx"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Periodo Desde</label>
                                        <input type="date" name="period_start" x-model="periodStart" @change="updatePeriodEnd()"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Periodo Hasta (Próximo Cobro)</label>
                                        <input type="date" name="period_end" x-model="periodEnd"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4" x-data="{ separateInvoice: false }">
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto / Comprobante de Pago o Factura</label>
                                        <input type="file" name="voucher" accept="image/*,application/pdf"
                                            class="w-full text-xs text-gray-500 file:mr-2 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/10 dark:file:text-brand-400">
                                        <p class="text-[10px] text-gray-400 mt-1">Sube el comprobante bancario o foto/PDF de la factura.</p>
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between mb-1.5">
                                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Factura Independiente</label>
                                            <label class="text-[10px] text-brand-600 dark:text-brand-400 cursor-pointer flex items-center gap-1 font-semibold">
                                                <input type="checkbox" x-model="separateInvoice" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                                <span>¿Archivo por separado?</span>
                                            </label>
                                        </div>
                                        <div x-show="separateInvoice" x-transition>
                                            <input type="file" name="invoice_file" accept="image/*,application/pdf"
                                                class="w-full text-xs text-gray-500 file:mr-2 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/10 dark:file:text-brand-400">
                                        </div>
                                        <div x-show="!separateInvoice" class="flex items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800/40 p-2.5 rounded-lg border border-dashed border-gray-200 dark:border-gray-700">
                                            <span class="material-symbols-outlined text-sm text-brand-500">check_circle</span>
                                            <span>Se usará el mismo comprobante/foto adjunto como respaldo.</span>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Notas / Observaciones</label>
                                    <textarea name="notes" placeholder="Detalles o anotaciones sobre la validación del pago..." rows="2"
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 resize-none"></textarea>
                                </div>

                                <x-ui.modal-footer>
                                    <x-ui.button variant="outline" @click="$dispatch('close-modal', 'paymentModal_{{ $activeContract->id }}')" ::disabled="isSubmitting">
                                        Cancelar
                                    </x-ui.button>
                                    <x-ui.button variant="primary" type="submit" ::disabled="isSubmitting" ::class="isSubmitting ? 'opacity-60 cursor-not-allowed pointer-events-none' : ''">
                                        <span x-show="!isSubmitting">Guardar Pago</span>
                                        <span x-show="isSubmitting" class="inline-flex items-center gap-2" x-cloak>
                                            <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                            Guardando...
                                        </span>
                                    </x-ui.button>
                                </x-ui.modal-footer>
                            </form>
                        </x-ui.modal-body>
                    </div>
                </x-ui.modal>
            @endif
        @endforeach
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            function copyToClipboard(inputId) {
                const input = document.getElementById(inputId);
                if (!input) return;

                input.select();
                input.setSelectionRange(0, 99999); // For mobile devices

                navigator.clipboard.writeText(input.value).then(() => {
                    Swal.fire({
                        title: '¡Copiado!',
                        text: 'El dato ha sido copiado al portapapeles.',
                        icon: 'success',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 1500,
                        timerProgressBar: true
                    });
                }).catch(() => {
                    // Fallback for older browsers
                    try {
                        document.execCommand('copy');
                        Swal.fire({
                            title: '¡Copiado!',
                            text: 'El dato ha sido copiado al portapapeles.',
                            icon: 'success',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 1500,
                            timerProgressBar: true
                        });
                    } catch (err) {
                        Swal.fire({
                            title: 'Error',
                            text: 'No se pudo copiar automáticamente.',
                            icon: 'error',
                            timer: 1500
                        });
                    }
                });
            }

            function sendCredentials(contractId) {
                if (!contractId) {
                    Swal.fire('Atención', 'Seleccione un dispositivo/contrato primero en el panel izquierdo.', 'warning');
                    return;
                }

                const botConfigured = {{ config('services.bot.api_token') ? 'true' : 'false' }};
                
                let options = {
                    'manual': 'Aperturar WhatsApp Web (Manual)'
                };
                
                if (botConfigured) {
                    options['bot'] = 'Por Bot (Automático)';
                }
                
                Swal.fire({
                    title: 'Método de Envío',
                    html: `
                        <p class="mb-5 text-sm text-gray-500 dark:text-gray-400">
                            ${botConfigured 
                                ? 'Seleccione cómo desea enviar las credenciales y el manual al cliente.'
                                : 'El envío por Bot está deshabilitado. Se abrirá WhatsApp Web.'}
                        </p>
                        <div class="flex flex-col gap-3 text-left">
                            <label class="flex items-center gap-3 rounded-xl border border-gray-200 p-4 cursor-pointer hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900/50 dark:hover:bg-gray-700/50 transition-colors shadow-sm">
                                <input type="radio" name="send_method" value="manual" ${!botConfigured ? 'checked' : ''} class="h-4 w-4 text-brand-600 focus:ring-brand-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                                <span class="text-sm font-bold text-gray-700 dark:text-gray-200">Aperturar WhatsApp Web (Manual)</span>
                            </label>
                            ${botConfigured ? `
                            <label class="flex items-center gap-3 rounded-xl border border-gray-200 p-4 cursor-pointer hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900/50 dark:hover:bg-gray-700/50 transition-colors shadow-sm">
                                <input type="radio" name="send_method" value="bot" checked class="h-4 w-4 text-brand-600 focus:ring-brand-500 border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                                <span class="text-sm font-bold text-gray-700 dark:text-gray-200">Por Bot (Automático)</span>
                            </label>
                            ` : ''}
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Continuar',
                    cancelButtonText: 'Cancelar',
                    customClass: {
                        container: 'rounded-3xl',
                        popup: 'rounded-3xl',
                        confirmButton: 'rounded-xl font-bold text-sm px-6 py-3',
                        cancelButton: 'rounded-xl font-bold text-sm px-6 py-3'
                    },
                    background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
                    color: document.documentElement.classList.contains('dark') ? '#f3f4f6' : '#111827',
                    preConfirm: () => {
                        const selected = document.querySelector('input[name="send_method"]:checked');
                        if (!selected) {
                            Swal.showValidationMessage('Debe seleccionar una opción');
                            return false;
                        }
                        return selected.value;
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        const mode = result.value;
                        
                        Swal.fire({
                            title: mode === 'manual' ? 'Generando mensaje...' : 'Enviando por Bot...',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        fetch(`{{ route('crm.send-credentials', $client->id) }}?contract_id=${contractId}`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({ mode: mode })
                        })
                        .then(response => {
                            if (!response.ok) throw new Error(response.statusText);
                            return response.json();
                        })
                        .then(data => {
                            if (mode === 'manual' && data.status === 'success') {
                                const url = `https://wa.me/${data.phone}?text=${encodeURIComponent(data.message_text)}`;
                                window.open(url, '_blank');
                                Swal.fire('¡Generado!', 'Se abrió WhatsApp Web para enviar el mensaje.', 'success');
                            } else if (data.status === 'success') {
                                Swal.fire('¡Enviado!', data.message, 'success');
                            } else {
                                Swal.fire('Error', data.message || 'Error desconocido.', 'error');
                            }
                        })
                        .catch(error => {
                            Swal.fire('Error', `Fallo en la comunicación: ${error.message || error}`, 'error');
                        });
                    }
                });
            }

            function sendPaymentNotification() {
                Swal.fire({
                    title: '¿Enviar notificación de pago?',
                    text: "Se enviará un recordatorio detallado de cobro con fechas y montos por WhatsApp.",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#4f46e5',
                    cancelButtonColor: '#ef4444',
                    confirmButtonText: 'Sí, notificar',
                    cancelButtonText: 'Cancelar',
                    showLoaderOnConfirm: true,
                    preConfirm: () => {
                        return fetch(`{{ route('crm.send-payment-notification', $client->id) }}`, {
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
                            title: '¡Notificado!',
                            text: result.value.message,
                            icon: 'success',
                            timer: 3000,
                            showConfirmButton: false
                        });
                    }
                });
            }
        </script>
        <style>
            .animate-fadeIn {
                animation: fadeIn 0.5s ease-out forwards;
            }

            @keyframes fadeIn {
                from {
                    opacity: 0;
                    transform: translateY(10px);
                }

                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        </style>
    @endpush
@endsection
