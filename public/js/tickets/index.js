function ticketFilters(config) {
    const urlParams = new URLSearchParams(window.location.search);
    return {
        routes: config.routes,
        search: '',
        filtersOpen: false,
        columns: [
            { id: 0, name: '#ID', visible: true },
            { id: 1, name: 'Asunto', visible: true },
            { id: 2, name: 'Placa / Vehículo', visible: true },
            { id: 3, name: 'Solicitante', visible: true },
            { id: 4, name: 'Técnico', visible: true },
            { id: 5, name: 'Tipo Revisión', visible: true },
            { id: 6, name: 'Prioridad', visible: true },
            { id: 7, name: 'Estado', visible: true },
            { id: 8, name: 'Fecha', visible: true },
            { id: 9, name: 'Acciones', visible: true }
        ],
        filters: { 
            status: '', priority: '', assigned_to: '',
            vehicle_plate: urlParams.get('vehicle_plate') || ''
        },
        table: null,
        toggleColumn(col) {
            const table = $('#ticketsTable').DataTable();
            const column = table.column(col.id);
            column.visible(col.visible);
        },
        init() {
            var exportFormatter = {
                body: function(data, row, column, node) {
                    var $node = $(node);
                    var $clone = $node.clone();
                    $clone.find('.material-symbols-outlined, .material-icons, a, button').remove();
                    return $clone.text().replace(/\s+/g, ' ').trim();
                }
            };

            this.table = initTailwindDataTable('#ticketsTable', {
                disableAutoIndex: true,
                processing: true,
                serverSide: true,
                ajax: {
                    url: this.routes.index,
                    data: (d) => Object.assign(d, this.filters)
                },
                columns: [
                    { data: 'id_hash', name: 'id', orderable: false, className: 'px-4 py-3 text-left' },
                    { data: 'subject_fmt', orderable: true, name: 'subject', className: 'px-4 py-3 text-left' },
                    { data: 'vehicle_plate_fmt', orderable: true, name: 'vehicle_plate', className: 'px-4 py-3 text-left' },
                    { data: 'requested_by', orderable: false, className: 'px-4 py-3 text-left' },
                    { data: 'assigned_fmt', orderable: false, className: 'px-4 py-3 text-left' },
                    { data: 'revision_type_badge', orderable: false, className: 'px-4 py-3 text-left' },
                    { data: 'priority_badge', orderable: false, className: 'px-4 py-3 text-left' },
                    { data: 'status_badge', orderable: false, className: 'px-4 py-3 text-left' },
                    { data: 'created_at_fmt', orderable: true, name: 'created_at', className: 'px-4 py-3 text-left' },
                    { data: 'actions', orderable: false, className: 'px-4 py-3 text-right' },
                ],
                order: [[8, 'desc']], // Index 8 is Date
                buttons: [{
                        extend: 'csv',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">csv</span> CSV',
                        exportOptions: { columns: ':visible', format: exportFormatter }
                    },
                    {
                        extend: 'excel',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">table_view</span> Excel',
                        exportOptions: { columns: ':visible', format: exportFormatter }
                    },
                    {
                        extend: 'print',
                        text: '<span class="material-symbols-outlined !text-sm mr-1">print</span> Imprimir',
                        exportOptions: { columns: ':visible', format: exportFormatter }
                    }
                ]
            });

            this.startPolling();
        },
        reload() { this.table?.ajax.reload(null, false); },
        startPolling() {
            let lastChecked = new Date().toISOString().slice(0, 19).replace('T', ' ');
            const endpoint = this.routes.checkUpdates;
            let timeoutId = null;

            const poll = async () => {
                // Buena Práctica 1: Pausar si la pestaña está oculta (ahorra recursos del servidor)
                if (document.hidden) {
                    timeoutId = setTimeout(poll, 10000);
                    return;
                }

                try {
                    const url = new URL(endpoint, window.location.origin);
                    url.searchParams.append('last_checked', lastChecked);

                    const response = await fetch(url.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    
                    // Buena Práctica 2: Detectar caducidad de sesión
                    if (response.status === 401 || response.status === 419) {
                        window.location.reload();
                        return; // Detiene el polling
                    }

                    if (response.ok) {
                        const data = await response.json();
                        if (data.has_updates) {
                            this.reload();
                        }
                        if (data.timestamp) {
                            lastChecked = data.timestamp;
                        }
                    }
                } catch (err) {
                    // Ignoramos silenciosamente errores de red para reintentar luego
                    console.error("Error polling index updates:", err);
                }

                // Buena Práctica 3: setTimeout recursivo en lugar de setInterval evita cuello de botella si el servidor está lento
                timeoutId = setTimeout(poll, 1000);
            };

            // Iniciar el polling
            poll();
        }
    };
}

window.deleteTicket = function(ticketId) {
    Swal.fire({
        title: '¿Eliminar ticket?',
        text: 'Esta acción no se puede deshacer.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            fetch(`/tickets/${ticketId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('¡Eliminado!', data.message, 'success');
                    $('#ticketsTable').DataTable().ajax.reload(null, false);
                } else {
                    Swal.fire('Error', data.message || 'Error al eliminar.', 'error');
                }
            })
            .catch(error => {
                console.error(error);
                Swal.fire('Error', 'Hubo un problema de conexión.', 'error');
            });
        }
    });
}

function dateRangeSelector() {
    return {
        fromDate: '',
        toDate: '',
        activeRange: 'this_month',
        
        init() {
            this.setRange('this_month');
        },
        
        setRange(range) {
            this.activeRange = range;
            const today = new Date();
            let start, end;
            
            switch(range) {
                case 'this_month':
                    start = new Date(today.getFullYear(), today.getMonth(), 1);
                    end = new Date(today.getFullYear(), today.getMonth() + 1, 0);
                    break;
                case 'last_month':
                    start = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                    end = new Date(today.getFullYear(), today.getMonth(), 0);
                    break;
                case 'this_year':
                    start = new Date(today.getFullYear(), 0, 1);
                    end = new Date(today.getFullYear(), 11, 31);
                    break;
                case 'all_time':
                    start = new Date(2020, 0, 1); // Or appropriate early date
                    end = today;
                    break;
            }
            
            if (start && end) {
                this.fromDate = start.toISOString().split('T')[0];
                this.toDate = end.toISOString().split('T')[0];
            }
        }
    }
}
