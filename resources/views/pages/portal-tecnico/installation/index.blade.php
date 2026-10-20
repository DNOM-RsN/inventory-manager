@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb pageTitle="Gestión de Instalaciones" />
        <div class="flex items-center gap-3" x-data="{ hasDraft: (!!localStorage.getItem('install_wizard_step') || {{ $hasPending ? 'true' : 'false' }}) }">
            <a href="{{ route('tecnico-portal.installation.revision.create') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-black text-white shadow-lg shadow-amber-200 dark:shadow-none hover:bg-amber-600 transition-all">
                <span class="material-symbols-outlined text-sm">build_circle</span> Nueva Revisión
            </a>
            <a x-show="!hasDraft" href="{{ route('tecnico-portal.installation.create', ['new' => 1]) }}"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-black text-white shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-700 transition-all">
                <span class="material-symbols-outlined text-sm">add_circle</span> Nueva Instalación
            </a>
            <div x-show="hasDraft" style="display: none;" class="flex items-center gap-2">
                <a href="{{ route('tecnico-portal.installation.create', ['resume' => 1]) }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-black text-white shadow-lg shadow-amber-200 dark:shadow-none hover:bg-amber-600 transition-all">
                    <span class="material-symbols-outlined text-sm">play_circle</span> Continuar Instalación
                </a>
                <button type="button" @click="localStorage.removeItem('install_wizard_step'); localStorage.removeItem('install_wizard_data'); window.location.reload();"
                    class="inline-flex items-center justify-center rounded-xl bg-red-100 text-red-600 w-10 h-10 hover:bg-red-200 transition-all dark:bg-red-500/20 dark:text-red-400 dark:hover:bg-red-500/30" title="Descartar borrador incompleto">
                    <span class="material-symbols-outlined text-sm">delete</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Filters + Table --}}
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
                        @input="$('#installationsTable').DataTable().search(search).draw()"
                        placeholder="Buscar actas..."
                        class="h-10 rounded-lg border border-gray-300 bg-white pl-9 pr-4 text-xs font-semibold shadow-sm focus:border-brand-300 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 outline-none transition-all">
                </div>
            </div>
        </div>

        <div class="header-separator"></div>

        <div class="max-w-full overflow-x-auto rounded-b-2xl">
            <table id="installationsTable" class="w-full text-left display text-sm">
                <thead>
                    <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                        <th class="px-4 py-3 text-left">Folio</th>
                        <th class="px-4 py-3 text-left">Alias</th>
                        <th class="px-4 py-3 text-left">Cliente</th>
                        <th class="px-4 py-3 text-left">GPS (Modelo)</th>
                        <th class="px-4 py-3 text-center">Sensores</th>
                        <th class="px-4 py-3 text-left">Tipo de Trabajo</th>
                        <th class="px-4 py-3 text-left">Estado</th>
                        <th class="px-4 py-3 text-left">Fecha</th>
                        <th class="px-4 py-3 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800"></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <x-datatable 
        id="installationsTable" 
        ajaxUrl="{{ route('tecnico-portal.installations.data') }}"
        order="[[8, 'desc']]"
    >
        <x-slot name="columns">
            {
                data: 'folio',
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
                render: function(data, type, row) {
                    return `<span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[16px] text-gray-400">directions_car</span> ${data || 'N/A'}</span>`;
                }
            },
            { 
                data: 'client_name', 
                name: 'client_name',
                orderable: false,
                searchable: false,
                className: 'font-medium text-gray-700 dark:text-gray-300'
            },
            { 
                data: 'document_device_model', 
                name: 'document_device_model',
                className: 'text-gray-600 dark:text-gray-400 font-mono text-xs'
            },
            {
                data: 'sensors_count_badge',
                name: 'sensors_count',
                orderable: true,
                searchable: false,
                className: 'text-center'
            },
            { 
                data: 'document_work_type', 
                name: 'document_work_type',
                className: 'text-gray-600 dark:text-gray-400'
            },
            { 
                data: 'status_badge', 
                name: 'status_badge',
                orderable: false,
                searchable: false,
                className: 'text-center'
            },
            { 
                data: 'created_at_formatted', 
                name: 'updated_at',
                orderable: true,
                searchable: false,
                className: 'text-gray-500 dark:text-gray-400 text-xs'
            },
            { 
                data: 'actions', 
                name: 'actions',
                orderable: false, 
                searchable: false,
                className: 'text-center no-export'
            }
        </x-slot>
    </x-datatable>
    <script>
        function deletePendingDraft(id, url) {
            const doDelete = () => {
                fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        $('#installationsTable').DataTable().ajax.reload(null, false);
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Borrador descartado',
                                text: data.message,
                                timer: 1500,
                                showConfirmButton: false
                            });
                        }
                    } else {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'No se pudo descartar' });
                        } else {
                            alert(data.message || 'Error');
                        }
                    }
                })
                .catch(() => {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: 'Error', text: 'Error al procesar la solicitud' });
                    } else {
                        alert('Error al procesar la solicitud');
                    }
                });
            };

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: '¿Descartar este borrador?',
                    text: 'Se eliminará el avance no concluido de esta intervención.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Sí, descartar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        doDelete();
                    }
                });
            } else if (confirm('¿Descartar este borrador incompleto?')) {
                doDelete();
            }
        }
    </script>
    @if(!$hasPending)
        <script>
            // Si la base de datos no tiene actas pendientes (por ejemplo, porque un admin la eliminó),
            // forzamos la limpieza del borrador local para evitar desincronizaciones.
            localStorage.removeItem('install_wizard_step');
            localStorage.removeItem('install_wizard_data');
        </script>
    @endif
@endpush
