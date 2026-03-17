@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb pageTitle="{{ Str::limit($ticket->subject, 50) }}" />
        <a href="{{ route('tecnico-portal.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-gray-100 dark:bg-gray-700 px-4 py-2.5 text-sm font-bold text-gray-600 dark:text-gray-300">
            <span class="material-symbols-outlined text-sm">arrow_back</span> Mi Panel
        </a>
    </div>

    @if(session('success'))
    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10 flex items-center gap-3 text-emerald-700 dark:text-emerald-400">
        <span class="material-symbols-outlined">check_circle</span>
        <span class="text-sm font-medium">{{ session('success') }}</span>
    </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        {{-- LEFT: Detail + Timeline --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Ticket Card --}}
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                @php
                    $pColors = ['urgent'=>'red','high'=>'orange','medium'=>'yellow','low'=>'gray'];
                    $pc = $pColors[$ticket->priority] ?? 'gray';
                @endphp
                <div class="h-2 w-full bg-{{ $pc }}-400 dark:bg-{{ $pc }}-500"></div>
                <div class="p-6">
                    <div class="flex flex-wrap items-start gap-3 mb-4">
                        <div class="flex-1">
                            <h2 class="text-lg font-black text-gray-900 dark:text-white">{{ $ticket->subject }}</h2>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex rounded-full bg-{{ $pc }}-50 dark:bg-{{ $pc }}-500/10 px-3 py-1 text-[10px] font-black uppercase text-{{ $pc }}-600 dark:text-{{ $pc }}-400">
                                {{ \App\Models\Ticket::PRIORITIES[$ticket->priority] ?? $ticket->priority }}
                            </span>
                            @php echo \App\Helpers\StatusBadge::render($ticket->status); @endphp
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 mb-5">
                        <div><p class="text-[10px] font-black uppercase text-gray-400">Solicitante</p><p class="text-sm font-bold text-gray-900 dark:text-white">{{ $ticket->user?->name ?? '—' }}</p></div>
                        @if($ticket->vehicle_plate || $ticket->license_plate)
                        <div><p class="text-[10px] font-black uppercase text-gray-400">Placa</p><p class="text-sm font-bold text-gray-900 dark:text-white">{{ $ticket->vehicle_plate ?? $ticket->license_plate }}</p></div>
                        @endif
                        @if($ticket->imei)
                        <div><p class="text-[10px] font-black uppercase text-gray-400">IMEI GPS</p><p class="text-sm font-mono font-bold text-gray-900 dark:text-white">{{ $ticket->imei }}</p></div>
                        @endif
                    </div>

                    <div class="rounded-2xl bg-gray-50 dark:bg-gray-700/50 p-4">
                        <p class="text-xs font-black uppercase text-gray-400 mb-2">Descripción del Problema</p>
                        <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed">{{ $ticket->description }}</p>
                    </div>
                </div>
            </div>

            {{-- Update Status --}}
            @if($ticket->isEditable())
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 p-5">
                <h3 class="text-xs font-black uppercase text-gray-500 dark:text-gray-400 mb-3 flex items-center gap-2">
                    <span class="material-symbols-outlined !text-base text-brand-500">update</span> Actualizar Estado
                </h3>
                <form action="{{ route('tecnico-portal.status', $ticket) }}" method="POST" class="flex items-center gap-3">
                    @csrf
                    <select name="status" class="flex-1 rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                        @foreach(['in_progress'=>'En Progreso','waiting_client'=>'Esperando Cliente','planned_review'=>'Revisión Planificada','resolved'=>'Resuelto'] as $key => $label)
                        <option value="{{ $key }}" {{ $ticket->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-black text-white hover:bg-brand-700 transition-all">
                        <span class="material-symbols-outlined !text-sm">save</span> Guardar
                    </button>
                </form>
            </div>
            @endif

            {{-- Timeline --}}
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                <div class="border-b border-gray-100 dark:border-gray-700 p-5">
                    <h3 class="text-sm font-black uppercase text-gray-700 dark:text-gray-200 flex items-center gap-2">
                        <span class="material-symbols-outlined text-brand-500">chat</span> Historial
                    </h3>
                </div>
                <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
                    @forelse($ticket->messages as $msg)
                    @if(!$msg->is_internal)
                    <div class="flex gap-4 p-5">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 dark:bg-brand-500/10 text-brand-600 font-black text-sm">
                            {{ strtoupper(substr($msg->user?->name ?? 'S', 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-sm font-black text-gray-900 dark:text-white">{{ $msg->user?->name ?? 'Sistema' }}</span>
                                <span class="text-xs text-gray-400 ml-auto">{{ $msg->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $msg->message }}</p>
                            @if($msg->attachment_paths)
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach($msg->attachment_paths as $i => $path)
                                <a href="{{ Storage::url($path) }}" target="_blank" class="group">
                                    <img src="{{ Storage::url($path) }}" class="h-20 w-20 rounded-xl object-cover ring-2 ring-white dark:ring-gray-700 hover:ring-brand-500 transition-all">
                                    @if(!empty($msg->attachment_descriptions[$i]))
                                    <p class="text-[10px] text-gray-400 mt-1 text-center max-w-[80px] truncate">{{ $msg->attachment_descriptions[$i] }}</p>
                                    @endif
                                </a>
                                @endforeach
                            </div>
                            @endif
                        </div>
                    </div>
                    @endif
                    @empty
                    <div class="py-12 text-center">
                        <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600">chat_bubble_outline</span>
                        <p class="text-xs font-black uppercase text-gray-400 mt-2">Sin mensajes aún</p>
                    </div>
                    @endforelse
                </div>
                {{-- Reply form --}}
                @if($ticket->isEditable())
                <div class="border-t border-gray-100 dark:border-gray-700 p-5">
                    <form action="{{ route('tecnico-portal.message', $ticket) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <textarea name="message" rows="3" required placeholder="Escribe tu actualización o respuesta..."
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500 resize-none"></textarea>
                        {{-- Multiple evidence uploads --}}
                        <div id="evidenceFields" class="space-y-2">
                            <div class="flex items-center gap-2">
                                <input type="file" name="attachments[]" accept="image/*" class="flex-1 text-xs text-gray-500 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 dark:file:bg-brand-500/10 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-brand-600">
                                <input type="text" name="attachment_descriptions[]" placeholder="Descripción foto" class="w-48 rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-1.5 text-xs">
                            </div>
                        </div>
                        <button type="button" onclick="addEvidenceRow()" class="text-xs font-bold text-brand-600 hover:text-brand-700 flex items-center gap-1">
                            <span class="material-symbols-outlined !text-sm">add_photo_alternate</span> Agregar otra foto
                        </button>
                        <div class="flex justify-end">
                            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-black text-white hover:bg-brand-700 transition-all">
                                <span class="material-symbols-outlined text-sm">send</span> Enviar Respuesta
                            </button>
                        </div>
                    </form>
                </div>
                @endif
            </div>
        </div>

        {{-- RIGHT: GPS Replacement Request --}}
        <div>
            @if($ticket->replacement)
            @php $r = $ticket->replacement; @endphp
            <div class="rounded-3xl border {{ $r->status === 'approved' ? 'border-emerald-200 dark:border-emerald-500/30' : ($r->status === 'rejected' ? 'border-red-200 dark:border-red-500/30' : 'border-amber-200 dark:border-amber-500/30') }} bg-white dark:bg-gray-800 shadow-sm p-5">
                <h3 class="text-sm font-black uppercase flex items-center gap-2 mb-4
                    {{ $r->status === 'approved' ? 'text-emerald-700 dark:text-emerald-400' : ($r->status === 'rejected' ? 'text-red-700 dark:text-red-400' : 'text-amber-700 dark:text-amber-400') }}">
                    <span class="material-symbols-outlined">swap_horiz</span>
                    Solicitud de Reemplazo
                </h3>
                @if($r->status === 'pending')
                <div class="rounded-xl bg-amber-50 dark:bg-amber-500/10 p-4 text-sm text-amber-700 dark:text-amber-400">
                    <p class="font-bold">⏳ Pendiente de aprobación</p>
                    <p class="text-xs mt-1">El monitoreador debe revisar y aprobar la solicitud.</p>
                </div>
                @elseif($r->status === 'approved')
                <div class="rounded-xl bg-emerald-50 dark:bg-emerald-500/10 p-4 text-sm text-emerald-700 dark:text-emerald-400">
                    <p class="font-bold">✅ Reemplazo Aprobado</p>
                    <p class="text-xs mt-1">Aprobado por: {{ $r->approvedBy?->name }}<br>Nuevo IMEI: {{ $r->new_imei ?? 'Por registrar' }}</p>
                </div>
                @else
                <div class="rounded-xl bg-red-50 dark:bg-red-500/10 p-4 text-sm text-red-700 dark:text-red-400">
                    <p class="font-bold">✕ Solicitud Rechazada</p>
                    <p class="text-xs mt-1">{{ $r->rejection_reason }}</p>
                </div>
                @endif
            </div>

            @elseif($ticket->isEditable())
            {{-- Request Replacement Form --}}
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                <div class="border-b border-gray-100 dark:border-gray-700 p-5">
                    <h3 class="text-sm font-black uppercase text-gray-700 dark:text-gray-200 flex items-center gap-2">
                        <span class="material-symbols-outlined text-amber-500">swap_horiz</span> Solicitar Reemplazo GPS
                    </h3>
                    <p class="text-xs text-gray-400 mt-1">El monitoreador recibirá la solicitud y deberá aprobarla antes de proceder.</p>
                </div>
                <form action="{{ route('tickets.replacement.store', $ticket) }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-400 mb-1">IMEI del GPS Original *</label>
                        <input type="text" name="old_imei" required placeholder="15 dígitos" value="{{ $ticket->imei }}"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm font-mono focus:ring-2 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-400 mb-1">ICCID de la SIM (si aplica)</label>
                        <input type="text" name="old_iccid" placeholder="20 dígitos"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm font-mono focus:ring-2 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Motivo del Reemplazo *</label>
                        <textarea name="reason" rows="3" required placeholder="¿Por qué se necesita reemplazar el GPS?"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm resize-none focus:ring-2 focus:ring-amber-500"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-400 mb-1">📷 Foto del IMEI Actual *</label>
                        <input type="file" name="imei_photo" required accept="image/*"
                            class="w-full text-xs text-gray-500 file:mr-3 file:rounded-xl file:border-0 file:bg-amber-50 dark:file:bg-amber-500/10 file:px-4 file:py-2 file:text-xs file:font-black file:text-amber-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-400 mb-1">📷 Foto del ICCID/SIM (opcional)</label>
                        <input type="file" name="iccid_photo" accept="image/*"
                            class="w-full text-xs text-gray-500 file:mr-3 file:rounded-xl file:border-0 file:bg-amber-50 dark:file:bg-amber-500/10 file:px-4 file:py-2 file:text-xs file:font-black file:text-amber-600">
                    </div>
                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-amber-500 py-3 text-sm font-black text-white hover:bg-amber-600 transition-all">
                        <span class="material-symbols-outlined !text-sm">send</span> Enviar Solicitud
                    </button>
                </form>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function addEvidenceRow() {
    const container = document.getElementById('evidenceFields');
    const row = document.createElement('div');
    row.className = 'flex items-center gap-2';
    row.innerHTML = `
        <input type="file" name="attachments[]" accept="image/*" class="flex-1 text-xs text-gray-500 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-brand-600">
        <input type="text" name="attachment_descriptions[]" placeholder="Descripción foto" class="w-48 rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-1.5 text-xs">
        <button type="button" onclick="this.parentElement.remove()" class="text-red-400 hover:text-red-600">
            <span class="material-symbols-outlined !text-sm">close</span>
        </button>
    `;
    container.appendChild(row);
}
</script>
@endpush
