@php
    $total = $batch->sim_cards_count;
    $received = $batch->received_count;
    $percentage = $total > 0 ? round(($received / $total) * 100) : 0;
    $color = $percentage == 100 ? 'bg-emerald-500 shadow-[0_0_10px_rgba(16,185,129,0.3)]' : 'bg-brand-500 shadow-[0_0_10px_rgba(37,99,235,0.3)]';
@endphp

<div class="flex flex-col gap-1.5 min-w-[100px]">
    <div class="flex items-center justify-between text-[9px] font-black uppercase text-gray-400">
        <span>{{ $percentage }}%</span>
    </div>
    <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
        <div class="h-full rounded-full transition-all duration-700 {{ $color }}" style="width: {{ $percentage }}%"></div>
    </div>
</div>
