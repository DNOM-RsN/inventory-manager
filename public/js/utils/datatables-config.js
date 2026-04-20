// utils/datatables-config.js
// Configuración global estandarizada y optimizada para DataTables

// Traducción al español integrada para evitar peticiones externas (CDN) y mejorar velocidad
window.DATATABLES_ES_LA = {
    processing: "Procesando...",
    search: "Buscar:",
    lengthMenu: "Ver _MENU_ por página",
    info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
    infoEmpty: "Mostrando 0 a 0 de 0 registros",
    infoFiltered: "(filtrado de _MAX_ registros totales)",
    infoPostFix: "",
    loadingRecords: "Cargando...",
    zeroRecords: "No se encontraron resultados",
    emptyTable: "No hay datos disponibles en la tabla",
    paginate: {
        first: "Primero",
        previous: "Anterior",
        next: "Siguiente",
        last: "Último"
    },
    aria: {
        sortAscending: ": activar para ordenar la columna de manera ascendente",
        sortDescending: ": activar para ordenar la columna de manera descendente"
    },
    buttons: {
        copy: "Copiar",
        colvis: "Visibilidad",
        collection: "Colección",
        colvisRestore: "Restaurar visibilidad",
        pageLength: {
            "-1": "Mostrar todas las filas",
            _: "Mostrar %d filas"
        }
    }
};

window.getExportFormatter = function() {
    return {
        body: function(data, row, column, node) {
            var $node = $(node);
            var $clone = $node.clone();
            $clone.find('.material-symbols-outlined, .material-icons, img').remove();
            return $clone.text().replace(/\s+/g, ' ').trim();
        }
    };
};

/**
 * Inicializa un DataTable con configuración optimizada.
 * @param {string} selector - Selector jQuery de la tabla
 * @param {object} customConfig - Opciones extra
 */
window.initTailwindDataTable = function(selector, customConfig = {}) {
    const $table = $(selector);
    if (!$table.length) return null;

    // Inyectar columna # solo si es necesario y no existe (Optimización de DOM)
    if ($table.find('thead th.index-column').length === 0) {
        $table.find('thead tr:first').prepend('<th class="index-column text-center text-gray-400" style="width: 40px !important">#</th>');
        $table.find('tfoot tr:first').prepend('<th class="index-column"></th>');
    }

    const exportFormatter = window.getExportFormatter();
    
    const defaultConfig = {
        dom: '<"flex flex-wrap items-center justify-between gap-4 mb-4"B>rt<"flex justify-between items-center mt-4"<"flex items-center gap-4"il>p>',
        deferRender: true, // Mejora rendimiento en datasets grandes
        buttons: [
            {
                extend: 'csv',
                text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                exportOptions: { columns: ':visible:not(.no-export)', format: exportFormatter }
            },
            {
                extend: 'excel',
                text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                exportOptions: { columns: ':visible:not(.no-export)', format: exportFormatter }
            },
            {
                extend: 'pdf',
                text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                orientation: customConfig.pdfOrientation || 'portrait',
                pageSize: 'A4',
                exportOptions: { columns: ':visible:not(.no-export)', format: exportFormatter }
            },
            {
                extend: 'print',
                text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                exportOptions: { columns: ':visible:not(.no-export)', format: exportFormatter }
            }
        ],
        language: window.DATATABLES_ES_LA,
        pageLength: 25,
        lengthMenu: [[25, 50, 100, 500], [25, 50, 100, 500]],
        ...customConfig
    };

    // Index column auto-config
    if (customConfig.columns && !customConfig.disableAutoIndex) {
        defaultConfig.columns = [
            { 
                data: null, 
                orderable: false, 
                searchable: false, 
                className: 'text-center font-black text-gray-400 text-xs',
                width: '40px',
                render: function (data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            },
            ...customConfig.columns
        ];
    }

    return $table.DataTable(defaultConfig);
};
