@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb pageTitle="Nuevo Ticket" />
        <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-gray-100 dark:bg-gray-700 px-4 py-2.5 text-sm font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-200 transition-all">
            <span class="material-symbols-outlined text-sm">arrow_back</span> Volver
        </a>
    </div>

    <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 p-6" x-data="ticketForm()">
        <form action="{{ route('tickets.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            {{-- Subject --}}
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1.5">Asunto del Ticket *</label>
                <input type="text" name="subject" value="{{ old('subject') }}" required
                    placeholder="Ej: GPS sin transmitir — Placa ABC-123"
                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                @error('subject') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- 2-col: Priority + Assigned To --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1.5">Prioridad *</label>
                    <select name="priority" required class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500">
                        @foreach($priorities as $key => $label)
                        <option value="{{ $key }}" {{ old('priority') == $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1.5">Asignar a Técnico</label>
                    <select name="assigned_to" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500">
                        <option value="">— Sin Asignar —</option>
                        @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ old('assigned_to') == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Vehicle Info --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1.5">Placa del Vehículo</label>
                    <input type="text" name="vehicle_plate" value="{{ old('vehicle_plate') }}" placeholder="ABC-123"
                        x-model="plate" @input.debounce.500ms="checkPlate()"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500">

                    <!-- History Alert -->
                    <template x-if="history.count > 0 && plate.trim().length > 3">
                        <div class="mt-2 p-3 rounded-lg bg-yellow-50 border border-yellow-200 dark:bg-yellow-900/20 dark:border-yellow-700/50 transform transition-all">
                            <div class="flex items-start gap-2">
                                <span class="material-symbols-outlined text-yellow-600 dark:text-yellow-500 text-lg">history</span>
                                <div class="text-xs text-yellow-800 dark:text-yellow-400">
                                    <strong class="font-bold">¡Atención!</strong> Este vehículo tiene <strong x-text="history.count"></strong> ticket(s) previos.
                                    El último: <strong x-text="history.last_date"></strong> (<span x-text="history.last_status"></span>).
                                    <a :href="history.history_url" target="_blank" class="font-bold underline hover:text-yellow-900 dark:hover:text-yellow-300">Ver historial completo</a>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1.5">Modelo de Vehículo</label>
                    <input type="text" name="vehicle_info" value="{{ old('vehicle_info') }}" placeholder="Ej: Toyota Hilux 2024"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1.5">Ubicación Actual</label>
                    <input type="text" name="location" value="{{ old('location') }}" placeholder="Ej: Predio SPS"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1.5">IMEI del GPS</label>
                    <input type="text" name="imei" value="{{ old('imei') }}" placeholder="15 dígitos"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1.5">Tipo de Corte</label>
                    <select name="cut_type" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500">
                        <option value="">— N/A —</option>
                        @foreach(['bomba','ignicion','star','pedal','modulo','pulso_negativo'] as $cut)
                        <option value="{{ $cut }}" {{ old('cut_type') == $cut ? 'selected' : '' }}>{{ ucfirst($cut) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Client Info --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1.5">Pertenencia / Cliente *</label>
                    <select name="client_type" x-model="clientType" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500">
                        <option value="interno">Cliente Interno (Propio)</option>
                        <option value="financiera">Financiera / Ubicación Base</option>
                        <option value="externo">Tercero / Cliente Externo</option>
                    </select>
                </div>

                <div x-show="clientType === 'financiera'" style="display: none;" x-transition>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1.5">Seleccionar Financiera *</label>
                    <select name="client_id" :required="clientType === 'financiera'" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500">
                        <option value="">— Seleccionar —</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}" {{ old('client_id') == $client->id ? 'selected' : '' }}>{{ $client->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="clientType === 'externo'" style="display: none;" x-transition>
                    <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1.5">Nombre del Cliente Externo *</label>
                    <input type="text" name="client_name" :required="clientType === 'externo'" value="{{ old('client_name') }}" placeholder="Ej: Juan Pérez"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500">
                </div>
            </div>

            {{-- Description --}}
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1.5">Descripción del Problema *</label>
                <textarea name="description" rows="6" required placeholder="Describe el problema con el mayor detalle posible..."
                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500 transition-all resize-none">{{ old('description') }}</textarea>
                @error('description') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Evidence (Optional) --}}
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1.5">Evidencia / Captura de Plataforma (Opcional)</label>
                <input type="file" name="evidence" accept="image/*,.pdf" class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500">
                <p class="text-[10px] text-gray-400 mt-1">Sube una captura de pantalla que demuestre el reporte o fallo en plataforma.</p>
                @error('evidence') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 dark:border-gray-600 px-5 py-2.5 text-sm font-bold text-gray-600 dark:text-gray-300">Cancelar</a>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-6 py-2.5 text-sm font-black text-white hover:bg-brand-700 shadow-lg shadow-brand-200 dark:shadow-none transition-all">
                    <span class="material-symbols-outlined text-sm">send</span> Crear Ticket
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function ticketForm() {
        return {
            plate: '{{ old("vehicle_plate") }}',
            history: { count: 0 },
            clientType: '{{ old("client_type", "interno") }}',

            init() {
                if (this.plate) {
                    this.checkPlate();
                }
            },

            async checkPlate() {
                if (!this.plate || this.plate.trim().length < 4) {
                    this.history = { count: 0 };
                    return;
                }

                try {
                    const response = await fetch(`{{ route('tickets.check-plate') }}?plate=${encodeURIComponent(this.plate.trim())}`);
                    if (response.ok) {
                        this.history = await response.json();
                    }
                } catch (error) {
                    console.error("Error al consultar historial", error);
                }
            }
        }
    }
</script>
@endpush
