@php
    $total = 0;
    $reconciled = 0;

    foreach ($distribution->drops as $drop) {
        $total++;
        if ($drop->status === 'delivered' || $drop->status === 'confirmed') {
            $reconciled++;
        }
    }

    $percentage = $total > 0 ? round(($reconciled / $total) * 100) : 0;
    $statusColor = $percentage == 100 ? 'emerald' : ($percentage > 0 ? 'amber' : 'gray');
    $statusText = $percentage == 100 ? 'Entregado' : ($percentage > 0 ? 'En Proceso' : 'Pendiente');
@endphp

<div class="flex flex-col gap-1.5 min-w-[120px] mx-auto">
    <div class="flex items-center justify-between px-0.5">
        <span class="text-[10px] font-bold uppercase tracking-wider text-{{ $statusColor }}-600 dark:text-{{ $statusColor }}-400">
            {{ $statusText }}
        </span>
        <span class="text-[10px] font-black text-gray-400">{{ $percentage }}%</span>
    </div>
    <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/5">
        <div class="h-full rounded-full bg-{{ $statusColor }}-500 transition-all duration-500" 
             style="width: {{ $percentage }}%"></div>
    </div>
</div>
