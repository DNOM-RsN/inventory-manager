$(document).ready(function() {
    var $table = $('#installationsTable');
    var ajaxUrl = $table.data('ajax-url');

    var exportFormatter = {
        body: function(data, row, column, node) {
            if (!node) return data;
            var $node = $(node);
            var $clone = $node.clone();
            $clone.find('.material-symbols-outlined, .material-icons').remove();
            return $clone.text().replace(/\s+/g, ' ').trim();
        }
    };

    var table = $table.DataTable({
        processing: true,
        serverSide: true,
        ajax: ajaxUrl,
        deferRender: true,
        columns: [
            { 
                data: 'DT_RowIndex', 
                name: 'DT_RowIndex',
                orderable: false,
                searchable: false,
                className: 'font-mono text-xs font-bold text-gray-500 text-center'
            },
            {
                data: 'folio',
                name: 'folio',
                className: 'font-mono text-xs font-bold text-brand-600',
                render: function(data) {
                    return data ? '#' + data : 'N/A';
                }
            },
            { 
                data: 'document_name_alias_text', 
                name: 'document_name_alias_text',
                className: 'font-bold text-gray-900 dark:text-white',
                render: function(data, type, row) {
                    return `<span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[16px] text-gray-400">directions_car</span> ${data || 'N/A'}</span>`;
                }
            },
            { 
                data: 'client_name', 
                name: 'client_name',
                orderable: false,
                searchable: false,
                className: 'font-medium text-gray-700 dark:text-gray-300'
            },
            { 
                data: 'document_device_model', 
                name: 'document_device_model',
                className: 'text-gray-600 dark:text-gray-400 font-mono text-xs'
            },
            {
                data: 'sensors_count_badge',
                name: 'sensors_count',
                orderable: true,
                searchable: false,
                className: 'text-center'
            },
            { 
                data: 'document_work_type', 
                name: 'document_work_type',
                className: 'text-gray-600 dark:text-gray-400'
            },
            { 
                data: 'status_badge', 
                name: 'status_badge',
                orderable: false,
                searchable: false,
                className: 'text-center'
            },
            { 
                data: 'created_at_formatted', 
                name: 'updated_at',
                orderable: true,
                searchable: false,
                className: 'text-gray-500 dark:text-gray-400 text-xs'
            },
            { 
                data: 'actions', 
                name: 'actions',
                orderable: false, 
                searchable: false,
                className: 'text-center'
            }
        ],
        dom: '<"flex flex-wrap items-center justify-between gap-4 mb-4"B>rt<"flex justify-between items-center mt-4"<"flex items-center gap-4"il>p>',
        buttons: [
            {
                extend: 'csv',
                text: '<span class="material-symbols-outlined text-sm! mr-1">csv</span> CSV',
                exportOptions: { columns: ':not(:last-child)', format: exportFormatter }
            },
            {
                extend: 'excel',
                text: '<span class="material-symbols-outlined text-sm! mr-1">table_view</span> Excel',
                exportOptions: { columns: ':not(:last-child)', format: exportFormatter }
            },
            {
                extend: 'pdf',
                text: '<span class="material-symbols-outlined text-sm! mr-1">picture_as_pdf</span> PDF',
                exportOptions: { columns: ':not(:last-child)', format: exportFormatter }
            }
        ],
        language: {
            "sProcessing":     "Procesando...",
            "sLengthMenu":     "Mostrar _MENU_ registros",
            "sZeroRecords":    "No se encontraron resultados",
            "sEmptyTable":     "Ningún dato disponible en esta tabla",
            "sInfo":           "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
            "sInfoEmpty":      "Mostrando registros del 0 al 0 de un total de 0 registros",
            "sInfoFiltered":   "(filtrado de un total de _MAX_ registros)",
            "sInfoPostFix":    "",
            "sSearch":         "Buscar:",
            "sUrl":            "",
            "sInfoThousands":  ",",
            "sLoadingRecords": "Cargando...",
            "oPaginate": {
                "sFirst":    "Primero",
                "sLast":     "Último",
                "sNext":     "Siguiente",
                "sPrevious": "Anterior"
            },
            "oAria": {
                "sSortAscending":  ": Activar para ordenar la columna de manera ascendente",
                "sSortDescending": ": Activar para ordenar la columna de manera descendente"
            }
        },
        pageLength: 25,
        lengthMenu: [[25, 50, 100], [25, 50, 100]],
        order: [[8, "desc"]],
        createdRow: function(row, data, dataIndex) {
            $(row).addClass('hover:bg-gray-50/50 dark:hover:bg-gray-900/10 transition-colors');
            $('td', row).addClass('px-4 py-3 align-middle');
        }
    });
});
