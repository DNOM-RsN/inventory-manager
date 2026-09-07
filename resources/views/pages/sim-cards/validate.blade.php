@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Recepción de Lote: {{ $batch->name }}" />
            <div>
                <span
                    class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset bg-blue-50 text-blue-700 ring-blue-700/10 dark:bg-blue-400/10 dark:text-blue-400 dark:ring-blue-400/30">
                    RECEPCIÓN DE SIM CARDS
                </span>
            </div>
            <x-ui.button variant="outline" size="sm" href="{{ route('sim-cards.index') }}">
                <span class="material-symbols-outlined !text-sm">arrow_back</span>
                Volver al Listado
            </x-ui.button>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Left Column: Instructions -->
            <div class="lg:col-span-7 xl:col-span-8">
                <div
                    class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 h-full">
                    <div class="border-b border-gray-100 p-5 dark:border-gray-800 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100 text-blue-600 dark:bg-blue-500/20 dark:text-blue-400">
                                <span class="material-symbols-outlined">sim_card</span>
                            </div>
                            <h3 class="text-base font-black text-gray-900 dark:text-white">Instrucciones de Recepción</h3>
                        </div>
                    </div>
                    <div class="p-8 flex flex-col items-center justify-center text-center h-full min-h-[300px]">
                        <div
                            class="w-20 h-20 bg-blue-50 rounded-full flex items-center justify-center mb-4 dark:bg-blue-900/20">
                            <span class="material-symbols-outlined text-4xl text-blue-500">qr_code_scanner</span>
                        </div>
                        <h4 class="text-xl font-bold text-gray-900 dark:text-white mb-2">Escanear o Ingresar Códigos</h4>
                        <p class="text-gray-500 max-w-md mx-auto mb-6">
                            Puedes ingresar el <strong>Código de Caja</strong> (ej. 001) para recibir todas las SIMs de esa
                            caja, o escanear/pegar una lista de <strong>ICCIDs</strong> individuales.
                        </p>
                        <div class="text-sm text-gray-400 bg-gray-50 dark:bg-gray-900/50 p-4 rounded-xl max-w-sm">
                            <p class="font-bold mb-1">Formatos Soportados:</p>
                            <ul class="text-left list-disc pl-5 space-y-1">
                                <li>Caja: <code class="text-blue-500">001-001</code> (Si aplica) o <code
                                        class="text-blue-500">001</code></li>
                                <li>ICCID: <code class="text-emerald-500">8952...</code> (19-20 dígitos)</li>
                                <li>Lista: Múltiples líneas soportadas</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats and Form Area -->
            <div class="lg:col-span-5 xl:col-span-4 space-y-6">
                <!-- Progress Card -->
                <div
                    class="overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-4">Progreso del Lote</h3>
                    <div class="flex items-end justify-between mb-2">
                        <div>
                            <span
                                class="text-3xl font-black text-gray-900 dark:text-white">{{ $batch->received_count }}</span>
                            <span class="text-sm font-bold text-gray-400">/ {{ $batch->sim_cards_count }} recibidas</span>
                        </div>
                        @php
                            $percentage =
                                $batch->sim_cards_count > 0
                                    ? round(($batch->received_count / $batch->sim_cards_count) * 100)
                                    : 0;
                        @endphp
                        <span
                            class="text-lg font-black {{ $percentage == 100 ? 'text-emerald-500' : 'text-blue-600' }}">{{ $percentage }}%</span>
                    </div>
                    <div class="h-3 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                        <div class="h-full rounded-full transition-all duration-1000 {{ $percentage == 100 ? 'bg-emerald-500' : 'bg-blue-600 shadow-[0_0_15px_rgba(37,99,235,0.4)]' }}"
                            style="width: {{ $percentage }}%"></div>
                    </div>
                </div>

                <!-- Manual Validation Form -->
                <div
                    class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="border-b border-gray-100 p-5 dark:border-gray-800">
                        <h3 class="text-base font-black text-gray-900 dark:text-white">Procesar Recepción</h3>
                    </div>
                    <form id="validationForm" action="{{ route('sim-cards.validate.action', $batch) }}" method="POST"
                        class="p-6 space-y-4">
                        @csrf
                        <div>
                            <label for="warehouse_id"
                                class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">Almacén de
                                Destino</label>
                            <select name="warehouse_id" id="warehouse_id" required
                                class="block w-full rounded-xl border-gray-300 bg-gray-50 p-3 text-sm font-bold text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="qr_content"
                                class="block text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">
                                Box / ICCIDs
                            </label>
                            <textarea name="qr_content" id="qr_content" rows="4" required autofocus
                                class="block w-full rounded-xl border-gray-300 bg-gray-50 p-4 font-mono text-[11px] text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200"
                                placeholder="Escanea o escribe aquí..."></textarea>
                        </div>

                        <x-ui.button type="submit" id="submit-btn" variant="primary" fullWidth="true" size="lg"
                            className="!shadow-lg shadow-blue-900/!20">
                            <span class="material-symbols-outlined">inventory_2</span>
                            CONFIRMAR RECEPCIÓN
                        </x-ui.button>
                    </form>
                </div>

                <!-- Session Messages -->
                @if (session('success'))
                    <div class="rounded-xl bg-emerald-50 p-4 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <div class="flex gap-3">
                            <span class="material-symbols-outlined">check_circle</span>
                            <p class="text-sm font-bold">{{ session('success') }}</p>
                        </div>
                    </div>
                @endif
                @if (session('error'))
                    <div class="rounded-xl bg-red-50 p-4 text-red-700 dark:bg-red-500/10 dark:text-red-400">
                        <div class="flex gap-3">
                            <span class="material-symbols-outlined">error</span>
                            <p class="text-sm font-bold">{{ session('error') }}</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
