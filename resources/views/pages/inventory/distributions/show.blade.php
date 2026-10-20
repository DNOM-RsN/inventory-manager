@extends('layouts.app')

@section('content')
    <div class="space-y-6" x-data="{
        isReturning: false,
        confirmAction(title, icon = 'warning', confirmText = 'Sí, confirmar') {
            return Swal.fire({
                title: title,
                icon: icon,
                showCancelButton: true,
                confirmButtonColor: '#2563eb', // blue-600
                cancelButtonColor: '#6b7280', // gray-500
                confirmButtonText: confirmText,
                cancelButtonText: 'Cancelar',
                customClass: {
                    popup: 'rounded-3xl',
                    confirmButton: 'rounded-xl px-5 py-2.5 text-sm font-bold shadow-lg shadow-blue-200',
                    cancelButton: 'rounded-xl px-5 py-2.5 text-sm font-bold border border-gray-300'
                }
            });
        }
    }">

        <!-- Page Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <x-common.page-breadcrumb pageTitle="Detalle de Tracking" />
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white/90">Guía
                    #{{ str_pad($distribution->id, 6, '0', STR_PAD_LEFT) }}</h1>
            </div>
            <div class="flex items-center gap-3">
                @can('distributions.create')
                    @if ($remainingStock > 0)
                        <a href="{{ route('inventory.distributions.drops.create', $distribution) }}"
                            class="flex h-11 items-center gap-3 rounded-full bg-blue-600 px-6 text-xs font-bold uppercase tracking-wider text-white shadow-lg transition-all hover:bg-blue-700 hover:shadow-blue-200 dark:bg-blue-600 dark:hover:bg-blue-500">
                            <i class="fa-solid fa-truck-fast text-lg"></i>
                            Registrar Entrega
                        </a>
                    @endif
                @endcan
                <a href="{{ route('inventory.distributions.print', $distribution) }}" target="_blank"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-gray-300 bg-white px-5 text-sm font-bold text-gray-700 shadow-sm transition-all hover:bg-gray-50 dark:border-white/10 dark:bg-white/5 dark:text-white/90">
                    <i class="fa-solid fa-print text-sm"></i>
                    Imprimir Guía
                </a>
                <a href="{{ route('inventory.distributions.export-excel', $distribution) }}"
                    download="Despacho_{{ str_pad($distribution->id, 6, '0', STR_PAD_LEFT) }}.xlsx"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-emerald-300 bg-emerald-50 px-5 text-sm font-bold text-emerald-700 shadow-sm transition-all hover:bg-emerald-100 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <i class="fa-solid fa-file-excel text-sm"></i>
                    Descargar Excel
                </a>
                <a href="{{ route('inventory.distributions.index') }}"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-gray-300 bg-white px-5 text-sm font-bold text-gray-700 shadow-sm transition-all hover:bg-gray-50 dark:border-white/10 dark:bg-white/5 dark:text-white/90">
                    <i class="fa-solid fa-arrow-left text-sm"></i>
                    Volver al Historial
                </a>
            </div>
        </div>

        <!-- Session Feedback Alerts -->
        @if (session('success'))
            <x-ui.alert variant="success" title="Operación Exitosa" :message="session('success')" />
        @endif
        @if (session('error') || $errors->any())
            <x-ui.alert variant="error" title="Atención" :message="session('error') ?: $errors->first()" />
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left Side: Summary & Items -->
            <div class="lg:col-span-2 space-y-6">
                @if ($distribution->pending_returns > 0)
                    <!-- Pending Returns Alert -->
                    <x-ui.alert variant="warning" title="Devoluciones Pendientes">
                        <x-slot name="message">
                            El distribuidor ha recolectado <span
                                class="font-bold text-orange-600 dark:text-orange-400">{{ $distribution->pending_returns }}</span>
                            equipos GPS para soporte que están pendientes de entrega física en oficina.
                        </x-slot>

                        @can('distributions.validate')
                            <div class="mt-4">
                                <form action="{{ route('inventory.distributions.reconcile', $distribution) }}" method="POST"
                                    @submit.prevent="confirmAction('¿Desea confirmar la recepción física de estos GPS?', 'question', 'Sí, recibir').then((result) => { if(result.isConfirmed) { isReturning = true; $el.submit(); } })">
                                    @csrf
                                    <button type="submit" :disabled="isReturning"
                                        class="inline-flex items-center gap-2 whitespace-nowrap rounded-xl bg-orange-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-orange-200 transition-all hover:bg-orange-700 hover:shadow-orange-300 disabled:opacity-50 disabled:cursor-not-allowed dark:shadow-none">
                                        <i class="fa-solid"
                                            :class="isReturning ? 'fa-circle-notch fa-spin' : 'fa-check-double'"></i>
                                        <span x-text="isReturning ? 'Procesando...' : 'Confirmar Recepción de Lote'"></span>
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="mt-2 text-sm text-gray-500 italic">
                                Requiere permisos de validación para confirmar recepción.
                            </div>
                        @endcan
                    </x-ui.alert>
                @endif

                @if ($confirmedReturns->count() > 0)
                    <!-- Confirmed Returns Summary -->
                    <div
                        class="rounded-2xl border border-emerald-100 bg-emerald-50/30 p-6 dark:border-emerald-500/10 dark:bg-emerald-500/5 transition-all hover:bg-emerald-50/50">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                            <h3
                                class="text-sm font-black text-emerald-700 dark:text-emerald-400 uppercase tracking-wider flex items-center gap-2">
                                <span class="material-symbols-outlined text-lg">verified</span>
                                Equipos Recibidos en Oficina ({{ $confirmedReturns->count() }})
                            </h3>
                            <a href="{{ route('inventory.distributions.export-returns-excel', $distribution) }}"
                                class="inline-flex h-9 items-center gap-2 rounded-xl bg-emerald-600 px-4 text-[11px] font-bold uppercase tracking-widest text-white shadow-lg shadow-emerald-200 transition-all hover:bg-emerald-700 hover:scale-[1.02] active:scale-[0.98] dark:shadow-none">
                                <i class="fa-solid fa-file-excel text-sm"></i>
                                Exportar Excel
                            </a>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($confirmedReturns as $ret)
                                <div
                                    class="flex items-center justify-between p-3 rounded-xl bg-white border border-emerald-100 dark:bg-gray-900 shadow-sm">
                                    <div class="flex items-center gap-3">
                                        <span class="material-symbols-outlined text-emerald-500 text-sm">router</span>
                                        <div>
                                            <p class="text-xs font-black text-gray-800 dark:text-gray-200">
                                                {{ $ret->item->imei ?? $ret->notes }}</p>
                                            <p class="text-[9px] text-gray-400 uppercase font-bold">
                                                {{ $ret->drop->location_name }}</p>
                                        </div>
                                    </div>
                                    <span class="material-symbols-outlined text-xs text-emerald-500">check_circle</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($remainingStock > 0)
                    <!-- Unsold Stock Return Alert -->
                    <x-ui.alert variant="info" title="Material Restante">
                        <x-slot name="message">
                            Hay <span class="font-bold text-blue-600 dark:text-blue-400">{{ $remainingStock }}</span>
                            items sin distribuir en la caja.
                        </x-slot>

                        @can('distributions.validate')
                            <div class="mt-4">
                                <form action="{{ route('inventory.distributions.returnStock', $distribution) }}" method="POST"
                                    @submit.prevent="confirmAction('¿Desea reintegrar estos items al inventario?', 'warning', 'Sí, reintegrar').then((result) => { if(result.isConfirmed) { isReturning = true; $el.submit(); } })">
                                    @csrf
                                    <button type="submit" :disabled="isReturning"
                                        class="inline-flex items-center gap-2 whitespace-nowrap rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-blue-200 transition-all hover:bg-blue-700 hover:shadow-blue-300 disabled:opacity-50 disabled:cursor-not-allowed dark:shadow-none">
                                        <i class="fa-solid"
                                            :class="isReturning ? 'fa-circle-notch fa-spin' : 'fa-box-open'"></i>
                                        <span x-text="isReturning ? 'Procesando...' : 'Reintegrar al Inventario'"></span>
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="mt-2 text-sm text-gray-500 italic">
                                Requiere permisos de validación para reintegrar al inventario.
                            </div>
                        @endcan
                    </x-ui.alert>
                @endif

                <!-- Status & Progress Card -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-white/[0.05] dark:bg-white/3">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-lg font-bold text-gray-800 dark:text-white/90">Estado del Despacho</h3>
                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold uppercase {{ $percent < 100 ? 'bg-amber-500' : 'bg-emerald-500' }} text-white">
                            <span class="w-2 h-2 rounded-full bg-white {{ $percent < 100 ? 'animate-pulse' : '' }}"></span>
                            {{ $percent < 100 ? 'En Proceso' : 'Completado' }}
                        </span>
                    </div>

                    <div class="space-y-4">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500 dark:text-gray-400 font-medium">Progreso Confirmado</span>
                            <span
                                class="text-blue-600 dark:text-blue-400 font-bold">{{ $deliveredConfirmed + $returnedStock }}
                                / {{ $total }} Items</span>
                        </div>
                        <div class="h-4 w-full bg-gray-100 rounded-full dark:bg-gray-700 overflow-hidden relative">
                            <!-- Confirmed -->
                            <div class="bg-emerald-500 h-full transition-all duration-1000 absolute left-0 top-0 z-10"
                                style="width: {{ $percent }}%"></div>
                            <!-- In Transit (Optional visual hint) -->
                            @php
                                $transitPercent = $total > 0 ? ($deliveredInTransit / $total) * 100 : 0;
                            @endphp
                            @if ($transitPercent > 0)
                                <div class="bg-amber-400/50 h-full transition-all duration-1000 absolute top-0"
                                    style="left: {{ $percent }}%; width: {{ $transitPercent }}%"></div>
                            @endif
                        </div>
                        <div class="flex justify-between text-xs font-medium">
                            <div class="text-gray-400 italic">
                                @if ($percent < 100)
                                    {{ $deliveredInTransit > 0 ? $deliveredInTransit . ' items en ruta (sin validar)' : 'Recolección en progreso' }}
                                @else
                                    Entrega Total Completada
                                @endif
                            </div>
                            <div class="text-emerald-600 dark:text-emerald-400">{{ $percent }}% Confirmado</div>
                        </div>
                    </div>
                </div>

                <!-- Box Contents Card -->
                <div
                    class="rounded-2xl border border-gray-200 bg-white overflow-hidden dark:border-white/[0.05] dark:bg-white/3">
                    <div class="px-6 py-4 border-b border-gray-100 dark:border-white/[0.05]">
                        <h3 class="text-lg font-bold text-gray-800 dark:text-white/90">Contenido de la Caja</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50 dark:bg-gray-900">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                        Item / Descripción</th>
                                    <th
                                        class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                        Total</th>
                                    <th
                                        class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                        Entregado</th>
                                    <th
                                        class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                        Retornado</th>
                                    <th
                                        class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                        En Caja</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-white/[0.05]">
                                @foreach ($distribution->items as $item)
                                    @php
                                        // Specific calculation purely for this row
                                        $rowConfirmed = $item->dropItems
                                            ->filter(
                                                fn($di) => $di->drop &&
                                                    ($di->drop->status === 'delivered' || $di->drop->confirmed_at),
                                            )
                                            ->sum('quantity');
                                        $rowDroppedTotal = $item->dropItems->sum('quantity');
                                        $rowTransit = $rowDroppedTotal - $rowConfirmed;

                                        $itemReturned = $item->returned_to_stock;
                                        // Items effectively still in the box (not dropped yet)
                                        $itemInBox = $item->quantity - $rowDroppedTotal - $itemReturned;
                                    @endphp
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <div
                                                    class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100 text-blue-600 dark:bg-blue-500/10">
                                                    <span class="material-symbols-outlined">
                                                        {{ $item->itemable_type == 'App\Models\GpsDevice' ? 'terminal' : 'category' }}
                                                    </span>
                                                </div>
                                                <div>
                                                    <p class="text-sm font-bold text-gray-800 dark:text-white/90">
                                                        {{ $item->itemable?->imei ?? $item->itemable?->name ?? 'N/A' }}
                                                    </p>
                                                    <p class="text-xs text-gray-400">
                                                        {{ $item->itemable_type == 'App\Models\GpsDevice' ? 'Dispositivo GPS' : 'Material / Consumible' }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td
                                            class="px-6 py-4 text-center text-sm font-medium text-gray-800 dark:text-white/90">
                                            {{ $item->quantity }}</td>
                                        <td class="px-6 py-4 text-center">
                                            <div class="flex flex-col items-center">
                                                <span
                                                    class="text-sm font-bold text-emerald-600 dark:text-emerald-400">{{ $rowConfirmed }}</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span
                                                class="text-sm font-bold text-blue-600 dark:text-blue-400">{{ $itemReturned }}</span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span
                                                class="text-sm font-bold {{ $itemInBox > 0 ? 'text-gray-600 dark:text-gray-300' : 'text-gray-300 dark:text-gray-600' }}">{{ $itemInBox }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Side: Technician & History -->
            <div class="space-y-6">
                <!-- Assignment Info -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-white/[0.05] dark:bg-white/3">
                    <h3 class="text-lg font-bold text-gray-800 dark:text-white/90 mb-6">Asignación</h3>

                    <div class="space-y-6">
                        <div class="flex items-start gap-4">
                            <div
                                class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-blue-600 dark:bg-blue-500/10">
                                <span class="material-symbols-outlined text-2xl">person</span>
                            </div>
                            <div>
                                <p class="text-xs font-medium text-gray-400 uppercase tracking-widest mb-1">Técnico
                                    Receptor
                                </p>
                                <p class="text-base font-bold text-gray-800 dark:text-white/90">
                                    {{ $distribution->recipient->name }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4">
                            <div
                                class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-50 text-green-600 dark:bg-green-500/10 dark:text-green-400">
                                <span class="material-symbols-outlined text-2xl">location_on</span>
                            </div>
                            <div>
                                <p class="text-xs font-medium text-gray-400 uppercase tracking-widest mb-1">Punto de
                                    Entrega
                                </p>
                                <p class="text-base font-bold text-gray-800 dark:text-white/90">
                                    {{ $distribution->destination }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Timeline / Drop History -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-white/[0.05] dark:bg-white/3">
                    <h3 class="text-lg font-bold text-gray-800 dark:text-white/90 mb-6">Historial de Paradas</h3>

                    <div
                        class="relative pl-8 space-y-8 before:absolute before:left-2.75 before:top-2 before:h-full before:w-px before:bg-gray-100 dark:before:bg-white/10 last:before:hidden">
                        <!-- Origin -->
                        <div class="relative">
                            <span
                                class="absolute -left-7.25 top-1 flex h-5.5 w-5.5 items-center justify-center rounded-full bg-blue-500 text-white ring-4 ring-white dark:ring-gray-900 z-10">
                                <span class="material-symbols-outlined text-xs">home</span>
                            </span>
                            <div class="flex flex-col">
                                <p class="text-sm font-bold text-gray-800 dark:text-white/90">Salida de UTH
                                    Oficinas Monitoreo
                                </p>
                                <p class="text-xs text-gray-400 mt-1">{{ $distribution->created_at->format('d/m/Y H:i') }}
                                </p>
                                <div
                                    class="mt-2 bg-gray-50 p-3 rounded-xl border border-gray-100 dark:bg-white/5 dark:border-white/5">
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                                        Caja maestra generada por <span
                                            class="font-bold text-gray-700 dark:text-white/80">{{ $distribution->issuer->name }}</span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Drops -->
                        @forelse($distribution->drops as $drop)
                            <div class="relative">
                                <span
                                    class="absolute -left-7.25 top-1 flex h-5.5 w-5.5 items-center justify-center rounded-full bg-emerald-500 text-white ring-4 ring-white dark:ring-gray-900 z-10">
                                    <span class="material-symbols-outlined text-xs">check</span>
                                </span>
                                <div class="flex flex-col">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="text-sm font-bold text-gray-800 dark:text-white/90">
                                                {{ $drop->location_name }}
                                            </p>
                                            @php
                                                $vCode = $drop->verification_code ?? $drop->validation_code;
                                            @endphp
                                            @if ($vCode)
                                                <div class="mt-1 flex items-center gap-1">
                                                    <span
                                                        class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Cód:</span>
                                                    <span
                                                        class="px-1.5 py-0.5 bg-gray-100 text-xs font-mono font-bold text-black border border-gray-200 rounded select-all dark:bg-gray-800 dark:text-gray-200 dark:border-gray-700">{{ $vCode }}</span>
                                                </div>
                                            @endif
                                            <p class="text-xs text-gray-400 mt-1">
                                                {{ $drop->created_at->format('d/m/Y H:i') }}</p>
                                        </div>
                                    </div>

                                    <div class="mt-3 space-y-2">
                                        @foreach ($drop->dropItems as $dropItem)
                                            <div
                                                class="group relative flex items-center justify-between gap-2 bg-emerald-50/50 dark:bg-emerald-500/5 px-3 py-2 rounded-xl border border-emerald-100/50 dark:border-emerald-500/10 transition-all hover:bg-emerald-100/50 hover:border-emerald-200">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-white text-emerald-600 shadow-sm dark:bg-emerald-500/20 dark:text-emerald-400">
                                                        <span class="material-symbols-outlined text-[14px]">local_shipping</span>
                                                    </span>
                                                    <p class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400 truncate">
                                                        {{ $dropItem->quantity }}x
                                                        <span class="select-all">{{ $dropItem->distributionItem->itemable?->imei ?? $dropItem->distributionItem->itemable?->name ?? 'N/A' }}</span>
                                                    </p>
                                                </div>

                                                <!-- Copy Button -->
                                                @if($dropItem->distributionItem->itemable_type === 'App\Models\GpsDevice' && isset($dropItem->distributionItem->itemable->imei))
                                                    <button type="button"
                                                        x-data="{ copied: false }"
                                                        @click="
                                                            navigator.clipboard.writeText('{{ $dropItem->distributionItem->itemable->imei }}');
                                                            copied = true;
                                                            setTimeout(() => copied = false, 2000);
                                                        "
                                                        class="opacity-0 transition-opacity group-hover:opacity-100 flex h-6 w-6 items-center justify-center rounded-md bg-white text-gray-400 hover:text-emerald-600 shadow-sm dark:bg-gray-800 dark:hover:text-emerald-400">
                                                        <span class="material-symbols-outlined text-[12px]" x-text="copied ? 'check' : 'content_copy'"></span>
                                                    </button>
                                                @endif
                                            </div>
                                        @endforeach

                                        @if ($drop->returns->count() > 0)
                                            <div class="mt-2 space-y-1.5">
                                                <p
                                                    class="text-[10px] font-black text-orange-600 uppercase tracking-wider ml-1">
                                                    Equipos Recibidos p/ Soporte</p>
                                                @foreach ($drop->returns as $ret)
                                                    <div
                                                        class="group relative flex items-center justify-between gap-2 bg-orange-50/50 dark:bg-orange-500/5 px-3 py-2 rounded-xl border border-orange-100/50 dark:border-orange-500/10 transition-all hover:bg-orange-100/50 hover:border-orange-200">
                                                        <div class="flex items-center gap-2 min-w-0">
                                                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-white text-orange-600 shadow-sm dark:bg-orange-500/20 dark:text-orange-400">
                                                                <span class="material-symbols-outlined text-[14px]">restart_alt</span>
                                                            </span>
                                                            <p class="text-[11px] font-bold text-orange-700 dark:text-orange-400 truncate select-all">
                                                                {{ $ret->item->imei ?? ($ret->notes ?? 'Equipo Desconocido') }}
                                                            </p>
                                                        </div>

                                                        <div class="flex items-center gap-2">
                                                            @if($ret->item && isset($ret->item->imei))
                                                                <button type="button"
                                                                    x-data="{ copied: false }"
                                                                    @click="
                                                                        navigator.clipboard.writeText('{{ $ret->item->imei }}');
                                                                        copied = true;
                                                                        setTimeout(() => copied = false, 2000);
                                                                    "
                                                                    class="opacity-0 transition-opacity group-hover:opacity-100 flex h-6 w-6 items-center justify-center rounded-md bg-white text-gray-400 hover:text-orange-600 shadow-sm dark:bg-gray-800 dark:hover:text-orange-400">
                                                                    <span class="material-symbols-outlined text-[12px]" x-text="copied ? 'check' : 'content_copy'"></span>
                                                                </button>
                                                            @endif

                                                            @if ($ret->confirmed_at)
                                                                <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400" title="Confirmado">
                                                                    <span class="material-symbols-outlined text-[11px]">verified</span>
                                                                </span>
                                                            @else
                                                                <span class="rounded bg-orange-100 px-1.5 py-0.5 text-[9px] font-black uppercase text-orange-600 dark:bg-orange-500/20 dark:text-orange-400">Pendiente</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif

                                    </div>

                                    @if ($drop->notes)
                                        <div class="mt-3 border-l-2 border-emerald-200 dark:border-emerald-900 pl-3">
                                            <p class="text-xs text-gray-500 italic dark:text-gray-400">
                                                "{{ $drop->notes }}"
                                            </p>
                                        </div>
                                    @endif

                                    <div class="mt-5 flex justify-center w-full">
                                        @if ($drop->status === 'delivered' || $drop->confirmed_at)
                                            <div
                                                class="flex w-full sm:w-80 items-center justify-center gap-2 rounded-2xl bg-emerald-50 px-5 py-3 text-sm font-black uppercase tracking-widest text-emerald-600 border border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/30 shadow-sm">
                                                <i class="fa-solid fa-circle-check text-lg"></i>
                                                Entregado
                                            </div>
                                        @else
                                            @can('distributions.validate')
                                                <a href="{{ route('inventory.drops.validate', $drop->id) }}"
                                                    class="flex w-full sm:w-80 items-center justify-center gap-2 rounded-2xl bg-brand-600 px-6 py-3.5 text-sm font-black uppercase tracking-widest text-white hover:bg-brand-700 transition shadow-lg shadow-brand-200 dark:shadow-none hover:scale-[1.02] active:scale-[0.98]">
                                                    <i class="fa-solid fa-key text-lg"></i>
                                                    Validar Entrega
                                                </a>
                                            @else
                                                <div class="text-xs text-gray-400 italic">Pendiente de validación</div>
                                            @endcan
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div
                                class="flex flex-col items-center justify-center py-6 bg-gray-50/50 dark:bg-white/5 rounded-2xl border-2 border-dashed border-gray-100 dark:border-white/5">
                                <span
                                    class="material-symbols-outlined text-3xl text-gray-300 animate-pulse">schedule</span>
                                <p class="text-xs text-gray-400 mt-2 font-medium">Buscando primera parada...</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
