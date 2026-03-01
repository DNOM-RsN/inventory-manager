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

        var table = $('#{{ $id }}').DataTable({
            processing: true,
            serverSide: {{ $ajaxUrl ? 'true' : 'false' }},
            @if($ajaxUrl)
            ajax: '{!! $ajaxUrl !!}',
            @endif
            columns: {!! $columns !!},
            dom: '<"flex flex-wrap justify-between items-center mb-4"Bf>rt<"flex justify-between items-center mt-4"ip>',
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
            language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
            pageLength: {{ $pageLength }},
            order: {!! $order !!},
            createdRow: function(row, data, dataIndex) {
                $(row).addClass('hover:bg-gray-50/50 dark:hover:bg-gray-900/10 transition-colors');
                $('td', row).addClass('px-6 py-4');
            }
        });
    });
</script>
@endpush
