@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ $title }}
            </h2>
        </div>

        <!-- Filtros -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Estado del Acta</label>
                    <select id="filter_status"
                        class="w-full rounded-lg border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="">Todos</option>
                        <option value="draft">Borrador</option>
                        <option value="completed">Completado</option>
                        <option value="canceled">Cancelado</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Tipo de Cliente</label>
                    <select id="filter_client_type"
                        class="w-full rounded-lg border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="">Todos</option>
                        <option value="personal">Personal</option>
                        <option value="empresarial">Empresarial</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Estado Monitoreo</label>
                    <select id="filter_monitoring"
                        class="w-full rounded-lg border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="">Todos</option>
                        <option value="pending">Pendiente</option>
                        <option value="authorized">Autorizado</option>
                        <option value="not_required">No Requerido</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button onclick="dt.ajax.reload()"
                        class="flex h-9.5 w-full items-center justify-center gap-2 rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                        <span class="material-symbols-outlined text-[20px]">filter_alt</span>
                        Filtrar
                    </button>
                </div>
            </div>
        </div>

        <!-- Tabla -->
        <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800" x-data="{ search: '' }">
            <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">grid_view</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Historial de Instalaciones</h3>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" x-model="search"
                            @input="$('#installations-table').DataTable().search(search).draw()"
                            placeholder="Buscar actas..."
                            class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                    </div>
                </div>
            </div>

            <div class="header-separator"></div>

            <div class="max-w-full overflow-x-auto rounded-b-2xl">
                <table id="installations-table"
                    class="w-full text-left display text-sm">
                    <thead>
                        <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                            <th class="px-4 py-3 text-left">Folio</th>
                            <th class="px-4 py-3 text-left">Alias</th>
                            <th class="px-4 py-3 text-left">Técnico</th>
                            <th class="px-4 py-3 text-left">Cliente</th>
                            <th class="px-4 py-3 text-left">Vehículo</th>
                            <th class="px-4 py-3 text-left">Estado</th>
                            <th class="px-4 py-3 text-left">Monitoreo</th>
                            <th class="px-4 py-3 text-left">Fecha</th>
                            <th class="px-4 py-3 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <!-- DataTables -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <x-datatable 
        id="installations-table" 
        ajaxUrl="{{ route('installation-documents.data') }}"
        order="[[8, 'desc']]"
    >
        <x-slot name="ajaxData">
            d.status = $('#filter_status').val();
            d.client_type = $('#filter_client_type').val();
            d.monitoring_status = $('#filter_monitoring').val();
        </x-slot>
        
        <x-slot name="columns">
            {
                data: 'folio_formatted',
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
                render: function(data) {
                    return `<span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[16px] text-gray-400">directions_car</span> ${data || 'N/A'}</span>`;
                }
            },
            {
                data: 'technical.name',
                name: 'technical.name',
                defaultContent: '-'
            },
            {
                data: 'client.name',
                name: 'client.name',
                render: function(data, type, row) {
                    let typeBadge = row.client_type === 'empresarial' ?
                        `<span class="inline-flex items-center rounded-md bg-purple-50 px-2 py-1 text-xs font-medium text-purple-700 ring-1 ring-inset ring-purple-700/10 dark:bg-purple-500/10 dark:text-purple-400 dark:ring-purple-500/20">Empresarial</span>` :
                        `<span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-500/20">Personal</span>`;
                    return `<div>
                            <div class="font-medium text-gray-900 dark:text-white">${data || row.client_name || '-'}</div>
                            <div class="mt-0.5">${typeBadge}</div>
                        </div>`;
                }
            },
            {
                data: 'document_plate',
                name: 'document_plate',
                render: function(data, type, row) {
                    return `<div>
                            <div class="font-medium text-gray-900 dark:text-white uppercase">${data || '-'}</div>
                            <div class="text-xs text-gray-500">${row.document_brand || ''} ${row.document_model || ''}</div>
                        </div>`;
                }
            },
            {
                data: 'status',
                name: 'status',
                render: function(data) {
                    const statusConfig = {
                        draft: {
                            text: 'Borrador',
                            class: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300'
                        },
                        completed: {
                            text: 'Completado',
                            class: 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400'
                        },
                        canceled: {
                            text: 'Cancelado',
                            class: 'bg-error-50 text-error-700 dark:bg-error-500/10 dark:text-error-400'
                        }
                    };
                    const conf = statusConfig[data] || statusConfig.draft;
                    return `<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${conf.class}">${conf.text}</span>`;
                }
            },
            {
                data: null,
                name: 'requires_monitoring_auth',
                render: function(data, type, row) {
                    if (!row.requires_monitoring_auth) {
                        return `<span class="inline-flex items-center gap-1.5 text-sm text-gray-500"><span class="h-1.5 w-1.5 rounded-full bg-gray-400"></span>No Requerido</span>`;
                    }
                    if (row.monitoring_authorized) {
                        return `<span class="inline-flex items-center gap-1.5 text-sm text-success-600 dark:text-success-400"><span class="h-1.5 w-1.5 rounded-full bg-success-500"></span>Autorizado</span>`;
                    }
                    if (row.status === 'canceled') {
                        return `<span class="inline-flex items-center gap-1.5 text-sm text-error-600 dark:text-error-400"><span class="h-1.5 w-1.5 rounded-full bg-error-500"></span>Rechazado</span>`;
                    }
                    return `<span class="inline-flex items-center gap-1.5 text-sm text-amber-600 dark:text-amber-400"><span class="h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse"></span>Pendiente</span>`;
                }
            },
            {
                data: 'created_at_formatted',
                name: 'created_at',
                orderable: false,
                searchable: false
            },
            {
                data: 'id',
                name: 'actions',
                orderable: false,
                searchable: false,
                className: 'text-center no-export',
                render: function(data, type, row) {
                    let html = `<div class="flex items-center justify-center gap-2">`;

                    html += `<a href="{{ route('installation-documents.index') }}/${data}" class="text-gray-400 hover:text-brand-500 transition-colors" title="Ver Detalles">
                            <span class="material-symbols-outlined text-[20px]">visibility</span>
                         </a>`;

                    if (row.status === 'completed') {
                        html += `<a href="{{ route('installation-documents.index') }}/${data}/pdf" target="_blank" class="text-gray-400 hover:text-error-500 transition-colors" title="Descargar PDF">
                                <span class="material-symbols-outlined text-[20px]">picture_as_pdf</span>
                             </a>`;
                    }

                    // Auth Actions
                    @can('installation_documents.authorize')
                        if (row.requires_monitoring_auth && !row.monitoring_authorized &&
                            row.status !== 'canceled') {
                            html += `<button onclick="authorizeInstallation(${data})" class="text-gray-400 hover:text-success-500 transition-colors" title="Autorizar Instalación">
                                    <span class="material-symbols-outlined text-[20px]">check_circle</span>
                                 </button>`;
                            html += `<button onclick="rejectInstallation(${data})" class="text-gray-400 hover:text-error-500 transition-colors" title="Rechazar Instalación">
                                    <span class="material-symbols-outlined text-[20px]">cancel</span>
                                 </button>`;
                        }
                    @endcan

                    // Admin Management Actions
                    @can('installation_documents.manage')
                        html += `<a href="{{ route('installation-documents.index') }}/${data}/edit" class="text-gray-400 hover:text-blue-500 transition-colors" title="Editar Acta">
                                <span class="material-symbols-outlined text-[20px]">edit</span>
                             </a>`;
                        if (row.status !== 'completed') {
                            html += `<button onclick="closeInstallation(${data})" class="text-gray-400 hover:text-emerald-500 transition-colors" title="Cerrar Acta">
                                    <span class="material-symbols-outlined text-[20px]">task_alt</span>
                                 </button>`;
                        }
                        html += `<button onclick="deleteInstallation(${data})" class="text-gray-400 hover:text-red-600 transition-colors" title="Eliminar Acta">
                                <span class="material-symbols-outlined text-[20px]">delete_forever</span>
                             </button>`;
                    @endcan

                    html += `</div>`;
                    return html;
                }
            }
        </x-slot>
    </x-datatable>

    <script>
        $(document).ready(function() {

            $('#filter_status, #filter_client_type, #filter_monitoring').on('change', function() {
                $('#installations-table').DataTable().ajax.reload();
            });
        });

        function authorizeInstallation(id) {
            Swal.fire({
                title: '¿Autorizar Instalación?',
                text: "Se autorizará el uso del IMEI interno y el técnico podrá continuar.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10B981',
                cancelButtonColor: '#6B7280',
                confirmButtonText: 'Sí, Autorizar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('installation-documents.index') }}/" + id + "/authorize",
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(res) {
                            Swal.fire('Autorizado', res.message, 'success');
                            $('#installations-table').DataTable().ajax.reload();
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message || 'Error al autorizar',
                                'error');
                        }
                    });
                }
            });
        }

        function rejectInstallation(id) {
            Swal.fire({
                title: '¿Rechazar Instalación?',
                text: "La instalación será cancelada. El técnico deberá devolver el equipo o solicitar uno nuevo.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#6B7280',
                confirmButtonText: 'Sí, Rechazar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('installation-documents.index') }}/" + id + "/reject",
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(res) {
                            Swal.fire('Rechazado', res.message, 'success');
                            $('#installations-table').DataTable().ajax.reload();
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message || 'Error al rechazar',
                                'error');
                        }
                    });
                }
            });
        }

        @can('installation_documents.manage')
        function closeInstallation(id) {
            Swal.fire({
                title: '¿Cerrar Acta?',
                html: 'El acta será marcada como <strong>Completada</strong>.<br><small>Las fotos faltantes quedarán en blanco.</small>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sí, Cerrar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('installation-documents.index') }}/" + id + "/close",
                        type: 'POST',
                        data: { _token: '{{ csrf_token() }}' },
                        success: function() {
                            Swal.fire('¡Cerrada!', 'El acta fue marcada como completada.', 'success');
                            $('#installations-table').DataTable().ajax.reload();
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message || 'Error al cerrar', 'error');
                        }
                    });
                }
            });
        }

        function deleteInstallation(id) {
            Swal.fire({
                title: '¿Eliminar Acta?',
                html: 'Esta acción <strong>no se puede deshacer</strong>.<br>Se eliminarán el registro y todas las fotos.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sí, Eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('installation-documents.index') }}/" + id,
                        type: 'DELETE',
                        data: { _token: '{{ csrf_token() }}' },
                        success: function() {
                            Swal.fire('Eliminada', 'El acta fue eliminada correctamente.', 'success');
                            $('#installations-table').DataTable().ajax.reload();
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message || 'Error al eliminar', 'error');
                        }
                    });
                }
            });
        }
        @endcan
    </script>
@endpush
