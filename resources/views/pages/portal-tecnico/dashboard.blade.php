@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <x-common.page-breadcrumb pageTitle="Dashboard Técnico" />
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Bienvenido, <strong>{{ $user->name }}</strong>. Aquí tienes un resumen de tu actividad.</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" @click="$dispatch('open-modal', 'generate-ticket-modal')"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-black text-white hover:bg-brand-700 transition-all">
                <span class="material-symbols-outlined text-sm">add_circle</span> Nuevo Ticket
            </button>
        </div>
    </div>

    {{-- Quick Actions --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <a href="{{ route('inventory.gps-devices.programming') }}" class="group relative flex flex-col items-center justify-center gap-2 rounded-2xl border border-indigo-200 bg-indigo-50 p-6 text-indigo-700 transition-all hover:-translate-y-1 hover:shadow-lg dark:border-indigo-500/20 dark:bg-indigo-500/10 dark:text-indigo-400">
            <span class="material-symbols-outlined text-4xl mb-2 group-hover:scale-110 transition-transform">qr_code_scanner</span>
            <span class="text-sm font-black uppercase tracking-widest">Programar GPS</span>
            <span class="text-xs font-medium opacity-80 text-center">Escanear y vincular equipos</span>
        </a>

        <a href="{{ route('tecnico-portal.tickets') }}" class="group relative flex flex-col items-center justify-center gap-2 rounded-2xl border border-sky-200 bg-sky-50 p-6 text-sky-700 transition-all hover:-translate-y-1 hover:shadow-lg dark:border-sky-500/20 dark:bg-sky-500/10 dark:text-sky-400">
            <span class="material-symbols-outlined text-4xl mb-2 group-hover:scale-110 transition-transform">assignment</span>
            <span class="text-sm font-black uppercase tracking-widest">Mis Tickets</span>
            <span class="text-xs font-medium opacity-80 text-center">Gestionar servicios técnicos</span>
        </a>

        <a href="{{ route('tecnico-portal.commissions') }}" class="group relative flex flex-col items-center justify-center gap-2 rounded-2xl border-amber-200 bg-amber-50 p-6 text-amber-700 transition-all hover:-translate-y-1 hover:shadow-lg dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-400">
            <span class="material-symbols-outlined text-4xl mb-2 group-hover:scale-110 transition-transform">payments</span>
            <span class="text-sm font-black uppercase tracking-widest">Mis Comisiones</span>
            <span class="text-xs font-medium opacity-80 text-center">Revisar pagos pendientes</span>
        </a>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <div class="h-12 w-12 rounded-2xl bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center text-blue-600 dark:text-blue-400">
                    <span class="material-symbols-outlined text-2xl">confirmation_number</span>
                </div>
                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Activos</span>
            </div>
            <div>
                <p class="text-3xl font-black text-gray-900 dark:text-white">{{ $activeTicketsCount }}</p>
                <p class="text-sm font-bold text-gray-500 dark:text-gray-400 mt-1">Tickets Pendientes</p>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <div class="h-12 w-12 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                    <span class="material-symbols-outlined text-2xl">memory</span>
                </div>
                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Hoy</span>
            </div>
            <div>
                <p class="text-3xl font-black text-gray-900 dark:text-white">{{ $gpsProgrammedToday }}</p>
                <p class="text-sm font-bold text-gray-500 dark:text-gray-400 mt-1">GPS Programados Hoy</p>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <div class="h-12 w-12 rounded-2xl bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center text-amber-600 dark:text-amber-400">
                    <span class="material-symbols-outlined text-2xl">attach_money</span>
                </div>
                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Pendiente</span>
            </div>
            <div>
                <p class="text-3xl font-black text-gray-900 dark:text-white">${{ number_format($pendingCommissions, 2) }}</p>
                <p class="text-sm font-bold text-gray-500 dark:text-gray-400 mt-1">Comisiones por Cobrar</p>
            </div>
        </div>
    </div>

    {{-- Recent Tickets --}}
    <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-white/5 dark:bg-gray-900 overflow-hidden">
        <div class="border-b border-gray-100 bg-gray-50/50 px-6 py-4 dark:border-gray-800 dark:bg-white/2 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800 dark:text-white/90 flex items-center gap-2">
                <span class="material-symbols-outlined text-brand-600">history</span>
                Tickets Activos Recientes
            </h3>
            <a href="{{ route('tecnico-portal.tickets') }}" class="text-sm font-bold text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">Ver todos</a>
        </div>
        
        @if($recentTickets->isEmpty())
        <div class="p-8 text-center">
            <p class="text-sm text-gray-500 dark:text-gray-400">No tienes tickets activos en este momento.</p>
        </div>
        @else
        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            @foreach($recentTickets as $ticket)
            <div class="p-4 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors flex items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="hidden sm:flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-800">
                        <span class="material-symbols-outlined text-gray-500">assignment</span>
                    </div>
                    <div>
                        <a href="{{ route('tecnico-portal.show', $ticket) }}" class="text-sm font-bold text-gray-900 dark:text-white hover:text-brand-600 dark:hover:text-brand-400 transition-colors">
                            {{ Str::limit($ticket->subject, 60) }}
                        </a>
                        <div class="mt-1 flex items-center gap-3 text-xs text-gray-500 dark:text-gray-400">
                            @if($ticket->vehicle_plate || $ticket->license_plate)
                            <span class="flex items-center gap-1 font-mono"><span class="material-symbols-outlined text-[14px]">directions_car</span> {{ $ticket->vehicle_plate ?? $ticket->license_plate }}</span>
                            @endif
                            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">schedule</span> {{ $ticket->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                </div>
                <div>
                    @php echo \App\Helpers\StatusBadge::render($ticket->status); @endphp
                </div>
            </div>
            @endforeach
        </div>
        @endif
    </div>

</div>

{{-- MODAL GENERAR TICKET --}}
<x-ui.modal id="generate-ticket-modal" size="lg">
    <div x-data="generateTicketForm()" class="p-6 lg:p-10">
        <x-ui.modal-header 
            title="Generar Nuevo Ticket" 
            description="Verifica la placa para jalar datos de instalación automáticamente"
            icon="add_circle"
        />
        
        <form @submit.prevent="submitForm" class="space-y-6">
            {{-- Placa --}}
            <div>
                <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Placa del Vehículo</label>
                <div class="flex gap-3">
                    <div class="relative flex-1">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">directions_car</span>
                        <input type="text" x-model="plate" placeholder="Ej: JDC6570" required
                            @keydown.enter.prevent="checkPlate"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white pl-10 pr-4 py-3 text-sm font-bold focus:ring-2 focus:ring-brand-500 uppercase transition-all">
                    </div>
                    <button type="button" @click="checkPlate" :disabled="loading"
                        class="inline-flex items-center gap-2 rounded-xl bg-gray-100 dark:bg-gray-800 px-5 py-3 text-sm font-black text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 disabled:opacity-50 transition-all border border-gray-200 dark:border-gray-700">
                        <span class="material-symbols-outlined text-[20px]" :class="loading ? 'animate-spin' : ''">search</span>
                        <span x-text="loading ? 'Buscando...' : 'Verificar'"></span>
                    </button>
                </div>
            </div>

            {{-- Datos Autocompletados --}}
            <div x-show="found || notFound" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 -translate-y-4" class="space-y-6">
                <div x-show="found" class="grid grid-cols-2 gap-4 p-5 rounded-2xl bg-brand-50/50 dark:bg-brand-500/5 border border-brand-100 dark:border-brand-500/20">
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-brand-600 dark:text-brand-400 mb-1">Modelo</p>
                        <p class="text-sm font-black text-gray-900 dark:text-white" x-text="model || '—'"></p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-brand-600 dark:text-brand-400 mb-1">Financiera</p>
                        <p class="text-sm font-black text-gray-900 dark:text-white" x-text="financiera || '—'"></p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-brand-600 dark:text-brand-400 mb-1">Instalación</p>
                        <p class="text-sm font-black text-gray-900 dark:text-white" x-text="installed_at || '—'"></p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-widest text-brand-600 dark:text-brand-400 mb-1">IMEI GPS</p>
                        <p class="text-sm font-black text-gray-900 dark:text-white font-mono" x-text="imei || '—'"></p>
                    </div>
                </div>

                <div x-show="notFound" class="p-5 rounded-2xl bg-amber-50 dark:bg-amber-500/5 border border-amber-200 dark:border-amber-500/20 text-amber-800 dark:text-amber-400">
                    <div class="flex items-center gap-2 text-sm font-black uppercase tracking-tight">
                        <span class="material-symbols-outlined text-[20px]">warning</span>
                        <p>Placa no encontrada</p>
                    </div>
                    <p class="text-xs mt-1.5 font-medium leading-relaxed opacity-90">No hay registros de esta placa en el sistema. El personal de monitoreo completará los detalles técnicos una vez generado el ticket.</p>
                </div>

                {{-- Tipo de Revisión y Motivo --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Tipo de Revisión</label>
                        <select x-model="revisionType" required
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm font-bold focus:ring-2 focus:ring-brand-500 transition-all">
                            <option value="Domicilio">Domicilio</option>
                            <option value="Financiera">Financiera</option>
                        </select>
                    </div>
                    <div class="flex-1">
                        <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Prioridad</label>
                        <div class="flex items-center gap-4 py-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" x-model="priority" value="medium" class="text-brand-600 focus:ring-brand-500">
                                <span class="text-sm font-bold text-gray-700 dark:text-gray-300">Media</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" x-model="priority" value="urgent" class="text-rose-600 focus:ring-rose-500">
                                <span class="text-sm font-bold text-gray-700 dark:text-gray-300">Urgente</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">Motivo de la Revisión / Falla Reportada</label>
                    <textarea x-model="reason" required rows="4" placeholder="Describe detalladamente el motivo de la revisión..."
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500 resize-none transition-all placeholder:text-gray-400"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" @click="open = false" 
                        class="px-6 py-3 text-sm font-black uppercase tracking-wider text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 transition-colors">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="submitting"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-8 py-3 text-sm font-black text-white hover:bg-brand-700 disabled:opacity-50 transition-all uppercase tracking-widest">
                        <span class="material-symbols-outlined text-[20px]" x-show="!submitting">check_circle</span>
                        <span class="material-symbols-outlined text-[20px] animate-spin" x-show="submitting">sync</span>
                        <span x-text="submitting ? 'Procesando...' : 'Generar Ticket'"></span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-ui.modal>


@push('scripts')
<script>
function generateTicketForm() {
    return {
        plate: '',
        loading: false,
        submitting: false,
        found: false,
        notFound: false,
        model: '',
        financiera: '',
        installed_at: '',
        imei: '',
        reason: '',
        revisionType: 'Domicilio',
        priority: 'urgent',

        async checkPlate() {
            if (!this.plate || this.plate.trim().length < 3) return;
            
            this.loading = true;
            this.found = false;
            this.notFound = false;

            try {
                const response = await fetch(`{{ route('tecnico-portal.check-installation-plate') }}?plate=${encodeURIComponent(this.plate)}`);
                const data = await response.json();

                if (data.exists) {
                    this.found = true;
                    this.model = data.model;
                    this.financiera = data.financiera;
                    this.installed_at = data.installed_at;
                    this.imei = data.imei;
                } else {
                    this.notFound = true;
                    this.model = '';
                    this.financiera = '';
                    this.installed_at = '';
                    this.imei = '';
                }
            } catch (error) {
                console.error("Error checking plate:", error);
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudo verificar la placa.' });
                }
            } finally {
                this.loading = false;
            }
        },

        async submitForm() {
            this.submitting = true;

            try {
                const response = await fetch(`{{ route('tecnico-portal.generate-ticket') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        plate: this.plate,
                        model: this.model,
                        financiera: this.financiera,
                        imei: this.imei,
                        reason: this.reason,
                        revisionType: this.revisionType,
                        priority: this.priority
                    })
                });

                const data = await response.json();

                if (data.success) {
                    if (window.Swal) {
                        await Swal.fire({
                            icon: 'success',
                            title: 'Ticket Generado',
                            text: 'Se ha creado el ticket correctamente.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                    window.location.href = data.redirect;
                } else {
                    throw new Error(data.message || 'Error al generar el ticket');
                }
            } catch (error) {
                console.error("Error submitting ticket:", error);
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Error', text: error.message || 'No se pudo generar el ticket.' });
                }
            } finally {
                this.submitting = false;
            }
        }
    }
}
</script>
@endpush
@endsection
