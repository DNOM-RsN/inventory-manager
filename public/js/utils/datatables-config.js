// utils/datatables-config.js
// Configuración global estandarizada para DataTables en la aplicación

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
 * Inicializa un DataTable con configuración predeterminada de UI, traducciones
 * y botones de exportación integrados, reduciendo la repetición de código.
 * 
 * @param {string} selector - Selector jQuery de la tabla (ej. '#users-table')
 * @param {object} customConfig - Objeto con opciones extra de DataTable para sobrescribir
 * @returns {object} Referencia a la instancia de DataTable
 */
window.initTailwindDataTable = function(selector, customConfig = {}) {
    const exportFormatter = window.getExportFormatter();
    
    // Configuración base optimizada para Tailwind y los estilos del layout global
    const defaultConfig = {
        // Por defecto: Botones (B), Tabla (rt), Info (i), Paginador (p)
        dom: '<"flex justify-start mb-4"B>rt<"flex justify-between items-center mt-4"ip>',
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
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        pageLength: 15,
        // Al fusionar customConfig, evitamos mutar directamente
        ...customConfig
    };

    // Fusión profunda rudimentaria para textos de lenguaje vacíos específicos de view si existen
    if (customConfig.language && customConfig.language.emptyTable) {
        defaultConfig.language.emptyTable = customConfig.language.emptyTable;
    }

    return $(selector).DataTable(defaultConfig);
};
