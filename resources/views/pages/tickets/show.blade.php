@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb pageTitle="Ticket #{{ substr($ticket->uuid, 0, 8) }}" />
        <div class="flex items-center gap-2">
            <a href="{{ route('tickets.pdf', $ticket) }}" target="_blank"
                class="inline-flex items-center gap-2 rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 px-4 py-2.5 text-sm font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-50 transition-all">
                <span class="material-symbols-outlined text-sm text-red-500">picture_as_pdf</span> PDF
            </a>
            @if($ticket->canBeReopened())
            <form action="{{ route('tickets.reopen', $ticket) }}" method="POST" onsubmit="return confirm('¿Reabrir este ticket?')">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-black text-white hover:bg-amber-600 transition-all">
                    <span class="material-symbols-outlined text-sm">lock_open</span> Reabrir
                </button>
            </form>
            @endif
            @if(auth()->user()->isAdmin())
            <form action="{{ route('tickets.destroy', $ticket) }}" method="POST">
                @csrf
                @method('DELETE')
                <button type="button" onclick="event.preventDefault(); Swal.fire({title: '¿Eliminar ticket?', text: 'Esta acción no se puede deshacer.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#6b7280', confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar'}).then((result) => { if (result.isConfirmed) { this.closest('form').submit(); } })" class="inline-flex items-center gap-2 rounded-xl bg-red-500 px-4 py-2.5 text-sm font-black text-white hover:bg-red-600 transition-all">
                    <span class="material-symbols-outlined text-sm">delete</span> Eliminar
                </button>
            </form>
            @endif
            <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-gray-100 dark:bg-gray-700 px-4 py-2.5 text-sm font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-200">
                <span class="material-symbols-outlined text-sm">arrow_back</span> Volver
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10 flex items-center gap-3 text-emerald-700 dark:text-emerald-400">
        <span class="material-symbols-outlined">check_circle</span>
        <span class="text-sm font-medium">{{ session('success') }}</span>
    </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        {{-- LEFT: Ticket Details & Edit + Timeline --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Ticket Info Panel --}}
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                <div class="border-b border-gray-100 dark:border-gray-700 p-5 flex items-start gap-4">
                    @php
                        $pColors = ['urgent'=>'red','high'=>'orange','medium'=>'yellow','low'=>'gray'];
                        $pc = $pColors[$ticket->priority] ?? 'gray';
                        $sc = $ticket->statusColor();
                    @endphp
                    <div class="flex-1">
                        <h2 class="text-lg font-black text-gray-900 dark:text-white">{{ $ticket->subject }}</h2>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span class="inline-flex items-center rounded-full bg-{{ $pc }}-50 dark:bg-{{ $pc }}-500/10 px-3 py-1 text-[10px] font-black uppercase text-{{ $pc }}-600 dark:text-{{ $pc }}-400">
                                {{ \App\Models\Ticket::PRIORITIES[$ticket->priority] ?? $ticket->priority }}
                            </span>
                            @php echo \App\Helpers\StatusBadge::render($ticket->status); @endphp
                        </div>
                    </div>
                    <span class="text-[10px] font-bold text-gray-400">{{ $ticket->created_at->format('d/m/Y H:i') }}</span>
                </div>

                {{-- Metadata grid --}}
                <div class="grid grid-cols-2 gap-px bg-gray-100 dark:bg-gray-700 sm:grid-cols-4">
                    @foreach([
                        ['label'=>'Solicitante','value'=>$ticket->user?->name ?? '—'],
                        ['label'=>'Técnico','value'=>$ticket->assignedTo?->name ?? 'Sin Asignar'],
                        ['label'=>'Tipo Revisión','value'=>$ticket->asset_type ?? '—'],
                        ['label'=>'Placa','value'=>$ticket->vehicle_plate ?? $ticket->license_plate ?? '—'],
                        ['label'=>'IMEI GPS','value'=>$ticket->imei ?? '—'],
                        ['label'=>'Punto Destino','value'=>$ticket->distributionPoint?->name ?? '—'],
                        ['label'=>'Cliente','value'=>$ticket->client_name ?? '—'],
                        ['label'=>'Teléfono','value'=>$ticket->client_phone ?? '—'],
                        ['label'=>'Modelo Veh.','value'=>$ticket->vehicle_model ?? '—'],
                    ] as $m)
                    <div class="bg-white dark:bg-gray-800 p-4">
                        <p class="text-[10px] font-black uppercase text-gray-400">{{ $m['label'] }}</p>
                        <p class="text-sm font-bold text-gray-900 dark:text-white mt-0.5">{{ $m['value'] }}</p>
                    </div>
                    @endforeach
                </div>

                {{-- Description --}}
                <div class="p-5">
                    <p class="text-xs font-black uppercase text-gray-400 mb-2">Descripción</p>
                    <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed">{{ $ticket->description }}</p>
                </div>
            </div>

            {{-- Edit Status / Assignment (Admin) --}}
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 p-6">
                <h3 class="text-sm font-black uppercase text-gray-700 dark:text-gray-200 mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-brand-500">edit</span> Actualizar Ticket
                </h3>
                <form action="{{ route('tickets.update', $ticket) }}" method="POST" enctype="multipart/form-data" class="space-y-4" x-data="{ status: '{{ $ticket->status }}' }">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Estado</label>
                            <select name="status" x-model="status" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                                @foreach($statuses as $key => $label)
                                    <option value="{{ $key }}" {{ $ticket->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Punto de Ubicación -->
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Punto de Ubicación</label>
                            <select name="distribution_point_id" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                                <option value="">— N/A —</option>
                                @foreach($distributionPoints as $dp)
                                    <option value="{{ $dp->id }}" {{ $ticket->distribution_point_id == $dp->id ? 'selected' : '' }}>{{ $dp->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <!-- Nombre Cliente -->
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Nombre Cliente</label>
                            <input type="text" name="client_name" value="{{ $ticket->client_name }}" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                        </div>
                        <!-- Teléfono Cliente -->
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Teléfono Cliente</label>
                            <input type="text" name="client_phone" value="{{ $ticket->client_phone }}" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                        </div>
                        <!-- Modelo de Vehículo -->
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Modelo de Vehículo</label>
                            <input type="text" name="vehicle_model" value="{{ $ticket->vehicle_model }}" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                        </div>

                        <!-- Tipo Revisión -->
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Tipo de Revisión</label>
                            <select name="asset_type" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                                <option value="">— Sin Especificar —</option>
                                @foreach($revisionTypes as $type)
                                <option value="{{ $type }}" {{ $ticket->asset_type === $type ? 'selected' : '' }}>{{ $type }}</option>
                                @endforeach
                            </select>
                        </div>
                        <!-- Prioridad -->
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Prioridad</label>
                            <select name="priority" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                                @foreach($priorities as $key => $label)
                                <option value="{{ $key }}" {{ $ticket->priority === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Técnico Asignado</label>
                            <select name="assigned_to" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                                <option value="">— Sin Asignar —</option>
                                @foreach($users as $u)
                                <option value="{{ $u->id }}" {{ $ticket->assigned_to == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Asunto</label>
                            <input type="text" name="subject" value="{{ $ticket->subject }}" required class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                        </div>
                    </div>

                    {{-- Bloque condicional para Cierre de Ticket --}}

                    <div x-show="status === 'closed' && '{{ $ticket->status }}' !== 'closed'" style="display: none;" class="col-span-1 border-t border-gray-100 dark:border-gray-700 pt-4 mt-2">
                        <div class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 rounded-2xl p-4 space-y-4">
                            <h4 class="text-sm font-black text-emerald-800 dark:text-emerald-400 flex items-center gap-2">
                                <span class="material-symbols-outlined text-[18px]">verified</span> Evidencia de Cierre
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                   <x-forms.file-upload name="evidence" label="Adjuntar Evidencia *" x-bind:required="status === 'closed' && '{{ $ticket->status }}' !== 'closed'" accept="image/*,.pdf" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Motivo y Solución dada *</label>
                                    <textarea name="closure_reason" rows="2" :required="status === 'closed' && '{{ $ticket->status }}' !== 'closed'" placeholder="Motivo de cierre y solucion para esta revision" class="w-full rounded-xl border border-emerald-200 dark:border-emerald-800 dark:bg-gray-800 dark:text-white px-4 py-2 text-sm focus:ring-2 focus:ring-emerald-500 resize-none"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end mt-4">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-black text-white hover:bg-brand-700 transition-all">
                            <span class="material-symbols-outlined text-sm">save</span> Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>

            {{-- Protocol Data Wrapper --}}
            <div id="protocol-wrapper">
                @if($ticket->protocol)
                    @include('pages.tickets.partials.protocol_details', ['ticket' => $ticket])
                @endif
            </div>

            {{-- Timeline of Messages --}}
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                <div class="border-b border-gray-100 dark:border-gray-700 p-5">
                    <h3 class="text-sm font-black uppercase text-gray-700 dark:text-gray-200 flex items-center gap-2">
                        <span class="material-symbols-outlined text-brand-500">chat</span> Historial de Actividad
                    </h3>
                </div>
                <div class="divide-y divide-gray-50 dark:divide-gray-700/50" id="ticket-messages-container">
                    @if($ticket->messages->isEmpty())
                    <div class="flex flex-col items-center justify-center py-12 text-center" id="empty-messages-placeholder">
                        <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600 mb-2">chat_bubble_outline</span>
                        <p class="text-xs font-black uppercase text-gray-400">Sin mensajes aún</p>
                    </div>
                    @else
                    @include('pages.tickets.partials.messages', ['messages' => $ticket->messages])
                    @endif
                </div>
                {{-- Add Message Form --}}
                <div class="border-t border-gray-100 dark:border-gray-700 p-5">
                    <form action="{{ route('tickets.message', $ticket) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <textarea name="message" rows="3" placeholder="Escribe una respuesta o nota interna..." required
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500 resize-none transition-all"></textarea>
                        <div class="flex items-center gap-3">
                            <input type="file" name="attachments[]" multiple accept="image/*,.pdf" class="text-xs text-gray-500 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 dark:file:bg-gray-700 file:px-3 file:py-1.5 file:text-xs file:font-bold">
                            <label class="flex items-center gap-2 ml-auto cursor-pointer">
                                <input type="checkbox" name="is_internal" class="rounded border-gray-300 text-amber-500">
                                <span class="text-xs font-bold text-gray-500">Nota Interna</span>
                            </label>
                            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2 text-sm font-black text-white hover:bg-brand-700 transition-all">
                                <span class="material-symbols-outlined text-sm">send</span> Enviar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- RIGHT: GPS Replacement Panel --}}
        <div class="space-y-6" id="replacement-wrapper">
            @include('pages.tickets.partials.replacement_details', ['ticket' => $ticket])
        </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        let lastMessageId = {{ $ticket->messages->last()?->id ?? 0 }};
        let currentStatus = '{{ $ticket->status }}';
        let protocolUpdatedAt = '{{ $ticket->protocol?->updated_at?->toIso8601String() ?? "" }}';
        let replacementUpdatedAt = '{{ $ticket->replacement?->updated_at?->toIso8601String() ?? "" }}';
        let updatesUrl = '{{ route("tickets.check-updates", $ticket, false) }}';
        let timeoutId = null;

        const poll = async () => {
            // Pausar si la pestaña no está visible
            if (document.hidden) {
                timeoutId = setTimeout(poll, 8000);
                return;
            }

            try {
                const url = new URL(updatesUrl, window.location.origin);
                url.searchParams.append('last_message_id', lastMessageId);
                url.searchParams.append('current_status', currentStatus);
                url.searchParams.append('protocol_updated_at', protocolUpdatedAt);
                url.searchParams.append('replacement_updated_at', replacementUpdatedAt);

                const response = await fetch(url.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });

                // Si la sesión expiró, recargar para enviar al login
                if (response.status === 401 || response.status === 419) {
                    window.location.reload();
                    return;
                }

                if (response.ok) {
                    const data = await response.json();

                    if (data.status_changed) {
                        window.location.reload();
                        return; // status change needs full reload for header badges
                    }

                    if (data.protocol_updated) {
                        const pWrapper = document.getElementById('protocol-wrapper');
                        if (pWrapper) {
                            pWrapper.innerHTML = data.protocol_html;
                            protocolUpdatedAt = data.protocol_updated_at;
                            pWrapper.firstChild?.classList?.add('ring-2', 'ring-brand-500', 'transition-all', 'duration-1000');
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

                        // Highlight the container slightly as feedback
                        container.classList.add('bg-blue-50/30', 'dark:bg-blue-500/5', 'transition-colors', 'duration-1000');
                        setTimeout(() => {
                            container.classList.remove('bg-blue-50/30', 'dark:bg-blue-500/5');
                        }, 1000);

                        // Auto-scroll al fondo
                        container.parentElement.scrollTop = container.parentElement.scrollHeight;
                    }
                }
            } catch (err) {
                console.error("Error polling ticket updates:", err);
            }

            // Siguiente petición
            timeoutId = setTimeout(poll, 8000);
        };

        poll();
    });
</script>
@endpush
