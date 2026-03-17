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
                        ['label'=>'Placa','value'=>$ticket->vehicle_plate ?? $ticket->license_plate ?? '—'],
                        ['label'=>'IMEI GPS','value'=>$ticket->imei ?? '—'],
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
                <form action="{{ route('tickets.update', $ticket) }}" method="POST" class="space-y-4">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Estado</label>
                            <select name="status" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-2 focus:ring-brand-500">
                                @foreach($statuses as $key => $label)
                                <option value="{{ $key }}" {{ $ticket->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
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
                    <div class="flex justify-end">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-black text-white hover:bg-brand-700 transition-all">
                            <span class="material-symbols-outlined text-sm">save</span> Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>

            {{-- Timeline of Messages --}}
            <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                <div class="border-b border-gray-100 dark:border-gray-700 p-5">
                    <h3 class="text-sm font-black uppercase text-gray-700 dark:text-gray-200 flex items-center gap-2">
                        <span class="material-symbols-outlined text-brand-500">chat</span> Historial de Actividad
                    </h3>
                </div>
                <div class="divide-y divide-gray-50 dark:divide-gray-700/50">
                    @forelse($ticket->messages as $msg)
                    <div class="flex gap-4 p-5 {{ $msg->is_internal ? 'bg-amber-50/50 dark:bg-amber-500/5' : '' }}">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $msg->is_internal ? 'bg-amber-100 dark:bg-amber-500/20 text-amber-600' : 'bg-brand-50 dark:bg-brand-500/10 text-brand-600' }} font-black text-sm">
                            {{ strtoupper(substr($msg->user?->name ?? 'S', 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-sm font-black text-gray-900 dark:text-white">{{ $msg->user?->name ?? 'Sistema' }}</span>
                                @if($msg->is_internal)
                                <span class="text-[10px] font-black uppercase rounded-full bg-amber-100 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400 px-2 py-0.5">Interno</span>
                                @endif
                                <span class="text-xs text-gray-400 ml-auto">{{ $msg->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                            <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed">{{ $msg->message }}</p>
                            {{-- Attachments --}}
                            @if($msg->attachment_paths)
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach($msg->attachment_paths as $i => $path)
                                <a href="{{ Storage::url($path) }}" target="_blank" class="group relative">
                                    <img src="{{ Storage::url($path) }}" class="h-20 w-20 rounded-xl object-cover ring-2 ring-white dark:ring-gray-700 shadow group-hover:ring-brand-500 transition-all" alt="Evidencia">
                                    @if(!empty($msg->attachment_descriptions[$i]))
                                    <p class="text-[10px] text-gray-400 mt-1 text-center max-w-[80px] truncate">{{ $msg->attachment_descriptions[$i] }}</p>
                                    @endif
                                </a>
                                @endforeach
                            </div>
                            @endif
                        </div>
                    </div>
                    @empty
                    <div class="flex flex-col items-center justify-center py-12 text-center">
                        <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600 mb-2">chat_bubble_outline</span>
                        <p class="text-xs font-black uppercase text-gray-400">Sin mensajes aún</p>
                    </div>
                    @endforelse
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
        <div class="space-y-6">
            @if($ticket->replacement)
            @php $r = $ticket->replacement; @endphp
            <div class="rounded-3xl border {{ $r->status === 'approved' ? 'border-emerald-200 dark:border-emerald-500/30' : ($r->status === 'rejected' ? 'border-red-200 dark:border-red-500/30' : 'border-amber-200 dark:border-amber-500/30') }} bg-white shadow-sm dark:bg-gray-800 overflow-hidden">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-sm font-black uppercase flex items-center gap-2
                        {{ $r->status === 'approved' ? 'text-emerald-700 dark:text-emerald-400' : ($r->status === 'rejected' ? 'text-red-700 dark:text-red-400' : 'text-amber-700 dark:text-amber-400') }}">
                        <span class="material-symbols-outlined">swap_horiz</span>
                        Solicitud de Reemplazo GPS
                        <span class="ml-auto text-[10px] uppercase rounded-full px-2 py-0.5
                            {{ $r->status === 'approved' ? 'bg-emerald-100 dark:bg-emerald-500/20' : ($r->status === 'rejected' ? 'bg-red-100 dark:bg-red-500/20' : 'bg-amber-100 dark:bg-amber-500/20') }}">
                            {{ ucfirst($r->status) }}
                        </span>
                    </h3>
                </div>
                <div class="p-5 space-y-3 text-sm">
                    <div><span class="text-xs font-bold text-gray-400">IMEI Original:</span> <span class="font-mono font-black">{{ $r->old_imei ?? '—' }}</span></div>
                    <div><span class="text-xs font-bold text-gray-400">ICCID Original:</span> <span class="font-mono font-black">{{ $r->old_iccid ?? '—' }}</span></div>
                    <div><span class="text-xs font-bold text-gray-400">Motivo:</span> <span class="text-gray-700 dark:text-gray-300">{{ $r->reason }}</span></div>
                    <div><span class="text-xs font-bold text-gray-400">Solicitado por:</span> {{ $r->requestedBy?->name }}</div>
                    {{-- Photos --}}
                    <div class="flex gap-3 mt-2">
                        @if($r->imei_photo_path)
                        <div>
                            <p class="text-[10px] font-bold text-gray-400 mb-1">Foto IMEI</p>
                            <a href="{{ Storage::url($r->imei_photo_path) }}" target="_blank">
                                <img src="{{ Storage::url($r->imei_photo_path) }}" class="h-24 w-24 rounded-xl object-cover ring-2 ring-white dark:ring-gray-700 hover:ring-brand-500 transition-all">
                            </a>
                        </div>
                        @endif
                        @if($r->iccid_photo_path)
                        <div>
                            <p class="text-[10px] font-bold text-gray-400 mb-1">Foto ICCID</p>
                            <a href="{{ Storage::url($r->iccid_photo_path) }}" target="_blank">
                                <img src="{{ Storage::url($r->iccid_photo_path) }}" class="h-24 w-24 rounded-xl object-cover ring-2 ring-white dark:ring-gray-700 hover:ring-brand-500 transition-all">
                            </a>
                        </div>
                        @endif
                    </div>
                    @if($r->isPending())
                    <div class="flex flex-col gap-2 pt-3 border-t border-gray-100 dark:border-gray-700">
                        <form action="{{ route('tickets.replacement.approve', $ticket) }}" method="POST" onsubmit="return confirm('¿Aprobar el reemplazo de GPS?')">
                            @csrf
                            <input type="text" name="new_imei" placeholder="IMEI del GPS Nuevo" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-xs mb-2">
                            <button type="submit" class="w-full rounded-xl bg-emerald-600 py-2 text-xs font-black text-white hover:bg-emerald-700 transition-all">
                                ✓ Aprobar Reemplazo
                            </button>
                        </form>
                        <form action="{{ route('tickets.replacement.reject', $ticket) }}" method="POST">
                            @csrf
                            <input type="text" name="rejection_reason" required placeholder="Motivo de rechazo..." class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-xs mb-2">
                            <button type="submit" class="w-full rounded-xl bg-red-600 py-2 text-xs font-black text-white hover:bg-red-700 transition-all">
                                ✕ Rechazar Solicitud
                            </button>
                        </form>
                    </div>
                    @elseif($r->status === 'approved')
                    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-500/10 p-3 text-xs">
                        <span class="font-black text-emerald-700 dark:text-emerald-400">Aprobado por:</span> {{ $r->approvedBy?->name }}<br>
                        <span class="font-black text-emerald-700 dark:text-emerald-400">Nuevo IMEI:</span> {{ $r->new_imei ?? 'N/A' }}
                    </div>
                    @elseif($r->status === 'rejected')
                    <div class="rounded-xl bg-red-50 dark:bg-red-500/10 p-3 text-xs text-red-700 dark:text-red-400">
                        <span class="font-black">Rechazado:</span> {{ $r->rejection_reason }}
                    </div>
                    @endif
                </div>
            </div>
            @else
            <div class="rounded-3xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm p-5 text-center">
                <span class="material-symbols-outlined text-3xl text-gray-300 dark:text-gray-600 mb-2 block">swap_horiz</span>
                <p class="text-xs font-bold text-gray-400 uppercase">Sin Solicitud de Reemplazo</p>
                <p class="text-xs text-gray-400 mt-1">El técnico puede solicitar un reemplazo de GPS desde su portal.</p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
