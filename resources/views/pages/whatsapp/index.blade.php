@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="crmccModule()">

    {{-- Breadcrumb y Título --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                CRM Conecta WhatsApp (CRMCC)
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 font-medium mt-0.5">
                Plataforma de comunicación multi-sesión, atención con IA y blindaje anti-baneo con Spintax
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span>
                v4.1 Multi-Session
            </span>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm dark:border-emerald-500/30 dark:bg-emerald-500/10">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                <p class="text-xs font-bold text-emerald-900 dark:text-emerald-100 uppercase tracking-tight">
                    {{ session('success') }}
                </p>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-red-200 bg-red-50 p-4 shadow-sm dark:border-red-500/30 dark:bg-red-500/10">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-red-600">error</span>
                <div class="text-xs text-red-800 dark:text-red-200">
                    @foreach ($errors->all() as $error)
                        <p class="font-semibold">{{ $error }}</p>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Navegación por Pestañas --}}
    <div class="border-b border-gray-200 dark:border-gray-800">
        <nav class="-mb-px flex space-x-6 overflow-x-auto" aria-label="Tabs">
            <button type="button" @click="activeTab = 'accounts'"
                :class="activeTab === 'accounts' ? 'border-brand-500 text-brand-500 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 hover:border-gray-300'"
                class="inline-flex items-center gap-2 py-4 px-1 border-b-2 text-sm font-medium tracking-tight transition-all">
                <span class="material-symbols-outlined text-base">perm_phone_msg</span>
                Cuentas & Multi-Sesión
                <span class="px-2 py-0.5 text-[10px] rounded-full font-black bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ $accounts->count() }}
                </span>
            </button>

            <button type="button" @click="activeTab = 'inbox'"
                :class="activeTab === 'inbox' ? 'border-brand-500 text-brand-500 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 hover:border-gray-300'"
                class="inline-flex items-center gap-2 py-4 px-1 border-b-2 text-sm font-medium tracking-tight transition-all">
                <span class="material-symbols-outlined text-base">chat</span>
                Bandeja CRM (Live Chat)
                <template x-if="totalUnreadCount > 0">
                    <span class="px-2 py-0.5 text-[10px] rounded-full font-black bg-red-500 text-white animate-pulse"
                        x-text="totalUnreadCount">
                    </span>
                </template>
            </button>

            <button type="button" @click="activeTab = 'templates'"
                :class="activeTab === 'templates' ? 'border-brand-500 text-brand-500 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 hover:border-gray-300'"
                class="inline-flex items-center gap-2 py-4 px-1 border-b-2 text-sm font-medium tracking-tight transition-all">
                <span class="material-symbols-outlined text-base">shuffle</span>
                Plantillas & Spintax
                <span class="px-2 py-0.5 text-[10px] rounded-full font-black bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ $templates->count() }}
                </span>
            </button>

            <button type="button" @click="activeTab = 'ai'"
                :class="activeTab === 'ai' ? 'border-brand-500 text-brand-500 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 hover:border-gray-300'"
                class="inline-flex items-center gap-2 py-4 px-1 border-b-2 text-sm font-medium tracking-tight transition-all">
                <span class="material-symbols-outlined text-base">smart_toy</span>
                Agente de IA
                @if($aiConfig['enabled'])
                    <span class="px-2 py-0.5 text-[10px] rounded-full font-black bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                        ACTIVO
                    </span>
                @else
                    <span class="px-2 py-0.5 text-[10px] rounded-full font-black bg-gray-100 text-gray-500 dark:bg-gray-800">
                        OFF
                    </span>
                @endif
            </button>

            <button type="button" @click="activeTab = 'settings'"
                :class="activeTab === 'settings' ? 'border-brand-500 text-brand-500 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 hover:border-gray-300'"
                class="inline-flex items-center gap-2 py-4 px-1 border-b-2 text-sm font-medium tracking-tight transition-all">
                <span class="material-symbols-outlined text-base">tune</span>
                Ajustes & API Oficial
            </button>
        </nav>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════════
         PESTAÑA 1: CUENTAS MULTI-SESIÓN
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div x-show="activeTab === 'accounts'" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                    Cuentas y Números Conectados
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                    Gestiona múltiples líneas de WhatsApp para distribuir la carga de mensajes y evitar penalizaciones
                </p>
            </div>
            <button type="button" @click="openNewAccountModal = true"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-xs font-bold text-white uppercase tracking-wider hover:bg-brand-600 transition-all shadow-sm">
                <span class="material-symbols-outlined text-base">add_circle</span>
                Vincular Nueva Línea
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            @foreach ($accounts as $account)
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3 p-5 shadow-sm transition-all hover:shadow-md relative overflow-hidden"
                    x-data="{
                        status: '{{ $account->status }}',
                        phone: '{{ $account->phone_number }}',
                        qr: null,
                        pairingCode: null,
                        polling: null,
                        startPolling() {
                            this.fetchStatus();
                            this.polling = setInterval(() => this.fetchStatus(), 4000);
                        },
                        fetchStatus() {
                            fetch('{{ route('whatsapp.accounts.status', $account) }}')
                                .then(r => r.json())
                                .then(d => {
                                    this.status = d.status || this.status;
                                    this.qr = d.qr || null;
                                    this.pairingCode = d.pairingCode || null;
                                    if (d.phone) this.phone = d.phone;
                                    if (this.status === 'connected') {
                                        this.qr = null;
                                    }
                                });
                        },
                        init() {
                            if (this.status !== 'connected') {
                                this.fetchStatus();
                            }
                        }
                    }">

                    {{-- Indicador de línea default --}}
                    @if ($account->is_default)
                        <div class="absolute top-0 right-0 bg-brand-500 text-white text-[9px] font-black uppercase px-2.5 py-0.5 rounded-bl-xl tracking-widest">
                            Principal
                        </div>
                    @endif

                    <div class="flex items-start justify-between mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center"
                                :class="{
                                    'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400': status === 'connected',
                                    'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400': status === 'connecting',
                                    'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400': status === 'disconnected'
                                }">
                                <span class="material-symbols-outlined text-xl">
                                    {{ $account->type === 'official_meta' ? 'verified' : 'qr_code_scanner' }}
                                </span>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-gray-800 dark:text-white/90">
                                    {{ $account->name }}
                                </h4>
                                <p class="text-xs font-mono text-gray-500 dark:text-gray-400" x-text="phone || 'Sin número asignado'"></p>
                            </div>
                        </div>

                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider capitalize"
                            :class="{
                                'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400': status === 'connected',
                                'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400': status === 'connecting',
                                'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400': status === 'disconnected'
                            }"
                            x-text="status === 'connected' ? 'En Línea' : (status === 'connecting' ? 'Conectando...' : 'Desconectado')">
                        </span>
                    </div>

                    {{-- Cuota de mensajes del día (Anti-Baneo) --}}
                    <div class="space-y-1.5 py-3 border-y border-gray-100 dark:border-gray-800">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-gray-500 dark:text-gray-400 font-medium">Cuota Segura de Hoy:</span>
                            <span class="font-bold text-gray-700 dark:text-gray-300">
                                {{ $account->sent_today }} / {{ $account->daily_limit }} msgs
                            </span>
                        </div>
                        @php $percentage = min(100, round(($account->sent_today / max(1, $account->daily_limit)) * 100)); @endphp
                        <div class="w-full h-1.5 rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                            <div class="h-full bg-brand-500 rounded-full transition-all duration-500" style="width: {{ $percentage }}%"></div>
                        </div>
                    </div>

                    {{-- Acciones de la cuenta --}}
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <template x-if="status !== 'connected'">
                                <button type="button" @click="showQrModal('{{ $account->name }}', '{{ route('whatsapp.accounts.start', $account) }}', '{{ route('whatsapp.accounts.status', $account) }}', '{{ route('whatsapp.accounts.pairing-code', $account) }}')"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300 text-xs font-bold hover:bg-emerald-100 transition-all">
                                    <span class="material-symbols-outlined text-sm">qr_code</span>
                                    Escanear QR
                                </button>
                            </template>

                            <template x-if="status === 'connected'">
                                <button type="button" @click="logoutAccount('{{ route('whatsapp.accounts.logout', $account) }}')"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400 text-xs font-bold hover:bg-red-100 transition-all">
                                    <span class="material-symbols-outlined text-sm">power_settings_new</span>
                                    Desconectar
                                </button>
                            </template>
                        </div>

                        <form action="{{ route('whatsapp.accounts.destroy', $account) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar esta cuenta?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-all">
                                <span class="material-symbols-outlined text-base">delete</span>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════════
         PESTAÑA 2: BANDEJA DE ENTRADA (LIVE CHAT CRM)
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div x-show="activeTab === 'inbox'" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 h-[650px] rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3 overflow-hidden shadow-sm">
            
            {{-- Columna Izquierda: Lista de Conversaciones --}}
            <div class="lg:col-span-4 border-r border-gray-100 dark:border-gray-800 flex flex-col h-full">
                <div class="p-4 border-b border-gray-100 dark:border-gray-800">
                    <input type="text" x-model="searchChat" placeholder="Buscar cliente o teléfono..."
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-700 dark:bg-gray-800 px-3 py-2 text-xs focus:ring-brand-500 focus:border-brand-500 dark:text-white">
                </div>

                <div class="flex-1 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800">
                    <template x-for="chat in filteredChats" :key="chat.id">
                        <div @click="loadChat(chat.id)"
                            :class="selectedChatId === chat.id ? 'bg-brand-50/60 dark:bg-brand-500/10' : 'hover:bg-gray-50 dark:hover:bg-gray-800/40'"
                            class="p-4 cursor-pointer transition-all flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 overflow-hidden">
                                <div class="w-9 h-9 rounded-full bg-brand-100 text-brand-600 dark:bg-brand-500/20 dark:text-brand-400 flex items-center justify-center flex-shrink-0 font-bold text-xs uppercase"
                                    x-text="getInitials(chat)">
                                </div>
                                <div class="truncate">
                                    <div class="flex items-center gap-1.5">
                                        <h5 class="text-xs font-bold text-gray-800 dark:text-white truncate"
                                            x-text="chat.contact_name || (chat.client ? chat.client.name : null) || chat.phone_number">
                                        </h5>
                                        <template x-if="chat.requires_human_attention">
                                            <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-black bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                                Atención Humana
                                            </span>
                                        </template>
                                    </div>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate mt-0.5"
                                        x-text="chat.last_message || 'Sin mensajes recientes'">
                                    </p>
                                </div>
                            </div>

                            <div class="text-right flex-shrink-0">
                                <span class="text-[10px] text-gray-400 font-medium"
                                    x-text="formatRelativeTime(chat.last_message_at)">
                                </span>
                                <template x-if="chat.unread_count > 0">
                                    <span class="block mt-1 px-1.5 py-0.2 text-[9px] font-bold rounded-full bg-brand-500 text-white text-center"
                                        x-text="chat.unread_count">
                                    </span>
                                </template>
                            </div>
                        </div>
                    </template>

                    <div x-show="filteredChats.length === 0" class="p-8 text-center text-xs text-gray-400 font-medium">
                        No hay conversaciones registradas aún.
                    </div>
                </div>
            </div>

            {{-- Columna Derecha: Vista del Chat Interactivo --}}
            <div class="lg:col-span-8 flex flex-col h-full bg-gray-50/50 dark:bg-gray-900/40">
                <template x-if="selectedChat">
                    <div class="flex flex-col h-full">
                        {{-- Cabecera del chat seleccionado --}}
                        <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-gray-800 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-brand-500 text-white flex items-center justify-center text-xs font-bold">
                                    <span class="material-symbols-outlined text-sm">person</span>
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-gray-800 dark:text-white" x-text="selectedChat.contact_name || (selectedChat.client ? selectedChat.client.name : null) || selectedChat.phone_number"></h4>
                                    <p class="text-[10px] text-gray-400" x-text="'+' + selectedChat.phone_number"></p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button" @click="toggleAiForChat()"
                                    :class="selectedChat.ai_enabled ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15' : 'bg-gray-100 text-gray-500'"
                                    class="inline-flex items-center gap-1 px-3 py-1 rounded-lg text-xs font-bold transition-all">
                                    <span class="material-symbols-outlined text-sm">smart_toy</span>
                                    <span x-text="selectedChat.ai_enabled ? 'IA Activa' : 'IA Silenciada'"></span>
                                </button>
                            </div>
                        </div>

                        {{-- Lista de burbujas de mensajes --}}
                        <div class="flex-1 overflow-y-auto p-4 space-y-3" id="chatMessagesContainer">
                            <template x-for="msg in activeMessages" :key="msg.id">
                                <div class="flex flex-col" :class="msg.direction === 'outbound' ? 'items-end' : 'items-start'">
                                    <div class="max-w-[75%] rounded-2xl px-4 py-2.5 shadow-sm text-xs"
                                        :class="msg.direction === 'outbound' 
                                            ? 'bg-brand-500 text-white rounded-br-none' 
                                            : 'bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-200 border border-gray-100 dark:border-gray-700 rounded-bl-none'">
                                        
                                        <p class="whitespace-pre-wrap" x-text="msg.message"></p>
                                    </div>
                                    <div class="flex items-center gap-1.5 mt-1 text-[9px] text-gray-400 px-1">
                                        <span x-text="formatDate(msg.created_at)"></span>
                                        <template x-if="msg.sender_type === 'ai_bot'">
                                            <span class="px-1 rounded bg-purple-100 text-purple-700 dark:bg-purple-900/40 text-[8px] font-bold">IA Bot</span>
                                        </template>
                                        <template x-if="msg.sender_type === 'human_agent'">
                                            <span class="px-1 rounded bg-blue-100 text-blue-700 dark:bg-blue-900/40 text-[8px] font-bold">Asesor</span>
                                        </template>
                                        <template x-if="msg.sender_type === 'system_template'">
                                            <span class="px-1 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 text-[8px] font-bold">Plantilla</span>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- Input para responder como asesor --}}
                        <div class="p-3 bg-white dark:bg-gray-800 border-t border-gray-100 dark:border-gray-800">
                            <form @submit.prevent="sendReply()" class="flex items-center gap-2">
                                <input type="text" x-model="replyText" placeholder="Escribe un mensaje como asesor humano..."
                                    class="flex-1 rounded-xl border border-gray-200 dark:border-gray-700 dark:bg-gray-700 px-4 py-2 text-xs focus:ring-brand-500 focus:border-brand-500 dark:text-white">
                                <button type="submit" :disabled="!replyText.trim() || sendingReply"
                                    class="inline-flex items-center justify-center p-2 rounded-xl bg-brand-500 text-white hover:bg-brand-600 transition-all disabled:opacity-50">
                                    <span class="material-symbols-outlined text-base">send</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </template>

                <template x-if="!selectedChat">
                    <div class="flex flex-col items-center justify-center h-full text-center p-8">
                        <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-gray-600 mb-2">forum</span>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">
                            Selecciona una conversación de la lista
                        </p>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════════
         PESTAÑA 3: PLANTILLAS & SPINTAX ANTI-BANEO
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div x-show="activeTab === 'templates'" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Formulario de Crear Plantilla --}}
            <div class="lg:col-span-5 rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3 p-6 shadow-sm">
                <div class="mb-4 pb-3 border-b border-gray-100 dark:border-gray-800">
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">
                        Crear / Editar Plantilla Spintax
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Usa sintaxis <code class="text-brand-500 font-mono font-bold">{opcion1|opcion2}</code> para generar miles de combinaciones.
                    </p>
                </div>

                <form action="{{ route('whatsapp.templates.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="space-y-1">
                        <label class="block text-xs font-bold uppercase text-gray-500">Título de la Plantilla</label>
                        <input type="text" name="title" required placeholder="Ej: Recordatorio Cobro Suave"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2 text-xs focus:ring-brand-500 dark:text-white">
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-bold uppercase text-gray-500">Categoría</label>
                        <select name="category" required class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2 text-xs focus:ring-brand-500 dark:text-white">
                            <option value="payment_reminder">Recordatorio de Pago / Cobranza</option>
                            <option value="contract">Renovación de Contrato</option>
                            <option value="welcome">Bienvenida / Saludo</option>
                            <option value="marketing">Campaña / Promoción</option>
                            <option value="general">Mensaje General</option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold uppercase text-gray-500">Contenido con Spintax</label>
                            <span class="text-[10px] text-gray-400 font-mono">Variables: {cliente}, {monto}, {fecha}, {placa}</span>
                        </div>
                        <textarea name="content" x-model="sampleSpintax" rows="6" required
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 p-3 text-xs font-mono focus:ring-brand-500 dark:text-white"></textarea>
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <button type="button" @click="testSpintaxPreview()"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 text-xs font-bold transition-all">
                            <span class="material-symbols-outlined text-sm">visibility</span>
                            Probar Variaciones
                        </button>

                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs font-bold text-white uppercase tracking-wider hover:bg-brand-600 transition-all">
                            Guardar Plantilla
                        </button>
                    </div>
                </form>

                {{-- Visualizador de Variaciones en Vivo --}}
                <div x-show="generatedVariants.length > 0" class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-800 space-y-2">
                    <p class="text-[10px] font-black uppercase tracking-wider text-brand-500">
                        Variaciones Únicas Generadas para Anti-Baneo:
                    </p>
                    <div class="space-y-2">
                        <template x-for="(variant, idx) in generatedVariants" :key="idx">
                            <div class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/80 border border-gray-100 dark:border-gray-700 text-[11px] font-mono text-gray-700 dark:text-gray-300">
                                <span class="font-bold text-brand-500" x-text="'#' + (idx + 1) + ': '"></span>
                                <span x-text="variant"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Lista de Plantillas Guardadas --}}
            <div class="lg:col-span-7 space-y-4">
                <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3 p-6 shadow-sm">
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight mb-4">
                        Plantillas Activas en el Sistema
                    </h3>

                    <div class="space-y-3">
                        @forelse ($templates as $tmpl)
                            <div class="p-4 rounded-xl border border-gray-100 dark:border-gray-800 hover:border-gray-200 dark:hover:border-gray-700 transition-all bg-white dark:bg-gray-800/40">
                                <div class="flex items-start justify-between gap-4 mb-2">
                                    <div>
                                        <h4 class="text-xs font-bold text-gray-800 dark:text-white">{{ $tmpl->title }}</h4>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[9px] font-bold bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300 uppercase">
                                            {{ $tmpl->category }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <form action="{{ route('whatsapp.templates.destroy', $tmpl) }}" method="POST" onsubmit="return confirm('¿Eliminar esta plantilla?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1 rounded text-gray-400 hover:text-red-600 transition-all">
                                                <span class="material-symbols-outlined text-base">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <p class="text-xs font-mono text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-900/60 p-2.5 rounded-lg whitespace-pre-wrap">
                                    {{ $tmpl->content }}
                                </p>
                            </div>
                        @empty
                            <div class="p-8 text-center text-xs text-gray-400 font-medium">
                                No hay plantillas configuradas todavía.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════════
         PESTAÑA 4: CONFIGURACIÓN DE IA
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div x-show="activeTab === 'ai'" class="space-y-6">
        <div class="max-w-3xl rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3 p-6 shadow-sm">
            <div class="mb-6 pb-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">
                        Configuración del Agente IA (Chatbot de Atención)
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Responde de forma natural a los clientes que te escriben, evitando respuestas robóticas y bloqueos
                    </p>
                </div>
                <span class="material-symbols-outlined text-2xl text-brand-500">smart_toy</span>
            </div>

            <form action="{{ route('whatsapp.ai-settings.update') }}" method="POST" class="space-y-5">
                @csrf
                
                <div class="flex items-center justify-between p-4 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-100 dark:border-gray-700">
                    <div>
                        <h4 class="text-xs font-bold text-gray-800 dark:text-white uppercase">Activar Agente de IA</h4>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">Si está apagado, el sistema utilizará el Live Chat con operadores humanos o mensajes de bienvenida.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="whatsapp_ai_enabled" value="1" {{ $aiConfig['enabled'] ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-500"></div>
                    </label>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="block text-xs font-bold uppercase text-gray-500">Proveedor de IA</label>
                        <select name="whatsapp_ai_provider" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2.5 text-xs focus:ring-brand-500 dark:text-white">
                            <option value="openai" {{ $aiConfig['provider'] === 'openai' ? 'selected' : '' }}>OpenAI (ChatGPT 4o-mini)</option>
                            <option value="gemini" {{ $aiConfig['provider'] === 'gemini' ? 'selected' : '' }}>Google Gemini (1.5 Flash)</option>
                            <option value="none" {{ $aiConfig['provider'] === 'none' ? 'selected' : '' }}>Ninguno (Solo Humano / Respuestas Estáticas)</option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-bold uppercase text-gray-500">Modelo</label>
                        <input type="text" name="whatsapp_ai_model" value="{{ $aiConfig['model'] }}" placeholder="gpt-4o-mini"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2.5 text-xs focus:ring-brand-500 dark:text-white">
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="block text-xs font-bold uppercase text-gray-500">API Key Secreta</label>
                    <input type="password" name="whatsapp_ai_api_key" value="{{ $aiConfig['api_key'] ? '••••••••••••••••••••••••' : '' }}" placeholder="sk-..."
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2.5 text-xs focus:ring-brand-500 dark:text-white">
                </div>

                <div class="space-y-1">
                    <label class="block text-xs font-bold uppercase text-gray-500">Instrucciones del Sistema (System Prompt)</label>
                    <textarea name="whatsapp_ai_system_prompt" rows="5" placeholder="Define cómo debe responder la IA, tono, precios y horario..."
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 p-3 text-xs focus:ring-brand-500 dark:text-white">{{ $aiConfig['system_prompt'] }}</textarea>
                </div>

                <div class="p-4 rounded-xl bg-blue-50 dark:bg-blue-900/10 border border-blue-100 dark:border-blue-900/30 text-xs text-blue-800 dark:text-blue-300 flex items-start gap-3">
                    <span class="material-symbols-outlined text-lg flex-shrink-0">shield</span>
                    <p>
                        <strong>Blindaje Anti-Baneo Integrado:</strong> El sistema calcula automáticamente un retardo de digitación proporcional al largo de la respuesta (2 a 5 segundos) y detecta bucles para no responder más de 4 mensajes continuos sin atención humana.
                    </p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-5 py-2.5 text-xs font-bold text-white uppercase tracking-wider hover:bg-brand-600 transition-all">
                        Guardar Configuración IA
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════════
         PESTAÑA 5: AJUSTES GLOBALES & API OFICIAL (CANAL B)
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div x-show="activeTab === 'settings'" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Automatizaciones y recordatorios --}}
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3 p-6 shadow-sm space-y-4">
                <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">
                    Automatizaciones Activas
                </h3>
                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    <div class="py-3 flex items-center justify-between">
                        <div>
                            <h5 class="text-xs font-bold text-gray-800 dark:text-white">Recordatorios de Pago</h5>
                            <p class="text-[11px] text-gray-400">Envío automático antes y en fecha de cobro.</p>
                        </div>
                        <input type="checkbox" @change="toggleSetting('toggle_payment_reminders', $event.target.checked)"
                            {{ $setting->toggle_payment_reminders ? 'checked' : '' }} class="rounded text-brand-500 focus:ring-brand-500">
                    </div>

                    <div class="py-3 flex items-center justify-between">
                        <div>
                            <h5 class="text-xs font-bold text-gray-800 dark:text-white">Renovación de Contratos</h5>
                            <p class="text-[11px] text-gray-400">Avisos 15 días antes de vencer contratos anuales.</p>
                        </div>
                        <input type="checkbox" @change="toggleSetting('toggle_contract_reminders', $event.target.checked)"
                            {{ $setting->toggle_contract_reminders ? 'checked' : '' }} class="rounded text-brand-500 focus:ring-brand-500">
                    </div>

                    <div class="py-3 flex items-center justify-between">
                        <div>
                            <h5 class="text-xs font-bold text-gray-800 dark:text-white">Auto-Respuesta de Menú</h5>
                            <p class="text-[11px] text-gray-400">Responde menú inicial si la IA está apagada.</p>
                        </div>
                        <input type="checkbox" @change="toggleSetting('toggle_auto_menu_response', $event.target.checked)"
                            {{ $setting->toggle_auto_menu_response ? 'checked' : '' }} class="rounded text-brand-500 focus:ring-brand-500">
                    </div>
                </div>
            </div>

            {{-- Envío de Prueba Manual --}}
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3 p-6 shadow-sm space-y-4">
                <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight">
                    Envío de Prueba Inmediato
                </h3>
                <form @submit.prevent="sendTest()" class="space-y-3">
                    <div class="space-y-1">
                        <label class="block text-xs font-bold uppercase text-gray-500">Número de Destino</label>
                        <input type="text" x-model="testPhone" placeholder="50499887766" required
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2 text-xs focus:ring-brand-500 dark:text-white">
                    </div>
                    <div class="space-y-1">
                        <label class="block text-xs font-bold uppercase text-gray-500">Mensaje de Prueba</label>
                        <textarea x-model="testMsg" rows="3" placeholder="Mensaje..."
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 p-3 text-xs focus:ring-brand-500 dark:text-white"></textarea>
                    </div>
                    <button type="submit" :disabled="sendingTest"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs font-bold text-white uppercase tracking-wider hover:bg-brand-600 transition-all disabled:opacity-50">
                        <span class="material-symbols-outlined text-sm">send</span>
                        Despachar Prueba
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════════
         MODAL: VINCULAR NUEVA CUENTA
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div x-show="openNewAccountModal" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="flex items-center justify-center min-h-screen p-4 bg-gray-900/60 backdrop-blur-sm">
            <div class="w-full max-w-md rounded-2xl bg-white dark:bg-gray-800 p-6 shadow-xl border border-gray-100 dark:border-gray-700" @click.away="openNewAccountModal = false">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase">Vincular Nueva Cuenta</h3>
                    <button @click="openNewAccountModal = false" class="text-gray-400 hover:text-gray-600">
                        <span class="material-symbols-outlined text-base">close</span>
                    </button>
                </div>

                <form action="{{ route('whatsapp.accounts.store') }}" method="POST" class="mt-4 space-y-4">
                    @csrf
                    <div class="space-y-1">
                        <label class="block text-xs font-bold uppercase text-gray-500">Nombre Identificador</label>
                        <input type="text" name="name" required placeholder="Ej: Cobranzas Línea 2, Soporte GPS"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2 text-xs focus:ring-brand-500 dark:text-white">
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-bold uppercase text-gray-500">Tipo de Conexión</label>
                        <select name="type" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2 text-xs focus:ring-brand-500 dark:text-white">
                            <option value="qr_baileys">WhatsApp Web QR / Pairing Code (Baileys)</option>
                            <option value="official_meta">API Oficial Meta (WhatsApp Cloud)</option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-bold uppercase text-gray-500">Límite Diario Seguro (Anti-Baneo)</label>
                        <input type="number" name="daily_limit" value="100" min="10" max="1000"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2 text-xs focus:ring-brand-500 dark:text-white">
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" name="is_default" value="1" id="is_default_check" class="rounded text-brand-500">
                        <label for="is_default_check" class="text-xs text-gray-700 dark:text-gray-300 font-medium">Línea Principal para envíos de notificaciones</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="openNewAccountModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-gray-500 hover:bg-gray-100 transition-all">Cancelar</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-brand-500 text-xs font-bold text-white uppercase tracking-wider hover:bg-brand-600 transition-all">Crear Cuenta</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════════
         MODAL: ESCANEAR QR / PAIRING CODE
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div x-show="openQrModal" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="flex items-center justify-center min-h-screen p-4 bg-gray-900/60 backdrop-blur-sm">
            <div class="w-full max-w-sm rounded-2xl bg-white dark:bg-gray-800 p-6 shadow-xl border border-gray-100 dark:border-gray-700 text-center" @click.away="closeQrModal()">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700 mb-4">
                    <h3 class="text-xs font-bold text-gray-800 dark:text-white uppercase" x-text="'Vincular: ' + activeQrAccountName"></h3>
                    <button @click="closeQrModal()" class="text-gray-400 hover:text-gray-600">
                        <span class="material-symbols-outlined text-base">close</span>
                    </button>
                </div>

                <div class="flex flex-col items-center justify-center py-4">
                    <template x-if="activeQrImage">
                        <img :src="activeQrImage" alt="QR Code" class="w-64 h-64 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-2 bg-white">
                    </template>

                    <template x-if="!activeQrImage && !activePairingCode">
                        <div class="w-64 h-64 rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-700 flex flex-col items-center justify-center p-4">
                            <span class="material-symbols-outlined text-3xl text-gray-300 animate-spin mb-2">sync</span>
                            <p class="text-xs text-gray-400 font-medium">Generando código QR desde WhatsApp...</p>
                        </div>
                    </template>

                    <template x-if="activePairingCode">
                        <div class="w-64 p-6 rounded-xl bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                            <p class="text-[10px] uppercase font-bold text-gray-400 mb-2">Código de Vinculación:</p>
                            <span class="font-mono text-2xl font-black text-brand-500 tracking-widest" x-text="activePairingCode"></span>
                        </div>
                    </template>
                </div>

                <p class="text-[11px] text-gray-400 mt-2">
                    Abre WhatsApp en tu teléfono > Dispositivos vinculados > Vincular un dispositivo.
                </p>
            </div>
        </div>
    </div>

</div>

<script>
function crmccModule() {
    return {
        activeTab: new URLSearchParams(window.location.search).get('tab') || 'accounts',
        openNewAccountModal: false,
        openQrModal: false,
        activeQrAccountName: '',
        activeQrImage: null,
        activePairingCode: null,
        activeQrInterval: null,

        // Live Chat CRM state
        chatsList: @json($chats),
        searchChat: '',
        selectedChatId: null,
        selectedChat: null,
        activeMessages: [],
        replyText: '',
        sendingReply: false,
        liveChatInterval: null,

        // Computed getters
        get filteredChats() {
            if (!this.searchChat.trim()) return this.chatsList;
            const q = this.searchChat.toLowerCase();
            return this.chatsList.filter(c => {
                const name = (c.contact_name || (c.client && c.client.name) || '').toLowerCase();
                const phone = (c.phone_number || '').toLowerCase();
                return name.includes(q) || phone.includes(q);
            });
        },

        get totalUnreadCount() {
            return this.chatsList.reduce((acc, c) => acc + (parseInt(c.unread_count) || 0), 0);
        },

        init() {
            // Iniciar sondeo en vivo del chat cada 3 segundos
            this.startLiveChatPolling();

            // Si hay conversaciones y ninguna seleccionada, seleccionar la primera
            if (this.chatsList.length > 0 && !this.selectedChatId) {
                this.loadChat(this.chatsList[0].id);
            }
        },

        startLiveChatPolling() {
            this.liveChatInterval = setInterval(() => {
                this.pollChatsList();
            }, 3000);
        },

        pollChatsList() {
            fetch('{{ route('whatsapp.chats.list') }}')
                .then(r => r.json())
                .then(data => {
                    if (Array.isArray(data)) {
                        this.chatsList = data;
                        if (this.selectedChatId) {
                            this.silentRefreshMessages(this.selectedChatId);
                        }
                    }
                })
                .catch(() => {});
        },

        showQrModal(name, startUrl, statusUrl, pairingUrl) {
            this.activeQrAccountName = name;
            this.activeQrImage = null;
            this.activePairingCode = null;
            this.openQrModal = true;

            // Iniciar sesión
            fetch(startUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } })
                .then(r => r.json())
                .then(d => {
                    if (d.qr) this.activeQrImage = d.qr;
                });

            // Polling de QR
            this.activeQrInterval = setInterval(() => {
                fetch(statusUrl)
                    .then(r => r.json())
                    .then(d => {
                        if (d.qr) this.activeQrImage = d.qr;
                        if (d.status === 'connected') {
                            this.closeQrModal();
                            window.location.reload();
                        }
                    });
            }, 3000);
        },

        closeQrModal() {
            this.openQrModal = false;
            if (this.activeQrInterval) {
                clearInterval(this.activeQrInterval);
                this.activeQrInterval = null;
            }
        },

        logoutAccount(logoutUrl) {
            if (!confirm('¿Deseas cerrar sesión en esta línea de WhatsApp?')) return;
            fetch(logoutUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } })
                .then(() => window.location.reload());
        },

        loadChat(chatId) {
            this.selectedChatId = chatId;
            const url = `{{ url('whatsapp/chats') }}/${chatId}/messages`;
            fetch(url)
                .then(r => r.json())
                .then(d => {
                    this.selectedChat = d.chat;
                    this.activeMessages = d.messages || [];
                    const localChat = this.chatsList.find(c => c.id === chatId);
                    if (localChat) localChat.unread_count = 0;
                    this.$nextTick(() => {
                        const el = document.getElementById('chatMessagesContainer');
                        if (el) el.scrollTop = el.scrollHeight;
                    });
                })
                .catch(err => console.error('Error al cargar chat:', err));
        },

        silentRefreshMessages(chatId) {
            if (this.selectedChatId !== chatId) return;
            const url = `{{ url('whatsapp/chats') }}/${chatId}/messages`;
            fetch(url)
                .then(r => r.json())
                .then(d => {
                    if (this.selectedChatId === chatId && d.messages) {
                        const hadDifferentCount = d.messages.length !== this.activeMessages.length;
                        this.selectedChat = d.chat;
                        this.activeMessages = d.messages;
                        if (hadDifferentCount) {
                            this.$nextTick(() => {
                                const el = document.getElementById('chatMessagesContainer');
                                if (el) el.scrollTop = el.scrollHeight;
                            });
                        }
                    }
                })
                .catch(() => {});
        },

        sendReply() {
            if (!this.replyText.trim() || !this.selectedChatId) return;
            this.sendingReply = true;
            const text = this.replyText;
            const url = `{{ url('whatsapp/chats') }}/${this.selectedChatId}/reply`;

            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ message: text })
            })
            .then(r => r.json())
            .then(d => {
                this.replyText = '';
                this.sendingReply = false;
                this.loadChat(this.selectedChatId);
            })
            .catch(() => { this.sendingReply = false; });
        },

        toggleAiForChat() {
            if (!this.selectedChatId) return;
            const url = `{{ url('whatsapp/chats') }}/${this.selectedChatId}/toggle-ai`;
            fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            })
            .then(r => r.json())
            .then(d => {
                if (this.selectedChat) this.selectedChat.ai_enabled = d.ai_enabled;
                const local = this.chatsList.find(c => c.id === this.selectedChatId);
                if (local) local.ai_enabled = d.ai_enabled;
            });
        },

        testSpintaxPreview() {
            fetch('{{ route('whatsapp.templates.preview') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ content: this.sampleSpintax })
            })
            .then(r => r.json())
            .then(d => {
                this.generatedVariants = d.variants || [];
            });
        },

        sendTest() {
            this.sendingTest = true;
            fetch('{{ route('whatsapp.test-message') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ phone: this.testPhone, message: this.testMsg })
            })
            .then(r => r.json())
            .then(d => {
                alert(d.message);
                this.sendingTest = false;
            })
            .catch(() => { this.sendingTest = false; });
        },

        toggleSetting(toggle, value) {
            fetch('{{ route('whatsapp.toggle') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ toggle, value })
            });
        },

        getInitials(chat) {
            const name = chat.contact_name || (chat.client ? chat.client.name : null) || chat.phone_number || 'WA';
            return name.trim().substring(0, 2).toUpperCase();
        },

        formatRelativeTime(isoString) {
            if (!isoString) return '';
            const date = new Date(isoString);
            const now = new Date();
            const diffSec = Math.floor((now - date) / 1000);
            if (diffSec < 60) return 'Ahora';
            if (diffSec < 3600) return `${Math.floor(diffSec / 60)} min`;
            if (diffSec < 86400) return `${Math.floor(diffSec / 3600)} h`;
            return date.toLocaleDateString([], { day: '2-digit', month: '2-digit' });
        },

        formatDate(isoString) {
            if (!isoString) return '';
            const d = new Date(isoString);
            return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }
    };
}
</script>
@endsection
