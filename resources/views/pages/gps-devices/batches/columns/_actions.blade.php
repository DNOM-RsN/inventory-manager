<div class="flex items-center justify-end gap-2">
    @if($batch->received_count < $batch->devices_count && auth()->user()->can('gps_devices.validate'))
        <a href="{{ route('gps-batches.validate', $batch->id) }}" 
           class="text-gray-400 hover:text-brand-500 transition-colors" title="Validar Lote">
            <span class="material-symbols-outlined text-[20px]">qr_code_scanner</span>
        </a>
    @endif

    <a href="{{ route('gps-batches.show', $batch->id) }}" 
       class="text-gray-400 hover:text-brand-500 transition-colors" title="Ver Detalles">
        <span class="material-symbols-outlined text-[20px]">visibility</span>
    </a>

    @can('gps_batches.edit')
        <a href="{{ route('gps-batches.edit', $batch->id) }}" 
           class="text-gray-400 hover:text-blue-500 transition-colors" title="Editar Lote">
            <span class="material-symbols-outlined text-[20px]">edit</span>
        </a>
    @endcan

    @can('gps_batches.delete')
        <button onclick="deleteBatch({{ $batch->id }})" 
                class="text-gray-400 hover:text-red-600 transition-colors" title="Eliminar Lote">
            <span class="material-symbols-outlined text-[20px]">delete_forever</span>
        </button>
    @endcan
</div>
