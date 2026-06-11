@foreach($messages as $msg)
    @php
        $isMe = $msg->user_id === auth()->id();
    @endphp
    <div class="flex {{ $isMe ? 'justify-end' : 'justify-start' }} mb-4 group">
        <div style="max-width: 85%; min-width: 0; word-break: break-word; overflow-wrap: anywhere;"
             class="flex flex-col {{ $isMe ? 'items-end' : 'items-start' }} w-full">

            {{-- User Name & Date --}}
            <div class="flex items-center gap-2 mb-1 px-1">
                @if(!$isMe)
                    <span class="text-[10px] font-black text-gray-400 uppercase tracking-tight">{{ $msg->user?->name ?? 'Sistema' }}</span>
                @endif
                <span class="text-[9px] font-bold text-gray-400">{{ format_date($msg->created_at) }}</span>
                @if($isMe)
                    <span class="text-[10px] font-black text-brand-500 uppercase tracking-tight">Tú</span>
                @endif
                <div class="ml-auto flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-all duration-200">
                    @if($isMe || (isset($canDeleteMessages) && $canDeleteMessages))
                        <button type="button"
                            data-edit-msg="{{ $msg->id }}"
                            data-edit-url="{{ route('tickets.message.update', [$ticket, $msg]) }}"
                            data-raw-message="{{ $msg->message }}"
                            title="Editar mensaje"
                            class="flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide
                                   bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400
                                   border border-blue-200 dark:border-blue-500/30
                                   hover:bg-blue-100 dark:hover:bg-blue-500/20 hover:border-blue-300 dark:hover:border-blue-400/50
                                   hover:scale-105 active:scale-95">
                            <span class="material-symbols-outlined !text-[12px]">edit</span>
                            Editar
                        </button>
                    @endif
                    @if(isset($canDeleteMessages) && $canDeleteMessages)
                    <button type="button"
                        data-delete-msg="{{ $msg->id }}"
                        data-delete-url="{{ route('tickets.message.delete', [$ticket, $msg]) }}"
                        title="Eliminar mensaje"
                        class="flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide
                               bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400
                               border border-rose-200 dark:border-rose-500/30
                               hover:bg-rose-100 dark:hover:bg-rose-500/20 hover:border-rose-300 dark:hover:border-rose-400/50
                               hover:scale-105 active:scale-95">
                        <span class="material-symbols-outlined !text-[12px]">delete</span>
                        Eliminar
                    </button>
                @endif
                </div>
            </div>

            {{-- Bubble --}}
            <div style="word-break: break-word; overflow-wrap: anywhere; width: 100%;"
                 class="rounded-2xl px-4 py-2 shadow-sm text-sm
                    {{ $isMe
                        ? ($msg->is_internal
                            ? 'bg-amber-600 text-white rounded-tr-none'
                            : 'bg-brand-600 text-white rounded-tr-none')
                        : ($msg->is_internal
                            ? 'bg-amber-100 dark:bg-amber-500/20 text-amber-900 dark:text-amber-200 border border-amber-200 dark:border-amber-500/30 rounded-tl-none'
                            : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 border border-gray-100 dark:border-gray-700 rounded-tl-none')
                    }}">

                @if($msg->is_internal)
                    <div class="flex items-center gap-1 mb-1 text-[9px] font-black uppercase tracking-widest {{ $isMe ? 'text-amber-100' : 'text-amber-600 dark:text-amber-400' }}">
                        <span class="material-symbols-outlined !text-[11px]">lock</span> Nota Interna
                    </div>
                @endif

                <p style="word-break: break-word; overflow-wrap: anywhere; white-space: pre-wrap;" class="leading-relaxed">{{ $msg->message }}</p>

                @if($msg->attachment_paths)
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach($msg->attachment_paths as $i => $path)
                            @php
                                $safePath = is_array($path) ? (array_values($path)[0] ?? '') : $path;
                                $url = '';
                                if (is_string($safePath) && $safePath !== '') {
                                    // Remove any potential double storage/ prefix or leading slashes
                                    $safePath = ltrim($safePath, '/');
                                    
                                    if (str_starts_with($safePath, 'storage/')) {
                                        $url = asset($safePath);
                                    } elseif (\Illuminate\Support\Facades\File::exists(public_path($safePath)) && !is_dir(public_path($safePath))) {
                                        $url = asset($safePath);
                                    } else {
                                        // Fallback: check if it's in storage/app/public but symlink is working
                                        $url = Storage::disk('public')->url($safePath);
                                    }
                                }
                            @endphp
                            @if($url !== '')
                                <a href="{{ $url }}" target="_blank" class="group/img relative">
                                    <img src="{{ $url }}"
                                         class="h-20 w-20 rounded-xl object-cover ring-2 {{ $isMe ? 'ring-brand-400' : 'ring-gray-100 dark:ring-gray-700' }} shadow-sm transition-all group-hover/img:scale-105"
                                         alt="Evidencia">
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endforeach
