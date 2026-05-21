@extends('layouts.app')

@section('content')
    <div class="space-y-8 animate-fadeIn">

        {{-- ── Encabezado Premium ────────────────────────────────────────────── --}}
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-600 text-white shadow-lg shadow-brand-500/20">
                    <span class="material-symbols-outlined text-2xl">account_circle</span>
                </div>
                <div>
                    <x-common.page-breadcrumb pageTitle="Gestión CRM: {{ $client->name }}" />
                    <div class="flex items-center gap-3 mt-1">
                        <span class="flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest text-emerald-600 dark:text-emerald-400">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                            {{ $client->whatsapp_number ?? 'Sin WhatsApp' }}
                        </span>
                        <span class="h-1 w-1 rounded-full bg-gray-300 dark:bg-gray-700"></span>
                        <span class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                            ID #{{ str_pad($client->id, 5, '0', STR_PAD_LEFT) }}
                        </span>
                    </div>
                </div>
            </div>
            <a href="{{ route('crm.index') }}"
                class="group inline-flex items-center gap-2 rounded-xl bg-white border border-gray-200 px-4 py-2.5 text-xs font-bold text-gray-500 hover:text-brand-600 transition-all shadow-sm dark:bg-gray-900 dark:border-gray-800 dark:text-gray-400">
                <span class="material-symbols-outlined text-base transition-transform group-hover:-translate-x-1">arrow_back</span>
                Tablero CRM
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4 backdrop-blur-sm dark:border-emerald-500/30 dark:bg-emerald-500/10 animate-fadeIn">
                <div class="flex items-center gap-3 text-emerald-900 dark:text-emerald-100">
                    <span class="material-symbols-outlined">check_circle</span>
                    <p class="text-sm font-bold">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-8 items-start">

            {{-- ── Columna Izquierda: Información y Estado ──────────────────── --}}
            <div class="xl:col-span-1 space-y-8">

                <x-common.component-card title="Información del Cliente" desc="Datos de contacto y comerciales.">
                    <div class="space-y-6">
                        @php
                            $st = $client->crm_status;
                            $badgeColors = [
                                'prospecto'              => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
                                'promesa_pago'           => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-400',
                                'pago_pendiente'         => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-400',
                                'comprobante_recibido'   => 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-400',
                                'proceso_creacion'       => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/20 dark:text-indigo-400',
                                'entregado'              => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400',
                                'seguimiento_postventa'  => 'bg-teal-100 text-teal-800 dark:bg-teal-500/20 dark:text-teal-400',
                                'no_interesado'          => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-400',
                            ];
                        @endphp
                        
                        <div class="flex items-center justify-between p-3 rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800">
                            <span class="text-[10px] font-black uppercase tracking-widest text-gray-400">Estado Actual</span>
                            @if ($st)
                                <span class="inline-flex items-center rounded-lg px-3 py-1.5 text-[10px] font-black uppercase tracking-wider shadow-sm {{ $badgeColors[$st->value] ?? '' }}">
                                    {{ $st->label() }}
                                </span>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 gap-5">
                            @foreach (['name' => ['label' => 'Nombre Completo', 'icon' => 'badge'], 'email' => ['label' => 'Correo Electrónico', 'icon' => 'mail'], 'phone' => ['label' => 'Teléfono Llamadas', 'icon' => 'call'], 'tax_id' => ['label' => 'RTN / ID Fiscal', 'icon' => 'description']] as $field => $meta)
                                @if ($client->{$field})
                                    <div class="flex items-start gap-4">
                                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-400">
                                            <span class="material-symbols-outlined text-lg">{{ $meta['icon'] }}</span>
                                        </div>
                                        <div class="overflow-hidden">
                                            <p class="text-[9px] font-black uppercase tracking-widest text-gray-400 mb-0.5">{{ $meta['label'] }}</p>
                                            <p class="text-sm font-bold text-gray-800 dark:text-gray-200 truncate">{{ $client->{$field} }}</p>
                                        </div>
                                    </div>
                                @endif
                            @endforeach

                            @if ($client->referrer)
                                <div class="flex items-start gap-4 p-3 rounded-xl bg-indigo-50/50 dark:bg-indigo-500/5 border border-indigo-100/50 dark:border-indigo-500/20">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-500 text-white shadow-sm">
                                        <span class="material-symbols-outlined text-lg">engineering</span>
                                    </div>
                                    <div>
                                        <p class="text-[9px] font-black uppercase tracking-widest text-indigo-400 mb-0.5">Técnico Referidor</p>
                                        <p class="text-sm font-black text-indigo-900 dark:text-indigo-100">{{ $client->referrer->name }}</p>
                                    </div>
                                </div>
                            @endif
                        </div>

                        @if ($client->payment_promise_date)
                            <div class="mt-4 p-4 rounded-xl bg-amber-50 border border-amber-100 dark:bg-amber-500/5 dark:border-amber-500/20 animate-pulse">
                                <div class="flex items-center gap-3">
                                    <span class="material-symbols-outlined text-amber-500">event_upcoming</span>
                                    <div>
                                        <p class="text-[10px] font-black uppercase tracking-widest text-amber-700 dark:text-amber-400">Promesa de Pago</p>
                                        <p class="text-sm font-black {{ $client->payment_promise_date->isPast() ? 'text-red-500' : 'text-amber-900 dark:text-amber-100' }}">
                                            {{ $client->payment_promise_date->format('d/m/Y') }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </x-common.component-card>

                <x-common.component-card title="Acciones de Seguimiento" desc="Actualice el estado de la operación.">
                    <form action="{{ route('crm.update-status', $client) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">Cambiar Estado</label>
                            <div class="relative group">
                                <select name="crm_status"
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 pr-11 text-sm font-bold text-gray-700 dark:text-white transition-all">
                                    @foreach (\App\CrmStatus::cases() as $status)
                                        <option value="{{ $status->value }}" {{ $client->crm_status === $status ? 'selected' : '' }}>
                                            {{ $status->label() }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-brand-600 transition-colors">
                                    <span class="material-symbols-outlined">unfold_more</span>
                                </span>
                            </div>
                        </div>

                        <div>
                            <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">Nueva Promesa (Opcional)</label>
                            <input type="date" name="payment_promise_date" 
                                value="{{ $client->payment_promise_date ? $client->payment_promise_date->format('Y-m-d') : '' }}"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 h-11 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 text-sm font-bold text-gray-700 dark:text-white transition-all">
                        </div>

                        <button type="submit"
                            class="w-full flex items-center justify-center gap-2 rounded-xl bg-brand-600 py-3 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                            <span class="material-symbols-outlined text-lg">sync_alt</span>
                            Actualizar Estado
                        </button>
                    </form>
                </x-common.component-card>
            </div>

            {{-- ── Columna Derecha: Bitácora y Pagos ────────────────────────── --}}
            <div class="xl:col-span-2 space-y-8">

                {{-- ── Credenciales y Accesos Directos ────────────────────────── --}}
                <x-common.component-card title="Credenciales de Acceso GPS" desc="Información de plataforma y enlaces directos para el cliente.">
                    <form action="{{ route('crm.update-credentials', $client) }}" method="POST" class="space-y-6">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">🏢 Compañía</label>
                                <input type="text" name="platform_company" value="{{ $client->platform_company ?: 'fleet.fchn' }}" required
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 h-11 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 text-sm font-bold text-gray-700 dark:text-white transition-all">
                            </div>
                            <div>
                                <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">👤 Usuario</label>
                                <input type="text" name="platform_username" value="{{ $client->platform_username }}" required
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 h-11 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 text-sm font-bold text-gray-700 dark:text-white transition-all">
                            </div>
                            <div>
                                <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">🔑 Contraseña</label>
                                <div class="relative group">
                                    <input type="text" name="platform_password" value="{{ $client->platform_password }}" required
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 h-11 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 text-sm font-bold text-gray-700 dark:text-white transition-all font-mono">
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">🔢 Código de Seguridad (6 dígitos)</label>
                                <input type="text" name="platform_code" value="{{ $client->platform_code }}" maxlength="6" pattern="\d{6}" required
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 h-11 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 text-sm font-bold text-gray-700 dark:text-white transition-all font-mono tracking-widest">
                            </div>
                            <div>
                                <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">🌐 Nombre de Plataforma</label>
                                <input type="text" name="platform_url" value="{{ $client->platform_url ?: 'GPS Control' }}" required
                                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 h-11 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 text-sm font-bold text-gray-700 dark:text-white transition-all">
                            </div>
                        </div>

                        <div class="border-t border-gray-100 dark:border-gray-800 pt-6">
                            <h4 class="text-xs font-black uppercase tracking-widest text-brand-600 mb-4 flex items-center gap-2">
                                <span class="material-symbols-outlined text-base">link</span>
                                Accesos Directos (Pegar Enlaces)
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">💻 Acceso PC (URL Web)</label>
                                    <input type="url" name="platform_pc_url" value="{{ $client->platform_pc_url ?: 'https://gps.gpscontrol.com' }}" placeholder="https://..." required
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 h-11 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 text-xs text-gray-700 dark:text-white transition-all">
                                </div>
                                <div>
                                    <label class="mb-2 block text-xs font-bold uppercase tracking-widest text-gray-500">📱 Acceso Móvil (URL App)</label>
                                    <input type="url" name="platform_mobile_url" value="{{ $client->platform_mobile_url ?: 'https://m.gpscontrol.com' }}" placeholder="https://..." required
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 h-11 w-full rounded-xl border border-gray-200 bg-transparent px-4 py-2.5 text-xs text-gray-700 dark:text-white transition-all">
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-2">
                            <button type="submit"
                                class="flex items-center gap-2 rounded-xl bg-gray-900 px-6 py-3 text-xs font-black uppercase tracking-widest text-white shadow-lg hover:bg-black transition-all active:scale-95 dark:bg-brand-600">
                                <span class="material-symbols-outlined text-sm">save</span>
                                Guardar Credenciales
                            </button>
                        </div>
                    </form>
                </x-common.component-card>

                {{-- ── Calendario de Pagos Premium ────────────────────────── --}}
                <x-common.component-card title="Calendario de Pagos" desc="Cronograma de cuotas y servicios contratados.">
                    <div class="overflow-hidden rounded-2xl border border-gray-100 dark:border-gray-800 shadow-xs">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-900/50 text-[10px] uppercase tracking-widest text-gray-400 font-black">
                                <tr>
                                    <th class="px-6 py-4">Fecha Venc.</th>
                                    <th class="px-6 py-4">Concepto</th>
                                    <th class="px-6 py-4">Monto ($)</th>
                                    <th class="px-6 py-4">Estado</th>
                                    <th class="px-6 py-4 text-center">Bot</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($client->payments()->orderBy('due_date')->get() as $payment)
                                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <span class="material-symbols-outlined text-gray-400 text-sm">calendar_month</span>
                                                <span class="font-black text-gray-900 dark:text-white">{{ $payment->due_date ? $payment->due_date->format('d M, Y') : 'Sin fecha' }}</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $payment->concept ?? 'Cuota de Servicio' }}</span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="font-black text-brand-600 dark:text-brand-400">${{ number_format($payment->amount, 2) }}</span>
                                        </td>
                                        <td class="px-6 py-4">
                                            @php
                                                $pStatus = $payment->status; // Asumiendo que tiene un Enum o string
                                                $isOverdue = $payment->due_date && $payment->due_date->copy()->startOfDay()->isBefore(now()->startOfDay()) && $payment->status !== 'validated';
                                                $isToday = $payment->due_date && $payment->due_date->copy()->startOfDay()->isSameDay(now()->startOfDay()) && $payment->status !== 'validated';
                                            @endphp
                                            <span class="inline-flex items-center rounded-lg px-2.5 py-1 text-[10px] font-black uppercase tracking-wider {{ $isOverdue ? 'bg-red-100 text-red-700' : ($isToday ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400') }}">
                                                {{ $isOverdue ? 'Vencido' : ($isToday ? 'Hoy' : 'Pendiente') }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <button onclick="sendCredentials('{{ $payment->id }}')" 
                                                class="h-8 w-8 inline-flex items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white transition-all shadow-sm tooltip"
                                                title="Enviar Credenciales por WhatsApp">
                                                <span class="material-symbols-outlined text-lg">send_to_mobile</span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-10 text-center">
                                            <div class="flex flex-col items-center gap-2 text-gray-400">
                                                <span class="material-symbols-outlined text-4xl">payments</span>
                                                <p class="text-xs font-bold uppercase tracking-widest">No hay pagos programados</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-common.component-card>

                <x-common.component-card title="Bitácora de Actividad" desc="Registro de interacciones y cambios de estado.">
                    <form action="{{ route('crm.add-log', $client) }}" method="POST" class="mb-8">
                        @csrf
                        <div class="flex flex-col sm:flex-row gap-3">
                            <input type="text" name="notes" placeholder="Registrar una nueva observación..." required
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-600 h-11 flex-1 rounded-xl border border-gray-200 bg-gray-50/50 px-4 py-2.5 text-sm text-gray-700 dark:text-white transition-all">
                            <button type="submit"
                                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-gray-900 px-6 text-xs font-black uppercase tracking-widest text-white shadow-lg hover:bg-black transition-all active:scale-95 dark:bg-brand-600">
                                <span class="material-symbols-outlined text-sm">add_comment</span>
                                Registrar
                            </button>
                        </div>
                    </form>

                    <div class="space-y-6 relative before:absolute before:left-5 before:top-2 before:bottom-2 before:w-px before:bg-gray-100 dark:before:bg-gray-800">
                        @foreach ($client->statusHistories as $log)
                            <div class="relative pl-12">
                                <div class="absolute left-3 top-0 flex h-4 w-4 items-center justify-center rounded-full bg-white dark:bg-gray-800 ring-4 ring-gray-50 dark:ring-gray-900">
                                    <div class="h-2 w-2 rounded-full bg-brand-500 shadow-sm shadow-brand-500/50"></div>
                                </div>
                                <div class="rounded-2xl border border-gray-100 bg-gray-50/30 p-4 dark:border-gray-700/50 dark:bg-gray-900/30">
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-2">
                                        <p class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-tight">{{ $log->changer?->name ?? 'Sistema' }}</p>
                                        <span class="text-[10px] font-bold text-gray-400">{{ $log->created_at->diffForHumans() }}</span>
                                    </div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">{{ $log->notes }}</p>
                                    @if ($log->old_status && $log->new_status && $log->old_status !== $log->new_status)
                                        <div class="inline-flex items-center gap-2 mt-3 p-2 rounded-lg bg-white/50 dark:bg-white/5 border border-gray-100 dark:border-gray-800">
                                            <span class="text-[9px] font-black uppercase tracking-widest text-gray-400">{{ \App\CrmStatus::tryFrom($log->old_status)?->label() ?? $log->old_status }}</span>
                                            <span class="material-symbols-outlined text-gray-300 text-sm">arrow_forward</span>
                                            <span class="text-[9px] font-black uppercase tracking-widest text-brand-600">{{ \App\CrmStatus::tryFrom($log->new_status)?->label() ?? $log->new_status }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-common.component-card>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    function sendCredentials(paymentId) {
        Swal.fire({
            title: '¿Enviar credenciales?',
            text: "Se generará el acceso y se enviará por WhatsApp mediante el Bot.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#4f46e5',
            cancelButtonColor: '#ef4444',
            confirmButtonText: 'Sí, enviar ahora',
            cancelButtonText: 'Cancelar',
            showLoaderOnConfirm: true,
            preConfirm: () => {
                return fetch(`{{ route('crm.send-credentials', $client->id) }}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(response => {
                    if (!response.ok) throw new Error(response.statusText);
                    return response.json();
                })
                .catch(error => {
                    Swal.showValidationMessage(`Error: ${error}`);
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: '¡Enviado!',
                    text: result.value.message,
                    icon: 'success',
                    timer: 3000,
                    showConfirmButton: false
                });
            }
        });
    }
    </script>
    <style>
        .animate-fadeIn { animation: fadeIn 0.5s ease-out forwards; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
    @endpush
@endsection
