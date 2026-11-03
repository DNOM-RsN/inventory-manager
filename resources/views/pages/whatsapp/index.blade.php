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
            <button type="button" @click="activeTab = 'inbox'"
                :class="activeTab === 'inbox' ? 'border-brand-600 text-brand-600 dark:border-brand-400 dark:text-brand-400 font-bold' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 hover:border-gray-300 font-semibold'"
                class="inline-flex items-center gap-2 py-4 px-1 border-b-2 text-sm tracking-tight transition-all duration-200 active:scale-[0.98]">
                <span class="material-symbols-outlined text-base">chat</span>
                <span>Bandeja CRM (Live Chat)</span>
                <template x-if="totalUnreadCount > 0">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-red-500 text-white shadow-2xs animate-pulse"
                        x-text="totalUnreadCount">
                    </span>
                </template>
            </button>

            <button type="button" @click="activeTab = 'accounts'"
                :class="activeTab === 'accounts' ? 'border-brand-600 text-brand-600 dark:border-brand-400 dark:text-brand-400 font-bold' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 hover:border-gray-300 font-semibold'"
                class="inline-flex items-center gap-2 py-4 px-1 border-b-2 text-sm tracking-tight transition-all duration-200 active:scale-[0.98]">
                <span class="material-symbols-outlined text-base">perm_phone_msg</span>
                <span>Cuentas & Multi-Sesión</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300">
                    {{ $accounts->count() }}
                </span>
            </button>

            <button type="button" @click="activeTab = 'templates'"
                :class="activeTab === 'templates' ? 'border-brand-600 text-brand-600 dark:border-brand-400 dark:text-brand-400 font-bold' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 hover:border-gray-300 font-semibold'"
                class="inline-flex items-center gap-2 py-4 px-1 border-b-2 text-sm tracking-tight transition-all duration-200 active:scale-[0.98]">
                <span class="material-symbols-outlined text-base">shuffle</span>
                <span>Plantillas & Spintax</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300">
                    {{ $templates->count() }}
                </span>
            </button>

            <button type="button" @click="activeTab = 'followups'"
                :class="activeTab === 'followups' ? 'border-brand-600 text-brand-600 dark:border-brand-400 dark:text-brand-400 font-bold' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 hover:border-gray-300 font-semibold'"
                class="inline-flex items-center gap-2 py-4 px-1 border-b-2 text-sm tracking-tight transition-all duration-200 active:scale-[0.98]">
                <span class="material-symbols-outlined text-base">event_repeat</span>
                <span>Seguimientos CRM</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">
                    {{ $followups->where('status', 'pending')->count() }}
                </span>
            </button>

            <button type="button" @click="activeTab = 'ai'"
                :class="activeTab === 'ai' ? 'border-brand-600 text-brand-600 dark:border-brand-400 dark:text-brand-400 font-bold' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 hover:border-gray-300 font-semibold'"
                class="inline-flex items-center gap-2 py-4 px-1 border-b-2 text-sm tracking-tight transition-all duration-200 active:scale-[0.98]">
                <span class="material-symbols-outlined text-base">smart_toy</span>
                <span>Agente de IA</span>
                @if($aiConfig['enabled'])
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300">
                        ACTIVO
                    </span>
                @else
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-400">
                        OFF
                    </span>
                @endif
            </button>

            <button type="button" @click="activeTab = 'settings'"
                :class="activeTab === 'settings' ? 'border-brand-600 text-brand-600 dark:border-brand-400 dark:text-brand-400 font-bold' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 hover:border-gray-300 font-semibold'"
                class="inline-flex items-center gap-2 py-4 px-1 border-b-2 text-sm tracking-tight transition-all duration-200 active:scale-[0.98]">
                <span class="material-symbols-outlined text-base">tune</span>
                <span>Ajustes & API Oficial</span>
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
                class="inline-flex items-center justify-center font-bold gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-xs text-white uppercase tracking-wider hover:bg-brand-700 shadow-sm transition-all duration-200 active:scale-[0.98]">
                <span class="material-symbols-outlined text-base">add_circle</span>
                <span>Vincular Nueva Línea</span>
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
                        <div class="absolute top-0 right-0 bg-brand-600 text-white text-[9px] font-black uppercase px-2.5 py-0.5 rounded-bl-xl tracking-widest shadow-2xs">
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

                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold capitalize"
                            :class="{
                                'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400': status === 'connected',
                                'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400': status === 'connecting',
                                'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-400': status === 'disconnected'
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
                            <div class="h-full bg-brand-600 rounded-full transition-all duration-500" style="width: {{ $percentage }}%"></div>
                        </div>
                    </div>

                    {{-- Acciones de la cuenta --}}
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <template x-if="status !== 'connected'">
                                <button type="button" @click="showQrModal('{{ $account->name }}', '{{ route('whatsapp.accounts.start', $account) }}', '{{ route('whatsapp.accounts.status', $account) }}', '{{ route('whatsapp.accounts.pairing-code', $account) }}')"
                                    class="inline-flex items-center justify-center font-bold gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30 text-xs transition-all duration-200 active:scale-[0.98]">
                                    <span class="material-symbols-outlined text-base">qr_code</span>
                                    <span>Escanear QR</span>
                                </button>
                            </template>

                            <template x-if="status === 'connected'">
                                <button type="button" @click="logoutAccount('{{ route('whatsapp.accounts.logout', $account) }}')"
                                    class="inline-flex items-center justify-center font-bold gap-1.5 px-3.5 py-2 rounded-xl bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 dark:border-red-500/20 text-xs transition-all duration-200 active:scale-[0.98]">
                                    <span class="material-symbols-outlined text-base">power_settings_new</span>
                                    <span>Desconectar</span>
                                </button>
                            </template>
                        </div>

                        <form action="{{ route('whatsapp.accounts.destroy', $account) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar esta cuenta?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-2 rounded-xl text-gray-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-all duration-200 active:scale-[0.98]" title="Eliminar cuenta">
                                <span class="material-symbols-outlined text-lg">delete</span>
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
        <div class="flex flex-col lg:flex-row h-[760px] rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-[#0c1017] overflow-hidden shadow-sm">
            
            {{-- Columna 1: Lista de Conversaciones --}}
            <div class="w-full lg:w-80 flex-shrink-0 border-r border-gray-100 dark:border-gray-800/80 flex flex-col h-full bg-white dark:bg-[#111827]">
                <div class="p-3.5 border-b border-gray-100 dark:border-gray-800">
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-2.5 text-xs text-gray-400">search</span>
                        <input type="text" x-model="searchChat" placeholder="Buscar cliente o teléfono..."
                            class="w-full pl-8 pr-3 py-1.5 rounded-xl border border-gray-200 dark:border-gray-700 dark:bg-gray-800 text-xs focus:ring-brand-500 focus:border-brand-500 dark:text-white">
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800/60">
                    <template x-for="chat in filteredChats" :key="chat.id">
                        <div @click="loadChat(chat.id)"
                            :class="selectedChatId === chat.id ? 'bg-brand-50/60 dark:bg-brand-500/10' : 'hover:bg-gray-50 dark:hover:bg-gray-800/40'"
                            class="p-3.5 cursor-pointer transition-all flex items-start justify-between gap-3">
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

            {{-- Columna 2: Vista del Chat Interactivo Central (Diseño estilo CRM empresarial) --}}
            <div class="flex-1 flex flex-col h-full min-w-0 bg-gray-50/50 dark:bg-[#0b1019]">
                <template x-if="selectedChat">
                    <div class="flex flex-col h-full">
                        {{-- Cabecera superior del chat --}}
                        <div class="p-3 px-4 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-[#111827] flex items-center justify-between gap-3">
                            {{-- Izquierda: Nombre en negrita mayúscula y estado --}}
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-full bg-orange-600 text-white flex items-center justify-center text-xs font-black shadow-xs flex-shrink-0 uppercase"
                                    x-text="getInitials(selectedChat)">
                                </div>
                                <div class="truncate">
                                    <h4 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-tight truncate"
                                        x-text="selectedChat.contact_name || (selectedChat.client ? selectedChat.client.name : null) || selectedChat.phone_number"></h4>
                                    <div class="flex items-center gap-2 text-[11px] text-gray-400 font-mono">
                                        <span class="inline-block w-2 h-2 rounded-full bg-emerald-500"></span>
                                        <span x-text="'+' + selectedChat.phone_number"></span>
                                        <template x-if="selectedChat.status === 'closed'">
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-gray-100 dark:bg-gray-800 text-gray-500 uppercase">Resuelto</span>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            {{-- Derecha: Asesor, Búsqueda, Alarma, Llamar, Cerrar y Toggle Panel Info --}}
                            <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
                                {{-- Dropdown Asesor Asignado --}}
                                <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-gray-50 dark:bg-gray-800/80 border border-gray-200/80 dark:border-gray-700 text-xs font-semibold text-gray-700 dark:text-gray-300 shadow-2xs">
                                    <div class="w-5 h-5 rounded-full bg-brand-600 text-white text-[10px] font-bold flex items-center justify-center">
                                        {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                                    </div>
                                    <span class="truncate max-w-[110px]">{{ auth()->user()->name ?? 'Asesor' }}</span>
                                </div>

                                {{-- Botón Búsqueda en Chat --}}
                                <button type="button" @click="showSearchInChat = !showSearchInChat"
                                    :class="showSearchInChat ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/20 dark:text-brand-400' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-white dark:hover:bg-white/5'"
                                    class="p-2 rounded-xl transition-all duration-200 active:scale-[0.98]"
                                    title="Buscar en esta conversación">
                                    <span class="material-symbols-outlined text-lg">search</span>
                                </button>

                                {{-- Botón Seguimientos / Alarma --}}
                                <button type="button" @click="openFollowupsDrawer = true"
                                    :class="chatFollowups.filter(f => f.status === 'pending').length > 0 ? 'text-amber-600 bg-amber-50 border border-amber-200/60 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-white dark:hover:bg-white/5'"
                                    class="p-2 rounded-xl transition-all duration-200 active:scale-[0.98] relative"
                                    title="Seguimientos programados">
                                    <span class="material-symbols-outlined text-lg">history_toggle_off</span>
                                    <template x-if="chatFollowups.filter(f => f.status === 'pending').length > 0">
                                        <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                    </template>
                                </button>

                                {{-- Switch IA Activa / Silenciada --}}
                                <button type="button" @click="toggleAiForChat()"
                                    :class="selectedChat.ai_enabled ? 'text-emerald-600 bg-emerald-50 border border-emerald-200/60 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30' : 'text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:text-gray-500 dark:hover:bg-white/5'"
                                    class="p-2 rounded-xl transition-all duration-200 active:scale-[0.98]"
                                    :title="selectedChat.ai_enabled ? 'IA Activa en esta conversación (clic para silenciar)' : 'IA Silenciada en esta conversación (clic para activar)'">
                                    <span class="material-symbols-outlined text-lg">smart_toy</span>
                                </button>

                                {{-- Botón Cerrar / Resolver conversación (idéntico a la imagen) --}}
                                <button type="button" @click="toggleChatStatus()"
                                    :class="selectedChat.status === 'closed' 
                                        ? 'bg-gray-100 text-gray-700 border border-gray-200 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-300 dark:border-white/10 dark:hover:bg-white/15' 
                                        : 'bg-white text-emerald-700 border border-emerald-300 hover:bg-emerald-50 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/30 dark:hover:bg-emerald-500/20'"
                                    class="inline-flex items-center justify-center font-bold gap-1.5 px-3.5 py-1.5 rounded-xl text-xs transition-all duration-200 shadow-2xs active:scale-[0.98]">
                                    <span class="material-symbols-outlined text-base" x-text="selectedChat.status === 'closed' ? 'lock_open' : 'check_circle'"></span>
                                    <span x-text="selectedChat.status === 'closed' ? 'Reabrir' : 'Cerrar'"></span>
                                </button>

                                {{-- Botón Toggle Información de Contacto (Sidebar Derecho) --}}
                                <button type="button" @click="showContactInfo = !showContactInfo"
                                    :class="showContactInfo ? 'bg-brand-50 text-brand-600 border border-brand-200/60 dark:bg-brand-500/20 dark:text-brand-400 dark:border-brand-500/30' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-white dark:hover:bg-white/5'"
                                    class="p-2 rounded-xl transition-all duration-200 active:scale-[0.98]"
                                    title="Información de contacto">
                                    <span class="material-symbols-outlined text-lg">contact_page</span>
                                </button>
                            </div>
                        </div>

                        {{-- Barra de búsqueda interna en mensajes si está activa --}}
                        <div x-show="showSearchInChat" class="p-2 px-4 bg-gray-100 dark:bg-gray-800/90 border-b border-gray-200 dark:border-gray-700 flex items-center gap-2" style="display: none;">
                            <span class="material-symbols-outlined text-sm text-gray-400">search</span>
                            <input type="text" x-model="searchMessageText" placeholder="Filtrar palabras en esta conversación..."
                                class="flex-1 px-3 py-1.5 rounded-xl text-xs bg-white dark:bg-gray-700 border-none dark:text-white focus:ring-2 focus:ring-brand-500">
                            <button type="button" @click="searchMessageText = ''; showSearchInChat = false;" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-gray-500 hover:text-gray-700 hover:bg-gray-200/60 transition-all">Cerrar</button>
                        </div>

                        {{-- Feed de mensajes (Burbuja azul oscura / navy idéntica a la imagen de referencia) --}}
                        <div class="flex-1 overflow-y-auto p-4 space-y-4 bg-gray-50/70 dark:bg-[#0b1019]" id="chatMessagesContainer">
                            <template x-for="(msg, idx) in filteredMessages" :key="msg.id">
                                <div>
                                    {{-- Separador de fecha central tipo pill (idéntico a la imagen) --}}
                                    <template x-if="idx === 0 || shouldShowDateSeparator(msg, filteredMessages[idx - 1])">
                                        <div class="flex justify-center my-3">
                                            <span class="px-3.5 py-1 rounded-full bg-gray-200 dark:bg-[#1a2332] text-gray-600 dark:text-gray-300 text-xs font-semibold border border-gray-300 dark:border-gray-700/60 shadow-2xs"
                                                x-text="formatDatePill(msg.created_at)"></span>
                                        </div>
                                    </template>

                                    <div class="flex flex-col group" :class="msg.direction === 'outbound' ? 'items-end' : 'items-start'">
                                        <div class="flex items-center gap-1.5 max-w-[88%] sm:max-w-[78%]"
                                            :class="msg.direction === 'outbound' ? 'flex-row-reverse' : 'flex-row'">
                                            
                                            {{-- Burbuja de mensaje: navy/slate profundo (#1e2f47) con texto blanco --}}
                                            <div class="rounded-2xl px-4 py-3 shadow-md text-[13.5px] leading-relaxed transition-all"
                                                :class="msg.direction === 'outbound' 
                                                    ? 'bg-[#1e2f47] dark:bg-[#1e2f47] text-white border border-[#2d4263]/70 rounded-br-xs' 
                                                    : 'bg-white dark:bg-[#151f2e] text-gray-800 dark:text-gray-100 border border-gray-200 dark:border-gray-800/80 rounded-bl-xs'">
                                                
                                                <div class="whitespace-pre-wrap font-normal" x-html="formatWhatsAppText(msg.message)"></div>

                                                {{-- Pie de burbuja: Hora y Doble Checkmark Azul idéntico a la referencia --}}
                                                <div class="flex items-center justify-end gap-1.5 mt-2 pt-1.5 border-t text-[11px]"
                                                    :class="msg.direction === 'outbound' ? 'border-white/10 text-gray-300' : 'border-gray-100 dark:border-white/5 text-gray-400'">
                                                    <span x-text="formatDate(msg.created_at)"></span>
                                                    <template x-if="msg.sender_type === 'ai_bot'">
                                                        <span class="px-1.5 py-0.2 rounded bg-purple-100 text-purple-700 dark:bg-purple-900/40 text-[9px] font-bold uppercase">IA Bot</span>
                                                    </template>
                                                    <template x-if="msg.sender_type === 'human_agent'">
                                                        <span class="px-1.5 py-0.2 rounded bg-blue-100 text-blue-700 dark:bg-blue-900/40 text-[9px] font-bold uppercase">Asesor</span>
                                                    </template>
                                                    <template x-if="msg.direction === 'outbound'">
                                                        <span class="material-symbols-outlined text-[16px] text-sky-400 font-bold ml-0.5" title="Entregado">done_all</span>
                                                    </template>
                                                </div>
                                            </div>

                                            {{-- Botones de acción flotantes en hover (Copiar, Responder/Citar) --}}
                                            <div class="opacity-0 group-hover:opacity-100 flex items-center gap-0.5 transition-opacity duration-150 self-end mb-1">
                                                <button type="button" @click="copyToClipboard(msg.message)"
                                                    class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-200 dark:hover:bg-white/10 transition-colors"
                                                    title="Copiar texto">
                                                    <span class="material-symbols-outlined text-sm">content_copy</span>
                                                </button>
                                                <button type="button" @click="setReplyText('"' + msg.message.slice(0, 50) + '..."\n\n')"
                                                    class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-200 dark:hover:bg-white/10 transition-colors"
                                                    title="Citar mensaje">
                                                    <span class="material-symbols-outlined text-sm">reply</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- Barra de Acciones Rápidas (Plantillas, Credenciales, Promociones, Seguimientos) --}}
                        <div class="px-3.5 py-2.5 bg-gray-50/90 dark:bg-[#111827] border-t border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                {{-- Menú de Plantillas y Promociones --}}
                                <div class="relative" x-data="{ openPromoDropdown: false }">
                                    <button type="button" @click="openPromoDropdown = !openPromoDropdown"
                                        class="inline-flex items-center justify-center font-bold gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 text-xs text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 shadow-2xs transition-all duration-200 active:scale-[0.98]">
                                        <span class="material-symbols-outlined text-sm text-brand-600">description</span>
                                        <span>Plantillas</span>
                                        <span class="material-symbols-outlined text-xs">arrow_drop_down</span>
                                    </button>

                                    <div x-show="openPromoDropdown" @click.away="openPromoDropdown = false" x-transition
                                        class="absolute bottom-full mb-1 left-0 w-80 max-h-96 overflow-y-auto rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-xl p-2 z-50 space-y-1" style="display: none;">
                                        <div class="flex items-center gap-1 p-1 text-xs font-bold uppercase text-gray-400 tracking-wider">
                                            <span class="material-symbols-outlined text-xs">local_offer</span>
                                            Promociones Activas
                                        </div>
                                        <template x-for="promo in promotionsList" :key="'p' + promo.id">
                                            <button type="button" @click="insertTemplateText(promo.content); openPromoDropdown = false;"
                                                class="w-full text-left p-2.5 rounded-xl hover:bg-brand-50 dark:hover:bg-brand-500/10 text-xs text-gray-700 dark:text-gray-200 transition-all flex flex-col active:scale-[0.99]">
                                                <span class="font-bold text-brand-600 dark:text-brand-400" x-text="promo.title"></span>
                                                <span class="text-xs text-gray-400 truncate mt-0.5" x-text="promo.content.slice(0, 55) + '...'"></span>
                                            </button>
                                        </template>
                                        <div x-show="promotionsList.length === 0" class="p-3 text-center text-xs text-gray-400">
                                            No hay promociones registradas aún.
                                        </div>

                                        <div class="flex items-center gap-1 p-1 pt-2 mt-1 border-t border-gray-100 dark:border-gray-700 text-xs font-bold uppercase text-gray-400 tracking-wider">
                                            <span class="material-symbols-outlined text-xs">article</span>
                                            Plantillas Generales
                                        </div>
                                        <template x-for="tmpl in generalTemplates" :key="'t' + tmpl.id">
                                            <button type="button" @click="useTemplate(tmpl); openPromoDropdown = false;"
                                                class="w-full text-left p-2.5 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700/60 text-xs text-gray-700 dark:text-gray-200 transition-all flex flex-col active:scale-[0.99]">
                                                <span class="font-bold text-gray-800 dark:text-white" x-text="tmpl.title"></span>
                                                <span class="text-xs text-gray-400 truncate mt-0.5" x-text="tmpl.content.slice(0, 55) + '...'"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                {{-- Botón de Credenciales de Plataforma GPS --}}
                                <button type="button" @click="openCredentialsModalForChat()"
                                    title="Completar y enviar credenciales de acceso a la plataforma GPS"
                                    class="inline-flex items-center justify-center font-bold gap-1.5 px-3 py-1.5 rounded-xl bg-gray-900 text-white dark:bg-white dark:text-gray-900 text-xs shadow-2xs hover:bg-gray-800 dark:hover:bg-gray-100 transition-all duration-200 active:scale-[0.98]">
                                    <span class="material-symbols-outlined text-sm">key</span>
                                    <span>Enviar Credenciales</span>
                                </button>

                                {{-- Botones Rápidos 1-Clic de Promociones --}}
                                <button type="button" @click="insertQuickPromo('anual')"
                                    class="inline-flex items-center justify-center font-bold gap-1.5 px-3 py-1.5 rounded-xl bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300 text-xs border border-brand-200 dark:border-brand-500/30 hover:bg-brand-100 dark:hover:bg-brand-500/25 shadow-2xs transition-all duration-200 active:scale-[0.98]">
                                    <span class="material-symbols-outlined text-sm">sell</span>
                                    <span>GPS Anual (-20%)</span>
                                </button>

                                <button type="button" @click="insertQuickPromo('2x1')"
                                    class="inline-flex items-center justify-center font-bold gap-1.5 px-3 py-1.5 rounded-xl bg-purple-50 text-purple-700 dark:bg-purple-500/15 dark:text-purple-300 text-xs border border-purple-200 dark:border-purple-500/30 hover:bg-purple-100 dark:hover:bg-purple-500/25 shadow-2xs transition-all duration-200 active:scale-[0.98]">
                                    <span class="material-symbols-outlined text-sm">directions_car</span>
                                    <span>Promo 2x1</span>
                                </button>

                                <button type="button" @click="insertQuickPromo('demo')"
                                    class="inline-flex items-center justify-center font-bold gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300 text-xs border border-emerald-200 dark:border-emerald-500/30 hover:bg-emerald-100 dark:hover:bg-emerald-500/25 shadow-2xs transition-all duration-200 active:scale-[0.98]">
                                    <span class="material-symbols-outlined text-sm">location_on</span>
                                    <span>Demo en Vivo</span>
                                </button>
                            </div>

                            {{-- Botones de Seguimiento CRM --}}
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="triggerQuickDoubleFollowup()"
                                    title="Programa 2 interacciones automáticas para un prospecto interesado (Paso 1 en 24h y Paso 2 en 48h)"
                                    class="inline-flex items-center justify-center font-bold gap-1.5 px-3 py-1.5 rounded-xl bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300 text-xs border border-amber-200 dark:border-amber-800/40 hover:bg-amber-100 dark:hover:bg-amber-500/25 shadow-2xs transition-all duration-200 active:scale-[0.98]">
                                    <span class="material-symbols-outlined text-sm">schedule_send</span>
                                    <span>2x Seguimiento (24h/48h)</span>
                                </button>

                                <button type="button" @click="openNewFollowupModal()"
                                    title="Programar recordatorio o interacción personalizada"
                                    class="inline-flex items-center justify-center font-bold gap-1.5 px-3 py-1.5 rounded-xl bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300 text-xs border border-gray-200 dark:border-white/10 hover:bg-gray-200 dark:hover:bg-white/15 shadow-2xs transition-all duration-200 active:scale-[0.98]">
                                    <span class="material-symbols-outlined text-sm">alarm_add</span>
                                    <span>Programar</span>
                                </button>
                            </div>
                        </div>

                        {{-- Input para responder como asesor (Enter envía, Shift+Enter agrega una línea) --}}
                        <div class="p-3.5 bg-white dark:bg-[#111827] border-t border-gray-100 dark:border-gray-800">
                            <form @submit.prevent="sendReply()" class="flex items-end gap-2.5">
                                <textarea x-model="replyText" x-ref="replyBox" rows="1"
                                    @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); sendReply(); }"
                                    @input="onTypingReply()"
                                    placeholder="Escribe un mensaje o inserta una plantilla... (Shift+Enter para nueva línea)"
                                    class="flex-1 resize-none max-h-48 rounded-xl border border-gray-200 dark:border-gray-700 dark:bg-gray-800 px-4 py-2.5 text-xs font-medium focus:ring-2 focus:ring-brand-500 focus:border-brand-500 dark:text-white leading-relaxed"></textarea>
                                <button type="submit" :disabled="!replyText.trim() || sendingReply"
                                    class="inline-flex items-center justify-center font-bold p-2.5 rounded-xl bg-brand-600 text-white hover:bg-brand-700 shadow-sm transition-all duration-200 active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed disabled:active:scale-100"
                                    title="Enviar mensaje (Enter)">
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

            {{-- Columna 3: Información de Contacto (Sidebar Derecho idéntico a la imagen) --}}
            <div x-show="showContactInfo"
                class="w-full lg:w-80 flex-shrink-0 border-l border-gray-100 dark:border-gray-800/80 flex flex-col h-full bg-white dark:bg-[#151b26] overflow-y-auto">
                <template x-if="selectedChat">
                    <div class="flex flex-col h-full">
                        {{-- Cabecera del Panel --}}
                        <div class="p-3.5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                            <div class="flex items-center gap-2 text-xs font-bold text-gray-700 dark:text-gray-200">
                                <span class="material-symbols-outlined text-base text-gray-400">contact_page</span>
                                <span>Información de contacto</span>
                            </div>
                            <button type="button" @click="showContactInfo = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                                <span class="material-symbols-outlined text-base">close</span>
                            </button>
                        </div>

                        {{-- Ficha resumida del contacto con Avatar Naranja (idéntico a la imagen) --}}
                        <div class="p-5 border-b border-gray-100 dark:border-gray-800 text-center flex flex-col items-center">
                            {{-- Avatar redondo durazno/naranja como en la foto --}}
                            <div class="w-16 h-16 rounded-full bg-[#f97316] text-white flex items-center justify-center text-xl font-black shadow-md uppercase mb-3"
                                x-text="getInitials(selectedChat)">
                            </div>
                            <h4 class="text-sm sm:text-base font-black text-gray-900 dark:text-white uppercase tracking-tight"
                                x-text="selectedChat.contact_name || (selectedChat.client ? selectedChat.client.name : null) || selectedChat.phone_number"></h4>
                            <p class="text-xs text-gray-400 font-mono mt-0.5"
                                x-text="'ID: ' + (selectedChat.client ? (selectedChat.client.tax_id || selectedChat.client.id) : selectedChat.phone_number) + ' HN'"></p>

                            {{-- Canales activos (Messenger, WhatsApp idéntico a la imagen) --}}
                            <div class="flex items-center justify-between w-full mt-4 pt-3 border-t border-gray-100 dark:border-gray-800/80 text-xs">
                                <div class="flex items-center gap-1.5">
                                    {{-- Icono Messenger (Azul) --}}
                                    <div class="w-6 h-6 rounded-full bg-[#0084FF] text-white flex items-center justify-center text-xs shadow-xs" title="Messenger">
                                        <span class="material-symbols-outlined text-[15px]">chat_bubble</span>
                                    </div>
                                    {{-- Icono WhatsApp (Verde Oficial) --}}
                                    <div class="w-6 h-6 rounded-full bg-[#25D366] text-white flex items-center justify-center text-xs shadow-xs" title="WhatsApp">
                                        <span class="material-symbols-outlined text-[15px]">phone_in_talk</span>
                                    </div>
                                </div>
                                <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Canales</span>
                            </div>
                        </div>

                        {{-- Sección: Campos de contacto --}}
                        <div class="p-4 space-y-4 flex-1">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase text-gray-400 tracking-wider">Campos de contacto</span>
                                <button type="button" @click="selectedChat.client ? openEditClientModal() : openRegisterClientModal()"
                                    class="text-xs font-bold text-sky-400 hover:text-sky-300 hover:underline transition-colors">
                                    Gestionar
                                </button>
                            </div>

                            {{-- Campo: Número de teléfono con info icon --}}
                            <div class="space-y-1">
                                <div class="flex items-center gap-1 text-xs text-gray-500 dark:text-gray-400 font-medium">
                                    <span>Número de teléfono</span>
                                    <span class="material-symbols-outlined text-[13px] text-gray-400">info</span>
                                </div>
                                <div class="flex items-center gap-2 font-mono text-xs text-gray-800 dark:text-gray-200">
                                    <div class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-lg bg-gray-100 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-[10px] font-bold text-gray-600 dark:text-gray-300">
                                        <span>HN</span>
                                        <span class="material-symbols-outlined text-xs">expand_more</span>
                                    </div>
                                    <span class="font-bold tracking-tight" x-text="'+' + selectedChat.phone_number"></span>
                                </div>
                            </div>

                            {{-- Campo: NOTA DE CLIENTE --}}
                            <div class="space-y-1.5 pt-2 border-t border-gray-100 dark:border-gray-800/80">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">NOTA DE CLIENTE</span>
                                    <template x-if="selectedChat.client && !editingSidebarNote">
                                        <button type="button" @click="startEditSidebarNote()" class="text-xs font-bold text-sky-400 hover:text-sky-300 hover:underline transition-colors">
                                            Editar
                                        </button>
                                    </template>
                                </div>

                                {{-- Vista de nota existente o botón de añadir --}}
                                <template x-if="!editingSidebarNote">
                                    <div>
                                        <template x-if="selectedChat.client && selectedChat.client.notes">
                                            <p class="text-xs p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-100 dark:border-gray-700/60 text-gray-700 dark:text-gray-300 whitespace-pre-wrap font-sans"
                                                x-text="selectedChat.client.notes"></p>
                                        </template>
                                        <template x-if="!selectedChat.client || !selectedChat.client.notes">
                                            <button type="button" @click="startEditSidebarNote()"
                                                class="w-full text-left py-1 text-xs font-medium text-gray-400 hover:text-sky-400 transition-colors">
                                                Añadir NOTA DE CLIENTE
                                            </button>
                                        </template>
                                    </div>
                                </template>

                                {{-- Formulario de edición rápida de nota --}}
                                <template x-if="editingSidebarNote">
                                    <div class="space-y-2">
                                        <textarea x-model="sidebarNoteText" rows="3" placeholder="Escribe notas sobre los acuerdos, paquetes o pagos del cliente..."
                                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-800 p-2.5 text-xs focus:ring-2 focus:ring-brand-500 dark:text-white"></textarea>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="editingSidebarNote = false" class="px-3 py-1.5 rounded-xl text-xs font-semibold text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5 transition-all duration-200 active:scale-[0.98]">Cancelar</button>
                                            <button type="button" @click="saveSidebarNote()" :disabled="savingSidebarNote"
                                                class="inline-flex items-center justify-center font-bold px-3.5 py-1.5 rounded-xl bg-brand-600 text-white text-xs hover:bg-brand-700 shadow-sm transition-all duration-200 active:scale-[0.98] disabled:opacity-50">
                                                <span x-text="savingSidebarNote ? 'Guardando...' : 'Guardar'"></span>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            {{-- Campo: País con info icon --}}
                            <div class="space-y-1 pt-2 border-t border-gray-100 dark:border-gray-800/80">
                                <div class="flex items-center gap-1 text-xs text-gray-500 dark:text-gray-400 font-medium">
                                    <span>País</span>
                                    <span class="material-symbols-outlined text-[13px] text-gray-400">info</span>
                                </div>
                                <div class="text-xs text-gray-800 dark:text-gray-200 font-bold"
                                    x-text="(selectedChat.client && selectedChat.client.address) ? selectedChat.client.address : 'HN Honduras'">
                                </div>
                            </div>

                            {{-- Campos de contacto ocultos (plegable idéntico a la imagen) --}}
                            <div class="pt-2 border-t border-gray-100 dark:border-gray-800/80 space-y-3" x-data="{ openExtraFields: false }">
                                <button type="button" @click="openExtraFields = !openExtraFields"
                                    class="w-full flex items-center justify-between text-xs font-bold uppercase text-gray-400 tracking-wider hover:text-gray-300 transition-colors">
                                    <span>Campos de contacto ocultos</span>
                                    <span class="material-symbols-outlined text-sm transition-transform" :class="openExtraFields ? 'rotate-180' : ''">expand_more</span>
                                </button>

                                <div x-show="openExtraFields" class="space-y-2.5 text-xs">
                                    {{-- Estado CRM --}}
                                    <div>
                                        <span class="block text-[11px] text-gray-400 font-bold uppercase mb-1">Estado en Embudo</span>
                                        <template x-if="selectedChat.client">
                                            <select @change="updateCrmStatus($event.target.value)" :value="selectedChat.client.crm_status"
                                                class="w-full rounded-xl border border-gray-200 dark:border-gray-700 dark:bg-gray-800 text-xs py-1.5 px-2 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-brand-500">
                                                <option value="prospecto">Prospecto</option>
                                                <option value="promesa_pago">Promesa de Pago</option>
                                                <option value="pago_pendiente">Pago Pendiente</option>
                                                <option value="comprobante_recibido">Comprobante Recibido</option>
                                                <option value="proceso_creacion">En Creación</option>
                                                <option value="entregado">Entregado / Activo</option>
                                                <option value="seguimiento_postventa">Post-Venta</option>
                                                <option value="no_interesado">No Interesado</option>
                                            </select>
                                        </template>
                                        <template x-if="!selectedChat.client">
                                            <div class="flex items-center justify-between p-2 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700">
                                                <span class="text-gray-400 text-xs">No registrado</span>
                                                <button type="button" @click="openRegisterClientModal()" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 dark:text-emerald-400 hover:underline transition-colors">+ Registrar</button>
                                            </div>
                                        </template>
                                    </div>

                                    {{-- Tipo de Cliente --}}
                                    <template x-if="selectedChat.client">
                                        <div class="flex items-center justify-between">
                                            <span class="text-gray-400">Tipo:</span>
                                            <span class="font-bold text-gray-700 dark:text-gray-300 capitalize"
                                                x-text="selectedChat.client.client_type"></span>
                                        </div>
                                    </template>

                                    {{-- RTN / DNI --}}
                                    <template x-if="selectedChat.client && selectedChat.client.tax_id">
                                        <div class="flex items-center justify-between">
                                            <span class="text-gray-400">RTN / DNI:</span>
                                            <span class="font-mono text-gray-700 dark:text-gray-300" x-text="selectedChat.client.tax_id"></span>
                                        </div>
                                    </template>

                                    {{-- Email --}}
                                    <template x-if="selectedChat.client && selectedChat.client.email">
                                        <div class="flex items-center justify-between truncate">
                                            <span class="text-gray-400">Correo:</span>
                                            <span class="text-gray-700 dark:text-gray-300 truncate max-w-[150px]" x-text="selectedChat.client.email"></span>
                                        </div>
                                    </template>

                                    {{-- Credenciales GPS si existen --}}
                                    <template x-if="selectedChat.client && selectedChat.client.platform_username">
                                        <div class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-100 dark:border-gray-700 space-y-1">
                                            <div class="flex items-center justify-between">
                                                <span class="text-[11px] font-bold uppercase text-gray-400">Credenciales GPS</span>
                                                <button type="button" @click="openCredentialsModalForChat()" class="text-xs font-bold text-brand-600 hover:text-brand-700 dark:text-brand-400 hover:underline transition-colors">Enviar</button>
                                            </div>
                                            <div class="flex justify-between text-[11px]">
                                                <span class="text-gray-400">Usuario:</span>
                                                <span class="font-mono font-bold text-gray-700 dark:text-gray-200" x-text="selectedChat.client.platform_username"></span>
                                            </div>
                                            <div class="flex justify-between text-[11px]">
                                                <span class="text-gray-400">Contraseña:</span>
                                                <span class="font-mono text-gray-700 dark:text-gray-200" x-text="selectedChat.client.platform_password ? '••••••••' : 'No asignada'"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <template x-if="!selectedChat">
                    <div class="flex flex-col items-center justify-center h-full text-center p-6 text-gray-400">
                        <span class="material-symbols-outlined text-3xl mb-2 text-gray-300 dark:text-gray-600">contact_page</span>
                        <p class="text-xs font-bold uppercase tracking-wider">Sin contacto</p>
                        <p class="text-[11px] text-gray-400 mt-1">Selecciona una conversación</p>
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
                            class="inline-flex items-center justify-center font-bold gap-1.5 px-4 py-2 rounded-xl bg-white text-gray-700 border border-gray-300 shadow-2xs hover:bg-gray-50 dark:bg-white/5 dark:text-white/90 dark:border-white/10 dark:hover:bg-white/10 text-xs transition-all duration-200 active:scale-[0.98]">
                            <span class="material-symbols-outlined text-sm">visibility</span>
                            <span>Probar Variaciones</span>
                        </button>

                        <button type="submit"
                            class="inline-flex items-center justify-center font-bold gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-xs text-white uppercase tracking-wider hover:bg-brand-700 shadow-sm transition-all duration-200 active:scale-[0.98]">
                            <span>Guardar Plantilla</span>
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
         PESTAÑA: SEGUIMIENTOS CRM (INTERACCIONES & PROSPECTOS INTERESADOS)
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div x-show="activeTab === 'followups'" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-gray-800 dark:text-white/90">
                    Seguimientos CRM & Secuencias de Doble Interacción
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                    Gestiona interacciones automáticas para prospectos interesados (Paso 1: 24h, Paso 2: 48h) y recordatorios comerciales
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="activeTab = 'inbox'"
                    class="inline-flex items-center justify-center font-bold gap-1.5 px-4 py-2 rounded-xl bg-brand-50 text-brand-700 border border-brand-200 dark:bg-brand-500/15 dark:text-brand-300 dark:border-brand-500/30 text-xs hover:bg-brand-100 shadow-2xs transition-all duration-200 active:scale-[0.98]">
                    <span class="material-symbols-outlined text-sm">chat</span>
                    <span>Ir a Bandeja Live Chat</span>
                </button>
            </div>
        </div>

        {{-- Tarjetas KPI de Seguimientos --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-4 rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-wider text-gray-400">Pendientes</span>
                    <h4 class="text-2xl font-black text-amber-500 mt-0.5">{{ $followups->where('status', 'pending')->count() }}</h4>
                    <p class="text-[10px] text-gray-400 mt-1">Por despachar automáticamente</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400 flex items-center justify-center">
                    <span class="material-symbols-outlined">schedule</span>
                </div>
            </div>

            <div class="p-4 rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-wider text-gray-400">Enviados</span>
                    <h4 class="text-2xl font-black text-emerald-500 mt-0.5">{{ $followups->where('status', 'sent')->count() }}</h4>
                    <p class="text-[10px] text-gray-400 mt-1">Interacciones completadas</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400 flex items-center justify-center">
                    <span class="material-symbols-outlined">check_circle</span>
                </div>
            </div>

            <div class="p-4 rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-wider text-gray-400">Cancelados / Resp.</span>
                    <h4 class="text-2xl font-black text-gray-500 mt-0.5">{{ $followups->where('status', 'cancelled')->count() }}</h4>
                    <p class="text-[10px] text-gray-400 mt-1">Evitó spam al responder el cliente</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400 flex items-center justify-center">
                    <span class="material-symbols-outlined">cancel</span>
                </div>
            </div>

            <div class="p-4 rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-wider text-gray-400">Total Programados</span>
                    <h4 class="text-2xl font-black text-brand-500 mt-0.5">{{ $followups->count() }}</h4>
                    <p class="text-[10px] text-gray-400 mt-1">Secuencias registradas</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400 flex items-center justify-center">
                    <span class="material-symbols-outlined">event_repeat</span>
                </div>
            </div>
        </div>

        {{-- Tabla de Seguimientos --}}
        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3 overflow-hidden shadow-sm">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                <h4 class="text-xs font-bold text-gray-800 dark:text-white uppercase tracking-wider">
                    Cronograma de Seguimientos Recientes
                </h4>
                <span class="text-[10px] text-gray-400 font-mono">Motor de Despacho: Cada 1 min por cron</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-900/40 text-[10px] font-black uppercase tracking-wider text-gray-400">
                            <th class="p-3.5">Cliente / Chat</th>
                            <th class="p-3.5">Secuencia</th>
                            <th class="p-3.5">Mensaje Programado</th>
                            <th class="p-3.5">Fecha y Hora</th>
                            <th class="p-3.5">Despacho</th>
                            <th class="p-3.5">Estado</th>
                            <th class="p-3.5 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-700 dark:text-gray-300">
                        @forelse ($followups as $followup)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/40 transition-all">
                                <td class="p-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-7 h-7 rounded-full bg-brand-100 text-brand-600 dark:bg-brand-500/20 dark:text-brand-300 flex items-center justify-center text-[10px] font-bold">
                                            {{ strtoupper(substr($followup->client?->name ?? $followup->chat?->contact_name ?? 'C', 0, 2)) }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-gray-800 dark:text-white">
                                                {{ $followup->client?->name ?? $followup->chat?->contact_name ?? 'Sin nombre' }}
                                            </div>
                                            <div class="text-[10px] text-gray-400 font-mono">
                                                +{{ $followup->chat?->phone_number }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-3.5">
                                    @if($followup->step_number === 1)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                                            Paso 1 (24h)
                                        </span>
                                    @elseif($followup->step_number === 2)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 dark:bg-purple-500/15 dark:text-purple-300">
                                            Paso 2 (48h)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                                            Paso {{ $followup->step_number }}
                                        </span>
                                    @endif
                                </td>
                                <td class="p-3.5 max-w-xs">
                                    <p class="truncate font-mono text-[11px] text-gray-600 dark:text-gray-400" title="{{ $followup->message }}">
                                        {{ $followup->message }}
                                    </p>
                                </td>
                                <td class="p-3.5 whitespace-nowrap">
                                    <div class="font-medium text-gray-800 dark:text-white">
                                        {{ $followup->scheduled_at->format('d/m/Y H:i') }}
                                    </div>
                                    <div class="text-[10px] text-gray-400">
                                        {{ $followup->scheduled_at->diffForHumans() }}
                                    </div>
                                </td>
                                <td class="p-3.5">
                                    @if($followup->is_automated)
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 dark:text-emerald-400">
                                            <span class="material-symbols-outlined text-xs">smart_toy</span>
                                            Automático
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-gray-500">
                                            <span class="material-symbols-outlined text-xs">person</span>
                                            Manual
                                        </span>
                                    @endif
                                </td>
                                <td class="p-3.5">
                                    @if($followup->status === 'pending')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-amber-50 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                            <span class="material-symbols-outlined text-[11px] mr-0.5">schedule</span> Pendiente
                                        </span>
                                    @elseif($followup->status === 'sent')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                            <span class="material-symbols-outlined text-[11px] mr-0.5">check_circle</span> Enviado
                                        </span>
                                    @elseif($followup->status === 'cancelled')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400">
                                            <span class="material-symbols-outlined text-[11px] mr-0.5">cancel</span> Cancelado
                                        </span>
                                    @endif
                                </td>
                                <td class="p-3.5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($followup->status === 'pending')
                                            <button type="button" @click="sendFollowupNow({{ $followup->id }})"
                                                title="Enviar ahora mismo este mensaje"
                                                class="inline-flex items-center justify-center font-bold px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30 text-xs transition-all duration-200 active:scale-[0.98]">
                                                Enviar Ya
                                            </button>
                                            <button type="button" @click="cancelFollowup({{ $followup->id }})"
                                                title="Cancelar seguimiento"
                                                class="inline-flex items-center justify-center font-bold px-2.5 py-1 rounded-lg bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 dark:border-red-500/20 text-xs transition-all duration-200 active:scale-[0.98]">
                                                Cancelar
                                            </button>
                                        @endif
                                        @if($followup->whatsapp_chat_id)
                                            <button type="button" @click="activeTab = 'inbox'; loadChat({{ $followup->whatsapp_chat_id }})"
                                                title="Abrir chat en Live Chat"
                                                class="p-1.5 rounded-lg text-gray-400 hover:text-brand-600 hover:bg-brand-50 dark:hover:bg-brand-500/10 transition-all duration-200 active:scale-[0.98]">
                                                <span class="material-symbols-outlined text-base">chat</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-8 text-center text-xs text-gray-400">
                                    No hay seguimientos registrados todavía. Programa una secuencia desde el Live Chat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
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

            <form action="{{ route('whatsapp.ai-settings.update') }}" method="POST" class="space-y-5"
                x-data="{ 
                    provider: '{{ $aiConfig['provider'] }}',
                    updateModelPlaceholder() {
                        const m = this.$refs.modelInput;
                        if (!m) return;
                        if (this.provider === 'ollama' && (!m.value || m.value === 'gpt-4o-mini' || m.value === 'gemini-1.5-flash' || m.value.includes('deepseek') || m.value.includes('zai-org'))) {
                            m.value = 'llama3.2:3b';
                        } else if (this.provider === 'joingonka' && (!m.value || m.value === 'gpt-4o-mini' || m.value === 'llama3.2:3b' || m.value === 'gemini-1.5-flash' || m.value.includes('deepseek'))) {
                            m.value = 'zai-org/GLM-5.3-Flash';
                        } else if (this.provider === 'openrouter' && (!m.value || m.value === 'gpt-4o-mini' || m.value === 'llama3.2:3b' || m.value === 'gemini-1.5-flash' || m.value.includes('zai-org'))) {
                            m.value = 'deepseek/deepseek-chat';
                        } else if (this.provider === 'openai' && (!m.value || m.value === 'llama3.2:3b' || m.value.includes('deepseek') || m.value.includes('zai-org'))) {
                            m.value = 'gpt-4o-mini';
                        } else if (this.provider === 'gemini' && (!m.value || m.value === 'llama3.2:3b' || m.value.includes('deepseek') || m.value.includes('zai-org'))) {
                            m.value = 'gemini-1.5-flash';
                        }
                    }
                }">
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
                        <select name="whatsapp_ai_provider" x-model="provider" @change="updateModelPlaceholder()" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2.5 text-xs focus:ring-brand-500 dark:text-white">
                            <option value="joingonka" {{ $aiConfig['provider'] === 'joingonka' ? 'selected' : '' }}>JoinGonka Gateway (gate.joingonka.ai)</option>
                            <option value="openrouter" {{ $aiConfig['provider'] === 'openrouter' ? 'selected' : '' }}>OpenRouter (DeepSeek, Llama 3, Claude, GPT-4)</option>
                            <option value="ollama" {{ $aiConfig['provider'] === 'ollama' ? 'selected' : '' }}>Ollama (Local / Gratuito sin costo de API)</option>
                            <option value="openai" {{ $aiConfig['provider'] === 'openai' ? 'selected' : '' }}>OpenAI (ChatGPT 4o-mini)</option>
                            <option value="gemini" {{ $aiConfig['provider'] === 'gemini' ? 'selected' : '' }}>Google Gemini (1.5 Flash)</option>
                            <option value="none" {{ $aiConfig['provider'] === 'none' ? 'selected' : '' }}>Ninguno (Solo Humano / Respuestas Estáticas)</option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-bold uppercase text-gray-500">Modelo</label>
                        <input type="text" name="whatsapp_ai_model" x-ref="modelInput" value="{{ $aiConfig['model'] }}" placeholder="zai-org/GLM-5.3-Flash, deepseek/deepseek-chat o llama3.2:3b"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2.5 text-xs focus:ring-brand-500 dark:text-white font-mono">
                    </div>
                </div>

                <div x-show="provider === 'ollama'" class="space-y-1">
                    <label class="block text-xs font-bold uppercase text-gray-500">URL del Servidor Ollama Local</label>
                    <input type="text" name="whatsapp_ai_ollama_url" value="{{ $aiConfig['ollama_url'] ?? 'http://127.0.0.1:11434' }}" placeholder="http://127.0.0.1:11434"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2.5 text-xs focus:ring-brand-500 dark:text-white font-mono">
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Ollama detectado en el puerto 11434. Modelos disponibles en tu equipo: <code class="font-bold text-brand-600 dark:text-brand-400">llama3.2:3b</code>, <code class="font-bold text-brand-600 dark:text-brand-400">qwen2.5-coder:3b</code>.
                    </p>
                </div>

                <div x-show="provider !== 'ollama' && provider !== 'none'" class="space-y-1">
                    <label class="block text-xs font-bold uppercase text-gray-500">API Key Secreta</label>
                    <input type="password" name="whatsapp_ai_api_key" value="{{ $aiConfig['api_key'] ? '••••••••••••••••••••••••' : '' }}" placeholder="gnk-... o sk-..."
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-4 py-2.5 text-xs focus:ring-brand-500 dark:text-white">
                </div>

                <div x-show="provider === 'joingonka'" class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 text-amber-900 dark:text-amber-300 text-xs flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-lg flex-shrink-0 text-amber-600 dark:text-amber-400">lan</span>
                    <div>
                        <p class="font-bold">JoinGonka Gateway: Red descentralizada de GPUs para modelos de alto rendimiento</p>
                        <p class="mt-0.5 text-[11px] text-amber-800/80 dark:text-amber-300/80 leading-normal">
                            Obtén tu API Key en <a href="https://gate.joingonka.ai/keys" target="_blank" rel="noopener noreferrer" class="underline font-semibold text-amber-700 dark:text-amber-300 hover:text-amber-900">gate.joingonka.ai/keys</a>. Modelos recomendados: <code class="font-mono bg-amber-100 dark:bg-amber-900/40 px-1 py-0.5 rounded">zai-org/GLM-5.3-Flash</code>, <code class="font-mono bg-amber-100 dark:bg-amber-900/40 px-1 py-0.5 rounded">deepseek-ai/DeepSeek-V4-Flash-0731</code> o <code class="font-mono bg-amber-100 dark:bg-amber-900/40 px-1 py-0.5 rounded">MiniMaxAI/MiniMax-M2.7</code>.
                        </p>
                    </div>
                </div>

                <div x-show="provider === 'openrouter'" class="p-3.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/40 text-indigo-900 dark:text-indigo-300 text-xs flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-lg flex-shrink-0 text-indigo-600 dark:text-indigo-400">hub</span>
                    <div>
                        <p class="font-bold">OpenRouter: Una sola API Key para DeepSeek, Llama 3, Claude y cientos de modelos</p>
                        <p class="mt-0.5 text-[11px] text-indigo-800/80 dark:text-indigo-300/80 leading-normal">
                            Obtén tu API Key en <a href="https://openrouter.ai/workspaces/default/keys" target="_blank" rel="noopener noreferrer" class="underline font-semibold text-indigo-700 dark:text-indigo-300 hover:text-indigo-900">openrouter.ai/workspaces/default/keys</a>. Modelos recomendados: <code class="font-mono bg-indigo-100 dark:bg-indigo-900/40 px-1 py-0.5 rounded">deepseek/deepseek-chat</code>, <code class="font-mono bg-indigo-100 dark:bg-indigo-900/40 px-1 py-0.5 rounded">meta-llama/llama-3.3-70b-instruct:free</code> o <code class="font-mono bg-indigo-100 dark:bg-indigo-900/40 px-1 py-0.5 rounded">google/gemini-2.0-flash-exp:free</code>.
                        </p>
                    </div>
                </div>

                <div x-show="provider === 'ollama'" class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/40 text-emerald-800 dark:text-emerald-300 text-xs flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-lg flex-shrink-0">check_circle</span>
                    <span>Ollama se ejecuta de forma local en tu máquina: 100% privado, sin límite de tokens y sin requerir API Key.</span>
                </div>

                <div class="space-y-1">
                    <label class="block text-xs font-bold uppercase text-gray-500">Instrucciones del Sistema (System Prompt)</label>
                    <textarea name="whatsapp_ai_system_prompt" rows="4" placeholder="Define cómo debe responder la IA, tono y estilo de comunicación..."
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 p-3 text-xs focus:ring-brand-500 dark:text-white">{{ $aiConfig['system_prompt'] }}</textarea>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Define el rol y tono del bot. Ejemplo: &quot;Eres un asesor de atencion al cliente cordial y directo de la empresa.&quot;
                    </p>
                </div>

                <div class="space-y-1">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold uppercase text-gray-500">Base de Conocimiento (Knowledge Base &amp; Anti-Alucinaciones)</label>
                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand-600 dark:text-brand-400">
                            <span class="material-symbols-outlined text-xs">verified</span> Datos verificados
                        </span>
                    </div>
                    <textarea name="whatsapp_ai_knowledge_base" rows="6" placeholder="Escribe aqui los datos oficiales de la empresa para que la IA no invente respuestas:&#10;- Planes y Precios: Plan Basico L.250/mes, Plan Full L.400/mes...&#10;- Horario de atencion: Lunes a Viernes de 8:00 AM a 5:00 PM...&#10;- Direccion y Sucursales: Boulevard Morazan, Tegucigalpa...&#10;- Servicios: Monitoreo GPS 24/7, apagado de motor remoto, alertas de velocidad..."
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 p-3 text-xs font-mono focus:ring-brand-500 dark:text-white leading-relaxed">{{ $aiConfig['knowledge_base'] }}</textarea>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        La IA respondera basandose estrictamente en esta informacion. Si un cliente pregunta algo no listado, el bot indicara que un asesor lo contactara en vez de dar datos falsos.
                    </p>
                </div>

                <div class="p-3.5 rounded-xl bg-purple-50 dark:bg-purple-950/20 border border-purple-200 dark:border-purple-800/40 text-purple-900 dark:text-purple-300 text-xs flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-lg flex-shrink-0 text-purple-600 dark:text-purple-400">neurology</span>
                    <div>
                        <strong class="font-bold">Inyeccion Inteligente de Contexto en Tiempo Real:</strong>
                        <p class="mt-0.5 text-[11px] text-purple-800/80 dark:text-purple-300/80 leading-normal">
                            Al recibir un mensaje, el sistema inyecta automaticamente el nombre del cliente, estado en el CRM, contratos activos y usuario de plataforma para que las respuestas sean personalizadas y precisas con temperatura factual (0.3).
                        </p>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-blue-50 dark:bg-blue-900/10 border border-blue-100 dark:border-blue-900/30 text-xs text-blue-800 dark:text-blue-300 flex items-start gap-3">
                    <span class="material-symbols-outlined text-lg flex-shrink-0">shield</span>
                    <p>
                        <strong>Blindaje Anti-Baneo Integrado:</strong> El sistema calcula automáticamente un retardo de digitación proporcional al largo de la respuesta (2 a 5 segundos) y detecta bucles para no responder más de 4 mensajes continuos sin atención humana.
                    </p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center justify-center font-bold gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-xs text-white uppercase tracking-wider hover:bg-brand-700 shadow-sm transition-all duration-200 active:scale-[0.98]">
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
                            {{ $setting->toggle_payment_reminders ? 'checked' : '' }} class="rounded text-brand-600 focus:ring-brand-500">
                    </div>

                    <div class="py-3 flex items-center justify-between">
                        <div>
                            <h5 class="text-xs font-bold text-gray-800 dark:text-white">Renovación de Contratos</h5>
                            <p class="text-[11px] text-gray-400">Avisos 15 días antes de vencer contratos anuales.</p>
                        </div>
                        <input type="checkbox" @change="toggleSetting('toggle_contract_reminders', $event.target.checked)"
                            {{ $setting->toggle_contract_reminders ? 'checked' : '' }} class="rounded text-brand-600 focus:ring-brand-500">
                    </div>

                    <div class="py-3 flex items-center justify-between">
                        <div>
                            <h5 class="text-xs font-bold text-gray-800 dark:text-white">Auto-Respuesta de Menú</h5>
                            <p class="text-[11px] text-gray-400">Responde menú inicial si la IA está apagada.</p>
                        </div>
                        <input type="checkbox" @change="toggleSetting('toggle_auto_menu_response', $event.target.checked)"
                            {{ $setting->toggle_auto_menu_response ? 'checked' : '' }} class="rounded text-brand-600 focus:ring-brand-500">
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
                        class="inline-flex items-center justify-center font-bold gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-xs text-white uppercase tracking-wider hover:bg-brand-700 shadow-sm transition-all duration-200 active:scale-[0.98] disabled:opacity-50">
                        <span class="material-symbols-outlined text-sm">send</span>
                        <span>Despachar Prueba</span>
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
                        <button type="button" @click="openNewAccountModal = false" class="inline-flex items-center justify-center font-bold px-4 py-2.5 rounded-xl text-xs text-gray-700 bg-white border border-gray-300 shadow-2xs hover:bg-gray-50 dark:bg-white/5 dark:text-white/90 dark:border-white/10 dark:hover:bg-white/10 transition-all duration-200 active:scale-[0.98]">Cancelar</button>
                        <button type="submit" class="inline-flex items-center justify-center font-bold gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-xs text-white uppercase tracking-wider hover:bg-brand-700 shadow-sm transition-all duration-200 active:scale-[0.98]">Crear Cuenta</button>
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

    {{-- ══════════════════════════════════════════════════════════════════════════
         MODAL: REGISTRAR / EDITAR CLIENTE EN BASE DE DATOS (CRM)
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div x-show="openClientModal" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="flex items-center justify-center min-h-screen p-4 bg-gray-900/60 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl bg-white dark:bg-gray-800 p-6 shadow-xl border border-gray-100 dark:border-gray-700" @click.away="openClientModal = false">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300 flex items-center justify-center">
                            <span class="material-symbols-outlined text-lg">person_add</span>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase"
                                x-text="isEditingClient ? 'Ficha de Cliente (Editar en BD)' : 'Registrar Cliente en Base de Datos'"></h3>
                            <p class="text-[11px] text-gray-400">Guarda el contacto en la tabla clients del CRM</p>
                        </div>
                    </div>
                    <button @click="openClientModal = false" class="text-gray-400 hover:text-gray-600">
                        <span class="material-symbols-outlined text-base">close</span>
                    </button>
                </div>

                <form @submit.prevent="saveClient()" class="mt-4 space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1 sm:col-span-2">
                            <label class="block text-[11px] font-bold uppercase text-gray-500">Nombre Completo o Razón Social *</label>
                            <input type="text" x-model="clientForm.name" required placeholder="Ej: Inversiones Martinez S. de R.L."
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs focus:ring-brand-500 dark:text-white">
                        </div>

                        <div class="space-y-1">
                            <label class="block text-[11px] font-bold uppercase text-gray-500">Tipo de Cliente</label>
                            <select x-model="clientForm.client_type" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs focus:ring-brand-500 dark:text-white">
                                <option value="personal">Personal / Particular</option>
                                <option value="empresarial">Empresarial / Corporativo</option>
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="block text-[11px] font-bold uppercase text-gray-500">RTN / DNI / Identidad</label>
                            <input type="text" x-model="clientForm.tax_id" placeholder="0801-1990-12345"
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs focus:ring-brand-500 dark:text-white">
                        </div>

                        <div class="space-y-1">
                            <label class="block text-[11px] font-bold uppercase text-gray-500">Teléfono Principal</label>
                            <input type="text" x-model="clientForm.phone" placeholder="9988-7766"
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs focus:ring-brand-500 dark:text-white">
                        </div>

                        <div class="space-y-1">
                            <label class="block text-[11px] font-bold uppercase text-gray-500">Número WhatsApp</label>
                            <input type="text" x-model="clientForm.whatsapp_number" placeholder="50499887766"
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs focus:ring-brand-500 dark:text-white">
                        </div>

                        <div class="space-y-1 sm:col-span-2">
                            <label class="block text-[11px] font-bold uppercase text-gray-500">Correo Electrónico</label>
                            <input type="email" x-model="clientForm.email" placeholder="cliente@ejemplo.com"
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs focus:ring-brand-500 dark:text-white">
                        </div>

                        <div class="space-y-1 sm:col-span-2">
                            <label class="block text-[11px] font-bold uppercase text-gray-500">Estado en Embudo CRM</label>
                            <select x-model="clientForm.crm_status" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs font-bold focus:ring-brand-500 dark:text-white">
                                <option value="prospecto">Prospecto (Interesado)</option>
                                <option value="promesa_pago">Promesa de Pago</option>
                                <option value="pago_pendiente">Pago Pendiente</option>
                                <option value="comprobante_recibido">Comprobante Recibido</option>
                                <option value="proceso_creacion">En Creación de Cuenta</option>
                                <option value="entregado">Entregado / Activo</option>
                                <option value="seguimiento_postventa">Post-Venta</option>
                                <option value="no_interesado">No Interesado</option>
                            </select>
                        </div>

                        <div class="space-y-1 sm:col-span-2">
                            <label class="block text-[11px] font-bold uppercase text-gray-500">Dirección / Ubicación</label>
                            <input type="text" x-model="clientForm.address" placeholder="Col. Kennedy, Tegucigalpa"
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs focus:ring-brand-500 dark:text-white">
                        </div>

                        <div class="space-y-1 sm:col-span-2">
                            <label class="block text-[11px] font-bold uppercase text-gray-500">Notas de la Conversación / Interés</label>
                            <textarea x-model="clientForm.notes" rows="2" placeholder="Vehículo Toyota Hilux 2022, busca corte de motor y monitoreo para 2 unidades..."
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 p-2.5 text-xs focus:ring-brand-500 dark:text-white"></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-700">
                        <button type="button" @click="openClientModal = false" class="inline-flex items-center justify-center font-bold px-4 py-2.5 rounded-xl text-xs text-gray-700 bg-white border border-gray-300 shadow-2xs hover:bg-gray-50 dark:bg-white/5 dark:text-white/90 dark:border-white/10 dark:hover:bg-white/10 transition-all duration-200 active:scale-[0.98]">Cancelar</button>
                        <button type="submit" :disabled="savingClient" class="inline-flex items-center justify-center font-bold gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 text-xs text-white uppercase tracking-wider hover:bg-emerald-700 shadow-sm transition-all duration-200 active:scale-[0.98] disabled:opacity-50">
                            <span class="material-symbols-outlined text-sm">save</span>
                            <span x-text="savingClient ? 'Guardando...' : (isEditingClient ? 'Actualizar Cliente' : 'Guardar en Base de Datos')"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════════
         MODAL: PROGRAMAR SEGUIMIENTO / INTERACCIÓN
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div x-show="openFollowupModal" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="flex items-center justify-center min-h-screen p-4 bg-gray-900/60 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-2xl bg-white dark:bg-gray-800 p-6 shadow-xl border border-gray-100 dark:border-gray-700" @click.away="openFollowupModal = false">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-lg">alarm_add</span>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase">Programar Seguimiento CRM</h3>
                            <p class="text-[11px] text-gray-400">
                                Para: <strong class="text-gray-700 dark:text-gray-200" x-text="selectedChat ? (selectedChat.contact_name || selectedChat.phone_number) : ''"></strong>
                            </p>
                        </div>
                    </div>
                    <button @click="openFollowupModal = false" class="text-gray-400 hover:text-gray-600">
                        <span class="material-symbols-outlined text-base">close</span>
                    </button>
                </div>

                <form @submit.prevent="saveFollowup()" class="mt-4 space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="block text-[11px] font-bold uppercase text-gray-500">Fecha y Hora de Envío *</label>
                            <input type="datetime-local" x-model="followupForm.scheduled_at" required
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs focus:ring-brand-500 dark:text-white">
                        </div>

                        <div class="space-y-1">
                            <label class="block text-[11px] font-bold uppercase text-gray-500">Tipo de Interacción</label>
                            <select x-model="followupForm.type" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs focus:ring-brand-500 dark:text-white">
                                <option value="interest_followup">Prospecto Interesado (Check-in)</option>
                                <option value="closing_offer">Oferta de Cierre Comercial</option>
                                <option value="payment_reminder">Recordatorio de Pago</option>
                                <option value="post_sale">Fidelización Post-Venta</option>
                                <option value="custom">Personalizado</option>
                            </select>
                        </div>
                    </div>

                    {{-- Plantillas rápidas de seguimiento --}}
                    <div class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-700/50 space-y-1.5">
                        <span class="text-[10px] font-black uppercase text-gray-400 tracking-wider">Cargar Mensaje Pre-diseñado:</span>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" @click="followupForm.message = 'Hola {cliente}, ¿cómo estás? Te escribo para saber si tuviste oportunidad de chequear la propuesta de GPS que te envié. ¿Tienes alguna pregunta que pueda aclararte?'; followupForm.notes = 'Paso 1: Check-in amistoso 24h';"
                                class="px-2 py-1 rounded-lg bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 text-[10px] font-bold text-gray-700 dark:text-gray-300 hover:bg-brand-50 transition-all">
                                + Paso 1 (24h Check-in)
                            </button>
                            <button type="button" @click="followupForm.message = '¡Hola {cliente}! Solo quería avisarte que hoy vence la promoción especial de instalación con descuento para tus unidades. ¿Deseas que te reserve la tarifa antes del cierre?'; followupForm.notes = 'Paso 2: Cierre de urgencia 48h';"
                                class="px-2 py-1 rounded-lg bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 text-[10px] font-bold text-gray-700 dark:text-gray-300 hover:bg-brand-50 transition-all">
                                + Paso 2 (48h Oferta)
                            </button>
                            <button type="button" @click="followupForm.message = 'Estimado {cliente}, un cordial saludo. Le recordamos cordialmente que su pago de mensualidad GPS vence pronto. Agradecemos su puntualidad para mantener su servicio activo.';"
                                class="px-2 py-1 rounded-lg bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 text-[10px] font-bold text-gray-700 dark:text-gray-300 hover:bg-brand-50 transition-all">
                                + Recordatorio Cobro
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <label class="block text-[11px] font-bold uppercase text-gray-500">Mensaje a Enviar *</label>
                            <span class="text-[10px] text-gray-400 font-mono">Usa {cliente} para personalizar</span>
                        </div>
                        <textarea x-model="followupForm.message" rows="3" required
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 p-2.5 text-xs focus:ring-brand-500 dark:text-white"></textarea>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-[11px] font-bold uppercase text-gray-500">Notas Internas</label>
                        <input type="text" x-model="followupForm.notes" placeholder="Ej: Llamar si no responde a este mensaje"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs focus:ring-brand-500 dark:text-white">
                    </div>

                    <div class="flex items-center gap-2 p-2 rounded-xl bg-emerald-50/60 dark:bg-emerald-500/10 border border-emerald-100 dark:border-emerald-500/20">
                        <input type="checkbox" x-model="followupForm.is_automated" id="auto_send_check" class="rounded text-brand-500">
                        <label for="auto_send_check" class="text-xs text-emerald-800 dark:text-emerald-300 font-medium">
                            <strong>Envío 100% Automático:</strong> El cron del servidor lo enviará a la hora exacta (si el cliente ya respondió, se omite para evitar spam).
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-700">
                        <button type="button" @click="openFollowupModal = false" class="inline-flex items-center justify-center font-bold px-4 py-2.5 rounded-xl text-xs text-gray-700 bg-white border border-gray-300 shadow-2xs hover:bg-gray-50 dark:bg-white/5 dark:text-white/90 dark:border-white/10 dark:hover:bg-white/10 transition-all duration-200 active:scale-[0.98]">Cancelar</button>
                        <button type="submit" :disabled="savingFollowup" class="inline-flex items-center justify-center font-bold gap-2 px-5 py-2.5 rounded-xl bg-brand-600 text-xs text-white uppercase tracking-wider hover:bg-brand-700 shadow-sm transition-all duration-200 active:scale-[0.98] disabled:opacity-50">
                            <span class="material-symbols-outlined text-sm">schedule_send</span>
                            <span x-text="savingFollowup ? 'Programando...' : 'Programar Seguimiento'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════════
         DRAWER / MODAL: GESTIÓN DE SEGUIMIENTOS DEL CONTACTO ACTUAL
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div x-show="openFollowupsDrawer" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="flex items-center justify-center min-h-screen p-4 bg-gray-900/60 backdrop-blur-sm">
            <div class="w-full max-w-xl rounded-2xl bg-white dark:bg-gray-800 p-6 shadow-xl border border-gray-100 dark:border-gray-700" @click.away="openFollowupsDrawer = false">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300 flex items-center justify-center">
                            <span class="material-symbols-outlined text-lg">event_repeat</span>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase">
                                Seguimientos de: <span x-text="selectedChat ? (selectedChat.contact_name || selectedChat.phone_number) : ''"></span>
                            </h3>
                            <p class="text-[11px] text-gray-400">Secuencia de interacción para prospectos interesados</p>
                        </div>
                    </div>
                    <button @click="openFollowupsDrawer = false" class="text-gray-400 hover:text-gray-600">
                        <span class="material-symbols-outlined text-base">close</span>
                    </button>
                </div>

                {{-- Banner 1-Clic para Secuencia Doble 24h / 48h --}}
                <div class="mt-4 p-4 rounded-xl bg-gradient-to-r from-amber-500/10 via-brand-500/10 to-transparent border border-amber-200 dark:border-amber-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-1.5 text-xs font-bold text-amber-800 dark:text-amber-300">
                            <span class="material-symbols-outlined text-base">bolt</span>
                            <span>Secuencia Doble Automatizada (24h y 48h)</span>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                            Programa en 1 clic: Paso 1 (Check-in en 24h) + Paso 2 (Cierre de oferta en 48h).
                        </p>
                    </div>
                    <button type="button" @click="triggerQuickDoubleFollowup(); openFollowupsDrawer = false;"
                        class="inline-flex items-center justify-center font-bold gap-1.5 px-4 py-2 rounded-xl bg-amber-500 text-white text-xs hover:bg-amber-600 shadow-sm transition-all duration-200 active:scale-[0.98] flex-shrink-0">
                        <span class="material-symbols-outlined text-sm">rocket_launch</span>
                        <span>Activar 2x</span>
                    </button>
                </div>

                {{-- Lista de Seguimientos del Chat --}}
                <div class="mt-4 space-y-3 max-h-80 overflow-y-auto">
                    <template x-for="f in chatFollowups" :key="f.id">
                        <div class="p-3.5 rounded-xl border border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/40 space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase"
                                        :class="f.step_number === 1 ? 'bg-amber-100 text-amber-700' : 'bg-purple-100 text-purple-700'"
                                        x-text="'Paso ' + f.step_number"></span>
                                    <span class="text-xs font-bold text-gray-800 dark:text-white" x-text="f.notes || f.type"></span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase"
                                    :class="{
                                        'bg-amber-50 text-amber-600 dark:bg-amber-500/15': f.status === 'pending',
                                        'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15': f.status === 'sent',
                                        'bg-gray-100 text-gray-500': f.status === 'cancelled'
                                    }"
                                    x-text="f.status === 'pending' ? 'Pendiente' : (f.status === 'sent' ? 'Enviado' : 'Cancelado')"></span>
                            </div>

                            <p class="text-xs text-gray-600 dark:text-gray-300 font-mono bg-white dark:bg-gray-800 p-2 rounded-lg border border-gray-100 dark:border-gray-700 whitespace-pre-wrap" x-text="f.message"></p>

                            <div class="flex items-center justify-between text-[11px] text-gray-400 pt-1">
                                <div class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-xs">alarm</span>
                                    <span x-text="'Programado: ' + new Date(f.scheduled_at).toLocaleString([], { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' })"></span>
                                </div>
                                <div class="flex items-center gap-1.5" x-show="f.status === 'pending'">
                                    <button type="button" @click="sendFollowupNow(f.id)"
                                        class="inline-flex items-center justify-center font-bold px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs hover:bg-emerald-100 transition-all duration-200 active:scale-[0.98]">
                                        Enviar Ya
                                    </button>
                                    <button type="button" @click="cancelFollowup(f.id)"
                                        class="inline-flex items-center justify-center font-bold px-2.5 py-1 rounded-lg bg-red-50 text-red-600 border border-red-200 text-xs hover:bg-red-100 transition-all duration-200 active:scale-[0.98]">
                                        Cancelar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>

                    <div x-show="chatFollowups.length === 0" class="p-6 text-center text-xs text-gray-400">
                        No hay seguimientos activos para esta conversación.
                    </div>
                </div>

                <div class="flex items-center justify-between pt-4 mt-4 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" @click="openFollowupModal = true; openFollowupsDrawer = false;"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-600 hover:text-brand-700 dark:text-brand-400 transition-colors">
                        <span class="material-symbols-outlined text-base">add_alarm</span>
                        <span>+ Programar Seguimiento Personalizado</span>
                    </button>
                    <button type="button" @click="openFollowupsDrawer = false" class="inline-flex items-center justify-center font-bold px-4 py-2 rounded-xl text-xs text-gray-700 bg-white border border-gray-300 shadow-2xs hover:bg-gray-50 dark:bg-white/5 dark:text-white/90 dark:border-white/10 dark:hover:bg-white/10 transition-all duration-200 active:scale-[0.98]">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    {{-- ══════════════════════════════════════════════════════════════════════════
         MODAL: ENVIAR CREDENCIALES DE PLATAFORMA GPS
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div x-show="openCredentialsModal" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="flex items-center justify-center min-h-screen p-4 bg-gray-900/60 backdrop-blur-sm">
            <div class="w-full max-w-4xl rounded-2xl bg-white dark:bg-gray-800 p-6 shadow-xl border border-gray-100 dark:border-gray-700" @click.away="openCredentialsModal = false">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-gray-900 text-white dark:bg-white dark:text-gray-900 flex items-center justify-center">
                            <span class="material-symbols-outlined text-lg">key</span>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-800 dark:text-white uppercase">Enviar Credenciales de Plataforma GPS</h3>
                            <p class="text-[11px] text-gray-400">
                                Para: <strong class="text-gray-700 dark:text-gray-200" x-text="selectedChat ? (selectedChat.contact_name || selectedChat.phone_number) : ''"></strong>
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="openCredentialsModal = false" class="text-gray-400 hover:text-gray-600">
                        <span class="material-symbols-outlined text-base">close</span>
                    </button>
                </div>

                <form @submit.prevent="applyCredentials()" class="mt-4 grid grid-cols-1 lg:grid-cols-2 gap-5">
                    {{-- Columna de datos --}}
                    <div class="space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="space-y-1 sm:col-span-2">
                                <label class="flex items-center gap-1 text-[11px] font-bold uppercase text-gray-500">
                                    <span class="material-symbols-outlined text-sm">person</span> Nombre del Cliente
                                </label>
                                <input type="text" x-model="credentialsForm.cliente" placeholder="Estimado Cliente"
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs focus:ring-brand-500 dark:text-white">
                            </div>

                            <div class="space-y-1">
                                <label class="flex items-center gap-1 text-[11px] font-bold uppercase text-gray-500">
                                    <span class="material-symbols-outlined text-sm">domain</span> Compañía
                                </label>
                                <input type="text" x-model="credentialsForm.compania" required
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs font-mono focus:ring-brand-500 dark:text-white">
                            </div>

                            <div class="space-y-1">
                                <label class="flex items-center gap-1 text-[11px] font-bold uppercase text-gray-500">
                                    <span class="material-symbols-outlined text-sm">language</span> Plataforma
                                </label>
                                <input type="text" x-model="credentialsForm.plataforma" required
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs focus:ring-brand-500 dark:text-white">
                            </div>

                            <div class="space-y-1">
                                <label class="flex items-center gap-1 text-[11px] font-bold uppercase text-gray-500">
                                    <span class="material-symbols-outlined text-sm">badge</span> Usuario *
                                </label>
                                <input type="text" x-model="credentialsForm.usuario" required
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs font-mono focus:ring-brand-500 dark:text-white">
                            </div>

                            <div class="space-y-1">
                                <label class="flex items-center gap-1 text-[11px] font-bold uppercase text-gray-500">
                                    <span class="material-symbols-outlined text-sm">lock</span> Contraseña *
                                </label>
                                <input type="text" x-model="credentialsForm.contrasena" required
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs font-mono focus:ring-brand-500 dark:text-white">
                            </div>

                            <div class="space-y-1">
                                <label class="flex items-center gap-1 text-[11px] font-bold uppercase text-gray-500">
                                    <span class="material-symbols-outlined text-sm">computer</span> Acceso PC
                                </label>
                                <input type="text" x-model="credentialsForm.acceso_pc" placeholder="https://..."
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs font-mono focus:ring-brand-500 dark:text-white">
                            </div>

                            <div class="space-y-1">
                                <label class="flex items-center gap-1 text-[11px] font-bold uppercase text-gray-500">
                                    <span class="material-symbols-outlined text-sm">smartphone</span> Acceso Móvil
                                </label>
                                <input type="text" x-model="credentialsForm.acceso_movil" placeholder="https://..."
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs font-mono focus:ring-brand-500 dark:text-white">
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-700/40 border border-gray-100 dark:border-gray-700 space-y-2">
                            <div class="flex items-center gap-1 text-[11px] font-black uppercase text-gray-500 tracking-wider">
                                <span class="material-symbols-outlined text-sm">bolt</span> Accesos Directos (sin inicio de sesión)
                            </div>
                            <p class="text-[10px] text-gray-400">Genéralos en la plataforma GPS y pégalos aquí.</p>
                            <div class="space-y-1">
                                <label class="flex items-center gap-1 text-[11px] font-bold uppercase text-gray-500">
                                    <span class="material-symbols-outlined text-sm">desktop_windows</span> Directo PC
                                </label>
                                <input type="text" x-model="credentialsForm.directo_pc" placeholder="Enlace de acceso directo para PC"
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs font-mono focus:ring-brand-500 dark:text-white">
                            </div>
                            <div class="space-y-1">
                                <label class="flex items-center gap-1 text-[11px] font-bold uppercase text-gray-500">
                                    <span class="material-symbols-outlined text-sm">phone_iphone</span> Directo Móvil
                                </label>
                                <input type="text" x-model="credentialsForm.directo_movil" placeholder="Enlace de acceso directo para móvil"
                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 px-3 py-2 text-xs font-mono focus:ring-brand-500 dark:text-white">
                            </div>
                        </div>

                        <label class="flex items-start gap-2 p-2.5 rounded-xl border"
                            :class="selectedChat && selectedChat.client ? 'bg-emerald-50/60 dark:bg-emerald-500/10 border-emerald-100 dark:border-emerald-500/20 cursor-pointer' : 'bg-gray-50 dark:bg-gray-700/30 border-gray-100 dark:border-gray-700 opacity-70'">
                            <input type="checkbox" x-model="credentialsForm.save_to_client" :disabled="!(selectedChat && selectedChat.client)" class="mt-0.5 rounded text-brand-500">
                            <span class="text-xs text-gray-700 dark:text-gray-300">
                                <span class="flex items-center gap-1 font-bold">
                                    <span class="material-symbols-outlined text-sm">save</span> Guardar en la ficha del cliente
                                </span>
                                <span class="block text-[10px] text-gray-400 mt-0.5"
                                    x-text="selectedChat && selectedChat.client ? 'Usuario, contraseña y accesos directos quedarán registrados para reenviarlos después.' : 'Registra primero al contacto como cliente en BD para poder guardar sus accesos.'"></span>
                            </span>
                        </label>
                    </div>

                    {{-- Columna de vista previa --}}
                    <div class="flex flex-col">
                        <div class="flex items-center gap-1 mb-1.5 text-[11px] font-black uppercase text-gray-500 tracking-wider">
                            <span class="material-symbols-outlined text-sm">visibility</span> Vista previa del mensaje
                        </div>
                        <div class="flex-1 min-h-[300px] max-h-[460px] overflow-y-auto p-3 rounded-xl bg-emerald-50/40 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-700 text-xs text-gray-700 dark:text-gray-200 whitespace-pre-wrap leading-relaxed"
                            x-text="credentialsPreview"></div>

                        <div class="flex justify-end gap-2 pt-4">
                            <button type="button" @click="openCredentialsModal = false" class="inline-flex items-center justify-center font-bold px-4 py-2.5 rounded-xl text-xs text-gray-700 bg-white border border-gray-300 shadow-2xs hover:bg-gray-50 dark:bg-white/5 dark:text-white/90 dark:border-white/10 dark:hover:bg-white/10 transition-all duration-200 active:scale-[0.98]">Cancelar</button>
                            <button type="submit" :disabled="savingCredentials"
                                class="inline-flex items-center justify-center font-bold gap-2 px-5 py-2.5 rounded-xl bg-brand-600 text-xs text-white uppercase tracking-wider hover:bg-brand-700 shadow-sm transition-all duration-200 active:scale-[0.98] disabled:opacity-50">
                                <span class="material-symbols-outlined text-sm">edit_note</span>
                                <span x-text="savingCredentials ? 'Guardando...' : 'Insertar en el chat'"></span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

<script>
function crmccModule() {
    return {
        activeTab: new URLSearchParams(window.location.search).get('tab') || 'inbox',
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
        typingTimeout: null,
        lastTypingSentAt: 0,
        liveChatInterval: null,
        showContactInfo: true,
        showSearchInChat: false,
        searchMessageText: '',
        editingSidebarNote: false,
        sidebarNoteText: '',
        savingSidebarNote: false,

        // CRM Ficha de Cliente & Promociones & Seguimientos
        promotionsList: @json($promotions),
        chatFollowups: [],
        openClientModal: false,
        isEditingClient: false,
        savingClient: false,
        clientForm: {
            id: null,
            name: '',
            client_type: 'personal',
            tax_id: '',
            phone: '',
            whatsapp_number: '',
            email: '',
            address: '',
            crm_status: 'prospecto',
            notes: ''
        },
        openFollowupModal: false,
        savingFollowup: false,
        followupForm: {
            scheduled_at: '',
            type: 'interest_followup',
            message: '',
            notes: '',
            is_automated: true
        },
        openFollowupsDrawer: false,

        // Plantillas generales & Credenciales de Plataforma GPS
        templatesList: @json($templates),
        credentialsTemplate: @json($credentialsTemplate),
        credentialsTemplateTitle: @json(\App\Models\WhatsappTemplate::CREDENTIALS_TITLE),
        platformDefaults: @json($platformDefaults),
        openCredentialsModal: false,
        savingCredentials: false,
        credentialsForm: {
            cliente: '',
            compania: '',
            usuario: '',
            contrasena: '',
            plataforma: '',
            acceso_pc: '',
            acceso_movil: '',
            directo_pc: '',
            directo_movil: '',
            save_to_client: false
        },

        get generalTemplates() {
            return this.templatesList.filter(t => t.category !== 'marketing');
        },

        get credentialsPreview() {
            return this.fillCredentialsTemplate(this.credentialsTemplate, this.credentialsForm);
        },

        get filteredMessages() {
            if (!this.searchMessageText.trim()) return this.activeMessages;
            const q = this.searchMessageText.toLowerCase();
            return this.activeMessages.filter(m => (m.message || '').toLowerCase().includes(q));
        },

        // Spintax & Test State
        sampleSpintax: '{Hola|Buenos días|Saludos} {cliente}, te recordamos que tu cuota de {monto} vence el {fecha}.',
        generatedVariants: [],
        testPhone: '',
        testMsg: 'Mensaje de prueba con Spintax: {Hola|Qué tal|Saludos} desde el sistema de Monitoreo GPS.',
        sendingTest: false,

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
            if (this.selectedChatId && this.selectedChatId !== chatId && this.lastTypingSentAt > 0) {
                this.sendTypingPresence(this.selectedChatId, 'paused');
                if (this.typingTimeout) {
                    clearTimeout(this.typingTimeout);
                }
                this.lastTypingSentAt = 0;
            }
            this.selectedChatId = chatId;
            const url = `{{ url('whatsapp/chats') }}/${chatId}/messages`;
            fetch(url)
                .then(r => r.json())
                .then(d => {
                    this.selectedChat = d.chat;
                    this.activeMessages = d.messages || [];
                    this.chatFollowups = d.followups || [];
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
                        if (d.followups) {
                            this.chatFollowups = d.followups;
                        }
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
            if (!this.replyText.trim() || !this.selectedChatId || this.sendingReply) return;
            const text = this.replyText;
            const chatId = this.selectedChatId;

            if (this.typingTimeout) {
                clearTimeout(this.typingTimeout);
            }
            this.lastTypingSentAt = 0;
            this.sendTypingPresence(chatId, 'paused');

            // Limpieza inmediata del campo y actualización optimista de la conversación
            this.replyText = '';
            this.autoGrowReply();
            this.sendingReply = true;

            const tempMessage = {
                id: 'temp_' + Date.now(),
                whatsapp_chat_id: chatId,
                direction: 'outbound',
                sender_type: 'human_agent',
                message: text,
                created_at: new Date().toISOString()
            };
            this.activeMessages.push(tempMessage);

            this.$nextTick(() => {
                const el = document.getElementById('chatMessagesContainer');
                if (el) el.scrollTop = el.scrollHeight;
            });

            const url = `{{ url('whatsapp/chats') }}/${chatId}/reply`;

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
                this.sendingReply = false;
                if (!d.success) {
                    alert('Aviso: ' + (d.error || 'No se pudo entregar el mensaje en WhatsApp'));
                }
                this.loadChat(chatId);
            })
            .catch(() => {
                this.sendingReply = false;
            });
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

        toggleChatStatus() {
            if (!this.selectedChatId) return;
            fetch(`{{ url('whatsapp/chats') }}/${this.selectedChatId}/toggle-status`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    if (this.selectedChat) this.selectedChat.status = d.status;
                    const item = this.chatsList.find(c => c.id === this.selectedChatId);
                    if (item) item.status = d.status;
                }
            });
        },

        shouldShowDateSeparator(curr, prev) {
            if (!curr) return false;
            if (!prev) return true;
            return new Date(curr.created_at).toDateString() !== new Date(prev.created_at).toDateString();
        },

        formatDatePill(isoString) {
            if (!isoString) return '';
            const d = new Date(isoString);
            const now = new Date();
            if (d.toDateString() === now.toDateString()) return 'Hoy';
            const yesterday = new Date();
            yesterday.setDate(now.getDate() - 1);
            if (d.toDateString() === yesterday.toDateString()) return 'Ayer';
            return d.toLocaleDateString('es-ES', { month: 'short', day: 'numeric', year: 'numeric' });
        },

        formatWhatsAppText(text) {
            if (!text) return '';
            let escaped = String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
            // Formateo estilo WhatsApp (*negrita*, _cursiva_, ~tachado~, ```codigo```)
            escaped = escaped.replace(/\*([^*\n]+)\*/g, '<strong class="font-bold text-white">$1</strong>');
            escaped = escaped.replace(/_([^_\n]+)_/g, '<em class="italic text-gray-200">$1</em>');
            escaped = escaped.replace(/~([^~\n]+)~/g, '<del class="line-through opacity-75">$1</del>');
            escaped = escaped.replace(/```([^`]+)```/g, '<code class="font-mono bg-black/30 px-1 py-0.5 rounded text-xs">$1</code>');
            escaped = escaped.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer" class="underline text-sky-400 hover:text-sky-300 break-all">$1</a>');
            return escaped;
        },

        copyToClipboard(text) {
            if (!text) return;
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).catch(() => {});
            } else {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); } catch (e) {}
                document.body.removeChild(ta);
            }
        },

        startEditSidebarNote() {
            this.sidebarNoteText = (this.selectedChat && this.selectedChat.client) ? (this.selectedChat.client.notes || '') : '';
            this.editingSidebarNote = true;
        },

        saveSidebarNote() {
            if (!this.selectedChat || !this.selectedChat.client) {
                this.openRegisterClientModal();
                return;
            }
            this.savingSidebarNote = true;
            fetch(`{{ url('whatsapp/clients') }}/${this.selectedChat.client.id}/update`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    name: this.selectedChat.client.name,
                    client_type: this.selectedChat.client.client_type || 'personal',
                    notes: this.sidebarNoteText
                })
            })
            .then(r => r.json())
            .then(d => {
                this.savingSidebarNote = false;
                if (d.success) {
                    this.selectedChat.client.notes = this.sidebarNoteText;
                    this.editingSidebarNote = false;
                } else {
                    alert(d.message || 'Error al guardar nota');
                }
            })
            .catch(() => { this.savingSidebarNote = false; });
        },

        // ─── CREDENCIALES DE PLATAFORMA GPS ───────────────────────────────────
        autoGrowReply() {
            this.$nextTick(() => {
                const el = this.$refs.replyBox;
                if (!el) return;
                el.style.height = 'auto';
                el.style.height = Math.min(el.scrollHeight, 192) + 'px';
            });
        },

        onTypingReply() {
            this.autoGrowReply();
            if (!this.selectedChatId) return;

            const now = Date.now();
            // Notificar a WhatsApp cada 3.5 segundos que el asesor está redactando
            if (now - this.lastTypingSentAt > 3500) {
                this.sendTypingPresence(this.selectedChatId, 'composing');
                this.lastTypingSentAt = now;
            }

            // Si el asesor deja de tipear por 4 segundos, pausar presencia en WhatsApp
            if (this.typingTimeout) {
                clearTimeout(this.typingTimeout);
            }
            this.typingTimeout = setTimeout(() => {
                if (this.selectedChatId) {
                    this.sendTypingPresence(this.selectedChatId, 'paused');
                }
                this.lastTypingSentAt = 0;
            }, 4000);
        },

        sendTypingPresence(chatId, presence = 'composing') {
            if (!chatId) return;
            const url = `{{ url('whatsapp/chats') }}/${chatId}/typing`;
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ presence })
            }).catch(() => {});
        },

        setReplyText(text) {
            this.replyText = text;
            this.onTypingReply();
            this.$nextTick(() => this.$refs.replyBox && this.$refs.replyBox.focus());
        },

        useTemplate(tmpl) {
            if (tmpl.title === this.credentialsTemplateTitle) {
                this.credentialsTemplate = tmpl.content;
                this.openCredentialsModalForChat();
                return;
            }
            this.insertTemplateText(tmpl.content);
        },

        openCredentialsModalForChat() {
            if (!this.selectedChat) return;
            const client = this.selectedChat.client || {};
            const fullName = client.name || this.selectedChat.contact_name || '';

            this.credentialsForm = {
                cliente: fullName || 'Estimado Cliente',
                compania: this.platformDefaults.company || '',
                usuario: client.platform_username || '',
                contrasena: client.platform_password || '',
                plataforma: this.platformDefaults.platform || '',
                acceso_pc: this.platformDefaults.pc_url || '',
                acceso_movil: this.platformDefaults.mobile_url || '',
                directo_pc: client.platform_direct_pc_link || '',
                directo_movil: client.platform_direct_mobile_link || '',
                save_to_client: !!client.id
            };
            this.openCredentialsModal = true;
        },

        fillCredentialsTemplate(content, form) {
            const values = {
                cliente: form.cliente || 'Estimado Cliente',
                compania: form.compania || '',
                usuario: form.usuario || '',
                contrasena: form.contrasena || '',
                password: form.contrasena || '',
                plataforma: form.plataforma || '',
                url: form.plataforma || '',
                acceso_pc: form.acceso_pc || '',
                acceso_movil: form.acceso_movil || '',
                directo_pc: form.directo_pc || '',
                directo_movil: form.directo_movil || ''
            };
            return (content || '').replace(/\{([a-zA-Z0-9_]+)\}/g, (match, key) => {
                const k = key.toLowerCase();
                return Object.prototype.hasOwnProperty.call(values, k) ? values[k] : match;
            });
        },

        applyCredentials() {
            if (!this.credentialsForm.usuario.trim() || !this.credentialsForm.contrasena.trim()) {
                alert('Ingresa el usuario y la contraseña de la plataforma.');
                return;
            }

            const message = this.credentialsPreview;
            const client = this.selectedChat ? this.selectedChat.client : null;

            if (!this.credentialsForm.save_to_client || !client) {
                this.setReplyText(message);
                this.openCredentialsModal = false;
                return;
            }

            this.savingCredentials = true;
            fetch(`{{ url('whatsapp/clients') }}/${client.id}/credentials`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    platform_username: this.credentialsForm.usuario,
                    platform_password: this.credentialsForm.contrasena,
                    platform_direct_pc_link: this.credentialsForm.directo_pc || null,
                    platform_direct_mobile_link: this.credentialsForm.directo_movil || null
                })
            })
            .then(r => r.json())
            .then(d => {
                this.savingCredentials = false;
                if (d.success) {
                    this.selectedChat.client = d.client;
                    this.setReplyText(message);
                    this.openCredentialsModal = false;
                } else {
                    alert(d.message || 'No se pudieron guardar las credenciales.');
                }
            })
            .catch(() => {
                this.savingCredentials = false;
                alert('Ocurrió un error al guardar las credenciales.');
            });
        },

        // ─── CRM FICHA DE CLIENTE ─────────────────────────────────────────────
        openRegisterClientModal() {
            if (!this.selectedChat) return;
            this.isEditingClient = false;
            this.clientForm = {
                id: null,
                name: this.selectedChat.contact_name || '',
                client_type: 'personal',
                tax_id: '',
                phone: this.selectedChat.phone_number,
                whatsapp_number: this.selectedChat.phone_number,
                email: '',
                address: '',
                crm_status: 'prospecto',
                notes: ''
            };
            this.openClientModal = true;
        },

        openEditClientModal() {
            if (!this.selectedChat || !this.selectedChat.client) return;
            const c = this.selectedChat.client;
            this.isEditingClient = true;
            this.clientForm = {
                id: c.id,
                name: c.name || '',
                client_type: c.client_type || 'personal',
                tax_id: c.tax_id || '',
                phone: c.phone || this.selectedChat.phone_number,
                whatsapp_number: c.whatsapp_number || this.selectedChat.phone_number,
                email: c.email || '',
                address: c.address || '',
                crm_status: c.crm_status || 'prospecto',
                notes: c.notes || ''
            };
            this.openClientModal = true;
        },

        saveClient() {
            if (!this.clientForm.name.trim()) {
                alert('Por favor ingresa el nombre del cliente');
                return;
            }
            this.savingClient = true;

            const url = this.isEditingClient 
                ? `{{ url('whatsapp/clients') }}/${this.clientForm.id}/update`
                : `{{ url('whatsapp/chats') }}/${this.selectedChatId}/create-client`;

            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(this.clientForm)
            })
            .then(r => r.json())
            .then(d => {
                this.savingClient = false;
                if (d.success) {
                    this.selectedChat.client = d.client;
                    this.selectedChat.contact_name = d.client.name;
                    const cInList = this.chatsList.find(c => c.id === this.selectedChatId);
                    if (cInList) {
                        cInList.client = d.client;
                        cInList.contact_name = d.client.name;
                    }
                    this.openClientModal = false;
                } else {
                    alert(d.message || 'Error al guardar cliente');
                }
            })
            .catch(err => {
                this.savingClient = false;
                alert('Ocurrió un error al procesar la solicitud');
            });
        },

        updateCrmStatus(val) {
            if (!this.selectedChat || !this.selectedChat.client) return;
            const clientId = this.selectedChat.client.id;
            fetch(`{{ url('whatsapp/clients') }}/${clientId}/crm-status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ crm_status: val })
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    this.selectedChat.client.crm_status = val;
                }
            });
        },

        // ─── BOTONES DE PROMOCIÓN & PLANTILLAS RÁPIDAS ─────────────────────────
        insertTemplateText(text) {
            const name = this.selectedChat ? (this.selectedChat.contact_name || (this.selectedChat.client ? this.selectedChat.client.name : '')) : '';
            const firstName = name.trim().split(' ')[0] || 'Estimado';
            let parsed = text.replace(/{cliente}/g, firstName)
                             .replace(/{nombre}/g, firstName)
                             .replace(/{fecha}/g, new Date().toLocaleDateString());
            this.setReplyText(parsed);
        },

        insertQuickPromo(type) {
            const name = this.selectedChat ? (this.selectedChat.contact_name || (this.selectedChat.client ? this.selectedChat.client.name : '')) : '';
            const firstName = name.trim().split(' ')[0] || 'Estimado(a)';

            if (type === 'anual') {
                this.replyText = `¡Hola ${firstName}! Te comento que hoy tenemos activa la SÚPER PROMO ANUAL: 12 meses de monitoreo GPS en vivo con apagado de motor remoto y plataforma premium con un 20% de descuento. ¿Te gustaría apartar tu cupo hoy mismo?`;
            } else if (type === '2x1') {
                this.replyText = `¡Hola ${firstName}! Aprovecha nuestra campaña 2x1 en instalación de GPS para tus vehículos este mes. Proteges 2 unidades por el precio de 1 con acceso total a la app móvil. ¿Deseas que coordinemos con un técnico?`;
            } else if (type === 'demo') {
                this.replyText = `¡Hola ${firstName}! Con gusto te puedo enviar un acceso demo interactivo en vivo de 5 minutos a la plataforma para que pruebes el rastreo en tiempo real, alertas de velocidad y apagado preventivo. ¿Te gustaría probarlo ahora?`;
            }
            this.setReplyText(this.replyText);
        },

        // ─── MOTOR DE SEGUIMIENTOS CRM (INTERACCIÓN 2X) ────────────────────────
        openNewFollowupModal() {
            if (!this.selectedChat) return;
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            tomorrow.setHours(10, 0, 0, 0);
            const pad = (n) => String(n).padStart(2, '0');
            const defaultDate = `${tomorrow.getFullYear()}-${pad(tomorrow.getMonth() + 1)}-${pad(tomorrow.getDate())}T${pad(tomorrow.getHours())}:${pad(tomorrow.getMinutes())}`;

            const name = this.selectedChat.contact_name || (this.selectedChat.client ? this.selectedChat.client.name : 'Estimado');
            const firstName = name.trim().split(' ')[0] || 'Estimado';

            this.followupForm = {
                scheduled_at: defaultDate,
                type: 'interest_followup',
                message: `Hola ${firstName}, un gusto saludarte nuevamente. Quería consultarte si lograste revisar la información del GPS que te compartí o si tienes alguna duda sobre la cobertura y los planes. ¡Quedo atento a tus comentarios!`,
                notes: 'Interesado en monitoreo vehicular',
                is_automated: true
            };
            this.openFollowupModal = true;
        },

        saveFollowup() {
            if (!this.followupForm.scheduled_at || !this.followupForm.message.trim()) {
                alert('Por favor completa la fecha y el mensaje del seguimiento');
                return;
            }
            this.savingFollowup = true;
            fetch(`{{ url('whatsapp/chats') }}/${this.selectedChatId}/followups`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(this.followupForm)
            })
            .then(r => r.json())
            .then(d => {
                this.savingFollowup = false;
                if (d.success) {
                    this.chatFollowups.push(d.followup);
                    this.openFollowupModal = false;
                } else {
                    alert(d.message || 'Error al programar');
                }
            })
            .catch(() => { this.savingFollowup = false; });
        },

        triggerQuickDoubleFollowup() {
            if (!this.selectedChatId) return;
            if (!confirm('¿Deseas programar la secuencia de doble interacción (Paso 1 en 24h y Paso 2 en 48h) para este prospecto interesado?')) return;

            fetch(`{{ url('whatsapp/chats') }}/${this.selectedChatId}/quick-double-followup`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    this.chatFollowups = [...this.chatFollowups, ...(d.followups || [])];
                    alert(d.message);
                } else {
                    alert(d.message || 'Error al programar');
                }
            })
            .catch(() => alert('Error al procesar la secuencia'));
        },

        cancelFollowup(id) {
            if (!confirm('¿Seguro que deseas cancelar este seguimiento?')) return;
            fetch(`{{ url('whatsapp/followups') }}/${id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    const f = this.chatFollowups.find(x => x.id === id);
                    if (f) f.status = 'cancelled';
                }
            });
        },

        sendFollowupNow(id) {
            if (!confirm('¿Deseas enviar este mensaje de seguimiento inmediatamente al cliente por WhatsApp?')) return;
            fetch(`{{ url('whatsapp/followups') }}/${id}/send-now`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    const f = this.chatFollowups.find(x => x.id === id);
                    if (f) {
                        f.status = 'sent';
                        f.sent_at = new Date().toISOString();
                    }
                    if (this.selectedChatId) {
                        this.loadChat(this.selectedChatId);
                    }
                    alert(d.message);
                } else {
                    alert(d.message || 'Error al enviar');
                }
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
