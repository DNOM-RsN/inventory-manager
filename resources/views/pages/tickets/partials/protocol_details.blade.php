<div class="rounded-3xl border border-brand-200 bg-white shadow-sm dark:border-brand-500/30 dark:bg-gray-800 overflow-hidden">
    <div class="border-b border-gray-100 dark:border-gray-700 bg-brand-50/50 dark:bg-brand-500/5 p-5 flex items-center gap-3">
        <span class="material-symbols-outlined text-brand-600 dark:text-brand-400">fact_check</span>
        <h3 class="text-base font-black uppercase text-gray-900 dark:text-white">Protocolo de Revisión</h3>
        <div class="ml-auto text-xs font-bold text-gray-500">
            Iniciado: {{ $ticket->protocol?->started_at?->format('d/m/Y H:i') ?? 'N/A' }}
            @if ($ticket->protocol?->completed_at)
                | <span class="text-emerald-600">Completado:
                    {{ $ticket->protocol->completed_at->format('d/m/Y H:i') }}</span>
            @endif
        </div>
    </div>
    <div class="p-6 space-y-8">
        @if ($ticket->protocol)
            @php $p = $ticket->protocol; @endphp

        {{-- 1. Exterior --}}
        @if ($p->exterior_photos)
            <div>
                <h4
                    class="text-sm font-black text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2 mb-3">
                    1. Fotos Exteriores</h4>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    @foreach (['front' => 'Frente', 'rear' => 'Trasera', 'left' => 'Izquierdo', 'right' => 'Derecho', 'tachometer' => 'Tacómetro'] as $key => $label)
                        @if (!empty($p->exterior_photos[$key]))
                            <div>
                                <p class="text-[10px] font-bold text-gray-400 uppercase mb-1">{{ $label }}</p>
                                <a href="{{ $p->getPhotoUrl($p->exterior_photos[$key]) }}" target="_blank">
                                    <img src="{{ $p->getPhotoUrl($p->exterior_photos[$key]) }}"
                                        class="h-28 w-full object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500 transition-all">
                                </a>
                            </div>
                        @endif
                    @endforeach
                </div>
                @if (!empty($p->exterior_photos['tachometer_comment']))
                    <div class="mt-2 flex items-start gap-2 group">
                        <p class="text-xs text-gray-600 dark:text-gray-400 flex-1">
                            <span class="font-bold">Nota Tacómetro:</span> 
                            <span>{{ $p->exterior_photos['tachometer_comment'] }}</span>
                        </p>
                        @if (auth()->user()->isAdmin() || auth()->user()->hasPermission('tickets.edit'))
                            <button type="button"
                                data-edit-msg="proto-tachometer"
                                data-edit-url="{{ route('tickets.protocol.comment.update', [$ticket, 'tachometer']) }}"
                                data-raw-message="{{ $p->exterior_photos['tachometer_comment'] }}"
                                title="Editar comentario"
                                class="opacity-0 group-hover:opacity-100 transition-opacity text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                                <span class="material-symbols-outlined !text-[16px]">edit</span>
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        {{-- 1.5 Estado Funcional --}}
        @if ($p->functionality_check)
            <div>
                <h4
                    class="text-sm font-black text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2 mb-3">
                    Estado Funcional del Vehículo</h4>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm text-gray-700 dark:text-gray-300">
                    @php
                        $labels = [
                            'ac_works' => 'Aire Acondicionado',
                            'lights_works' => 'Luces',
                            'windows_works' => 'Ventanas',
                            'camera_works' => 'Cámara Reversa',
                            'screen_works' => 'Pantalla/Tablero',
                            'radio_works' => 'Radio',
                        ];
                    @endphp
                    @foreach ($labels as $key => $label)
                        @if (isset($p->functionality_check[$key]))
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-gray-500">{{ $label }}:</span>
                                <span
                                    class="{{ $p->functionality_check[$key] === 'si' ? 'text-emerald-600' : 'text-red-600' }} font-medium">
                                    {{ $p->functionality_check[$key] === 'si' ? 'Funciona' : 'No Funciona' }}
                                </span>
                            </div>
                        @endif
                    @endforeach
                </div>
                @if (!empty($p->functionality_check['observations']))
                    <div class="mt-3 bg-gray-50 dark:bg-gray-700/50 p-3 rounded-xl group relative">
                        @if (auth()->user()->isAdmin() || auth()->user()->hasPermission('tickets.edit'))
                            <button type="button"
                                data-edit-msg="proto-functionality"
                                data-edit-url="{{ route('tickets.protocol.comment.update', [$ticket, 'functionality']) }}"
                                data-raw-message="{{ $p->functionality_check['observations'] }}"
                                title="Editar comentario"
                                class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                                <span class="material-symbols-outlined !text-[16px]">edit</span>
                            </button>
                        @endif
                        <p class="text-xs font-bold text-gray-500 uppercase mb-1">Observaciones:</p>
                        <p class="text-sm text-gray-700 dark:text-gray-300 pr-6">
                            {{ $p->functionality_check['observations'] }}</p>
                    </div>
                @endif
            </div>
        @endif

        {{-- 2. Recepción --}}
        @if ($p->reception_observations)
            <div>
                <h4
                    class="text-sm font-black text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2 mb-3">
                    2. Recepción del Vehículo</h4>
                <div class="flex flex-col sm:flex-row gap-4">
                    @if (!empty($p->reception_observations['photo']))
                        <a href="{{ $p->getPhotoUrl($p->reception_observations['photo']) }}" target="_blank"
                            class="shrink-0">
                            <img src="{{ $p->getPhotoUrl($p->reception_observations['photo']) }}"
                                class="h-28 w-40 object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500">
                        </a>
                    @endif
                    <div class="text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-700/50 p-4 rounded-2xl flex-1 group relative">
                        @if (auth()->user()->isAdmin() || auth()->user()->hasPermission('tickets.edit'))
                            <button type="button"
                                data-edit-msg="proto-reception"
                                data-edit-url="{{ route('tickets.protocol.comment.update', [$ticket, 'reception']) }}"
                                data-raw-message="{{ $p->reception_observations['comment'] ?? '' }}"
                                title="Editar comentario"
                                class="absolute top-3 right-3 opacity-0 group-hover:opacity-100 transition-opacity text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                                <span class="material-symbols-outlined !text-[16px]">edit</span>
                            </button>
                        @endif
                        <p class="font-bold mb-1 text-xs text-gray-500 uppercase">Observación Inicial:</p>
                        <p class="pr-6">{{ $p->reception_observations['comment'] ?? 'Sin comentario' }}</p>
                    </div>
                </div>
            </div>
        @endif

        {{-- 3. Instalación --}}
        @if ($p->installation_photos)
            <div>
                <h4
                    class="text-sm font-black text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2 mb-3">
                    3. Estado de la Instalación</h4>
                <div class="flex flex-col sm:flex-row gap-4">
                    <div class="flex flex-wrap gap-2 shrink-0 max-w-[50%]">
                        @foreach ($p->installation_photos['photos'] ?? [] as $photo)
                            <a href="{{ $p->getPhotoUrl($photo) }}" target="_blank">
                                <img src="{{ $p->getPhotoUrl($photo) }}"
                                    class="h-20 w-20 object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500">
                            </a>
                        @endforeach
                    </div>
                    <div class="text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-700/50 p-4 rounded-2xl flex-1 group relative">
                        @if (auth()->user()->isAdmin() || auth()->user()->hasPermission('tickets.edit'))
                            <button type="button"
                                data-edit-msg="proto-installation"
                                data-edit-url="{{ route('tickets.protocol.comment.update', [$ticket, 'installation']) }}"
                                data-raw-message="{{ $p->installation_photos['comment'] ?? '' }}"
                                title="Editar comentario"
                                class="absolute top-3 right-3 opacity-0 group-hover:opacity-100 transition-opacity text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                                <span class="material-symbols-outlined !text-[16px]">edit</span>
                            </button>
                        @endif
                        <p class="font-bold mb-1 text-xs text-gray-500 uppercase">Comentario Instalación:</p>
                        <p class="pr-6">{{ $p->installation_photos['comment'] ?? 'Sin comentario' }}</p>
                    </div>
                </div>
            </div>
        @endif

        {{-- 4. Diagnóstico --}}
        @if ($p->diagnostic)
            <div>
                <h4
                    class="text-sm font-black text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2 mb-3">
                    4. Diagnóstico</h4>
                <div class="space-y-4 text-sm text-gray-700 dark:text-gray-300">
                    <div>
                        <p class="font-bold text-xs text-gray-500 uppercase mb-1">Causas Detectadas:</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($p->diagnostic['causes'] ?? [] as $cause)
                                <span
                                    class="inline-flex items-center gap-1 rounded-full bg-red-50 dark:bg-red-500/10 px-3 py-1 text-xs font-bold text-red-700 dark:text-red-400">
                                    {{ $cause }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-700/50 p-4 rounded-2xl group relative">
                        @if (auth()->user()->isAdmin() || auth()->user()->hasPermission('tickets.edit'))
                            <button type="button"
                                data-edit-msg="proto-diagnostic"
                                data-edit-url="{{ route('tickets.protocol.comment.update', [$ticket, 'diagnostic']) }}"
                                data-raw-message="{{ $p->diagnostic['comment'] ?? '' }}"
                                title="Editar comentario"
                                class="absolute top-3 right-3 opacity-0 group-hover:opacity-100 transition-opacity text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                                <span class="material-symbols-outlined !text-[16px]">edit</span>
                            </button>
                        @endif
                        <p class="font-bold text-xs text-gray-500 uppercase mb-1">Detalle del Diagnóstico:</p>
                        <p class="pr-6">{{ $p->diagnostic['comment'] ?? 'N/A' }}</p>
                    </div>
                    @if (!empty($p->diagnostic['request_gps']))
                        <div
                            class="text-amber-600 font-bold bg-amber-50 p-2 rounded-xl text-xs dark:bg-amber-500/10 dark:text-amber-400 inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[16px]">warning</span> Técnico solicitó
                            reemplazo de GPS
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- 4.b Reemplazo de GPS (Si existe solicitud) --}}
        @if ($ticket->replacement)
            @php $r = $ticket->replacement; @endphp
            <div
                class="rounded-2xl border-2 {{ $r->status === 'pending' ? 'border-amber-200 bg-amber-50 dark:border-amber-500/30 dark:bg-amber-500/10' : ($r->status === 'approved' ? 'border-emerald-200 bg-emerald-50 dark:border-emerald-500/30 dark:bg-emerald-500/10' : 'border-red-200 bg-red-50 dark:border-red-500/30 dark:bg-red-500/10') }} p-5">
                <div class="flex items-center gap-2 mb-3">
                    <span
                        class="material-symbols-outlined {{ $r->status === 'pending' ? 'text-amber-500' : ($r->status === 'approved' ? 'text-emerald-500' : 'text-red-500') }}">
                        {{ $r->status === 'pending' ? 'pending_actions' : ($r->status === 'approved' ? 'verified' : 'cancel') }}
                    </span>
                    <h4
                        class="text-sm font-black uppercase {{ $r->status === 'pending' ? 'text-amber-800 dark:text-amber-400' : ($r->status === 'approved' ? 'text-emerald-800 dark:text-emerald-400' : 'text-red-800 dark:text-red-400') }}">
                        Solicitud de Reemplazo de GPS
                    </h4>
                    <span
                        class="ml-auto text-xs font-bold px-2 py-0.5 rounded-full {{ $r->status === 'pending' ? 'bg-amber-200 text-amber-800' : ($r->status === 'approved' ? 'bg-emerald-200 text-emerald-800' : 'bg-red-200 text-red-800') }}">
                        {{ strtoupper($r->status) }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm mb-4">
                    <div>
                        <p class="text-xs font-bold text-gray-500 uppercase">GPS/IMEI Antiguo Reportado:</p>
                        <p class="font-medium text-gray-800 dark:text-gray-200">{{ $r->old_imei ?: 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-500 uppercase">Motivo del Reemplazo:</p>
                        <p class="font-medium text-gray-800 dark:text-gray-200">{{ $r->reason }}</p>
                    </div>
                </div>

                <div class="flex gap-4 mb-4">
                    @if ($r->imei_photo_path)
                        <a href="{{ $r->getPhotoUrl($r->imei_photo_path) }}" target="_blank" class="block shrink-0">
                            <p class="text-[10px] font-bold text-gray-400 uppercase mb-1">Foto IMEI Original</p>
                            <img src="{{ $r->getPhotoUrl($r->imei_photo_path) }}"
                                class="h-20 w-32 object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500">
                        </a>
                    @endif
                    @if ($r->iccid_photo_path)
                        <a href="{{ $r->getPhotoUrl($r->iccid_photo_path) }}" target="_blank" class="block shrink-0">
                            <p class="text-[10px] font-bold text-gray-400 uppercase mb-1">Foto ICCID (Opcional)</p>
                            <img src="{{ $r->getPhotoUrl($r->iccid_photo_path) }}"
                                class="h-20 w-32 object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500">
                        </a>
                    @endif
                </div>

                @if ($r->status === 'pending')
                    <div class="flex gap-3 pt-4 border-t border-gray-200/50 dark:border-gray-700/50"
                        x-data="{ showReject: false }">
                        <form action="{{ route('tickets.replacement.approve', $ticket) }}" method="POST"
                            class="inline ajax-message-form">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-black text-white hover:bg-emerald-500 transition-colors">
                                <span class="material-symbols-outlined text-[18px]">check_circle</span> Aprobar
                                Reemplazo
                            </button>
                        </form>
                        <button type="button" @click="showReject = !showReject"
                            class="inline-flex items-center gap-2 rounded-xl bg-red-100 text-red-700 px-4 py-2 text-sm font-black hover:bg-red-200 transition-colors dark:bg-red-500/20 dark:text-red-400 dark:hover:bg-red-500/30">
                            <span class="material-symbols-outlined text-[18px]">cancel</span> Rechazar
                        </button>

                        <div x-show="showReject" style="display:none;" class="w-full mt-3">
                            <form action="{{ route('tickets.replacement.reject', $ticket) }}" method="POST"
                                class="flex flex-col gap-2 ajax-message-form">
                                @csrf
                                <input type="text" name="rejection_reason" required
                                    placeholder="Escribe el motivo del rechazo..."
                                    class="w-full rounded-xl border-red-200 text-sm focus:ring-red-500 focus:border-red-500 dark:bg-gray-800 dark:border-red-900/50 dark:text-white">
                                <button type="submit"
                                    class="self-end inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2 text-sm font-black text-white hover:bg-red-500 transition-colors">
                                    Confirmar Rechazo
                                </button>
                            </form>
                        </div>
                    </div>
                @elseif($r->status === 'rejected')
                    <div class="pt-3 border-t border-red-200 dark:border-red-900/50 mt-2">
                        <p class="text-xs font-bold text-red-800 dark:text-red-400">Motivo del rechazo: <span
                                class="font-normal">{{ $r->rejection_reason }}</span></p>
                    </div>
                @elseif($r->status === 'approved')
                    {{-- Show evidence uploaded by technician AFTER approval --}}
                    @if (
                        $r->old_imei_visible_photo ||
                            $r->new_imei_visible_photo ||
                            $r->old_iccid_visible_photo ||
                            $r->new_iccid_visible_photo)
                        <div class="pt-4 border-t border-emerald-200 dark:border-emerald-900/50 mt-4">
                            <h5 class="text-xs font-bold uppercase text-emerald-800 dark:text-emerald-400 mb-2">
                                Evidencias del Cambio Físico</h5>
                            <div class="flex flex-wrap gap-4">
                                @if ($r->old_imei_visible_photo)
                                    <a href="{{ $r->getPhotoUrl($r->old_imei_visible_photo) }}" target="_blank"
                                        class="block shrink-0">
                                        <p class="text-[10px] font-bold text-gray-500 uppercase mb-1">IMEI Retirado
                                            Visible</p>
                                        <img src="{{ $r->getPhotoUrl($r->old_imei_visible_photo) }}"
                                            class="h-20 w-32 object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500">
                                    </a>
                                @endif
                                @if ($r->new_imei_visible_photo)
                                    <a href="{{ $r->getPhotoUrl($r->new_imei_visible_photo) }}" target="_blank"
                                        class="block shrink-0">
                                        <p class="text-[10px] font-bold text-gray-500 uppercase mb-1">IMEI Nuevo
                                            Visible</p>
                                        <img src="{{ $r->getPhotoUrl($r->new_imei_visible_photo) }}"
                                            class="h-20 w-32 object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500">
                                    </a>
                                @endif
                                @if ($r->old_iccid_visible_photo)
                                    <a href="{{ $r->getPhotoUrl($r->old_iccid_visible_photo) }}" target="_blank"
                                        class="block shrink-0">
                                        <p class="text-[10px] font-bold text-gray-500 uppercase mb-1">SIM Antiguo
                                            Retirado</p>
                                        <img src="{{ $r->getPhotoUrl($r->old_iccid_visible_photo) }}"
                                            class="h-20 w-32 object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500">
                                    </a>
                                @endif
                                @if ($r->new_iccid_visible_photo)
                                    <a href="{{ $r->getPhotoUrl($r->new_iccid_visible_photo) }}" target="_blank"
                                        class="block shrink-0">
                                        <p class="text-[10px] font-bold text-gray-500 uppercase mb-1">SIM Nuevo
                                            Instalado</p>
                                        <img src="{{ $r->getPhotoUrl($r->new_iccid_visible_photo) }}"
                                            class="h-20 w-32 object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500">
                                    </a>
                                @endif
                            </div>
                        </div>
                    @else
                        <p class="text-xs text-emerald-700 dark:text-emerald-500 mt-2 font-medium">Aprobado. Esperando
                            que el técnico suba fotos de evidencia final del cambio...</p>
                    @endif
                @endif
            </div>
        @endif

        {{-- 5. Solución --}}
        @if ($p->solution)
            <div>
                <h4
                    class="text-sm font-black text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2 mb-3">
                    5. Solución Aplicada</h4>
                <div class="space-y-4 text-sm text-gray-700 dark:text-gray-300">
                    <div>
                        <p class="font-bold text-xs text-gray-500 uppercase mb-1">Acciones Tomadas:</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($p->solution['solutions'] ?? [] as $sol)
                                <span
                                    class="inline-flex items-center gap-1 rounded-full bg-emerald-50 dark:bg-emerald-500/10 px-3 py-1 text-xs font-bold text-emerald-700 dark:text-emerald-400">
                                    {{ $sol }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-700/50 p-4 rounded-2xl group relative">
                        @if (auth()->user()->isAdmin() || auth()->user()->hasPermission('tickets.edit'))
                            <button type="button"
                                data-edit-msg="proto-solution"
                                data-edit-url="{{ route('tickets.protocol.comment.update', [$ticket, 'solution']) }}"
                                data-raw-message="{{ $p->solution['comment'] ?? '' }}"
                                title="Editar comentario"
                                class="absolute top-3 right-3 opacity-0 group-hover:opacity-100 transition-opacity text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                                <span class="material-symbols-outlined !text-[16px]">edit</span>
                            </button>
                        @endif
                        <p class="font-bold text-xs text-gray-500 uppercase mb-1">Comentario Técnico:</p>
                        <p class="pr-6">{{ $p->solution['comment'] ?? 'N/A' }}</p>
                    </div>
                </div>
            </div>
        @endif

        {{-- 6. Nuevas Conexiones --}}
        @if ($p->new_connections)
            <div>
                <h4
                    class="text-sm font-black text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2 mb-3">
                    6. Nuevas Conexiones</h4>
                @if (!empty($p->new_connections['has_new']) && $p->new_connections['has_new'])
                    <p class="text-sm text-amber-600 dark:text-amber-400 font-bold mb-2">Sí se realizaron nuevas
                        conexiones eléctricas.</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($p->new_connections['photos'] ?? [] as $photo)
                            <a href="{{ $p->getPhotoUrl($photo) }}" target="_blank">
                                <img src="{{ $p->getPhotoUrl($photo) }}"
                                    class="h-20 w-20 object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500">
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500">No se reportaron nuevas modificaciones eléctricas.</p>
                @endif
            </div>
        @endif

        {{-- 7. Finalización --}}
        @if ($p->final_photos)
            <div>
                <h4
                    class="text-sm font-black text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2 mb-3">
                    7. Cierre de Instalación</h4>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    @foreach ([
        'gps_location' => 'Ubicación Oculta',
        'dashboard_assembly' => 'Armado Plásticos',
        'final_tachometer' => 'Tacómetro Final',
        'cabin' => 'Cabina',
        'final_front' => 'Frente',
        'final_rear' => 'Atrás',
        'final_left' => 'Izquierdo',
        'final_right' => 'Derecho',
    ] as $key => $label)
                        @if (!empty($p->final_photos[$key]))
                            <div>
                                <p class="text-[10px] font-bold text-gray-400 uppercase mb-1">{{ $label }}</p>
                                <a href="{{ $p->getPhotoUrl($p->final_photos[$key]) }}" target="_blank">
                                    <img src="{{ $p->getPhotoUrl($p->final_photos[$key]) }}"
                                        class="h-32 w-full object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500 transition-all">
                                </a>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
        @php
            $closureMsg = $ticket->messages
                ->filter(function ($m) {
                    return str_contains($m->message, 'TICKET VALIDADO Y CERRADO') ||
                        str_contains($m->message, 'Cierre del ticket por parte de');
                })
                ->last();
        @endphp
        @if ($ticket->status === 'closed')
            <div class="mt-8 border-t-2 border-dashed border-emerald-200 dark:border-emerald-500/30 pt-6">
                <h4 class="text-base font-black text-emerald-800 dark:text-emerald-400 flex items-center gap-2 mb-4">
                    <span class="material-symbols-outlined">gpp_good</span> Cierre / Validación del Supervisor
                </h4>
                <div
                    class="flex flex-col sm:flex-row gap-6 bg-emerald-50 dark:bg-emerald-500/10 p-5 rounded-3xl border border-emerald-100 dark:border-emerald-500/20">
                    @if ($closureMsg && !empty($closureMsg->attachment_paths))
                        <div class="flex flex-wrap gap-4 shrink-0">
                            @foreach ($closureMsg->attachment_paths as $path)
                                @php
                                    $safePath = is_array($path) ? array_values($path)[0] ?? '' : $path;
                                    $imgUrl = '';
                                    if (is_string($safePath) && $safePath !== '') {
                                        $safePath = ltrim($safePath, '/');
                                        if (str_starts_with($safePath, 'storage/')) {
                                            $imgUrl = asset($safePath);
                                        } elseif (
                                            \Illuminate\Support\Facades\File::exists(public_path($safePath)) &&
                                            !is_dir(public_path($safePath))
                                        ) {
                                            $imgUrl = asset($safePath);
                                        } else {
                                            $imgUrl = \Illuminate\Support\Facades\Storage::url($safePath);
                                        }
                                    }
                                @endphp
                                @if ($imgUrl !== '')
                                    <a href="{{ $imgUrl }}" target="_blank" class="block shrink-0">
                                        <p
                                            class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 uppercase mb-1">
                                            Evidencia</p>
                                        <img src="{{ $imgUrl }}"
                                            class="h-24 w-36 object-cover rounded-xl border border-emerald-200 dark:border-emerald-700 shadow-sm hover:ring-2 hover:ring-emerald-500 transition-all">
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    <div class="flex-1">
                        <p class="font-bold text-xs text-emerald-700 dark:text-emerald-500 uppercase mb-1">Comentarios
                            y Observaciones Finales:</p>
                        <p class="text-sm text-gray-800 dark:text-gray-200 font-medium">
                            @if ($closureMsg)
                                @php
                                    $cleanMsg = str_replace('TICKET VALIDADO Y CERRADO. ', '', $closureMsg->message);
                                    $cleanMsg = preg_replace(
                                        '/Cierre del ticket por parte de:.*Motivo\/Solución: /',
                                        '',
                                        $cleanMsg,
                                    );
                                @endphp
                                {{ ltrim(trim($cleanMsg), '.') ?: 'Sin comentarios adicionales.' }}
                            @else
                                Ticket cerrado. No hay comentarios adicionales registrados.
                            @endif
                        </p>
                        @if ($closureMsg)
                            <p class="text-xs text-gray-500 mt-3 font-bold inline-flex items-center gap-1">
                                <span class="material-symbols-outlined !text-[14px]">account_circle</span>
                                Validado por: {{ $closureMsg->user?->name ?? 'Admin' }} el
                                {{ $closureMsg->created_at->format('d/m/Y h:i A') }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        @endif
        @else
            <div class="flex items-center gap-3 p-4 bg-gray-50 dark:bg-gray-700/50 rounded-xl text-gray-500">
                <span class="material-symbols-outlined">info</span>
                <p class="text-sm">El protocolo aún no ha sido iniciado por el técnico de campo.</p>
            </div>
        @endif
    </div>
    {{-- MOnitreo validacion o rechazar cualquier paso --}}
    @if ($ticket->status !== 'closed' && (auth()->user()->isAdmin() || auth()->user()->hasPermission('tickets.edit')))
        <div class="border-t border-brand-100 dark:border-brand-500/30 bg-gray-50 dark:bg-gray-800/50 p-5 mt-auto"
            x-data="{ showReject: false, showValidate: false }">
            <div class="flex flex-wrap gap-3" x-show="!showReject && !showValidate">
                <button type="button" @click="showValidate = true"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-black text-white hover:bg-emerald-500 transition-colors">
                    <span class="material-symbols-outlined text-[18px]">verified</span> Validar y Cerrar Ticket
                </button>
                <button type="button" @click="showReject = true"
                    class="inline-flex items-center gap-2 rounded-xl bg-red-100 text-red-700 px-5 py-2.5 text-sm font-black hover:bg-red-200 transition-colors dark:bg-red-500/20 dark:text-red-400 dark:hover:bg-red-500/30">
                    <span class="material-symbols-outlined text-[18px]">cancel</span> Rechazar / Pedir Corrección
                </button>
            </div>

            {{-- Validate Form --}}
            <div x-show="showValidate" style="display:none;" class="space-y-4">
                <div class="flex items-center justify-between mb-2">
                    <h4 class="font-black text-emerald-800 dark:text-emerald-400 flex items-center gap-2">
                        <span class="material-symbols-outlined">verified</span> Aprobación Final y Cierre
                    </h4>
                    <button type="button" @click="showValidate = false"
                        class="text-gray-400 hover:text-gray-600"><span
                            class="material-symbols-outlined">close</span></button>
                </div>
                <form action="{{ route('tickets.validate_close', $ticket) }}" method="POST"
                    enctype="multipart/form-data" class="space-y-4 ajax-message-form">
                    @csrf
                    <div class="space-y-6">
                        {{-- Diagnóstico --}}
                        <div class="space-y-3">
                            <label class="block text-xs font-bold uppercase text-gray-500">Causas del Diagnóstico (Requerido)</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-gray-50 dark:bg-gray-700/50 p-4 rounded-xl border border-gray-100 dark:border-gray-700">
                                @foreach (['GPS dañado', 'Cambio de SIMCARD', 'Falso positivo', 'Falsa tierra', 'Batería en mal estado', 'Problema del vehículo', 'Falso Contacto / Recalentamiento', 'Equipo Desinstalado', 'Otro'] as $causa)
                                    <label class="flex items-center gap-3 cursor-pointer">
                                        <input type="checkbox" name="diagnostic_causes[]" value="{{ $causa }}" class="h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-600">
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ $causa }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-xs font-bold uppercase text-gray-500">Observaciones del Diagnóstico</label>
                            <textarea name="diagnostic_comment" rows="2" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2 text-sm focus:ring-emerald-500"></textarea>
                        </div>

                        <hr class="border-gray-200 dark:border-gray-700">

                        {{-- Solución --}}
                        <div class="space-y-3">
                            <label class="block text-xs font-bold uppercase text-gray-500">Soluciones Aplicadas</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-gray-50 dark:bg-gray-700/50 p-4 rounded-xl border border-gray-100 dark:border-gray-700">
                                @foreach (['Reseteo', 'Reemplazo de GPS', 'Reemplazo de SIMCARD', 'Ajuste de cables', 'Cambio de Relay', 'Ninguna'] as $sol)
                                    <label class="flex items-center gap-3 cursor-pointer">
                                        <input type="checkbox" name="solution_applied[]" value="{{ $sol }}" class="h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-600">
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ $sol }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-xs font-bold uppercase text-gray-500">Comentario de Solución Final (Requerido) *</label>
                            <textarea name="message" rows="3" required class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2 text-sm focus:ring-emerald-500" placeholder="Describe cómo se resolvió el ticket..."></textarea>
                        </div>

                        <hr class="border-gray-200 dark:border-gray-700">

                        {{-- Fotos (Opcionales) --}}
                        <div>
                            <x-forms.file-upload name="validation_photo" label="Evidencia Fotográfica (Opcional) - Puedes subir comprobantes aquí" />
                        </div>
                    </div>
                    <div class="flex justify-end mt-4">
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-black text-white hover:bg-emerald-500 transition-colors">
                            <span class="material-symbols-outlined text-[18px]">check_circle</span> Confirmar y Cerrar Ticket
                        </button>
                    </div>
                </form>
            </div>

            {{-- Reject Form --}}
            <div x-show="showReject" style="display:none;" class="space-y-4">
                <div class="flex items-center justify-between mb-2">
                    <h4 class="font-black text-red-800 dark:text-red-400 flex items-center gap-2">
                        <span class="material-symbols-outlined">cancel</span> Solicitar Corrección al Técnico
                    </h4>
                    <button type="button" @click="showReject = false"
                        class="text-gray-400 hover:text-gray-600"><span
                            class="material-symbols-outlined">close</span></button>
                </div>
                <form action="{{ route('tickets.protocol.reject', $ticket) }}" method="POST"
                    class="space-y-4 ajax-message-form">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="block text-xs font-bold uppercase text-gray-500">Devolver al paso:</label>
                            <select name="step_to_return" required
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 text-sm focus:ring-red-500">
                                <option value="exterior">1. Fotos Exteriores</option>
                                <option value="reception">2. Recepción / Observaciones</option>
                                <option value="installation">3. Estado Instalación</option>
                                <option value="diagnostic">4. Diagnóstico</option>
                                <option value="replacement">5. Evidencia de Reemplazo</option>
                                <option value="solution">6. Solución Aplicada</option>
                                <option value="connections">7. Nuevas Conexiones</option>
                                <option value="final">8. Cierre de Instalación</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold uppercase text-gray-500">Motivo de la corrección
                                *</label>
                            <textarea name="message" required rows="3"
                                placeholder="Pide al técnico qué debe corregir (ej. 'La foto del IMEI no se ve nítida')..."
                                class="w-full rounded-xl border-red-200 focus:border-red-500 focus:ring-red-500 dark:bg-gray-800 dark:border-red-900/50 dark:text-white px-4 py-3 text-sm"></textarea>
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-6 py-2.5 text-sm font-black text-white hover:bg-red-500 transition-colors">
                            <span class="material-symbols-outlined text-[18px]">send</span> Enviar Corrección a Técnico
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
