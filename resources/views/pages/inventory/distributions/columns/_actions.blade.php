<div class="flex items-center justify-end gap-2">
    <a href="{{ route('inventory.distributions.show', $distribution) }}" 
       class="text-gray-400 hover:text-brand-500 transition-colors" 
       title="Ver Detalle">
        <span class="material-symbols-outlined text-[20px]">visibility</span>
    </a>
    <a href="{{ route('inventory.distributions.print', $distribution) }}" 
       target="_blank" 
       class="text-gray-400 hover:text-blue-500 transition-colors" 
       title="Imprimir Guía">
        <span class="material-symbols-outlined text-[20px]">print</span>
    </a>
</div>
