@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-common.page-breadcrumb pageTitle="Nuevo Ticket" />
        <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-gray-100 dark:bg-gray-700 px-4 py-2.5 text-sm font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-200 transition-all">
            <span class="material-symbols-outlined text-sm">arrow_back</span> Volver
        </a>
    </div>

    <div class="rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 p-6">
        <form action="{{ route('tickets.store') }}" method="POST" class="space-y-6">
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

            {{-- Description --}}
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 dark:text-gray-400 mb-1.5">Descripción del Problema *</label>
                <textarea name="description" rows="6" required placeholder="Describe el problema con el mayor detalle posible..."
                    class="w-full rounded-xl border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500 transition-all resize-none">{{ old('description') }}</textarea>
                @error('description') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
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
