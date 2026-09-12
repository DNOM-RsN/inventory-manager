@props([
    'id', 
    'ajaxUrl' => null, 
    'columns', 
    'exportColumns' => ':not(.no-export)',
    'order' => '[[0, "asc"]]',
    'pageLength' => 25,
    'ajaxData' => null
])

@push('scripts')
<script>
    $(document).ready(function() {
        var exportFormatter = {
            body: function(data, row, column, node) {
                if (!node) return data; // if DOM wasn't rendered (server-side all export)
                var $node = $(node);
                var $clone = $node.clone();
                $clone.find('.material-symbols-outlined, .material-icons').remove();
                return $clone.text().replace(/\s+/g, ' ').trim();
            }
        };

        function serverSideExportAction(e, dt, button, config) {
            var self = this;
            var oldStart = dt.settings()[0]._iDisplayStart;

            dt.one('preXhr', function (e, s, data) {
                data.start = 0;
                data.length = -1; // Pedir todos los datos al backend

                dt.one('preDraw', function (e, settings) {
                    var type = '';
                    if (button[0].className.indexOf('buttons-csv') >= 0) type = 'csvHtml5';
                    else if (button[0].className.indexOf('buttons-excel') >= 0) type = 'excelHtml5';
                    else if (button[0].className.indexOf('buttons-pdf') >= 0) type = 'pdfHtml5';
                    else if (button[0].className.indexOf('buttons-print') >= 0) type = 'print';

                    if (type) {
                        $.fn.dataTable.ext.buttons[type].action.call(self, e, dt, button, config);
                    }

                    dt.one('preXhr', function (e, s, data) {
                        settings._iDisplayStart = oldStart;
                        data.start = oldStart;
                    });

                    // Restaurar discretamente la visualización a la página original
                    setTimeout(dt.ajax.reload, 0);

                    // Cancelar este dibujado masivo en DOM para que no se congele el navegador
                    return false;
                });
            });

            dt.ajax.reload();
        }

        var $table = $('#{{ $id }}');

        // Inyectar automáticamente la columna # en el header si no existe
        if ($table.find('thead th.index-column').length === 0) {
            $table.find('thead tr').each(function() {
                $(this).prepend('<th class="index-column text-center text-gray-400" style="width: 40px !important">#</th>');
            });
            if ($table.find('tfoot').length > 0) {
                $table.find('tfoot tr').prepend('<th class="index-column"></th>');
            }
        }

        var table = $table.DataTable({
            destroy: true,
            processing: true,
            serverSide: {{ $ajaxUrl ? 'true' : 'false' }},
            @if($ajaxUrl)
            ajax: {
                url: '{!! $ajaxUrl !!}',
                data: function(d) {
                    @if($ajaxData)
                        {!! $ajaxData !!}
                    @endif
                }
            },
            @endif
            deferRender: true,
            columns: [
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
                {!! $columns !!}
            ],
            dom: '<"flex flex-wrap items-center justify-between gap-4 mb-4"B>rt<"flex justify-between items-center mt-4"<"flex items-center gap-4"il>p>',
            buttons: [
                {
                    extend: 'csv',
                    text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                    exportOptions: { columns: '{!! $exportColumns !!}', format: exportFormatter },
                    action: function(e, dt, button, config) { dt.page.info().serverSide ? serverSideExportAction.call(this, e, dt, button, config) : $.fn.dataTable.ext.buttons.csvHtml5.action.call(this, e, dt, button, config); }
                },
                {
                    extend: 'excel',
                    text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                    exportOptions: { columns: '{!! $exportColumns !!}', format: exportFormatter },
                    action: function(e, dt, button, config) { dt.page.info().serverSide ? serverSideExportAction.call(this, e, dt, button, config) : $.fn.dataTable.ext.buttons.excelHtml5.action.call(this, e, dt, button, config); }
                },
                {
                    extend: 'pdf',
                    text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                    orientation: 'portrait',
                    pageSize: 'A4',
                    exportOptions: { columns: '{!! $exportColumns !!}', format: exportFormatter },
                    action: function(e, dt, button, config) { dt.page.info().serverSide ? serverSideExportAction.call(this, e, dt, button, config) : $.fn.dataTable.ext.buttons.pdfHtml5.action.call(this, e, dt, button, config); }
                },
                {
                    extend: 'print',
                    text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                    exportOptions: { columns: '{!! $exportColumns !!}', format: exportFormatter },
                    action: function(e, dt, button, config) { dt.page.info().serverSide ? serverSideExportAction.call(this, e, dt, button, config) : $.fn.dataTable.ext.buttons.print.action.call(this, e, dt, button, config); }
                }
            ],
            language: window.DATATABLES_ES_LA,
            pageLength: {{ $pageLength }},
            lengthMenu: [[25, 50, 100, 500], [25, 50, 100, 500]],
            order: {!! $order !!},
            createdRow: function(row, data, dataIndex) {
                $(row).addClass('hover:bg-gray-50/50 dark:hover:bg-gray-900/10 transition-colors');
                $('td', row).addClass('px-6 py-4');
            }
        });
    });
</script>
@endpush
