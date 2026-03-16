@extends('layouts.app')

@push('styles')
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
@endpush

@section('content')
<div class="space-y-6" x-data="assignManager()">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb pageTitle="Asignar Equipos a Técnico" />
        <a href="{{ route('tecnicos.show', $user) }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 transition-all dark:bg-gray-800 dark:text-gray-200 dark:ring-gray-700">
            <span class="material-symbols-outlined text-sm">arrow_back</span>
            Volver al Perfil
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

        {{-- Main Form --}}
        <div class="lg:col-span-8">
            <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">

                {{-- Technician Banner --}}
                <div class="mb-8 flex items-center gap-4 rounded-2xl bg-brand-50 dark:bg-brand-500/10 border border-brand-100 dark:border-brand-500/20 p-4">
                    @if($user->avatar)
                        <img src="{{ asset('storage/'.$user->avatar) }}" class="h-12 w-12 rounded-xl object-cover" alt="{{ $user->name }}">
                    @else
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white font-black text-xl">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-brand-500">Asignando a</p>
                        <h3 class="text-lg font-black text-gray-900 dark:text-white">{{ $user->name }}</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $user->role->name ?? '—' }} · {{ $user->email }}</p>
                    </div>
                </div>

                <form action="{{ route('tecnicos.assign.store', $user) }}" method="POST" class="space-y-8">
                    @csrf

                    {{-- Notes --}}
                    <div class="space-y-2">
                        <label class="text-xs font-bold uppercase tracking-widest text-gray-400">Notas de la Asignación <span class="text-gray-300">(Opcional)</span></label>
                        <textarea name="notes" rows="2" placeholder="Ej. Para instalación en ruta norte..."
                            class="w-full rounded-2xl border border-gray-200 bg-gray-50 p-4 text-sm font-medium text-gray-900 transition-all focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white placeholder:text-gray-300"></textarea>
                    </div>

                    {{-- Tabs: GPS / SIM / Materiales --}}
                    <div x-data="{ tab: 'gps' }" class="space-y-4">
                        <div class="flex gap-2 overflow-x-auto pb-1">
                            <button type="button" @click="tab = 'gps'" :class="tab === 'gps' ? 'bg-blue-600 text-white shadow-lg shadow-blue-200' : 'bg-gray-50 dark:bg-gray-900 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700'" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-black uppercase tracking-tight transition-all whitespace-nowrap">
                                <span class="material-symbols-outlined text-sm">satellite_alt</span>GPS
                            </button>
                            <button type="button" @click="tab = 'sim'" :class="tab === 'sim' ? 'bg-purple-600 text-white shadow-lg shadow-purple-200' : 'bg-gray-50 dark:bg-gray-900 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700'" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-black uppercase tracking-tight transition-all whitespace-nowrap">
                                <span class="material-symbols-outlined text-sm">sim_card</span>SIM Cards
                            </button>
                            <button type="button" @click="tab = 'material'" :class="tab === 'material' ? 'bg-amber-500 text-white shadow-lg shadow-amber-200' : 'bg-gray-50 dark:bg-gray-900 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700'" class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-black uppercase tracking-tight transition-all whitespace-nowrap">
                                <span class="material-symbols-outlined text-sm">inventory_2</span>Materiales
                            </button>
                        </div>

                        {{-- GPS Panel --}}
                        <div x-show="tab === 'gps'" class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-bold uppercase tracking-widest text-gray-400">Lista de IMEIs</label>
                                <button type="button" @click="activeType = 'gps'; showCamera ? stopScanner() : startScanner()"
                                    :class="showCamera && activeType === 'gps' ? 'bg-rose-600 text-white shadow-lg shadow-rose-200 hover:bg-rose-700' : 'bg-brand-600 text-white shadow-lg shadow-brand-200 hover:bg-brand-700'"
                                    class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-bold transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2">
                                    <span class="material-symbols-outlined !text-sm" x-text="showCamera && activeType === 'gps' ? 'videocam_off' : 'videocam'">videocam</span>
                                    <span x-text="showCamera && activeType === 'gps' ? 'Detener Cámara' : 'Activar Cámara'">Activar Cámara</span>
                                </button>
                            </div>

                            {{-- Integrated Camera --}}
                            <div x-show="showCamera && activeType === 'gps'" x-transition id="camera-container-gps" class="relative overflow-hidden rounded-2xl border-2 border-dashed border-brand-200 dark:border-gray-700 p-1">
                                <div id="qr-reader" class="mx-auto w-full overflow-hidden rounded-xl bg-black min-h-[280px]"></div>
                                <div x-show="scanSuccess" x-transition class="absolute inset-0 z-20 flex flex-col items-center justify-center bg-emerald-600/95 text-white backdrop-blur-sm rounded-xl">
                                    <div class="animate-bounce mb-3"><span class="material-symbols-outlined text-5xl">check_circle</span></div>
                                    <p class="text-lg font-black uppercase">¡CAPTURADO!</p>
                                    <p class="mt-1 font-mono text-emerald-100 text-sm" x-text="lastScannedCode"></p>
                                </div>
                            </div>

                            <textarea name="gps_imeis" x-model="gpsImeis" id="gps_textarea" rows="8"
                                placeholder="Pega los IMEIs aquí (15 dígitos)&#10;861000000000001&#10;861000000000002"
                                class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 p-6 font-mono text-sm tracking-widest transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 placeholder:text-gray-300 shadow-inner"></textarea>
                            <p class="text-xs text-gray-400 font-medium px-2">Detectados: <strong class="text-blue-600" x-text="countLines(gpsImeis)">0</strong></p>
                        </div>

                        {{-- SIM Panel --}}
                        <div x-show="tab === 'sim'" class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-bold uppercase tracking-widest text-gray-400">Lista de ICCIDs</label>
                                <button type="button" @click="activeType = 'sim'; showCamera ? stopScanner() : startScanner()"
                                    :class="showCamera && activeType === 'sim' ? 'bg-rose-600 text-white shadow-lg shadow-rose-200 hover:bg-rose-700' : 'bg-purple-600 text-white shadow-lg shadow-purple-200 hover:bg-purple-700'"
                                    class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-bold transition-all duration-200">
                                    <span class="material-symbols-outlined !text-sm" x-text="showCamera && activeType === 'sim' ? 'videocam_off' : 'videocam'">videocam</span>
                                    <span x-text="showCamera && activeType === 'sim' ? 'Detener Cámara' : 'Activar Cámara'">Activar Cámara</span>
                                </button>
                            </div>
                            <div x-show="showCamera && activeType === 'sim'" x-transition class="relative overflow-hidden rounded-2xl border-2 border-dashed border-purple-200 dark:border-gray-700 p-1">
                                <div id="qr-reader-sim" class="mx-auto w-full overflow-hidden rounded-xl bg-black min-h-[280px]"></div>
                                <div x-show="scanSuccess" x-transition class="absolute inset-0 z-20 flex flex-col items-center justify-center bg-emerald-600/95 text-white backdrop-blur-sm rounded-xl">
                                    <p class="text-lg font-black uppercase">¡CAPTURADO!</p>
                                    <p class="mt-1 font-mono text-emerald-100 text-sm" x-text="lastScannedCode"></p>
                                </div>
                            </div>
                            <textarea name="sim_iccids" x-model="simIccids" id="sim_textarea" rows="8"
                                placeholder="Pega los ICCIDs aquí (19-20 dígitos)&#10;8952140000000000001"
                                class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 p-6 font-mono text-sm tracking-widest transition-all focus:border-purple-600 focus:ring-4 focus:ring-purple-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 placeholder:text-gray-300 shadow-inner"></textarea>
                            <p class="text-xs text-gray-400 font-medium px-2">Detectados: <strong class="text-purple-600" x-text="countLines(simIccids)">0</strong></p>
                        </div>

                        {{-- Materials Panel --}}
                        <div x-show="tab === 'material'" class="space-y-4">
                            <label class="text-xs font-bold uppercase tracking-widest text-gray-400">Seleccionar Materiales</label>
                            @foreach($materials as $material)
                                <div class="flex items-center justify-between rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900 px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 dark:bg-amber-500/10 text-amber-600">
                                            <span class="material-symbols-outlined text-sm">inventory_2</span>
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $material->name }}</p>
                                            @if($material->description)
                                                <p class="text-xs text-gray-500">{{ Str::limit($material->description, 50) }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <input type="hidden" name="materials[{{ $material->id }}][id]" value="{{ $material->id }}">
                                        <div class="relative">
                                            <input type="number"
                                                name="materials[{{ $material->id }}][quantity]"
                                                min="0" value="0"
                                                class="w-20 rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-center text-sm font-bold text-gray-900 dark:text-white focus:border-amber-400 focus:ring-2 focus:ring-amber-400/20 focus:outline-none">
                                        </div>
                                        <span class="text-[10px] font-black uppercase text-gray-400">Pzas</span>
                                    </div>
                                </div>
                            @endforeach
                            @if($materials->isEmpty())
                                <div class="flex flex-col items-center py-10 text-center rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-700">
                                    <span class="material-symbols-outlined text-3xl text-gray-300 mb-2">inventory_2</span>
                                    <p class="text-xs font-black uppercase text-gray-400">No hay materiales disponibles. <a href="{{ route('materials.index') }}" class="text-brand-600 hover:underline">Agregar materiales</a></p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Submit --}}
                    <div class="pt-6 border-t border-gray-100 dark:border-gray-800 flex justify-end">
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-2xl bg-brand-600 px-8 py-4 text-sm font-black uppercase tracking-widest text-white shadow-xl shadow-brand-200 dark:shadow-none transition-all hover:bg-brand-700 hover:-translate-y-0.5 focus:outline-none focus:ring-4 focus:ring-brand-500/30">
                            <span class="material-symbols-outlined">send</span>
                            Registrar Asignación
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Sidebar Instructions --}}
        <div class="lg:col-span-4 space-y-6">
            <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-4 flex items-center gap-3">
                    <div class="rounded-full bg-yellow-100 p-2 text-yellow-600 dark:bg-yellow-500/20 dark:text-yellow-400">
                        <span class="material-symbols-outlined">lightbulb</span>
                    </div>
                    <h3 class="font-black text-gray-900 dark:text-white uppercase tracking-tight">¿Cómo funciona?</h3>
                </div>
                <ul class="space-y-4 text-sm text-gray-600 dark:text-gray-300">
                    <li class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-gray-400 text-lg shrink-0 mt-0.5">filter_1</span>
                        <span>Selecciona la pestaña del tipo de equipo: <strong>GPS</strong>, <strong>SIM Card</strong> o <strong>Material</strong>.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-gray-400 text-lg shrink-0 mt-0.5">filter_2</span>
                        <span>Ingresa los identificadores manualmente o usa el <strong>Escáner de Cámara</strong> para detectar códigos QR o de barras.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-gray-400 text-lg shrink-0 mt-0.5">filter_3</span>
                        <span>Puedes asignar múltiples tipos en una sola asignación. Todo quedará registrado en el historial del técnico.</span>
                    </li>
                </ul>
                <div class="mt-6 rounded-2xl bg-white p-4 border border-blue-100 shadow-sm dark:bg-gray-800 dark:border-blue-900/40">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400 flex items-center gap-1 mb-2">
                        <span class="material-symbols-outlined text-base">info</span>
                        Nota
                    </h4>
                    <p class="text-[11px] leading-relaxed text-gray-500 dark:text-gray-400">
                        Los GPS asignados cambiarán su estado a <strong>"En Campo"</strong>. Cuando el técnico devuelva el equipo, regresará automáticamente al inventario como <strong>"Stock"</strong>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function assignManager() {
    return {
        gpsImeis: '',
        simIccids: '',
        showCamera: false,
        scanSuccess: false,
        lastScannedCode: '',
        activeType: 'gps',
        html5QrCode: null,

        countLines(text) {
            if (!text.trim()) return 0;
            return text.trim().split(/[\r\n,]+/).filter(l => l.trim()).length;
        },

        startScanner() {
            this.showCamera = true;
            this.scanSuccess = false;
            const readerId = this.activeType === 'sim' ? 'qr-reader-sim' : 'qr-reader';
            setTimeout(() => {
                this.html5QrCode = new Html5Qrcode(readerId);
                this.html5QrCode.start(
                    { facingMode: "environment" },
                    { fps: 10, qrbox: { width: 250, height: 250 } },
                    (code) => {
                        if (this.lastScannedCode !== code) {
                            this.lastScannedCode = code;
                            this.scanSuccess = true;
                            if (this.activeType === 'gps') {
                                this.gpsImeis = (this.gpsImeis.trim() ? this.gpsImeis.trim() + '\n' : '') + code;
                            } else if (this.activeType === 'sim') {
                                this.simIccids = (this.simIccids.trim() ? this.simIccids.trim() + '\n' : '') + code;
                            }
                            setTimeout(() => { this.scanSuccess = false; this.lastScannedCode = ''; }, 800);
                        }
                    },
                    () => {}
                ).catch(err => {
                    console.error(err);
                    this.stopScanner();
                });
            }, 300);
        },

        stopScanner() {
            this.showCamera = false;
            if (this.html5QrCode && this.html5QrCode.getState() === 2) {
                this.html5QrCode.stop().then(() => this.html5QrCode.clear()).catch(e => console.error(e));
            }
        }
    };
}
</script>
@endpush
