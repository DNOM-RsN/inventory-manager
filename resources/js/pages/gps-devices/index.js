import { initTailwindDataTable, getExportFormatter } from "../../utils/datatable-helper";
import { getGpsStatusBadge } from "../../utils/status-helpers";

$(document).ready(function() {
    const config = window.pageConfig || {};
    
    initTailwindDataTable('#gps-devices-table', {
        processing: true,
        serverSide: true,
        pdfOrientation: 'landscape',
        ajax: {
            url: config.routes.apiData,
            type: "GET",
            data: function(d) {
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.has('point_id')) {
                    d.point_id = urlParams.get('point_id');
                }
                if (urlParams.has('status')) {
                    d.status = urlParams.get('status');
                }
            }
        },
        buttons: [{
                extend: 'csv',
                text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
                    format: getExportFormatter()
                }
            },
            {
                extend: 'excel',
                text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
                    format: getExportFormatter()
                }
            },
            {
                extend: 'pdf',
                text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                orientation: 'landscape',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
                    format: getExportFormatter()
                }
            },
            {
                extend: 'print',
                text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
                    format: getExportFormatter()
                }
            }
        ],
        columns: [{
                data: 'batch_name',
                render: function(data) {
                    if (!data)
                        return '<span class="text-[10px] font-bold text-gray-300 uppercase italic">N/A</span>';
                    return `
                        <div class="flex items-center gap-2">
                            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                                <span class="material-symbols-outlined text-[16px]">inventory_2</span>
                            </div>
                            <span class="text-[11px] font-black text-gray-900 dark:text-gray-100 uppercase tracking-tight">
                                ${data}
                            </span>
                        </div>`;
                }
            },
            {
                data: 'brand',
                render: data =>
                    `<span class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter">${data}</span>`
            },
            {
                data: 'model',
                render: data =>
                    `<span class="text-sm font-black text-gray-900 dark:text-gray-100">${data}</span>`
            },
            {
                data: 'imei',
                render: data => `
                    <div class="flex items-center gap-2 font-mono text-xs font-black tracking-widest text-gray-800 dark:text-gray-300">
                        <span class="material-symbols-outlined text-gray-400 text-sm">barcode_scanner</span>
                        ${data}
                    </div>`
            },
            {
                data: 'distribution_point',
                render: data => `
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-black text-gray-700 dark:text-gray-300 uppercase tracking-tighter">${data}</span>
                    </div>`
            },
            {
                data: 'iccid',
                render: data => data ?
                    `<span class="text-[9px] font-bold text-gray-400 uppercase">${data}</span>` :
                    '<span class="text-[10px] font-bold text-gray-300 uppercase italic">N/A</span>'
            },
            {
                data: 'warehouse_name',
                render: data =>
                    `<span class="text-xs font-black ${data ? 'text-gray-800 dark:text-gray-200' : 'text-gray-300'}">${data || 'N/A'}</span>`
            },
            {
                data: 'box_code',
                render: data => data ? `
                    <div class="flex items-center gap-1 text-[10px] font-black text-blue-500 uppercase">
                        <span class="material-symbols-outlined text-[12px]">package_2</span>
                        ${data}
                    </div>` : '<span class="text-[10px] font-bold text-gray-300 uppercase underline decoration-gray-200">SIN CAJA</span>'
            },
            {
                data: 'status',
                className: 'text-center',
                render: data => getGpsStatusBadge(data)
            },
            {
                data: null,
                orderable: false,
                className: 'text-right',
                render: function(data) {
                    return `
                        <div class="flex justify-end">
                            <a href="${config.routes.gpsBatches}${data.batch_id}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] dark:hover:text-gray-200" title="Ver Lote Original">
                                <span class="material-symbols-outlined !text-sm">visibility</span>
                                Ver
                            </a>
                        </div>`;
                }
            }
        ],
        order: [
            [3, 'asc']
        ],
        columnDefs: [{
            targets: 10,
            orderable: false
        }],
        pageLength: 25
    });
});
