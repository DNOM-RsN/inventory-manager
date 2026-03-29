@foreach($messages as $msg)
{{-- si es EXTERNO poner fondo gris oscuro --}}
<div class="flex gap-4 p-5 {{ $msg->is_internal ? 'bg-gray-100 dark:bg-gray-700' : '' }}"> {{-- si es interno poner fondo gris oscuro --}}
    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $msg->is_internal ? 'bg-amber-600 dark:bg-amber-500/20 text-white' : 'bg-brand-50 dark:bg-brand-500/10 text-brand-600' }} font-black text-sm">
        {{ strtoupper(substr($msg->user?->name ?? 'S', 0, 1)) }}
    </div>
    <div class="flex-1 min-w-0">
        <div class="flex items-center gap-2 mb-1">
            <span class="text-sm font-black text-gray-900 dark:text-white">{{ $msg->user?->name ?? 'Sistema' }}</span>

            <span class="text-xs text-gray-400 ml-auto">{{ $msg->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed">{{ $msg->message }}</p>
        {{-- Attachments --}}
        {{-- si es interno poner fondo gris oscuro --}}
        @if($msg->attachment_paths)
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($msg->attachment_paths as $i => $path)
            @php 
                // Fix for corrupted array-in-array records
                $safePath = is_array($path) ? (array_values($path)[0] ?? '') : $path;
                $url = '';
                if (is_string($safePath) && $safePath !== '') {
                    if (\Illuminate\Support\Facades\File::exists(public_path($safePath)) && !is_dir(public_path($safePath))) {
                        $url = asset($safePath);
                    } else {
                        $url = Storage::url($safePath);
                    }
                }
            @endphp
            @if($url !== '')
            <a href="{{ $url }}" target="_blank" class="group relative">
                <img src="{{ $url }}"
                class="h-20 w-20 rounded-xl object-cover
                ring-2 
                ring-white
                 dark:ring-gray-700 shadow group-hover:ring-
                 brand-500 transition-all" alt="Evidencia"> {{-- si es interno poner fondo gris oscuro --}}
                @if(!empty($msg->attachment_descriptions[$i]))
                <p class="text-[10px] text-gray-400 mt-1 text-center max-w-[80px] truncate">{{ $msg->attachment_descriptions[$i] }}</p>
                @endif
            </a>
            @endif
            @endforeach
        </div>
        @endif
    </div>
</div>
{{-- FIN si es interno poner fondo gris oscuro --}}
@endforeach
