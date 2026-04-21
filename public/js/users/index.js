function confirmDelete(id, name, deleteUrl) {
    Swal.fire({
        title: '¿Eliminar Usuario?',
        text: `Se eliminará al usuario "${name}" permanentemente. Esta acción no se puede deshacer.`,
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
            const form = document.getElementById('delete-user-form');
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

    var table = initTailwindDataTable('#users-table', {
        processing: true,
        serverSide: true,
        ajax: {
            url: window.routes.usersData,
            type: 'GET'
        },
        columns: [
            { data: 'user_html', name: 'name' },
            { data: 'role_html', name: 'role' },
            { data: 'status_html', name: 'is_active', orderable: false },
            { data: 'created_at_fmt', name: 'created_at' },
            { data: 'actions_html', orderable: false, className: 'text-right' }
        ],
        order: [
            [1, 'asc']
        ]
    });
});