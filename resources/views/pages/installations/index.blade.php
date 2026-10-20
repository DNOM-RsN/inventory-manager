@extends('layouts.app')

@section('content')
    <div class="space-y-6" x-data="realtimeAdminManager()">
        <!-- Encabezado estándar de la plantilla -->
        <x-common.page-breadcrumb pageTitle="Gestión de Instalaciones y Revisiones" />

        <!-- Tarjetas KPI en Tiempo Real -->
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Total Actas -->
            <div
                class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition-all hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Registros</p>
                        <h3 id="stat-total" class="mt-1 text-2xl font-black text-gray-900 dark:text-white">
                            {{ $stats['total'] ?? 0 }}
                        </h3>
                    </div>
                    <div class="rounded-xl bg-brand-50 p-3 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                        <span class="material-symbols-outlined text-2xl">description</span>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-1 text-[11px] text-gray-500 dark:text-gray-400">
                    <span>Instalaciones y revisiones</span>
                </div>
            </div>

            <!-- Revisiones Técnicas -->
            <div
                class="relative overflow-hidden rounded-2xl border border-amber-200/80 bg-amber-50/20 p-5 shadow-sm transition-all hover:shadow-md dark:border-amber-900/40 dark:bg-amber-950/10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">Revisiones
                        </p>
                        <h3 id="stat-revisions" class="mt-1 text-2xl font-black text-amber-900 dark:text-amber-300">
                            {{ $stats['revisions'] ?? 0 }}
                        </h3>
                    </div>
                    <div class="rounded-xl bg-amber-100 p-3 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400">
                        <span class="material-symbols-outlined text-2xl">build</span>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-1 text-[11px] text-amber-800 dark:text-amber-300 font-medium">
                    <span>Mantenimiento correctivo</span>
                </div>
            </div>

            <!-- Pendientes Monitoreo -->
            <div id="stat-card-pending-monitoring"
                class="relative overflow-hidden rounded-2xl border p-5 shadow-sm transition-all hover:shadow-md {{ ($stats['pending_monitoring'] ?? 0) > 0 ? 'border-amber-400 bg-amber-50/50 dark:border-amber-600 dark:bg-amber-950/20 ring-2 ring-amber-400/20' : 'border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800' }}">
                <div class="flex items-center justify-between">
                    <div>
                        <p
                            class="text-xs font-bold uppercase tracking-wider {{ ($stats['pending_monitoring'] ?? 0) > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-gray-400' }}">
                            Pendiente Monitoreo
                        </p>
                        <div class="flex items-center gap-2">
                            <h3 id="stat-pending-monitoring"
                                class="mt-1 text-2xl font-black {{ ($stats['pending_monitoring'] ?? 0) > 0 ? 'text-amber-900 dark:text-amber-300' : 'text-gray-900 dark:text-white' }}">
                                {{ $stats['pending_monitoring'] ?? 0 }}
                            </h3>
                            @if (($stats['pending_monitoring'] ?? 0) > 0)
                                <span
                                    class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-black text-amber-800 dark:bg-amber-500/20 dark:text-amber-300 animate-pulse">
                                    <span class="material-symbols-outlined text-[13px]">notification_important</span>
                                    Requiere Acción
                                </span>
                            @endif
                        </div>
                    </div>
                    <div
                        class="rounded-xl {{ ($stats['pending_monitoring'] ?? 0) > 0 ? 'bg-amber-200/80 text-amber-800 dark:bg-amber-500/30 dark:text-amber-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400' }} p-3">
                        <span class="material-symbols-outlined text-2xl">sensors</span>
                    </div>
                </div>
                <div
                    class="mt-3 flex items-center gap-1 text-[11px] {{ ($stats['pending_monitoring'] ?? 0) > 0 ? 'text-amber-800 font-semibold dark:text-amber-300' : 'text-gray-500 dark:text-gray-400' }}">
                    <span>Validación de IMEI en espera</span>
                </div>
            </div>

            <!-- Completadas -->
            <div
                class="relative overflow-hidden rounded-2xl border border-emerald-200/80 bg-emerald-50/20 p-5 shadow-sm transition-all hover:shadow-md dark:border-emerald-900/40 dark:bg-emerald-950/10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                            Completadas</p>
                        <h3 id="stat-completed" class="mt-1 text-2xl font-black text-emerald-900 dark:text-emerald-300">
                            {{ $stats['completed'] ?? 0 }}
                        </h3>
                    </div>
                    <div
                        class="rounded-xl bg-emerald-100 p-3 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400">
                        <span class="material-symbols-outlined text-2xl">task_alt</span>
                    </div>
                </div>
                <div class="mt-3 flex items-center gap-1 text-[11px] text-emerald-800 dark:text-emerald-300 font-medium">
                    <span>Actas y revisiones concluidas</span>
                </div>
            </div>
        </div>

        <!-- Tabla DataTables con actualización AJAX -->
        <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800"
            x-data="{ search: '' }">
            <div class="p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-brand-500">grid_view</span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Actas de
                        Instalación y Revisiones</h3>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <div class="relative">
                        <span
                            class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-base">search</span>
                        <input type="text" x-model="search"
                            @input="$('#installations-table').DataTable().search(search).draw()"
                            placeholder="Buscar actas, clientes, placas..."
                            class="h-10 w-64 rounded-xl border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-700 dark:text-gray-200 outline-none transition-all">
                    </div>
                </div>
            </div>

            <div class="header-separator"></div>

            <div class="max-w-full overflow-x-auto rounded-b-2xl">
                <table id="installations-table" class="w-full text-left display text-sm">
                    <thead>
                        <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                            <th class="index-column px-3 py-3 text-center text-gray-400 text-[10px] font-black uppercase tracking-widest"
                                style="width: 60px !important">N° Fila</th>
                            <th class="px-4 py-3 text-left">Folio</th>
                            <th class="px-4 py-3 text-left">Tipo Trabajo</th>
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
                        <!-- DataTables via AJAX -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <x-datatable id="installations-table" ajaxUrl="{{ route('installation-documents.data') }}" order="[]">
        <x-slot name="columns">
            {
            data: 'folio_formatted',
            name: 'folio',
            className: 'font-mono text-xs font-bold text-brand-600',
            render: function(data) {
            return data ? `<span
                class="inline-flex items-center gap-1 font-mono font-bold text-brand-600 dark:text-brand-400 bg-brand-50/80 dark:bg-brand-500/10 px-2 py-0.5 rounded-md border border-brand-200 dark:border-brand-500/20"
                title="Folio permanente inmutable">#${data}</span>` : 'N/A';
            }
            },
            {
            data: 'work_type_badge',
            name: 'document_work_type',
            orderable: false,
            searchable: false,
            },
            {
            data: 'document_name_alias_text',
            name: 'document_name_alias_text',
            className: 'font-bold text-gray-900 dark:text-white',
            render: function(data) {
            return `<span class="inline-flex items-center gap-1"><span
                    class="material-symbols-outlined text-[16px] text-gray-400">directions_car</span> ${data ||
                'N/A'}</span>`;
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
            `<span
                class="inline-flex items-center rounded-md bg-purple-50 px-2 py-0.5 text-[11px] font-medium text-purple-700 ring-1 ring-inset ring-purple-700/10 dark:bg-purple-500/10 dark:text-purple-400">Empresarial</span>`
            :
            `<span
                class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-500/10 dark:text-blue-400">Personal</span>`;
            return `<div>
                <div class="font-medium text-gray-900 dark:text-white text-xs">${data || row.client_name || '-'}</div>
                <div class="mt-0.5">${typeBadge}</div>
            </div>`;
            }
            },
            {
            data: 'document_plate',
            name: 'document_plate',
            render: function(data, type, row) {
            return `<div>
                <div class="font-bold text-gray-900 dark:text-white uppercase text-xs">${data || '-'}</div>
                <div class="text-[11px] text-gray-500">${row.document_brand || ''} ${row.document_model || ''}</div>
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
            pending: {
            text: 'En Progreso',
            class: 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'
            },
            completed: {
            text: 'Completado',
            class: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'
            },
            canceled: {
            text: 'Cancelado',
            class: 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400'
            }
            };
            const conf = statusConfig[data] || statusConfig.draft;
            return `<span
                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ${conf.class}">${conf.text}</span>`;
            }
            },
            {
            data: null,
            name: 'requires_monitoring_auth',
            render: function(data, type, row) {
            if (!row.requires_monitoring_auth) {
            return `<span class="inline-flex items-center gap-1.5 text-xs text-gray-400"><span
                    class="h-1.5 w-1.5 rounded-full bg-gray-300 dark:bg-gray-600"></span>No Requerido</span>`;
            }
            if (row.monitoring_authorized) {
            return `<span
                class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-600 dark:text-emerald-400"><span
                    class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Autorizado</span>`;
            }
            if (row.status === 'canceled') {
            return `<span class="inline-flex items-center gap-1.5 text-xs font-bold text-red-600 dark:text-red-400"><span
                    class="h-1.5 w-1.5 rounded-full bg-red-500"></span>Rechazado</span>`;
            }
            return `<span
                class="inline-flex items-center gap-1.5 text-xs font-black text-amber-600 dark:text-amber-400 animate-pulse"><span
                    class="h-2 w-2 rounded-full bg-amber-500"></span>Pendiente</span>`;
            }
            },
            {
            data: 'created_at_formatted',
            name: 'created_at',
            orderable: false,
            searchable: false,
            className: 'text-xs text-gray-500'
            },
            {
            data: 'id',
            name: 'actions',
            orderable: false,
            searchable: false,
            className: 'text-center no-export',
            render: function(data, type, row) {
            let html = `<div class="flex items-center justify-center gap-1.5">`;

                html += `<a href="{{ route('installation-documents.index') }}/${data}"
                    class="p-1.5 rounded-lg text-gray-400 hover:text-brand-600 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                    title="Ver Detalles">
                    <span class="material-symbols-outlined text-[19px]">visibility</span>
                </a>`;

                if (row.status === 'completed') {
                html += `<a href="{{ route('installation-documents.index') }}/${data}/pdf" target="_blank"
                    class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors"
                    title="Descargar PDF">
                    <span class="material-symbols-outlined text-[19px]">picture_as_pdf</span>
                </a>`;
                }

                // Auth Actions
                @can('installation_documents.authorize')
                    if (row.requires_monitoring_auth && !row.monitoring_authorized && row.status !== 'canceled') {
                    html += `<button onclick="authorizeInstallation(${data})"
                        class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors"
                        title="Autorizar Monitoreo">
                        <span class="material-symbols-outlined text-[19px]">check_circle</span>
                    </button>`;
                    html += `<button onclick="rejectInstallation(${data})"
                        class="p-1.5 rounded-lg text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors"
                        title="Rechazar Monitoreo">
                        <span class="material-symbols-outlined text-[19px]">cancel</span>
                    </button>`;
                    }
                @endcan

                // Admin Management Actions
                @can('installation_documents.manage')
                    html += `<a href="{{ route('installation-documents.index') }}/${data}/edit"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-500/10 transition-colors"
                        title="Editar Acta">
                        <span class="material-symbols-outlined text-[19px]">edit</span>
                    </a>`;
                    if (row.status !== 'completed') {
                    html += `<button onclick="closeInstallation(${data})"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors"
                        title="Cerrar Acta">
                        <span class="material-symbols-outlined text-[19px]">task_alt</span>
                    </button>`;
                    }
                    html += `<button onclick="deleteInstallation(${data})"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors"
                        title="Eliminar Acta">
                        <span class="material-symbols-outlined text-[19px]">delete_forever</span>
                    </button>`;
                @endcan

                html += `</div>`;
            return html;
            }
            }
        </x-slot>
    </x-datatable>

    <script>
        /**
         * Alpine Component para sincronización silenciosa en tiempo real
         */
        function realtimeAdminManager() {
            return {
                pollingTimer: null,
                previousPendingCount: {{ $stats['pending_monitoring'] ?? 0 }},

                init() {
                    this.startPolling();

                    // Pausar cuando la pestaña no está visible para ahorrar recursos
                    document.addEventListener('visibilitychange', () => {
                        if (document.hidden) {
                            this.stopPolling();
                        } else {
                            this.startPolling();
                            this.syncData();
                        }
                    });
                },

                startPolling() {
                    this.stopPolling();
                    this.pollingTimer = setInterval(() => {
                        if (!document.hidden) {
                            this.syncData();
                        }
                    }, 10000); // 10 segundos
                },

                stopPolling() {
                    if (this.pollingTimer) {
                        clearInterval(this.pollingTimer);
                        this.pollingTimer = null;
                    }
                },

                syncData() {
                    // 1. Recargar métricas silenciosamente por AJAX
                    fetch('{{ route('installation-documents.stats') }}', {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(response => response.json())
                        .then(stats => {
                            if (stats) {
                                $('#stat-total').text(stats.total ?? 0);
                                $('#stat-revisions').text(stats.revisions ?? 0);
                                $('#stat-pending-monitoring').text(stats.pending_monitoring ?? 0);
                                $('#stat-completed').text(stats.completed ?? 0);

                                // Notificar discretamente si ingresó una nueva acta que requiere monitoreo
                                if (stats.pending_monitoring > this.previousPendingCount) {
                                    Swal.fire({
                                        toast: true,
                                        position: 'top-end',
                                        icon: 'warning',
                                        title: 'Solicitud de Monitoreo pendiente',
                                        text: 'Hay actas o revisiones en espera de validación de IMEI.',
                                        showConfirmButton: false,
                                        timer: 6000
                                    });
                                }
                                this.previousPendingCount = stats.pending_monitoring;
                            }
                        })
                        .catch(err => console.error('Error fetching stats:', err));

                    // 2. Recargar DataTables silenciosamente sin perder paginación ni posición
                    if ($('#installations-table').length) {
                        $('#installations-table').DataTable().ajax.reload(null, false);
                    }
                }
            };
        }

        function authorizeInstallation(id) {
            Swal.fire({
                title: '¿Autorizar Monitoreo?',
                text: "Se autorizará el uso del IMEI y el técnico podrá continuar en tiempo real.",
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
                            Swal.fire({
                                icon: 'success',
                                title: 'Autorizado',
                                text: res.message,
                                timer: 2000,
                                showConfirmButton: false
                            });
                            $('#installations-table').DataTable().ajax.reload(null, false);
                            if (window.Alpine && document.querySelector(
                                    '[x-data="realtimeAdminManager()"]')) {
                                document.querySelector('[x-data="realtimeAdminManager()"]')
                                    ._x_dataStack[0].syncData();
                            }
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
                title: '¿Rechazar Monitoreo?',
                text: "La instalación será cancelada y el técnico será notificado de inmediato.",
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
                            Swal.fire({
                                icon: 'info',
                                title: 'Rechazado',
                                text: res.message,
                                timer: 2000,
                                showConfirmButton: false
                            });
                            $('#installations-table').DataTable().ajax.reload(null, false);
                            if (window.Alpine && document.querySelector(
                                    '[x-data="realtimeAdminManager()"]')) {
                                document.querySelector('[x-data="realtimeAdminManager()"]')
                                    ._x_dataStack[0].syncData();
                            }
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
                            data: {
                                _token: '{{ csrf_token() }}'
                            },
                            success: function() {
                                Swal.fire('¡Cerrada!', 'El acta fue marcada como completada.',
                                    'success');
                                $('#installations-table').DataTable().ajax.reload(null, false);
                                if (window.Alpine && document.querySelector(
                                        '[x-data="realtimeAdminManager()"]')) {
                                    document.querySelector('[x-data="realtimeAdminManager()"]')
                                        ._x_dataStack[0].syncData();
                                }
                            },
                            error: function(xhr) {
                                Swal.fire('Error', xhr.responseJSON?.message || 'Error al cerrar',
                                    'error');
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
                            data: {
                                _token: '{{ csrf_token() }}'
                            },
                            success: function() {
                                Swal.fire('Eliminada', 'El acta fue eliminada correctamente.',
                                    'success');
                                $('#installations-table').DataTable().ajax.reload(null, false);
                                if (window.Alpine && document.querySelector(
                                        '[x-data="realtimeAdminManager()"]')) {
                                    document.querySelector('[x-data="realtimeAdminManager()"]')
                                        ._x_dataStack[0].syncData();
                                }
                            },
                            error: function(xhr) {
                                Swal.fire('Error', xhr.responseJSON?.message || 'Error al eliminar',
                                    'error');
                            }
                        });
                    }
                });
            }
        @endcan
    </script>
@endpush
