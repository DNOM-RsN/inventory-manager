@extends('layouts.app')

@section('content')
    <div class="space-y-6" x-data="whatsappConfig()">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Configuración WhatsApp Bot" />
        </div>

        @if (session('success'))
            <div
                class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm dark:border-emerald-500/30 dark:bg-emerald-500/10">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                    <p class="text-sm font-bold text-emerald-900 dark:text-emerald-100 uppercase tracking-tight">
                        {{ session('success') }}</p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

            {{-- ── Panel Izquierdo: Estado de Conexión QR ──────────────────── --}}
            <div class="xl:col-span-1 space-y-6">

                {{-- Estado Canal A (QR) --}}
                <div
                    class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-green-500">qr_code_scanner</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Canal A — Bot
                            QR (Envíos)</h3>
                    </div>

                    {{-- Indicador de estado --}}
                    <div class="flex flex-col items-center gap-4 py-4">
                        <div
                            class="relative mb-4 flex h-20 w-20 items-center justify-center rounded-full bg-gray-50 shadow-inner dark:bg-gray-900/50">
                            <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600"
                                :class="{
                                    'text-green-500': qrStatus === 'connected',
                                    'text-yellow-400': qrStatus === 'connecting',
                                    'text-red-500': qrStatus === 'disconnected'
                                }">qr_code_scanner</span>
                            <span
                                class="absolute right-0 top-0 h-4 w-4 rounded-full border-2 border-white dark:border-gray-800"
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
                            <div class="flex items-center gap-2">
                                <p class="text-xs text-gray-400 mt-1" x-text="lastConnected"></p>
                                <div class="mt-1 flex items-center gap-1.5 px-2 py-0.5 rounded-md border transition-all"
                                    :class="{
                                        'border-emerald-200 bg-emerald-50 dark:bg-emerald-500/10': qrStatus === 'connected',
                                        'border-amber-200 bg-amber-50 dark:bg-amber-500/10 opacity-50': generatedPairingCode,
                                        'bg-gray-50 dark:bg-gray-900 border-gray-100 dark:border-gray-700': qrStatus !== 'connected' && !generatedPairingCode
                                    }">
                                    
                                    <template x-if="qrStatus === 'connected'">
                                        <div class="flex items-center gap-1">
                                            <span class="text-[9px] font-black text-emerald-600 dark:text-emerald-400 uppercase tracking-tighter">Online</span>
                                            <span class="material-symbols-outlined text-[12px] text-emerald-500">check_circle</span>
                                        </div>
                                    </template>

                                    <template x-if="qrStatus !== 'connected'">
                                        <div class="flex items-center gap-1">
                                            <span class="text-[9px] font-black text-brand-500" x-text="generatedPairingCode ? '--' : countdown"></span>
                                            <span class="material-symbols-outlined text-[10px] text-gray-300"
                                                :class="generatedPairingCode ? 'text-amber-500' : 'animate-spin'">
                                                <span x-text="generatedPairingCode ? 'pause_circle' : 'sync'"></span>
                                            </span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            
                            <button x-show="qrStatus === 'connected'" @click="logout()" type="button"
                                class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400 text-[10px] font-black uppercase tracking-widest hover:bg-red-100 dark:hover:bg-red-500/20 transition-all active:scale-95">
                                <span class="material-symbols-outlined text-sm">logout</span>
                                Cerrar Sesión
                            </button>

                            <template x-if="qrStatus !== 'connected'">
                                <div class="mt-6 border-t border-gray-100 dark:border-gray-700 pt-6">
                                    <div class="flex items-center justify-center gap-4 mb-6">
                                        <button @click="pairingMode = 'qr'" :class="pairingMode === 'qr' ? 'bg-brand-500 text-white shadow-md' : 'bg-gray-100 text-gray-400 dark:bg-gray-700'"
                                            class="px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all">
                                            Escanear QR
                                        </button>
                                        <button @click="pairingMode = 'code'" :class="pairingMode === 'code' ? 'bg-brand-500 text-white shadow-md' : 'bg-gray-100 text-gray-400 dark:bg-gray-700'"
                                            class="px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all">
                                            Vincular por Código
                                        </button>
                                    </div>

                                    {{-- Modo QR --}}
                                    <div x-show="pairingMode === 'qr'" class="animate-fadeIn">
                                        <template x-if="qrBase64">
                                            <div class="p-2 bg-white rounded-2xl shadow-sm border border-gray-100 dark:bg-gray-900 dark:border-gray-700 mx-auto transition-all">
                                                <img :src="qrBase64" class="w-48 h-48 rounded-xl object-contain mx-auto" alt="WhatsApp QR Code">
                                                <p class="text-[10px] text-center text-gray-400 font-bold uppercase tracking-widest mt-2 mb-1">Escanea este código</p>
                                            </div>
                                        </template>
                                        <template x-if="!qrBase64">
                                            <div class="py-12 text-center">
                                                <span class="material-symbols-outlined text-4xl text-gray-200 animate-pulse">qr_code_2</span>
                                                <p class="text-[10px] text-gray-400 uppercase mt-2">Esperando código QR...</p>
                                            </div>
                                        </template>
                                    </div>

                                    {{-- Modo Código de Teléfono --}}
                                    <div x-show="pairingMode === 'code'" class="animate-fadeIn space-y-4">
                                        <div class="space-y-1.5">
                                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Tu número de WhatsApp</label>
                                            <div class="flex gap-2">
                                                <input type="text" x-model="pairingPhone" placeholder="Ej: 50499999999"
                                                    class="flex-1 rounded-2xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm font-medium transition-all focus:border-brand-500 focus:ring-4 focus:ring-brand-500/5 dark:border-gray-700 dark:bg-gray-900">
                                                <button @click="requestPairingCode()" :disabled="!pairingPhone || isRequestingCode"
                                                    class="rounded-2xl bg-brand-600 px-4 py-3 text-white hover:bg-brand-700 disabled:opacity-50 transition-all">
                                                    <span class="material-symbols-outlined text-sm" x-show="!isRequestingCode">vpn_key</span>
                                                    <span class="material-symbols-outlined text-sm animate-spin" x-show="isRequestingCode">progress_activity</span>
                                                </button>
                                            </div>
                                        </div>

                                        <template x-if="generatedPairingCode">
                                            <div class="p-4 bg-emerald-50 dark:bg-emerald-500/10 rounded-2xl border border-emerald-100 dark:border-emerald-500/20 text-center animate-bounceIn">
                                                <p class="text-[10px] text-emerald-600 dark:text-emerald-400 font-black uppercase tracking-widest mb-3">Tu Código de Vinculación</p>
                                                <div class="flex justify-center gap-2">
                                                    <template x-for="char in generatedPairingCode.split('')">
                                                        <span class="w-8 h-10 flex items-center justify-center bg-white dark:bg-gray-800 rounded-lg shadow-sm text-lg font-black text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-500/30" x-text="char"></span>
                                                    </template>
                                                </div>
                                                <p class="text-[9px] text-gray-400 mt-4 leading-tight italic">Ingresa este código en tu WhatsApp móvil:<br>Dispositivos vinculados > Vincular con número de teléfono</p>
                                                
                                                <button @click="cancelPairing()" 
                                                    class="mt-4 w-full py-2 px-4 rounded-xl border border-red-200 text-red-600 text-[10px] font-bold uppercase tracking-widest hover:bg-red-50 transition-all">
                                                    Cancelar y volver a QR
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="mt-6 rounded-2xl bg-gray-50 dark:bg-gray-900/50 p-4 text-xs text-gray-500 dark:text-gray-400 space-y-1.5"
                        x-show="!qrBase64 && qrStatus !== 'connected' && pairingMode === 'qr'">
                        <p class="font-bold uppercase tracking-wider text-gray-400 text-[10px]">Instrucciones</p>
                        <p>1. Inicia el servicio Node.js ejecutando <code
                                class="bg-gray-200 dark:bg-gray-800 px-1 py-0.5 rounded text-gray-700 dark:text-gray-300 font-mono">npm
                                run bot</code>.</p>
                        <p>2. El QR aparecerá en esta pantalla automáticamente.</p>
                        <p>3. Escanéalo con WhatsApp → Dispositivos Vinculados.</p>
                    </div>
                </div>

                {{-- Estado Canal B (API Oficial) --}}
                <div
                    class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-blue-500">hub</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Canal B — API
                            Oficial</h3>
                    </div>

                    <div class="flex items-center justify-between">
                        <div class="space-y-0.5">
                            <p class="text-xs font-bold text-gray-700 dark:text-gray-300">Estado API</p>
                            <p class="text-[10px] text-gray-400">Webhook de Meta configurado</p>
                        </div>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold
                            {{ $setting->official_phone_number_id ? 'bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400' }}">
                            <span
                                class="h-1.5 w-1.5 rounded-full {{ $setting->official_phone_number_id ? 'bg-blue-500' : 'bg-gray-400' }}"></span>
                            {{ $setting->official_phone_number_id ? 'Configurado' : 'Sin configurar' }}
                        </span>
                    </div>
                </div>

                {{-- Prueba de Conexión --}}
                <div
                    class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 transition-all hover:shadow-md">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-emerald-500">send</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Prueba de
                            Conexión</h3>
                    </div>

                    <div class="space-y-4">
                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Número de
                                WhatsApp</label>
                            <input type="text" x-model="testPhone" placeholder="Ej: 50499999999"
                                class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm font-medium transition-all focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/5 dark:border-gray-700 dark:bg-gray-900">
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Mensaje de
                                Prueba (Opcional)</label>
                            <textarea x-model="testMessage" placeholder="Escribe aquí el mensaje que quieres probar..." rows="3"
                                class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-sm font-medium transition-all focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/5 dark:border-gray-700 dark:bg-gray-900 resize-none"></textarea>
                        </div>

                        <button type="button" @click="sendTest()"
                            :disabled="isSendingTest || qrStatus !== 'connected' || !testPhone"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-6 py-3 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-emerald-500/20 hover:bg-emerald-700 transition-all active:scale-95 disabled:opacity-50 disabled:grayscale disabled:cursor-not-allowed">
                            <span class="material-symbols-outlined text-sm" x-show="!isSendingTest">bolt</span>
                            <span class="material-symbols-outlined text-sm animate-spin"
                                x-show="isSendingTest">progress_activity</span>
                            <span x-text="isSendingTest ? 'Enviando...' : 'Enviar Mensaje de Prueba'"></span>
                        </button>

                        <p class="text-[9px] text-center text-gray-400 italic">Se enviará un mensaje informativo para
                            validar el Canal A.</p>
                    </div>
                </div>

                {{-- Configuración de Manual PDF único para Clientes --}}
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 transition-all hover:shadow-md">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-rose-500">picture_as_pdf</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Manual PDF para Clientes</h3>
                    </div>

                    <form action="{{ route('whatsapp.upload-manual') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Archivo PDF (Único y Reemplazable)</label>
                            <input type="file" name="manual_pdf" accept="application/pdf" required
                                class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 px-4 py-3 text-xs font-medium transition-all file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-rose-50 file:text-rose-700 hover:file:bg-rose-100 dark:border-gray-700 dark:bg-gray-900 dark:file:bg-rose-500/10 dark:file:text-rose-400">
                        </div>

                        <div class="flex items-center justify-between text-[10px] text-gray-400">
                            <span>Carpeta: <code class="font-mono text-rose-500">public/manualbot</code></span>
                            <span>Estado: <strong class="text-emerald-600 dark:text-emerald-400">{{ \Illuminate\Support\Facades\File::exists(public_path('manualbot/Manual_Plataforma_GPS.pdf')) ? 'Configurado' : 'No existe' }}</strong></span>
                        </div>

                        <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-2xl bg-rose-600 px-6 py-3 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-rose-500/20 hover:bg-rose-700 transition-all active:scale-95">
                            <span class="material-symbols-outlined text-sm">upload_file</span>
                            Subir y Reemplazar Manual
                        </button>

                        <p class="text-[9px] text-center text-gray-400 italic">Este archivo se enviará automáticamente por WhatsApp junto con las credenciales.</p>
                    </form>
                </div>
            </div>

            {{-- ── Panel Derecho: Credenciales + Toggles ───────────────────── --}}
            <div class="xl:col-span-2 space-y-6">

                {{-- Credenciales API Oficial --}}
                <div
                    class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
                    <div class="flex items-center gap-3 mb-8 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-brand-500">key</span>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Credenciales
                            API Oficial (Canal B)</h3>
                    </div>

                    <form action="{{ route('whatsapp.credentials.update') }}" method="POST" class="space-y-5">
                        @csrf
                        @method('PUT')

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Phone Number
                                ID</label>
                            <div class="relative">
                                <span
                                    class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">smartphone</span>
                                <input type="text" name="official_phone_number_id"
                                    value="{{ $setting->official_phone_number_id }}" placeholder="ej. 123456789012345"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Access
                                Token</label>
                            <div class="relative">
                                <span
                                    class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">lock</span>
                                <input type="password" name="official_access_token"
                                    value="{{ $setting->official_access_token }}" placeholder="EAAxxxxx..."
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium font-mono transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Verify Token
                                (para Webhook)</label>
                            <div class="relative">
                                <span
                                    class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">verified</span>
                                <input type="text" name="official_verify_token"
                                    value="{{ $setting->official_verify_token }}"
                                    placeholder="tu-token-secreto-personalizado"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                            <p class="px-1 text-[10px] text-gray-400">URL de Webhook a registrar en Meta: <span
                                    class="font-mono font-bold text-brand-500">{{ route('api.bot.webhook.message') }}</span>
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Destinatario / Grupo de Cobros (WhatsApp)</label>
                            <div class="relative">
                                <span
                                    class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">group</span>
                                <input type="text" name="whatsapp_cobros_destination"
                                    value="{{ app_setting('whatsapp_cobros_destination') }}"
                                    placeholder="Ej: 50499999999 o 120363024888123456@g.us"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                            <p class="px-1 text-[10px] text-gray-400">JID de grupo o número personal (con código de país) para recibir los reportes de cobro diarios. Se omite el envío directo individual al cliente.</p>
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
                <div
                    class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
                    <div class="flex items-center gap-3 mb-8 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <span class="material-symbols-outlined text-brand-500">tune</span>
                        <div>
                            <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Panel de
                                Control de Automatizaciones</h3>
                            <p class="text-[10px] text-gray-400 mt-0.5">Activa o desactiva funciones del bot sin afectar la
                                recepción de mensajes.</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        @php
                            $toggles = [
                                'toggle_payment_reminders' => [
                                    'label' => 'Recordatorios de Pago',
                                    'description' => 'Envía avisos automáticos de vencimiento por Canal A (QR).',
                                    'icon' => 'notifications_active',
                                    'color' => 'emerald',
                                ],
                                'toggle_promise_reminders' => [
                                    'label' => 'Seguimiento Promesas de Pago',
                                    'description' => 'Recuerda al cliente en la fecha acordada de pago.',
                                    'icon' => 'event_note',
                                    'color' => 'amber',
                                ],
                                'toggle_contract_reminders' => [
                                    'label' => 'Recordatorios de Contratos',
                                    'description' =>
                                        'Avisa pagos próximos (3 días antes) y vencidos de planes contratados.',
                                    'icon' => 'receipt_long',
                                    'color' => 'rose',
                                ],
                                'toggle_postventa_checkin' => [
                                    'label' => 'Check-in Post-Venta',
                                    'description' => 'Envía mensajes de satisfacción después de la instalación.',
                                    'icon' => 'thumb_up',
                                    'color' => 'blue',
                                ],
                                'toggle_auto_menu_response' => [
                                    'label' => 'Respuesta Automática con Menú',
                                    'description' =>
                                        'El bot responde con opciones de menú (Canal B). Si está apagado, los mensajes van al Inbox para atención humana.',
                                    'icon' => 'smart_toy',
                                    'color' => 'purple',
                                ],
                            ];
                        @endphp

                        @foreach ($toggles as $key => $toggle)
                            <div
                                class="flex items-center justify-between p-4 rounded-2xl bg-gray-50/50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800 transition-all hover:border-gray-200 dark:hover:border-gray-700">
                                <div class="flex items-center gap-4">
                                    <div
                                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-{{ $toggle['color'] }}-100 dark:bg-{{ $toggle['color'] }}-500/10">
                                        <span
                                            class="material-symbols-outlined text-{{ $toggle['color'] }}-500 text-lg">{{ $toggle['icon'] }}</span>
                                    </div>
                                    <div class="space-y-0.5">
                                        <p class="text-xs font-bold text-gray-800 dark:text-gray-200">
                                            {{ $toggle['label'] }}</p>
                                        <p class="text-[10px] text-gray-400 leading-tight max-w-xs">
                                            {{ $toggle['description'] }}</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center">
                                    <input type="checkbox" class="sr-only peer"
                                        @change="saveToggle('{{ $key }}', $event.target.checked)"
                                        {{ $setting->{$key} ? 'checked' : '' }}>
                                    <div
                                        class="block h-6 w-11 rounded-full transition-colors duration-150 ease-linear peer-checked:bg-brand-500 bg-gray-200 dark:bg-white/10">
                                    </div>
                                    <div
                                        class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition-transform duration-150 ease-linear peer-checked:translate-x-full">
                                    </div>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Historial de Envíos --}}
                <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 transition-all">
                    <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-purple-500">history</span>
                            <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">Historial de Envíos Recientes</h3>
                        </div>
                        <button @click="fetchLogs()" class="text-[10px] font-bold uppercase text-brand-500 hover:underline">Refrescar</button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="text-[10px] font-black uppercase tracking-widest text-gray-400 border-b border-gray-50 dark:border-gray-700">
                                    <th class="pb-3 px-2">Destino</th>
                                    <th class="pb-3 px-2">Tipo</th>
                                    <th class="pb-3 px-2">Estado</th>
                                    <th class="pb-3 px-2 text-right">Fecha</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                                <template x-for="log in logs" :key="log.id">
                                    <tr class="group hover:bg-gray-50/50 dark:hover:bg-gray-900/50 transition-colors">
                                        <td class="py-3 px-2">
                                            <p class="text-xs font-bold text-gray-700 dark:text-gray-200" x-text="log.phone"></p>
                                            <template x-if="log.status === 'failed' && log.error_message">
                                                <p class="text-[9px] text-red-500 font-medium wrap-break-word mt-1 leading-tight"><span class="font-bold">Error:</span> <span x-text="log.error_message"></span></p>
                                            </template>
                                        </td>
                                        <td class="py-3 px-2">
                                            <span class="text-[9px] font-black uppercase px-2 py-0.5 rounded-full bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400" x-text="log.type"></span>
                                        </td>
                                        <td class="py-3 px-2">
                                            <div class="flex items-center gap-1.5">
                                                <span :class="log.status === 'sent' ? 'bg-emerald-500' : 'bg-red-500'" class="h-1.5 w-1.5 rounded-full"></span>
                                                <span class="text-[10px] font-bold uppercase" :class="log.status === 'sent' ? 'text-emerald-600' : 'text-red-600'" x-text="log.status === 'sent' ? 'Enviado' : 'Fallido'"></span>
                                            </div>
                                        </td>
                                        <td class="py-3 px-2 text-right">
                                            <p class="text-[10px] text-gray-400 font-medium" x-text="new Date(log.created_at).toLocaleString()"></p>
                                        </td>
                                    </tr>
                                </template>
                                <template x-if="logs.length === 0">
                                    <tr>
                                        <td colspan="4" class="py-8 text-center text-xs text-gray-400 italic">No hay envíos registrados recientemente.</td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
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
                qrBase64: null,
                lastConnected: '{{ $setting->qr_last_connected_at?->diffForHumans() ?? 'Nunca conectado' }}',
                testPhone: '',
                testMessage: '',
                isSendingTest: false,
                logs: [],
                countdown: 5,
                pairingMode: 'qr',
                pairingPhone: '',
                generatedPairingCode: null,
                isRequestingCode: false,

                get qrStatusLabel() {
                    const labels = {
                        connected: 'Conectado',
                        connecting: 'Conectando...',
                        disconnected: 'Desconectado',
                    };
                    return labels[this.qrStatus] ?? 'Desconocido';
                },

                // Polling cada 5 segundos para actualizar el estado del QR (más rápido para el QR)
                init() {
                    this.fetchQrStatus();
                    this.fetchLogs();
                    
                    // Lógica del contador regresivo
                    setInterval(() => {
                        // Si está conectado o vinculando, pausamos el contador
                        if (this.qrStatus === 'connected' || this.generatedPairingCode) return;

                        if (this.countdown > 1) {
                            this.countdown--;
                        } else {
                            this.countdown = 5;
                            this.fetchQrStatus();
                            this.fetchLogs();
                        }
                    }, 1000);
                },

                async fetchLogs() {
                    try {
                        const res = await fetch('{{ route('whatsapp.logs') }}');
                        this.logs = await res.json();
                    } catch (e) {
                        console.error('Error fetching logs:', e);
                    }
                },

                async fetchQrStatus() {
                    try {
                        const res = await fetch('{{ route('whatsapp.qr-status') }}');
                        const data = await res.json();
                        this.qrStatus = data.status;
                        this.qrBase64 = data.qr_base64;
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
                            body: JSON.stringify({
                                toggle: toggleKey,
                                value: value
                            }),
                        });
                    } catch (e) {
                        console.error('Error al guardar toggle:', e);
                    }
                },

                async sendTest() {
                    if (!this.testPhone) return;
                    this.isSendingTest = true;
                    try {
                        const res = await fetch('{{ route('whatsapp.test-message') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({
                                phone: this.testPhone,
                                message: this.testMessage
                            }),
                        });
                        const data = await res.json();
                        
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Encolado!',
                                text: data.message,
                                timer: 3000,
                                showConfirmButton: false,
                                toast: true,
                                position: 'top-end'
                            });
                            this.testPhone = '';
                            this.testMessage = '';
                            setTimeout(() => this.fetchLogs(), 2000);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message
                            });
                        }
                    } catch (e) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error de Red',
                            text: 'No se pudo conectar con el servidor.'
                        });
                    } finally {
                        this.isSendingTest = false;
                    }
                },

                async logout() {
                    const result = await Swal.fire({
                        title: '¿Cerrar Sesión?',
                        text: "Esto desconectará el bot y tendrás que escanear el QR de nuevo.",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        confirmButtonText: 'Sí, desconectar',
                        cancelButtonText: 'Cancelar'
                    });

                    if (result.isConfirmed) {
                        try {
                            const res = await fetch('{{ route('whatsapp.logout') }}', {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                }
                            });
                            const data = await res.json();
                            if (data.success) {
                                Swal.fire('¡Desconectado!', data.message, 'success');
                                this.qrStatus = 'disconnected';
                                this.qrBase64 = null;
                            } else {
                                Swal.fire('Error', data.message, 'error');
                            }
                        } catch (e) {
                            Swal.fire('Error', 'No se pudo conectar con el servidor.', 'error');
                        }
                    }
                },

                async requestPairingCode() {
                    if (!this.pairingPhone) return;
                    this.isRequestingCode = true;
                    this.generatedPairingCode = null;
                    
                    try {
                        const res = await fetch('{{ route('whatsapp.pairing-code') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({ phone: this.pairingPhone }),
                        });
                        const data = await res.json();
                        
                        if (data.success && data.code) {
                            this.generatedPairingCode = data.code;
                            Swal.fire({
                                icon: 'success',
                                title: 'Código Generado',
                                text: 'Ahora ingrésalo en tu WhatsApp móvil.',
                                timer: 3000,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false
                            });
                        } else {
                            Swal.fire('Error', data.error || 'No se pudo generar el código.', 'error');
                        }
                    } catch (e) {
                        Swal.fire('Error', 'No se pudo conectar con el servidor.', 'error');
                    } finally {
                        this.isRequestingCode = false;
                    }
                },

                async cancelPairing() {
                    try {
                        const response = await axios.post('{{ route('whatsapp.cancel-pairing') }}');
                        
                        if (response.data.success) {
                            this.generatedPairingCode = null;
                            this.pairingPhone = '';
                            Swal.fire({
                                icon: 'info',
                                title: 'Vinculación Cancelada',
                                text: 'Se ha restaurado el modo Código QR.',
                                timer: 2000,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false
                            });
                            this.fetchQrStatus();
                        }
                    } catch (e) {
                        console.error('Error al cancelar:', e);
                        Swal.fire('Error', 'No se pudo cancelar el proceso.', 'error');
                    }
                },
            };
        }
    </script>
@endpush
