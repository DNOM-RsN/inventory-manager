<div class="flex justify-end gap-2">
    @can('sim_cards.validate')
        @if($batch->received_count < $batch->sim_cards_count)
            <a href="{{ route('sim-cards.validate', $batch->id) }}" class="text-emerald-500 hover:text-emerald-700" title="Validar">
                <span class="material-symbols-outlined text-xl">qr_code_scanner</span>
            </a>
        @endif
    @endcan

    @can('sim_cards.view')
        <a href="{{ route('sim-cards.show', $batch->id) }}" class="text-blue-500 hover:text-blue-700" title="Ver Detalles">
            <span class="material-symbols-outlined text-xl">visibility</span>
        </a>
    @endcan

    @can('sim_cards.delete')
        <button type="button" onclick="confirmDelete('{{ $batch->id }}', '{{ addslashes($batch->name) }}')" class="text-red-500 hover:text-red-700" title="Eliminar">
            <span class="material-symbols-outlined text-xl">delete</span>
        </button>
    @endcan
</div>
