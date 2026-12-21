<tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
    <!-- Vehículo / Placa -->
    <td>
        <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                <span class="material-symbols-outlined text-lg">directions_car</span>
            </div>
            <div>
                <div class="font-black text-gray-900 dark:text-white uppercase">
                    {{ $contrato->gpsDevice?->vehicle_plate ?: ($contrato->externalDevice?->vehicle_plate ?: 'Sin Placa') }}
                </div>
                @if($contrato->gpsDevice)
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="h-1.5 w-1.5 rounded-full {{ $contrato->gpsDevice->status === 'installed' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        <span class="text-[9px] font-bold uppercase tracking-wide text-gray-400">
                            {{ $contrato->gpsDevice->status === 'installed' ? 'Activo' : 'Stock' }} (Stock)
                        </span>
                    </div>
                @elseif($contrato->externalDevice)
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                        <span class="text-[9px] font-bold uppercase tracking-wide text-indigo-500 font-black">
                            Externo
                        </span>
                    </div>
                @else
                    <span class="text-[9px] font-bold text-gray-400">Sin equipo asociado</span>
                @endif
            </div>
        </div>
    </td>

    <!-- Cliente / Contacto -->
    <td>
        <div>
            <div class="font-bold text-gray-900 dark:text-white hover:text-brand-600 transition-colors">
                {{ $contrato->client->name }}
            </div>
            <div class="flex items-center gap-2 mt-1">
                @if($contrato->client->whatsapp_number)
                    <a href="https://wa.me/{{ preg_replace('/\D/', '', $contrato->client->whatsapp_number) }}" target="_blank"
                        class="inline-flex items-center gap-1 text-[10px] font-black uppercase text-emerald-600 hover:text-emerald-700 dark:text-emerald-400 dark:hover:text-emerald-300">
                        <span class="material-symbols-outlined text-[10px]">chat</span>
                        WhatsApp
                    </a>
                @else
                    <span class="text-[10px] font-bold text-gray-400">Sin número</span>
                @endif
            </div>
        </div>
    </td>

    <!-- Plan / Ciclo -->
    <td>
        <div>
            <div class="font-black text-xs text-gray-800 dark:text-gray-200">
                {{ $contrato->contractType->name }}
            </div>
            <div class="text-[9px] font-bold uppercase tracking-wider text-gray-400 mt-0.5">
                Ciclo: {{ $contrato->contractType->billing_period_months }} {{ $contrato->contractType->billing_period_months > 1 ? 'Meses' : 'Mes' }}
            </div>
        </div>
    </td>

    <!-- Monto Total y Mensual -->
    <td>
        @php
            $months = (int) ($contrato->contractType?->billing_period_months ?: 1);
            $totalPlanPrice = $contrato->total_plan_amount;
            $monthlyRate = $contrato->monthly_amount;
        @endphp
        <div>
            <div class="text-sm font-black text-brand-600 dark:text-brand-400">
                {{ app_setting('currency_symbol', 'L.') }} {{ number_format($totalPlanPrice, 2) }}
                @if($months > 1)
                    <span class="text-[10px] font-bold text-gray-400">({{ $months }} meses)</span>
                @endif
            </div>
            @if($months > 1)
                <div class="text-[9px] font-bold text-gray-400 mt-0.5">
                    {{ app_setting('currency_symbol', 'L.') }} {{ number_format($monthlyRate, 2) }} / mes
                </div>
            @endif
        </div>
    </td>

    <!-- Fecha Inicio / Cobro -->
    <td data-order="{{ \Carbon\Carbon::parse($contrato->next_payment_date)->format('Y-m-d') }}">
        <div class="text-xs text-gray-600 dark:text-gray-400">
            Inicio: {{ \Carbon\Carbon::parse($contrato->start_date)->format('d/m/Y') }}
        </div>
        @php
            $isOverdue = \Carbon\Carbon::parse($contrato->next_payment_date)->isPast() && $contrato->status === 'active';
            $isToday = \Carbon\Carbon::parse($contrato->next_payment_date)->isToday() && $contrato->status === 'active';
        @endphp
        <div class="text-xs mt-0.5 font-bold {{ $isOverdue ? 'text-red-500' : ($isToday ? 'text-amber-500' : 'text-gray-900 dark:text-white') }}">
            Cobro: {{ \Carbon\Carbon::parse($contrato->next_payment_date)->format('d/m/Y') }}
            @if($isOverdue)
                <span class="text-[9px] font-black uppercase bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400 px-1 py-0.5 rounded ml-1">Vencido</span>
            @elseif($isToday)
                <span class="text-[9px] font-black uppercase bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400 px-1 py-0.5 rounded ml-1">Hoy</span>
            @endif
        </div>
    </td>

    <!-- Estado -->
    <td>
        @php
            $badgeColors = [
                'active'    => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400',
                'suspended' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400',
                'cancelled' => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400',
            ];
            $color = $badgeColors[$contrato->status] ?? 'bg-gray-100 text-gray-800';
            $labels = [
                'active'    => 'Activo',
                'suspended' => 'Suspendido',
                'cancelled' => 'Cancelado',
            ];
        @endphp
        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-wide {{ $color }}">
            {{ $labels[$contrato->status] ?? $contrato->status }}
        </span>
    </td>

    <!-- Acciones -->
    <td class="text-right no-export">
        <div class="flex items-center justify-end gap-2">
            <!-- Cobrar WhatsApp -->
            @if($contrato->client->whatsapp_number && $contrato->status === 'active')
                <button type="button" 
                    onclick="cobrarContrato({{ $contrato->client->id }}, '{{ addslashes($contrato->client->name) }}', '{{ number_format($monthlyPrice, 2) }}')"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-brand-50 text-brand-600 hover:bg-brand-100 transition-colors dark:bg-brand-500/10 dark:text-brand-400 dark:hover:bg-brand-500/20"
                    title="Enviar Recordatorio de Cobro">
                    <span class="material-symbols-outlined text-sm">payments</span>
                </button>
            @endif

            <a href="{{ route('crm.contratos.renew', $contrato) }}"
                class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 hover:bg-emerald-100 transition-colors dark:bg-emerald-500/10 dark:text-emerald-400 dark:hover:bg-emerald-500/20"
                title="Renovar / Cambiar Plan">
                <span class="material-symbols-outlined text-sm">autorenew</span>
            </a>

            <a href="{{ route('crm.contratos.show', $contrato) }}"
                class="inline-flex h-8 w-8 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 transition-colors dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700"
                title="Ver Relación y Detalles">
                <span class="material-symbols-outlined text-sm">visibility</span>
            </a>

            <a href="{{ route('crm.contratos.edit', $contrato) }}"
                class="inline-flex h-8 w-8 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 transition-colors dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700"
                title="Editar">
                <span class="material-symbols-outlined text-sm">edit</span>
            </a>
        </div>
    </td>
</tr>
