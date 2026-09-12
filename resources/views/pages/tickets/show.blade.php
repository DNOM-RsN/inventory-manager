@extends('layouts.app')

@section('content')
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Ticket #{{ substr($ticket->uuid, 0, 8) }}" />
            <div class="flex items-center gap-2">
                <a href="{{ route('tickets.pdf', $ticket) }}" target="_blank"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-red-600 border border-transparent rounded-lg text-sm font-medium text-white hover:bg-red-700 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">picture_as_pdf</span>
                    Descargar PDF
                </a>
                @if ($ticket->canBeReopened())
                    <form action="{{ route('tickets.reopen', $ticket) }}" method="POST"
                        onsubmit="return confirm('¿Reabrir este ticket?')">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-black text-white hover:bg-amber-600 transition-all">
                            <span class="material-symbols-outlined text-sm">lock_open</span> Reabrir
                        </button>
                    </form>
                @endif
                @if (auth()->user()->isAdmin())
                    <form action="{{ route('tickets.destroy', $ticket) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="button"
                            onclick="event.preventDefault(); Swal.fire({title: '¿Eliminar ticket?', text: 'Esta acción no se puede deshacer.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#6b7280', confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar'}).then((result) => { if (result.isConfirmed) { window.isDeletingTicket = true; this.closest('form').submit(); } })"
                            class="inline-flex items-center gap-2 rounded-xl bg-red-500 px-4 py-2.5 text-sm font-black text-white hover:bg-red-600 transition-all">
                            <span class="material-symbols-outlined text-sm">delete</span> Eliminar
                        </button>
                    </form>
                @endif
                @if (auth()->user()->hasPermission('tickets.edit') && !in_array($ticket->status, ['closed', 'resolved']))
                    <a href="{{ route('tecnico-portal.show', $ticket) }}" target="_blank"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-black text-white hover:bg-brand-500 transition-all shadow-sm">
                        <span class="material-symbols-outlined text-sm">assignment</span> Actuar como técnico
                    </a>
                @endif
                <a href="{{ route('tickets.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-gray-600 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700 dark:hover:bg-gray-700 transition-all">
                    <span class="material-symbols-outlined text-sm">arrow_back</span> Volver
                </a>
            </div>
        </div>

        @if (session('success'))
            <div
                class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10 flex items-center gap-3 text-emerald-700 dark:text-emerald-400">
                <span class="material-symbols-outlined">check_circle</span>
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            {{-- LEFT: Ticket Details & Edit + Timeline --}}
            <div class="lg:col-span-2 space-y-6">

                {{-- Ticket Info Panel --}}
                <div
                    class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                    <div class="border-b border-gray-100 dark:border-gray-700 p-5 flex items-start gap-4">
                        @php
                            $pColors = ['urgent' => 'red', 'high' => 'orange', 'medium' => 'yellow', 'low' => 'gray'];
                            $pc = $pColors[$ticket->priority] ?? 'gray';
                            $sc = $ticket->statusColor();
                        @endphp
                        <div class="flex-1">
                            <h2 class="text-lg font-black text-gray-900 dark:text-white">{{ $ticket->subject }}</h2>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <span
                                    class="inline-flex items-center rounded-full bg-{{ $pc }}-50 dark:bg-{{ $pc }}-500/10 px-3 py-1 text-[10px] font-black uppercase text-{{ $pc }}-600 dark:text-{{ $pc }}-400">
                                    {{ \App\Models\Ticket::PRIORITIES[$ticket->priority] ?? $ticket->priority }}
                                </span>
                                <div id="status-badge-container">
                                    @php echo \App\Helpers\StatusBadge::render($ticket->status); @endphp
                                </div>
                            </div>
                        </div>
                        <span class="text-[10px] font-bold text-gray-400">{{ format_date($ticket->created_at) }}</span>
                    </div>

                    {{-- Metadata grid --}}
                    <div class="grid grid-cols-2 gap-px bg-gray-100 dark:bg-gray-700 sm:grid-cols-4">
                        @php
                            $pointLabel = $ticket->asset_type === 'Financiera' ? 'Financiera' : 'Punto Destino';
                            $clientLabel = 'Propietario';
                            $metaItems = [
                                ['label' => 'Solicitante', 'value' => $ticket->user?->name ?? '—'],
                                ['label' => 'Técnico', 'value' => $ticket->assignedTo?->name ?? 'Sin Asignar'],
                                ['label' => 'Tipo Revisión', 'value' => $ticket->asset_type ?? '—'],
                                ['label' => 'Placa', 'value' => $ticket->vehicle_plate ?? ($ticket->license_plate ?? '—')],
                                ['label' => 'IMEI GPS', 'value' => $ticket->imei ?? '—'],
                                ['label' => $pointLabel, 'value' => $ticket->distributionPoint?->name ?? '—'],
                                ['label' => $clientLabel, 'value' => $ticket->client_name ?? '—'],
                                ['label' => 'Teléfono', 'value' => $ticket->client_phone ?? '—'],
                                ['label' => 'Modelo Veh.', 'value' => $ticket->vehicle_model ?? '—'],
                            ];
                        @endphp
                        @foreach ($metaItems as $m)
                            <div class="bg-white dark:bg-gray-800 p-4">
                                <p class="text-[10px] font-black uppercase text-gray-400">{{ $m['label'] }}</p>
                                <p class="text-sm font-bold text-gray-900 dark:text-white mt-0.5">{{ $m['value'] }}</p>
                            </div>
                        @endforeach
                    </div>

                    {{-- Description --}}
                    <div class="p-5 bg-gray-50/50 dark:bg-gray-800/50 border-t border-gray-100 dark:border-gray-700">
                        <p
                            class="text-[10px] font-black uppercase tracking-wider text-gray-400 mb-3 flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[14px]">description</span> Detalles del Reporte
                        </p>
                        <div
                            class="bg-white dark:bg-gray-900 rounded-2xl p-4 shadow-sm ring-1 ring-inset ring-gray-200 dark:ring-gray-700">
                            <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed whitespace-pre-wrap">
                                {{ $ticket->description }}</p>

                            @php
                                $evidenceMessage = $ticket
                                    ->messages()
                                    ->where('is_internal', false)
                                    ->whereJsonContains('attachment_descriptions', 'Evidencia Inicial')
                                    ->first();
                                $evidencePath = $evidenceMessage->attachment_paths[0] ?? null;
                            @endphp
                            @if ($evidencePath)
                                <div class="mt-4 pt-4 border-t border-dashed border-gray-200 dark:border-gray-700">
                                    <p
                                        class="text-[10px] font-black uppercase tracking-wider text-gray-400 mb-2 flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[14px]">photo_library</span> Evidencia
                                        Fotográfica
                                    </p>
                                    <a href="{{ asset($evidencePath) }}" target="_blank"
                                        class="group relative inline-block overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                                        <img src="{{ asset($evidencePath) }}"
                                            class="h-40 w-auto object-cover transition-transform duration-300 group-hover:scale-105"
                                            alt="Evidencia Inicial">
                                        <div
                                            class="absolute inset-0 bg-black/0 group-hover:bg-black/10 transition-colors flex items-center justify-center">
                                            <span
                                                class="material-symbols-outlined text-white opacity-0 group-hover:opacity-100 transition-opacity drop-shadow-md">zoom_in</span>
                                        </div>
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Edit Status / Assignment (Admin) --}}
                <div
                    class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 p-6">
                    <h3 class="text-sm font-black uppercase text-gray-700 dark:text-gray-200 mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-brand-500">edit</span> Actualizar Ticket
                    </h3>
                    <form action="{{ route('tickets.update', $ticket) }}" method="POST" enctype="multipart/form-data"
                        class="space-y-4" x-data="{ status: '{{ $ticket->status }}' }">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Estado</label>
                                <select name="status" x-model="status"
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                                    @foreach ($statuses as $key => $label)
                                        <option value="{{ $key }}"
                                            {{ $ticket->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Punto de Ubicación -->
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Punto de
                                    Ubicación</label>
                                <select name="distribution_point_id"
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                                    <option value="">— N/A —</option>
                                    @foreach ($distributionPoints as $dp)
                                        <option value="{{ $dp->id }}"
                                            {{ $ticket->distribution_point_id == $dp->id ? 'selected' : '' }}>
                                            {{ $dp->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <!-- Nombre Cliente -->
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Nombre Cliente</label>
                                <input type="text" name="client_name" value="{{ $ticket->client_name }}"
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                            </div>
                            <!-- Teléfono Cliente -->
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Teléfono Cliente</label>
                                <input type="text" name="client_phone" value="{{ $ticket->client_phone }}"
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                            </div>
                            <!-- Modelo de Vehículo -->
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Modelo de
                                    Vehículo</label>
                                <input type="text" name="vehicle_model" value="{{ $ticket->vehicle_model }}"
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                            </div>

                            <!-- Placa del Vehículo -->
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Placa del
                                    Vehículo</label>
                                <input type="text" name="vehicle_plate" value="{{ $ticket->vehicle_plate }}"
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                            </div>

                            <!-- IMEI GPS -->
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-400 mb-1">IMEI GPS</label>
                                <input type="text" name="imei" value="{{ $ticket->imei }}"
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                            </div>


                            <!-- Tipo Revisión -->
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Tipo de Revisión</label>
                                <select name="asset_type"
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                                    <option value="">— Sin Especificar —</option>
                                    @foreach ($revisionTypes as $type)
                                        <option value="{{ $type }}"
                                            {{ $ticket->asset_type === $type ? 'selected' : '' }}>{{ $type }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <!-- Prioridad -->
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Prioridad</label>
                                <select name="priority"
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                                    @foreach ($priorities as $key => $label)
                                        <option value="{{ $key }}"
                                            {{ $ticket->priority === $key ? 'selected' : '' }}>{{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Técnico
                                    Asignado</label>
                                <select name="assigned_to"
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                                    <option value="">— Sin Asignar —</option>
                                    @foreach ($users as $u)
                                        <option value="{{ $u->id }}"
                                            {{ $ticket->assigned_to == $u->id ? 'selected' : '' }}>{{ $u->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Asunto</label>
                                <input type="text" name="subject" value="{{ $ticket->subject }}" required
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Detalles del Reporte</label>
                                <textarea name="description" rows="3" required
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500 resize-none">{{ $ticket->description }}</textarea>
                            </div>
                        </div>

                        {{-- Bloque condicional para Cierre de Ticket --}}

                        <div x-show="status === 'closed' && '{{ $ticket->status }}' !== 'closed'" style="display: none;"
                            class="col-span-1 border-t border-gray-100 dark:border-gray-700 pt-4 mt-2">
                            <div
                                class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-2xl p-4 space-y-4">
                                <h4
                                    class="text-sm font-black text-emerald-800 dark:text-emerald-400 flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[18px]">verified</span> Evidencia de Cierre
                                </h4>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <x-forms.file-upload name="evidence" label="Adjuntar Evidencia *"
                                            x-bind:required="status === 'closed' && '{{ $ticket->status }}'
                                            !== 'closed'"
                                            accept="image/*,.pdf" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Motivo y
                                            Solución dada *</label>
                                        <textarea name="closure_reason" rows="2"
                                            :required="status === 'closed' && '{{ $ticket->status }}'
                                            !== 'closed'"
                                            placeholder="Motivo de cierre y solucion para esta revision"
                                            class="w-full rounded-xl border border-emerald-200 dark:border-emerald-800 dark:bg-gray-800 dark:text-white px-4 py-2 text-sm focus:ring-2 focus:ring-emerald-500 resize-none"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end mt-4">
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-black text-white hover:bg-brand-700 transition-all">
                                <span class="material-symbols-outlined text-sm">save</span> Guardar Cambios
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Protocol Data Wrapper --}}
                <div id="protocol-wrapper">
                    @include('pages.tickets.partials.protocol_details', ['ticket' => $ticket])
                </div>

            </div>

            <div class="space-y-6">
                <div id="replacement-wrapper">
                    @include('pages.tickets.partials.replacement_details', ['ticket' => $ticket])
                </div>

                @if ($ticket->protocol)
                    {{-- Chat de Actividad --}}
                    <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 flex flex-col"
                        style="height: 480px;">

                        {{-- Header --}}
                        <div
                            class="flex-none border-b border-gray-100 dark:border-gray-700 px-5 py-3 flex items-center justify-between">
                            <h3
                                class="text-sm font-black uppercase text-gray-700 dark:text-gray-200 flex items-center gap-2">
                                <span class="material-symbols-outlined text-brand-500 !text-[18px]">chat</span>
                                Historial de Actividad
                            </h3>
                            <span
                                class="text-[10px] font-bold text-gray-400 bg-gray-100 dark:bg-gray-700 px-2 py-0.5 rounded-full">
                                {{ $ticket->messages->count() }} {{ Str::plural('mensaje', $ticket->messages->count()) }}
                            </span>
                        </div>

                        {{-- Área de mensajes (scroll interno) --}}
                        <div id="messages-scroll-area"
                            class="flex-1 overflow-y-auto overflow-x-hidden bg-gray-50/40 dark:bg-gray-900/20 scroll-smooth"
                            style="scrollbar-width: thin; scrollbar-color: #cbd5e1 transparent;">
                            <style>
                                #messages-scroll-area::-webkit-scrollbar {
                                    width: 4px;
                                }

                                #messages-scroll-area::-webkit-scrollbar-track {
                                    background: transparent;
                                }

                                #messages-scroll-area::-webkit-scrollbar-thumb {
                                    background-color: #e2e8f0;
                                    border-radius: 20px;
                                }

                                #messages-scroll-area:hover::-webkit-scrollbar-thumb {
                                    background-color: #94a3b8;
                                }

                                .dark #messages-scroll-area::-webkit-scrollbar-thumb {
                                    background-color: #374151;
                                }
                            </style>

                            <div id="ticket-messages-container" class="px-4 py-3 space-y-1 w-full">
                                @if ($ticket->messages->isEmpty())
                                    <div id="empty-messages-placeholder"
                                        class="flex flex-col items-center justify-center h-full py-16 text-center gap-2">
                                        <span
                                            class="material-symbols-outlined text-5xl text-gray-200 dark:text-gray-700">chat_bubble_outline</span>
                                        <p class="text-xs font-black uppercase text-gray-300 dark:text-gray-600">Sin
                                            mensajes
                                            aún</p>
                                    </div>
                                @else
                                    @include('pages.tickets.partials.messages', [
                                        'messages' => $ticket->messages,
                                        'canDeleteMessages' => auth()->user()->hasPermission('tickets.delete_message'),
                                    ])
                                @endif
                            </div>
                        </div>

                        {{-- Formulario de envío (siempre anclado al fondo) --}}
                        @if ($ticket->status === 'closed')
                            <div
                                class="flex-none border-t border-gray-100 dark:border-gray-700 p-4 bg-emerald-50 dark:bg-emerald-900/20 text-center print:hidden">
                                <p
                                    class="text-xs font-bold uppercase text-emerald-600 dark:text-emerald-400 flex items-center justify-center gap-2">
                                    <span class="material-symbols-outlined !text-[18px]">lock</span>
                                    El chat está deshabilitado porque el ticket ha sido validado y cerrado.
                                </p>
                            </div>
                        @else
                            <div
                                class="flex-none border-t border-gray-100 dark:border-gray-700 p-3 bg-white dark:bg-gray-800">
                                <form action="{{ route('tickets.message', $ticket) }}" method="POST"
                                    enctype="multipart/form-data" class="space-y-2 ajax-message-form"
                                    id="ticket-message-form">
                                    @csrf

                                    {{-- Preview de imagen adjunta --}}
                                    <div id="img-preview-container" class="hidden flex-wrap gap-2">
                                        <div class="relative inline-block group/preview">
                                            <img id="img-preview-thumb" src="" alt="Preview"
                                                class="h-16 w-16 rounded-xl object-cover ring-2 ring-brand-400 shadow-sm">
                                            <button type="button" id="img-preview-remove"
                                                class="absolute -top-1.5 -right-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-red-500 text-white shadow hover:bg-red-600 transition-all">
                                                <span class="material-symbols-outlined !text-[12px]">close</span>
                                            </button>
                                        </div>
                                    </div>

                                    <textarea id="msg-textarea" name="message" rows="2"
                                        placeholder="Escribe una respuesta... o pega una imagen (Ctrl+V)"
                                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:ring-2 focus:ring-brand-500 resize-none transition-all"></textarea>

                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-3 min-w-0 flex-1">
                                            <input type="file" name="attachments[]" accept="image/*" class="hidden"
                                                id="msg-file-input">
                                            <label for="msg-file-input"
                                                class="cursor-pointer flex h-7 w-7 items-center justify-center rounded-lg border border-gray-200 dark:border-gray-600 text-gray-400 hover:text-brand-500 hover:border-brand-400 transition-all"
                                                title="Adjuntar imagen">
                                                <span class="material-symbols-outlined !text-[16px]">image</span>
                                            </label>
                                            <label class="flex items-center gap-1.5 cursor-pointer">
                                                <input type="checkbox" name="is_internal"
                                                    class="rounded border-gray-300 text-amber-500 w-3.5 h-3.5">
                                                <span class="text-xs font-bold text-gray-400">Interna</span>
                                            </label>
                                        </div>
                                        <button type="submit"
                                            class="flex-none inline-flex items-center gap-1.5 rounded-xl bg-brand-600 px-3 py-1.5 text-xs font-black text-white hover:bg-brand-700 transition-all">
                                            <span class="material-symbols-outlined !text-[14px]">send</span> Enviar
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let lastMessageId = {{ $ticket->messages->last()?->id ?? 0 }};
            let currentStatus = '{{ $ticket->status }}';
            let protocolUpdatedAt = '{{ $ticket->protocol?->updated_at?->toIso8601String() ?? '' }}';
            let replacementUpdatedAt = '{{ $ticket->replacement?->updated_at?->toIso8601String() ?? '' }}';
            let updatesUrl = '{{ route('tickets.check-updates', $ticket, false) }}';
            let timeoutId = null;

            // ─── Image Preview & Clipboard Paste Logic ───────────────
            const fileInput = document.getElementById('msg-file-input');
            const previewCont = document.getElementById('img-preview-container');
            const previewThumb = document.getElementById('img-preview-thumb');
            const removeBtn = document.getElementById('img-preview-remove');
            const textarea = document.getElementById('msg-textarea');

            let pastedFile = null; // guardar archivo pegado del portapapeles

            function showPreview(file) {
                if (!file || !file.type.startsWith('image/')) return;
                const reader = new FileReader();
                reader.onload = e => {
                    if (previewThumb) previewThumb.src = e.target.result;
                    if (previewCont) {
                        previewCont.classList.remove('hidden');
                        previewCont.classList.add('flex');
                    }
                };
                reader.readAsDataURL(file);
            }

            function clearPreview() {
                if (previewThumb) previewThumb.src = '';
                if (previewCont) {
                    previewCont.classList.add('hidden');
                    previewCont.classList.remove('flex');
                }
                pastedFile = null;
                if (fileInput) fileInput.value = '';
            }

            // Preview al seleccionar archivo
            if (fileInput) {
                fileInput.addEventListener('change', function() {
                    if (fileInput.files.length > 0) {
                        const file = fileInput.files[0];
                        if (!file.type.startsWith('image/')) {
                            if (window.Swal) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Tipo de archivo no permitido',
                                    text: 'Solo se permiten imágenes (JPG, PNG, GIF, WEBP).',
                                    toast: true,
                                    position: 'top-end',
                                    showConfirmButton: false,
                                    timer: 4000,
                                    timerProgressBar: true,
                                });
                            }
                            fileInput.value = '';
                            return;
                        }
                        pastedFile = null;
                        showPreview(file);
                    }
                });
            }

            // Pegar imagen desde portapapeles (Ctrl+V)
            if (textarea && fileInput) {
                textarea.addEventListener('paste', function(e) {
                    const items = (e.clipboardData || window.clipboardData).items;
                    for (const item of items) {
                        if (item.type.startsWith('image/')) {
                            e.preventDefault();
                            const file = item.getAsFile();
                            pastedFile = file;

                            // Transferir al input de archivo para que se suba al servidor
                            const dt = new DataTransfer();
                            dt.items.add(file);
                            fileInput.files = dt.files;

                            showPreview(file);
                            break;
                        }
                    }
                });
            }

            // Botón eliminar preview
            if (removeBtn) {
                removeBtn.addEventListener('click', clearPreview);
            }

            let isPolling = false;
            window.isDeletingTicket = false;
            const poll = async () => {
                if (isPolling || window.isDeletingTicket) return;

                // Pausar si la pestaña no está visible
                if (document.hidden) {
                    timeoutId = setTimeout(poll, 5000);
                    return;
                }

                isPolling = true;
                try {
                    const url = new URL(updatesUrl, window.location.origin);
                    url.searchParams.append('last_message_id', lastMessageId);
                    url.searchParams.append('current_status', currentStatus);
                    url.searchParams.append('protocol_updated_at', protocolUpdatedAt);
                    url.searchParams.append('replacement_updated_at', replacementUpdatedAt);

                    const response = await fetch(url.toString(), {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    // Si la sesión expiró, recargar para enviar al login
                    if (response.status === 401 || response.status === 419) {
                        window.location.reload();
                        return;
                    }

                    if (response.status === 404) {
                        window.isDeletingTicket = true; // prevent further polling
                        Swal.fire({
                            icon: 'info',
                            title: 'Ticket no encontrado',
                            text: 'Este ticket ha sido eliminado del sistema.',
                            confirmButtonColor: '#3b82f6',
                            confirmButtonText: 'Ir al inicio'
                        }).then(() => {
                            window.location.href = '{{ route('tickets.index') }}';
                        });
                        return;
                    }

                    if (response.ok) {
                        const data = await response.json();

                        if (data.status_changed) {
                            if (data.new_status === 'resolved') {
                                currentStatus = data.new_status;
                                
                                // Actualizar el badge de estado
                                const badgeContainer = document.getElementById('status-badge-container');
                                if (badgeContainer && data.status_html) {
                                    badgeContainer.innerHTML = data.status_html;
                                }

                                // Actualizar el select de estado en el formulario de edición
                                const statusSelect = document.querySelector('select[name="status"]');
                                if (statusSelect) {
                                    statusSelect.value = 'resolved';
                                    if (window.Alpine) {
                                        const alpineData = window.Alpine.$data(statusSelect);
                                        if (alpineData) {
                                            alpineData.status = 'resolved';
                                        }
                                    }
                                    statusSelect.dispatchEvent(new Event('change', { bubbles: true }));
                                    statusSelect.dispatchEvent(new Event('input', { bubbles: true }));
                                }

                                if (window.Swal) {
                                    Swal.fire({
                                        title: '¡Protocolo Completado!',
                                        text: 'El técnico ha finalizado el protocolo de revisión y el ticket ahora está en estado RESUELTO.',
                                        icon: 'success',
                                        confirmButtonColor: '#10b981',
                                        confirmButtonText: 'Entendido'
                                    });
                                }
                            } else {
                                window.location.reload();
                                return; // status change needs full reload for header badges
                            }
                        }

                        if (data.protocol_updated) {
                            const pWrapper = document.getElementById('protocol-wrapper');
                            if (pWrapper) {
                                pWrapper.innerHTML = data.protocol_html;
                                protocolUpdatedAt = data.protocol_updated_at;
                                pWrapper.firstChild?.classList?.add('ring-2', 'ring-brand-500',
                                    'transition-all', 'duration-1000');
                            }
                        }

                        if (data.replacement_updated) {
                            const rWrapper = document.getElementById('replacement-wrapper');
                            if (rWrapper) {
                                rWrapper.innerHTML = data.replacement_html;
                                replacementUpdatedAt = data.replacement_updated_at;
                            }
                        }

                        if (data.has_new_messages && data.html) {
                            const container = document.getElementById('ticket-messages-container');
                            const placeholder = document.getElementById('empty-messages-placeholder');
                            if (placeholder) placeholder.remove();

                            container.insertAdjacentHTML('beforeend', data.html);

                            lastMessageId = data.latest_id;

                            // Highlight feedback
                            container.classList.add('bg-blue-50/30', 'dark:bg-blue-500/5',
                                'transition-colors', 'duration-1000');
                            setTimeout(() => {
                                container.classList.remove('bg-blue-50/30', 'dark:bg-blue-500/5');
                            }, 1000);

                            // Auto-scroll al fondo
                            const scrollArea = document.getElementById('messages-scroll-area');
                            if (scrollArea) {
                                scrollArea.scrollTop = scrollArea.scrollHeight;
                            }
                        }
                    }
                } catch (err) {
                    console.error("Error polling ticket updates:", err);
                } finally {
                    isPolling = false;
                    // Siguiente petición
                    timeoutId = setTimeout(poll, 5000);
                }
            };

            // Scroll inicial al cargar
            const scrollArea = document.getElementById('messages-scroll-area');
            if (scrollArea) {
                scrollArea.scrollTop = scrollArea.scrollHeight;
            }

            poll();

            // Handle Message Form Submissions via AJAX (Event Delegation)
            document.addEventListener('submit', async function(e) {
                const form = e.target.closest('.ajax-message-form');
                if (!form) return;

                e.preventDefault();

                const formData = new FormData(form);
                const submitBtn = form.querySelector('button[type="submit"]');
                const originalBtnContent = submitBtn.innerHTML;

                // Visual feedback: Loading state
                submitBtn.disabled = true;
                submitBtn.innerHTML =
                    '<span class="material-symbols-outlined text-sm animate-spin">sync</span> Enviando...';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .content
                        }
                    });

                    // Check if response is JSON (it might be a redirect on error)
                    const contentType = response.headers.get("content-type");
                    if (contentType && contentType.indexOf("application/json") !== -1) {
                        const data = await response.json();

                        if (data.success) {
                            const wasInternal = form.querySelector('[name="is_internal"]')?.checked;
                            form.reset();
                            clearPreview();

                            if (wasInternal && form.querySelector('[name="is_internal"]')) {
                                form.querySelector('[name="is_internal"]').checked = true;
                            }

                            // Toast notification
                            if (window.Swal) {
                                Swal.fire({
                                    icon: 'success',
                                    title: data.message || 'Mensaje enviado',
                                    toast: true,
                                    position: 'top-end',
                                    showConfirmButton: false,
                                    timer: 3000,
                                    timerProgressBar: true
                                });
                            }

                            // Trigger poll immediately to show the message
                            if (timeoutId) clearTimeout(timeoutId);
                            poll();

                            // If it's a validation/close form, we should eventually refresh the page
                            // because the status changes and UI hides/shows different buttons
                            if (form.action.includes('validate-close')) {
                                setTimeout(() => window.location.reload(), 1500);
                            }
                        } else {
                            throw new Error(data.message || 'Error al enviar el mensaje');
                        }
                    } else {
                        // This could be an error page or redirect
                        window.location.reload();
                    }
                } catch (error) {
                    console.error("Error sending message:", error);
                    if (window.Swal) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: error.message || 'No se pudo enviar el mensaje'
                        });
                    }
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalBtnContent;
                    }
                }
            });
        });
    </script>

    @if (auth()->user()->hasPermission('tickets.delete_message'))
        <script>
            document.addEventListener('click', function(e) {
                const btn = e.target.closest('[data-delete-msg]');
                if (!btn) {
                    return;
                }

                Swal.fire({
                    title: '¿Eliminar mensaje?',
                    text: 'Esta acción no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    cancelButtonText: 'Cancelar',
                    confirmButtonText: 'Sí, eliminar',
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#6b7280',
                    reverseButtons: true,
                    focusCancel: true,
                }).then((result) => {
                    if (!result.isConfirmed) {
                        return;
                    }

                    const url = btn.dataset.deleteUrl;
                    const row = btn.closest('.group');

                    fetch(url, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                            }
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                row.style.transition = 'opacity 0.3s ease';
                                row.style.opacity = '0';
                                setTimeout(() => row.remove(), 300);
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Eliminado',
                                    text: 'El mensaje fue eliminado correctamente.',
                                    timer: 2000,
                                    showConfirmButton: false,
                                    toast: true,
                                    position: 'top-end',
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: 'No se pudo eliminar el mensaje.'
                                });
                            }
                        })
                        .catch(() => Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un problema al conectar con el servidor.'
                        }));
                });
            });
        </script>
    @endif

    <script>
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('[data-edit-msg]');
            if (!btn) return;

            const url = btn.dataset.editUrl;
            const currentMessage = btn.dataset.rawMessage;

            Swal.fire({
                title: 'Editar mensaje',
                input: 'textarea',
                inputValue: currentMessage,
                inputAttributes: {
                    'aria-label': 'Escribe el mensaje editado'
                },
                showCancelButton: true,
                cancelButtonText: 'Cancelar',
                confirmButtonText: 'Guardar',
                confirmButtonColor: '#3b82f6',
                cancelButtonColor: '#6b7280',
                reverseButtons: true,
                focusConfirm: false,
                inputValidator: (value) => {
                    const isProto = btn.dataset.editMsg && btn.dataset.editMsg.startsWith('proto-');
                    if (!isProto && (!value || value.trim() === '')) {
                        return 'El mensaje no puede estar vacío';
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    const newMessage = result.value.trim();
                    if (newMessage === currentMessage) return;

                    fetch(url, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ message: newMessage })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Actualizado',
                                text: 'El mensaje fue actualizado correctamente.',
                                timer: 2000,
                                showConfirmButton: false,
                                toast: true,
                                position: 'top-end',
                            });
                            // The polling will automatically refresh the chat or we can just reload
                            setTimeout(() => {
                                // Reload to show the updated message quickly, or let polling handle it
                                // Polling doesn't detect updates on existing messages easily if we only check by id
                                window.location.reload();
                            }, 500);
                        } else {
                            throw new Error(data.message || 'Error al actualizar');
                        }
                    })
                    .catch((err) => {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: err.message || 'Ocurrió un problema al conectar con el servidor.'
                        });
                    });
                }
            });
        });
    </script>
@endpush
