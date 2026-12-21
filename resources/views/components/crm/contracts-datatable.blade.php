@props(['contracts'])

<div class="overflow-x-auto">
    <table id="table-contracts" class="w-full text-left text-sm display">
        <thead
            class="bg-gray-50 dark:bg-gray-900/50 text-[10px] uppercase tracking-widest text-gray-400 font-bold border-b border-gray-100 dark:border-gray-700">
            <tr>
                <th class="px-6 py-4">Cliente</th>
                <th class="px-6 py-4">Vehículo / Placa</th>
                <th class="px-6 py-4">Dispositivo</th>
                <th class="px-6 py-4">Plan / Tarifa</th>
                <th class="px-6 py-4">Próximo Cobro</th>
                <th class="px-6 py-4">Estado</th>
                <th class="px-6 py-4 no-export">Acción</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-750">
            @foreach ($contracts as $contract)
                @php
                    $vehicle =
                        $contract->gpsDevice?->vehicle_plate ?:
                        ($contract->externalDevice?->vehicle_plate ?:
                        'Sin Placa');

                    $device = 'Sin asignar';
                    if ($contract->gpsDevice) {
                        $device = 'GPS: ' . $contract->gpsDevice->imei;
                    } elseif ($contract->externalDevice) {
                        $device = 'Ext: ' . $contract->externalDevice->gps_imei;
                    }

                    $amount = app_setting('currency_symbol', 'L.') . ' ' . number_format($contract->amount, 2);

                    [$statusLabel, $statusClass] = match ($contract->status) {
                        'active' => [
                            'Activo',
                            'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400',
                        ],
                        'suspended' => [
                            'Suspendido',
                            'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400',
                        ],
                        default => ['Cancelado', 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400'],
                    };

                    $nextPayment = $contract->next_payment_date
                        ? $contract->next_payment_date->format('d/m/Y')
                        : 'Sin fecha';
                    $sortDate = $contract->next_payment_date ? $contract->next_payment_date->format('Ymd') : '99999999';
                @endphp
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/20 transition-colors">
                    <td class="px-6 py-4 font-semibold text-gray-800 dark:text-white/90">
                        {{ $contract->client->name }}
                    </td>
                    <td class="px-6 py-4 font-mono font-bold text-xs text-gray-600 dark:text-gray-400">
                        {{ $vehicle }}
                    </td>
                    <td class="px-6 py-4 text-xs font-medium text-gray-700 dark:text-gray-300">
                        {{ $device }}
                    </td>
                    <td class="px-6 py-4">
                        @php
                            $months = (int) ($contract->contractType?->billing_period_months ?: 1);
                            $totalPlanPrice = $contract->total_plan_amount;
                            $monthlyRate = $contract->monthly_amount;
                        @endphp
                        <span
                            class="block text-xs font-bold text-gray-800 dark:text-gray-200">{{ $contract->contractType?->name ?: 'Sin Plan' }}</span>
                        <div class="flex flex-col">
                            <span class="text-xs font-black text-emerald-600 dark:text-emerald-400">
                                {{ app_setting('currency_symbol', 'L.') }} {{ number_format($totalPlanPrice, 2) }}
                                @if ($months > 1)
                                    <span class="text-[10px] font-bold text-gray-400">({{ $months }} meses)</span>
                                @endif
                            </span>
                            @if ($months > 1)
                                <span class="text-[10px] font-medium text-gray-400">
                                    {{ app_setting('currency_symbol', 'L.') }} {{ number_format($monthlyRate, 2) }} /
                                    mes
                                </span>
                            @endif
                        </div>
                    </td>
                    <td class="px-6 py-4 text-xs font-bold text-gray-600 dark:text-gray-400">
                        <span class="hidden">{{ $sortDate }}</span>
                        {{ $nextPayment }}
                    </td>
                    <td class="px-6 py-4">
                        <span
                            class="inline-flex items-center rounded-full px-2 py-0.5 text-[9px] font-black uppercase {{ $statusClass }}">
                            {{ $statusLabel }}
                        </span>
                    </td>
                    <td class="px-6 py-4 no-export">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('crm.contratos.certificate', $contract) }}"
                                class="inline-flex items-center gap-1 rounded-lg bg-sky-50 border border-sky-200 px-2.5 py-1.5 text-[10px] font-black uppercase text-sky-700 hover:bg-sky-100 transition-colors dark:bg-sky-500/10 dark:border-sky-500/20 dark:text-sky-400 dark:hover:bg-sky-500/20"
                                title="Generar Constancia de Servicio GPS">
                                <span class="material-symbols-outlined text-sm">workspace_premium</span>
                                Constancia
                            </a>
                            <a href="{{ route('crm.contratos.renew', $contract) }}"
                                class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 border border-emerald-200 px-2.5 py-1.5 text-[10px] font-black uppercase text-emerald-700 hover:bg-emerald-100 transition-colors dark:bg-emerald-500/10 dark:border-emerald-500/20 dark:text-emerald-400"
                                title="Renovar o Cambiar de Plan">
                                <span class="material-symbols-outlined text-sm">autorenew</span>
                                Renovar
                            </a>
                            <a href="{{ route('crm.show', $contract->client) }}"
                                class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 border border-indigo-100 px-2.5 py-1.5 text-[10px] font-black uppercase text-indigo-700 hover:bg-indigo-100 transition-colors dark:bg-indigo-500/10 dark:border-indigo-500/20 dark:text-indigo-400">
                                Ver Ficha
                            </a>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
