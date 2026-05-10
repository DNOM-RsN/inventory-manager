@extends('layouts.app')

@section('content')
    <div class="space-y-6">

        {{-- Encabezado --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <x-common.page-breadcrumb pageTitle="Seguimiento CRM: {{ $client->name }}" />
                <p class="text-xs text-gray-400 mt-1">{{ $client->whatsapp_number ?? 'Sin número WhatsApp' }}</p>
            </div>
            <a href="{{ route('crm.index') }}"
                class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-500 hover:text-brand-600 transition-colors">
                <span class="material-symbols-outlined text-sm">arrow_back</span>
                Volver al Tablero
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

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

            {{-- ── Columna Izquierda: Info del Cliente + Cambio de Estado ──── --}}
            <div class="xl:col-span-1 space-y-6">

                {{-- Info del Cliente --}}
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-brand-500">person</span>
                        <h3 class="text-sm font-black uppercase tracking-tight text-gray-900 dark:text-white">Información del Cliente</h3>
                    </div>

                    <div class="space-y-4">
                        @php
                            $st = $client->crm_status;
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
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-black uppercase tracking-wider text-gray-400">Estado Actual</span>
                            @if ($st)
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-wide {{ $badgeColors[$st->value] ?? '' }}">
                                    {{ $st->label() }}
                                </span>
                            @endif
                        </div>

                        <div class="space-y-2.5 text-sm">
                            @foreach (['name' => ['label' => 'Nombre', 'icon' => 'badge'], 'email' => ['label' => 'Correo', 'icon' => 'mail'], 'phone' => ['label' => 'Teléfono', 'icon' => 'call'], 'whatsapp_number' => ['label' => 'WhatsApp', 'icon' => 'whatsapp'], 'tax_id' => ['label' => 'RTN / ID Fiscal', 'icon' => 'description']] as $field => $meta)
                                @if ($client->{$field})
                                    <div class="flex items-start gap-3">
                                        <span class="material-symbols-outlined text-gray-400 text-base mt-0.5">{{ $meta['icon'] }}</span>
                                        <div>
                                            <p class="text-[9px] font-bold uppercase tracking-wider text-gray-400">{{ $meta['label'] }}</p>
                                            <p class="text-gray-800 dark:text-gray-200 font-medium">{{ $client->{$field} }}</p>
                                        </div>
                                    </div>
                                @endif
                            @endforeach

                            @if ($client->referrer)
                                <div class="flex items-start gap-3">
                                    <span class="material-symbols-outlined text-gray-400 text-base mt-0.5">engineering</span>
                                    <div>
                                        <p class="text-[9px] font-bold uppercase tracking-wider text-gray-400">Técnico Referidor</p>
                                        <p class="text-gray-800 dark:text-gray-200 font-medium">{{ $client->referrer->name }}</p>
                                    </div>
                                </div>
                            @endif

                            @if ($client->payment_promise_date)
                                <div class="flex items-start gap-3">
                                    <span class="material-symbols-outlined text-amber-400 text-base mt-0.5">event_note</span>
                                    <div>
                                        <p class="text-[9px] font-bold uppercase tracking-wider text-gray-400">Promesa de Pago</p>
                                        <p class="font-medium {{ $client->payment_promise_date->isPast() ? 'text-red-500' : 'text-amber-600 dark:text-amber-400' }}">
                                            {{ $client->payment_promise_date->format('d/m/Y') }}
                                        </p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Cambiar Estado --}}
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-brand-500">swap_horiz</span>
                        <h3 class="text-sm font-black uppercase tracking-tight text-gray-900 dark:text-white">Cambiar Estado</h3>
                    </div>

                    <form action="{{ route('crm.status', $client) }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Nuevo Estado</label>
                            <select name="status" required
                                class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10 dark:border-gray-700 dark:bg-gray-900">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->value }}" {{ $client->crm_status === $status ? 'selected' : '' }}>
                                        {{ $status->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Notas del cambio (opcional)</label>
                            <textarea name="notes" rows="3" placeholder="Ej. Cliente pagó el 10/05/2026..."
                                class="w-full rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm transition-all focus:border-brand-600 focus:ring-2 focus:ring-brand-600/10 dark:border-gray-700 dark:bg-gray-900 resize-none"></textarea>
                        </div>

                        <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-3 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                            <span class="material-symbols-outlined text-sm">save</span>
                            Guardar Cambio de Estado
                        </button>
                    </form>
                </div>
            </div>

            {{-- ── Columna Derecha: Historial + Comprobantes ────────────────── --}}
            <div class="xl:col-span-2 space-y-6">

                {{-- Comprobantes de Pago --}}
                @if ($client->payments->isNotEmpty())
                    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                            <span class="material-symbols-outlined text-emerald-500">receipt_long</span>
                            <h3 class="text-sm font-black uppercase tracking-tight text-gray-900 dark:text-white">Comprobantes de Pago</h3>
                        </div>
                        <div class="space-y-3">
                            @foreach ($client->payments as $payment)
                                <div class="flex items-center justify-between rounded-2xl bg-gray-50 dark:bg-gray-900/50 p-4 border border-gray-100 dark:border-gray-700">
                                    <div class="flex items-center gap-3">
                                        <span class="material-symbols-outlined text-gray-400">image</span>
                                        <div>
                                            <p class="text-xs font-bold text-gray-800 dark:text-gray-200">
                                                {{ $payment->period ?? 'Sin período' }}
                                            </p>
                                            <p class="text-[10px] text-gray-400">Recibido: {{ $payment->created_at->format('d/m/Y H:i') }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if ($payment->voucher_path)
                                            <a href="{{ asset('storage/' . $payment->voucher_path) }}" target="_blank"
                                                class="inline-flex items-center gap-1 rounded-xl border border-sky-200 bg-sky-50 px-3 py-1.5 text-[10px] font-black uppercase text-sky-700 hover:bg-sky-100 transition-colors dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-400">
                                                <span class="material-symbols-outlined text-sm">open_in_new</span>
                                                Ver Comprobante
                                            </a>
                                        @endif
                                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-black uppercase
                                            {{ $payment->status === 'validado' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400'
                                               : ($payment->status === 'comprobante_recibido' ? 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-400'
                                               : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400') }}">
                                            {{ $payment->status }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Historial de Estados --}}
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-brand-500">history</span>
                        <h3 class="text-sm font-black uppercase tracking-tight text-gray-900 dark:text-white">Historial de Estados</h3>
                    </div>

                    @if ($client->statusHistories->isEmpty())
                        <p class="text-sm text-gray-400 text-center py-8">Sin historial de cambios aún.</p>
                    @else
                        <div class="relative space-y-0">
                            {{-- Línea de tiempo --}}
                            <div class="absolute left-5 top-2 bottom-2 w-px bg-gray-100 dark:bg-gray-700"></div>

                            @foreach ($client->statusHistories as $history)
                                <div class="relative flex gap-4 pb-6 last:pb-0">
                                    <div class="relative z-10 flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 border-2 border-brand-200 dark:bg-brand-500/10 dark:border-brand-500/30">
                                        <span class="material-symbols-outlined text-brand-500 text-sm">swap_horiz</span>
                                    </div>
                                    <div class="flex-1 min-w-0 pt-1">
                                        <div class="flex flex-wrap items-center gap-2 text-xs">
                                            @if ($history->old_status)
                                                <span class="font-medium text-gray-500 dark:text-gray-400">{{ $history->old_status }}</span>
                                                <span class="material-symbols-outlined text-gray-400 text-sm">arrow_forward</span>
                                            @endif
                                            <span class="font-black text-gray-900 dark:text-white">{{ $history->new_status }}</span>
                                        </div>
                                        @if ($history->notes)
                                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400 italic">{{ $history->notes }}</p>
                                        @endif
                                        <div class="mt-1.5 flex items-center gap-2 text-[10px] text-gray-400">
                                            <span class="material-symbols-outlined text-xs">schedule</span>
                                            {{ $history->created_at->format('d/m/Y H:i') }}
                                            @if ($history->changer)
                                                <span>·</span>
                                                <span>{{ $history->changer->name }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
