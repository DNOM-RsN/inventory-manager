import { initTailwindDataTable } from "../../utils/datatable-helper";

$(document).ready(function() {
    const config = window.pageConfig || {};
    const syncData = config.syncData || [];

    initTailwindDataTable('#sync-preview-table', {
        data: syncData,
        pageLength: 25,
        dom: 'frtip',
        columns: [
            { 
                data: 'imei',
                render: data => `
                    <div class="flex items-center gap-2 font-mono text-xs font-black tracking-widest text-gray-800 dark:text-gray-300">
                        <span class="material-symbols-outlined text-gray-400 text-sm">barcode_scanner</span>
                        ${data}
                    </div>`
            },
            { 
                data: 'localizador',
                render: data => `<span class="text-xs font-bold text-gray-600 dark:text-gray-300">${data || '<i class="text-gray-400 font-normal">N/A</i>'}</span>`
            },
            { 
                data: 'grupo',
                render: data => `<span class="text-[10px] font-black text-gray-400 uppercase tracking-tight">${data || '(Sin Grupo)'}</span>`
            },
            { 
                data: 'point_id',
                className: 'text-center',
                render: function(data, type, row) {
                    if (data) {
                        return `<span class="badge badge-success">MOVER A PD #${data}</span>`;
                    } else if (row.grupo) {
                        return `<span class="badge badge-amber">ASIGNAR A PD ACTUAL</span>`;
                    } else {
                        return `<span class="badge badge-gray">SÓLO INSTALADO</span>`;
                    }
                }
            }
        ],
        order: [[0, 'asc']]
    });

    $('#sync-confirm-form').on('submit', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: 'Procesando Sincronización',
            text: 'Estamos vinculando los equipos y actualizando estados. Por favor, no cierres esta ventana.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            },
            customClass: {
                popup: 'rounded-2xl border-none shadow-2xl',
                title: 'text-lg font-black uppercase tracking-tight text-gray-900',
                htmlContainer: 'text-sm font-medium text-gray-500'
            }
        });

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        title: '¡Éxito!',
                        text: response.message,
                        icon: 'success',
                        confirmButtonText: 'Ir al Inventario',
                        customClass: {
                            confirmButton: 'rounded-xl bg-brand-600 px-8 py-3 text-xs font-black uppercase tracking-widest text-white shadow-xl shadow-brand-500/25 transition-all hover:bg-brand-700 active:scale-95 border-none outline-none'
                        }
                    }).then(() => {
                        window.location.href = config.routes.gpsIndex;
                    });
                }
            },
            error: function(xhr) {
                Swal.fire({
                    title: 'Error en Proceso',
                    text: xhr.responseJSON?.message || 'Ocurrió un error inesperado durante la sincronización.',
                    icon: 'error',
                    customClass: {
                        confirmButton: 'rounded-xl bg-gray-900 px-8 py-3 text-xs font-black uppercase tracking-widest text-white transition-all border-none outline-none'
                    }
                });
            }
        });
    });
});
