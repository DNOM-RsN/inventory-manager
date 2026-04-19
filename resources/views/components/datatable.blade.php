@props([
    'id', 
    'ajaxUrl' => null, 
    'columns', 
    'exportColumns' => ':not(.no-export)',
    'order' => '[[0, "asc"]]',
    'pageLength' => 25
])

@push('scripts')
<script>
    $(document).ready(function() {
        var exportFormatter = {
            body: function(data, row, column, node) {
                var $node = $(node);
                var $clone = $node.clone();
                $clone.find('.material-symbols-outlined, .material-icons').remove();
                return $clone.text().replace(/\s+/g, ' ').trim();
            }
        };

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

            }
        }

        var table = $table.DataTable({
            processing: true,
            serverSide: {{ $ajaxUrl ? 'true' : 'false' }},
            @if($ajaxUrl)
            ajax: '{!! $ajaxUrl !!}',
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
                ...{!! $columns !!}
            ],
            dom: '<"flex flex-wrap items-center justify-between gap-4 mb-4"B>rt<"flex justify-between items-center mt-4"<"flex items-center gap-4"il>p>',
            buttons: [
                {
                    extend: 'csv',
                    text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                    exportOptions: { columns: '{!! $exportColumns !!}', format: exportFormatter }
                },
                {
                    extend: 'excel',
                    text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                    exportOptions: { columns: '{!! $exportColumns !!}', format: exportFormatter }
                },
                {
                    extend: 'pdf',
                    text: '<span class="material-symbols-outlined !text-sm mr-1">picture_as_pdf</span> PDF',
                    orientation: 'portrait',
                    pageSize: 'A4',
                    exportOptions: { columns: '{!! $exportColumns !!}', format: exportFormatter }
                },
                {
                    extend: 'print',
                    text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                    exportOptions: { columns: '{!! $exportColumns !!}', format: exportFormatter }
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
