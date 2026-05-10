@extends('layouts.app')

@section('content')
    <div class="space-y-6" x-data="whatsappConfig()">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Configuración WhatsApp Bot" />
        </div>

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm dark:border-emerald-500/30 dark:bg-emerald-500/10">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                    <p class="text-sm font-bold text-emerald-900 dark:text-emerald-100 uppercase tracking-tight">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

            {{-- ── Panel Izquierdo: Estado de Conexión QR ──────────────────── --}}
            <div class="xl:col-span-1 space-y-6">

                {{-- Estado Canal A (QR) --}}
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-green-500">qr_code_scanner</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Canal A — Bot QR (Envíos)</h3>
                    </div>

                    {{-- Indicador de estado --}}
                    <div class="flex flex-col items-center gap-4 py-4">
                        <div class="relative flex h-24 w-24 items-center justify-center rounded-full"
                            :class="{
                                'bg-green-100 dark:bg-green-500/10': qrStatus === 'connected',
                                'bg-yellow-100 dark:bg-yellow-500/10': qrStatus === 'connecting',
                                'bg-red-100 dark:bg-red-500/10': qrStatus === 'disconnected'
                            }">
                            <span class="material-symbols-outlined text-4xl"
                                :class="{
                                    'text-green-500': qrStatus === 'connected',
                                    'text-yellow-500': qrStatus === 'connecting',
                                    'text-red-500': qrStatus === 'disconnected'
                                }">
                                <template x-if="qrStatus === 'connected'">whatsapp</template>
                                <template x-if="qrStatus === 'connecting'">sync</template>
                                <template x-if="qrStatus === 'disconnected'">signal_disconnected</template>
                            </span>
                            <span class="absolute bottom-1 right-1 h-4 w-4 rounded-full border-2 border-white dark:border-gray-800"
                                :class="{
                                    'bg-green-500': qrStatus === 'connected',
                                    'bg-yellow-400 animate-pulse': qrStatus === 'connecting',
                                    'bg-red-500': qrStatus === 'disconnected'
                                }">
                            </span>
                        </div>

                        <div class="text-center">
                            <p class="text-sm font-black uppercase tracking-wider"
                                :class="{
                                    'text-green-600 dark:text-green-400': qrStatus === 'connected',
                                    'text-yellow-600 dark:text-yellow-400': qrStatus === 'connecting',
                                    'text-red-600 dark:text-red-400': qrStatus === 'disconnected'
                                }"
                                x-text="qrStatusLabel">
                            </p>
                            <p class="text-xs text-gray-400 mt-1" x-text="lastConnected"></p>
                        </div>
                    </div>

                    <div class="mt-4 rounded-2xl bg-gray-50 dark:bg-gray-900/50 p-4 text-xs text-gray-500 dark:text-gray-400 space-y-1.5">
                        <p class="font-bold uppercase tracking-wider text-gray-400 text-[10px]">Instrucciones</p>
                        <p>1. Inicia el servicio Node.js en el servidor.</p>
                        <p>2. El QR aparecerá en la consola del servidor.</p>
                        <p>3. Escanéalo con WhatsApp → Dispositivos Vinculados.</p>
                        <p>4. El estado cambiará a <span class="font-bold text-green-600">Conectado</span> automáticamente.</p>
                    </div>
                </div>

                {{-- Estado Canal B (API Oficial) --}}
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-blue-500">hub</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Canal B — API Oficial</h3>
                    </div>

                    <div class="flex items-center justify-between">
                        <div class="space-y-0.5">
                            <p class="text-xs font-bold text-gray-700 dark:text-gray-300">Estado API</p>
                            <p class="text-[10px] text-gray-400">Webhook de Meta configurado</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold
                            {{ $setting->official_phone_number_id ? 'bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $setting->official_phone_number_id ? 'bg-blue-500' : 'bg-gray-400' }}"></span>
                            {{ $setting->official_phone_number_id ? 'Configurado' : 'Sin configurar' }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- ── Panel Derecho: Credenciales + Toggles ───────────────────── --}}
            <div class="xl:col-span-2 space-y-6">

                {{-- Credenciales API Oficial --}}
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
                    <div class="flex items-center gap-3 mb-8 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-brand-500">key</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Credenciales API Oficial (Canal B)</h3>
                    </div>

                    <form action="{{ route('whatsapp.credentials.update') }}" method="POST" class="space-y-5">
                        @csrf
                        @method('PUT')

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Phone Number ID</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">smartphone</span>
                                <input type="text" name="official_phone_number_id"
                                    value="{{ $setting->official_phone_number_id }}"
                                    placeholder="ej. 123456789012345"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Access Token</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">lock</span>
                                <input type="password" name="official_access_token"
                                    value="{{ $setting->official_access_token }}"
                                    placeholder="EAAxxxxx..."
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium font-mono transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Verify Token (para Webhook)</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">verified</span>
                                <input type="text" name="official_verify_token"
                                    value="{{ $setting->official_verify_token }}"
                                    placeholder="tu-token-secreto-personalizado"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                            <p class="px-1 text-[10px] text-gray-400">URL de Webhook a registrar en Meta: <span class="font-mono font-bold text-brand-500">{{ route('api.bot.webhook.message') }}</span></p>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button type="submit"
                                class="inline-flex items-center gap-2 rounded-2xl bg-brand-600 px-6 py-3 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                                <span class="material-symbols-outlined text-sm">save</span>
                                Guardar Credenciales
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Panel de Control: Toggles de Automatización --}}
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
                    <div class="flex items-center gap-3 mb-8 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-brand-500">tune</span>
                        <div>
                            <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Panel de Control de Automatizaciones</h3>
                            <p class="text-[10px] text-gray-400 mt-0.5">Activa o desactiva funciones del bot sin afectar la recepción de mensajes.</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        @php
                            $toggles = [
                                'toggle_payment_reminders' => [
                                    'label'       => 'Recordatorios de Pago',
                                    'description' => 'Envía avisos automáticos de vencimiento por Canal A (QR).',
                                    'icon'        => 'notifications_active',
                                    'color'       => 'emerald',
                                ],
                                'toggle_promise_reminders' => [
                                    'label'       => 'Seguimiento Promesas de Pago',
                                    'description' => 'Recuerda al cliente en la fecha acordada de pago.',
                                    'icon'        => 'event_note',
                                    'color'       => 'amber',
                                ],
                                'toggle_postventa_checkin' => [
                                    'label'       => 'Check-in Post-Venta',
                                    'description' => 'Envía mensajes de satisfacción después de la instalación.',
                                    'icon'        => 'thumb_up',
                                    'color'       => 'blue',
                                ],
                                'toggle_auto_menu_response' => [
                                    'label'       => 'Respuesta Automática con Menú',
                                    'description' => 'El bot responde con opciones de menú (Canal B). Si está apagado, los mensajes van al Inbox para atención humana.',
                                    'icon'        => 'smart_toy',
                                    'color'       => 'purple',
                                ],
                            ];
                        @endphp

                        @foreach ($toggles as $key => $toggle)
                            <div class="flex items-center justify-between p-4 rounded-2xl bg-gray-50/50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800 transition-all hover:border-gray-200 dark:hover:border-gray-700">
                                <div class="flex items-center gap-4">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-{{ $toggle['color'] }}-100 dark:bg-{{ $toggle['color'] }}-500/10">
                                        <span class="material-symbols-outlined text-{{ $toggle['color'] }}-500 text-lg">{{ $toggle['icon'] }}</span>
                                    </div>
                                    <div class="space-y-0.5">
                                        <p class="text-xs font-bold text-gray-800 dark:text-gray-200">{{ $toggle['label'] }}</p>
                                        <p class="text-[10px] text-gray-400 leading-tight max-w-xs">{{ $toggle['description'] }}</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center">
                                    <input type="checkbox"
                                        class="sr-only peer"
                                        @change="saveToggle('{{ $key }}', $event.target.checked)"
                                        {{ $setting->{$key} ? 'checked' : '' }}>
                                    <div class="block h-6 w-11 rounded-full transition-colors duration-150 ease-linear peer-checked:bg-brand-500 bg-gray-200 dark:bg-white/10"></div>
                                    <div class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-150 ease-linear peer-checked:translate-x-full"></div>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function whatsappConfig() {
            return {
                qrStatus: '{{ $setting->qr_connection_status }}',
                lastConnected: '{{ $setting->qr_last_connected_at?->diffForHumans() ?? 'Nunca conectado' }}',

                get qrStatusLabel() {
                    const labels = {
                        connected: 'Conectado',
                        connecting: 'Conectando...',
                        disconnected: 'Desconectado',
                    };
                    return labels[this.qrStatus] ?? 'Desconocido';
                },

                // Polling cada 10 segundos para actualizar el estado del QR
                init() {
                    setInterval(() => this.fetchQrStatus(), 10000);
                },

                async fetchQrStatus() {
                    try {
                        const res = await fetch('{{ route('whatsapp.qr-status') }}');
                        const data = await res.json();
                        this.qrStatus = data.status;
                        this.lastConnected = data.last_connected ?? 'Nunca conectado';
                    } catch (e) {
                        // Silencioso en caso de error de red
                    }
                },

                async saveToggle(toggleKey, value) {
                    try {
                        await fetch('{{ route('whatsapp.toggle') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({ toggle: toggleKey, value: value }),
                        });
                    } catch (e) {
                        console.error('Error al guardar toggle:', e);
                    }
                },
            };
        }
    </script>
@endpush
