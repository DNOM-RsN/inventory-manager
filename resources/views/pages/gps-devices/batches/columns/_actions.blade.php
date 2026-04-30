<div class="flex justify-end gap-2">
    @if($batch->received_count < $batch->devices_count && auth()->user()->can('gps_devices.validate'))
        <a href="{{ route('gps-batches.validate', $batch->id) }}" 
           class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter bg-linear-to-r from-brand-600 to-indigo-600 text-white shadow-lg hover:from-brand-500 hover:to-indigo-500 text-xs h-8">
            <span class="material-symbols-outlined !text-sm">qr_code_scanner</span> Validar
        </a>
    @endif

    <a href="{{ route('gps-batches.show', $batch->id) }}" 
       class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-slate-200 bg-transparent text-slate-700 hover:border-slate-300 hover:bg-slate-50 text-xs h-8">
        <span class="material-symbols-outlined !text-sm">visibility</span> Ver
    </a>

    @can('gps_batches.edit')
        <a href="{{ route('gps-batches.edit', $batch->id) }}" 
           class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-slate-200 bg-transparent text-slate-700 hover:border-slate-300 hover:bg-slate-50 text-xs h-8">
            <span class="material-symbols-outlined !text-sm">edit</span>
        </a>
    @endcan

    @can('gps_batches.delete')
        <button onclick="deleteBatch({{ $batch->id }})" 
                class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-red-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-slate-200 bg-transparent text-red-600 hover:border-red-300 hover:bg-red-50 text-xs h-8">
            <span class="material-symbols-outlined !text-sm">delete</span>
        </button>
    @endcan
</div>
