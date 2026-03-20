@if($ticket->replacement)
            @php $r = $ticket->replacement; @endphp
            <div class="rounded-3xl border {{ $r->status === 'approved' ? 'border-emerald-200 dark:border-emerald-500/30' : ($r->status === 'rejected' ? 'border-red-200 dark:border-red-500/30' : 'border-amber-200 dark:border-amber-500/30') }} bg-white shadow-sm dark:bg-gray-800 overflow-hidden">
                <div class="p-5 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-sm font-black uppercase flex items-center gap-2
                        {{ $r->status === 'approved' ? 'text-emerald-700 dark:text-emerald-400' : ($r->status === 'rejected' ? 'text-red-700 dark:text-red-400' : 'text-amber-700 dark:text-amber-400') }}">
                        <span class="material-symbols-outlined">swap_horiz</span>
                        Solicitud de Reemplazo GPS
                        {{-- si es aprobado poner fondo verde oscuro --}}
                        @if($r->status === 'approved')
                            <span class="ml-auto text-[10px] uppercase rounded-full px-2 py-0.5
                          bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400">
                          Aprobado
                        </span>
                        @endif
                        @if($r->status === 'rejected')
                            <span class="ml-auto text-[10px] uppercase rounded-full px-2 py-0.5
                          bg-red-100 dark:bg-red-500/20 text-red-700 dark:text-red-400">
                          Rechazado
                        </span>
                        @endif
                        @if($r->status === 'pending')
                            <span class="ml-auto text-[10px] uppercase rounded-full px-2 py-0.5
                          bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-400">
                          Pendiente
                        </span>
                        @endif
                    </h3>
                </div>
                <div class="p-5 space-y-3 text-sm">
                    <div><span class="text-xs font-bold text-gray-400">IMEI Original:</span> <span class="text-gray-700 dark:text-gray-300">{{ $r->old_imei ?? '—' }}</span></div>
                    <div><span class="text-xs font-bold text-gray-400">ICCID Original:</span> <span class="text-gray-700 dark:text-gray-300">{{ $r->old_iccid ?? '—' }}</span></div>
                    <div><span class="text-xs font-bold text-gray-400">Motivo:</span> <span class="text-gray-700 dark:text-gray-300">{{ $r->reason }}</span></div>
                    <div><span class="text-xs font-bold text-gray-400">Solicitado por:</span> <span class="text-gray-700 dark:text-gray-300">{{ $r->requestedBy?->name }}</span></div>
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
                            <input type="text" name="new_imei" placeholder="IMEI del GPS Nuevo o ICCID" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-xs mb-2">
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1 rounded-xl bg-emerald-600 py-2 text-xs font-black text-white hover:bg-emerald-700 transition-all">
                                <span class="material-symbols-outlined text-[16px]">check_circle</span> Aprobar Reemplazo
                            </button>
                        </form>
                        <form action="{{ route('tickets.replacement.reject', $ticket) }}" method="POST">
                            @csrf
                            <input type="text" name="rejection_reason" required placeholder="Motivo de rechazo..." class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-xs mb-2">
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1 rounded-xl bg-red-600 py-2 text-xs font-black text-white hover:bg-red-700 transition-all">
                                <span class="material-symbols-outlined text-[16px]">cancel</span> Rechazar Solicitud
                            </button>
                        </form>
                    </div>
                    @elseif($r->status === 'approved')
                        {{-- Show evidence uploaded by technician AFTER approval --}}
                        @if($r->old_imei_visible_photo || $r->new_imei_visible_photo || $r->old_iccid_visible_photo || $r->new_iccid_visible_photo)
                            <div class="pt-4 border-t border-emerald-200 dark:border-emerald-900/50 mt-4">
                                <h5 class="text-xs font-bold uppercase text-emerald-800 dark:text-emerald-400 mb-2">Evidencias del Cambio Físico</h5>
                                <div class="flex flex-wrap gap-4">
                                    @if($r->old_imei_visible_photo)
                                    <a href="{{ Storage::url($r->old_imei_visible_photo) }}" target="_blank" class="block shrink-0">
                                        <p class="text-[10px] font-bold text-gray-500 uppercase mb-1">IMEI Retirado Visible</p>
                                        <img src="{{ Storage::url($r->old_imei_visible_photo) }}" class="h-20 w-24 object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500">
                                    </a>
                                    @endif
                                    @if($r->new_imei_visible_photo)
                                    <a href="{{ Storage::url($r->new_imei_visible_photo) }}" target="_blank" class="block shrink-0">
                                        <p class="text-[10px] font-bold text-gray-500 uppercase mb-1">IMEI Nuevo Visible</p>
                                        <img src="{{ Storage::url($r->new_imei_visible_photo) }}" class="h-20 w-24 object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500">
                                    </a>
                                    @endif
                                    @if($r->old_iccid_visible_photo)
                                    <a href="{{ Storage::url($r->old_iccid_visible_photo) }}" target="_blank" class="block shrink-0">
                                        <p class="text-[10px] font-bold text-gray-500 uppercase mb-1">SIM Antiguo Retirado</p>
                                        <img src="{{ Storage::url($r->old_iccid_visible_photo) }}" class="h-20 w-24 object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500">
                                    </a>
                                    @endif
                                    @if($r->new_iccid_visible_photo)
                                    <a href="{{ Storage::url($r->new_iccid_visible_photo) }}" target="_blank" class="block shrink-0">
                                        <p class="text-[10px] font-bold text-gray-500 uppercase mb-1">SIM Nuevo Instalado</p>
                                        <img src="{{ Storage::url($r->new_iccid_visible_photo) }}" class="h-20 w-24 object-cover rounded-xl border border-gray-200 dark:border-gray-700 hover:ring-2 hover:ring-brand-500">
                                    </a>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="rounded-xl bg-emerald-50 dark:bg-emerald-500/10 p-3 text-xs">
                                <span class="font-black text-emerald-700 dark:text-emerald-400">Aprobado por:</span> {{ $r->approvedBy?->name }}<br>
                                <span class="font-black text-emerald-700 dark:text-emerald-400">Nuevo ID/IMEI Asignado:</span> {{ $r->new_imei ?? 'N/A' }}
                            </div>
                            <p class="text-xs text-emerald-700 dark:text-emerald-500 mt-2 font-medium">Aprobado. Esperando que el técnico suba fotos de evidencia final del cambio...</p>
                        @endif
                    @elseif($r->status === 'rejected')
                    {{-- si es rechazado poner fondo rojo oscuro --}}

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
