/**
 * Helpers para renderizado de estados unificados en el sistema de inventario.
 */

export const getGpsStatusBadge = (status) => {
    const statusMap = {
        'stock': {
            class: 'bg-blue-50 text-blue-600 ring-1 ring-blue-600/10 dark:bg-blue-500/10 dark:text-blue-400',
            label: 'En Stock'
        },
        'checked': {
            class: 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-600/10 dark:bg-emerald-500/10 dark:text-emerald-400',
            label: 'Revisado'
        },
        'programmed': {
            class: 'bg-indigo-50 text-indigo-600 ring-1 ring-indigo-600/10 dark:bg-indigo-500/10 dark:text-indigo-400',
            label: 'Programado'
        },
        'installed': {
            class: 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-600/10 dark:bg-emerald-500/10 dark:text-emerald-400',
            label: 'Instalado'
        },
        'distributed': {
            class: 'bg-purple-50 text-purple-600 ring-1 ring-purple-600/10 dark:bg-purple-500/10 dark:text-purple-400',
            label: 'Distribuido'
        },
        'damaged': {
            class: 'bg-rose-50 text-rose-600 ring-1 ring-rose-600/10 dark:bg-rose-500/10 dark:text-rose-400',
            label: 'Dañado'
        },
        'pending_check': {
            class: 'bg-amber-50 text-amber-600 ring-1 ring-amber-600/10 dark:bg-amber-500/10 dark:text-amber-400',
            label: 'Pendiente Revisión'
        },
        'pending_reception': {
            class: 'bg-amber-50 text-amber-600 ring-1 ring-amber-600/10 dark:bg-amber-500/10 dark:text-amber-400',
            label: 'Pendiente Recepción'
        },
        'desinstalado': {
            class: 'bg-orange-50 text-orange-600 ring-1 ring-orange-600/10 dark:bg-orange-500/10 dark:text-orange-400',
            label: 'Desinstalado'
        }
    };

    const config = statusMap[status] || {
        class: 'bg-gray-50 text-gray-600 ring-1 ring-gray-600/10',
        label: status
    };

    return `<span class="inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-black uppercase tracking-tighter ${config.class}">${config.label}</span>`;
};

window.getGpsStatusBadge = getGpsStatusBadge;
