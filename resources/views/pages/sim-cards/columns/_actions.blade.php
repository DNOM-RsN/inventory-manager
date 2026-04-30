<div class="flex justify-end gap-2">
    @can('sim_cards.validate')
        @if($batch->received_count < $batch->sim_cards_count)
            <a href="{{ route('sim-cards.validate', $batch->id) }}" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter bg-linear-to-r from-brand-600 to-indigo-600 text-white shadow-lg hover:from-brand-500 hover:to-indigo-500 text-xs h-8">
                <span class="material-symbols-outlined !text-sm">qr_code_scanner</span> Validar
            </a>
        @endif
    @endcan

    @can('sim_cards.view')
        <a href="{{ route('sim-cards.show', $batch->id) }}" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-brand-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-slate-200 bg-transparent text-slate-700 hover:border-slate-300 hover:bg-slate-50 text-xs h-8">
            <span class="material-symbols-outlined !text-sm">visibility</span> Ver
        </a>
    @endcan

    @can('sim_cards.delete')
        <button type="button" onclick="confirmDelete('{{ $batch->id }}', '{{ addslashes($batch->name) }}')" class="inline-flex shrink-0 items-center justify-center gap-2 transition-all ring-offset-white focus-visible:outline-none focus:ring-4 focus:ring-red-500/20 disabled:pointer-events-none disabled:opacity-50 !rounded-lg !px-3 font-black uppercase tracking-tighter border-2 border-red-200 bg-transparent text-red-600 hover:border-red-300 hover:bg-red-50 text-xs h-8">
            <span class="material-symbols-outlined !text-sm">delete</span> Eliminar
        </button>
    @endcan
</div>
