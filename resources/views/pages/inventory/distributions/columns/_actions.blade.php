<div class="flex items-center justify-center gap-2 text-gray-500 dark:text-gray-400">
    <a href="{{ route('inventory.distributions.show', $distribution) }}" 
       class="flex h-9 w-9 items-center justify-center rounded-lg hover:bg-brand-50 hover:text-brand-600 dark:hover:bg-white/3 transition-colors" 
       title="Ver Detalle">
        <span class="material-symbols-outlined text-xl">visibility</span>
    </a>
    <a href="{{ route('inventory.distributions.print', $distribution) }}" 
       target="_blank" 
       class="flex h-9 w-9 items-center justify-center rounded-lg hover:bg-blue-50 hover:text-blue-600 dark:hover:bg-white/3 transition-colors" 
       title="Imprimir Guía">
        <span class="material-symbols-outlined text-xl">print</span>
    </a>
</div>
