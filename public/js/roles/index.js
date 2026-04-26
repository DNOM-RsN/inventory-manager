function confirmDeleteRole(id, name, deleteUrl) {
    Swal.fire({
        title: '¿Eliminar Rol?',
        text: `Se eliminará el rol "${name}" permanentemente. Esta acción no se puede deshacer.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
        color: document.documentElement.classList.contains('dark') ? '#f3f4f6' : '#111827',
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.getElementById('delete-role-form');
            form.action = deleteUrl;
            form.submit();
        }
    });
}

$(document).ready(function () {
    if (window.serverSessionError) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: window.serverSessionError,
            background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
            color: document.documentElement.classList.contains('dark') ? '#f3f4f6' : '#111827',
        });
    }

    var table = initTailwindDataTable('#roles-table', {
        processing: true,
        serverSide: true,
        ajax: {
            url: window.routes.rolesData,
            type: 'GET'
        },
        columns: [
            { data: 'role_html', name: 'name' },
            { data: 'users_html', name: 'users_count', className: 'text-center' },
            { data: 'created_at_fmt', name: 'created_at', className: 'text-center' },
            { data: 'actions_html', orderable: false, className: 'text-right' }
        ],
        order: [
            [2, 'desc']
        ]
    });
});
