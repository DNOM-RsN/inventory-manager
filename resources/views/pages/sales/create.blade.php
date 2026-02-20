@extends('layouts.app')

@section('content')
    <div
        class="main-content group-data-[sidebar-size=lg]:xl:ml-[300px] group-data-[sidebar-size=lg]:ltr:ml-[300px] group-data-[sidebar-size=lg]:rtl:mr-[300px] group-data-[sidebar-size=sm]:xl:ml-[80px] group-data-[sidebar-size=sm]:ltr:ml-[80px] group-data-[sidebar-size=sm]:rtl:mr-[80px] group-data-[sidebar-size=hidden]:xl:ml-0 transition-all duration-300">
        <div class="p-6">
            <h1 class="mb-6 text-xl font-bold text-gray-800 dark:text-white">Nueva Venta y Contrato</h1>

            <form action="{{ route('sales.store') }}" method="POST">
                @csrf
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <!-- Left Column: Sales Details -->
                    <div class="space-y-6 lg:col-span-2">

                        <!-- Client Selection -->
                        <div
                            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                            <h2 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white">1. Cliente</h2>
                            <div class="space-y-4">
                                <div>
                                    <label for="client_id"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">Seleccionar
                                        Cliente</label>
                                    <select name="client_id" id="client_id" required
                                        class="mt-1 block w-full rounded-lg border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                        <option value="">-- Seleccione --</option>
                                        @foreach ($clients as $client)
                                            <option value="{{ $client->id }}">{{ $client->name }} ({{ $client->email }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <p class="mt-1 text-xs text-gray-500">¿No encuentras al cliente? <a
                                            href="{{ route('clients.create') }}"
                                            class="text-brand-600 hover:underline">Crear nuevo</a></p>
                                </div>
                            </div>
                        </div>

                        <!-- GPS Devices -->
                        <div
                            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                            <h2 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white">2. Dispositivos GPS</h2>
                            <div>
                                <label for="gps_device_ids"
                                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">Seleccionar
                                    Dispositivos (Stock)</label>
                                <select name="gps_device_ids[]" id="gps_device_ids" multiple required
                                    class="mt-1 block h-40 w-full rounded-lg border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    @foreach ($gpsDevices as $gps)
                                        <option value="{{ $gps->id }}">{{ $gps->imei }} -
                                            {{ $gps->name ?? 'Sin nombre' }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500">Mantén presionado Ctrl (Windows) o Cmd (Mac) para
                                    seleccionar múltiples.</p>
                            </div>
                        </div>

                    </div>

                    <!-- Right Column: Contract & Payment -->
                    <div class="space-y-6 lg:col-span-1">
                        <div
                            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                            <h2 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white">3. Plan y Contrato</h2>

                            <div class="space-y-4">
                                <!-- Contract Type -->
                                <div>
                                    <label for="contract_type_id"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tipo de
                                        Plan</label>
                                    <select name="contract_type_id" id="contract_type_id" required
                                        class="mt-1 block w-full rounded-lg border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                        onchange="updatePrice()">
                                        <option value="">-- Seleccione --</option>
                                        @foreach ($contractTypes as $type)
                                            <option value="{{ $type->id }}" data-price="{{ $type->price }}">
                                                {{ $type->name }} - ${{ number_format($type->price, 2) }} /
                                                {{ $type->billing_period_months }} mes(es)
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Start Date -->
                                <div>
                                    <label for="start_date"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">Fecha de
                                        Inicio</label>
                                    <input type="date" name="start_date" id="start_date" required
                                        value="{{ date('Y-m-d') }}"
                                        class="mt-1 block w-full rounded-lg border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                </div>

                                <!-- Next Payment Date -->
                                <div>
                                    <label for="next_payment_date"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">Fecha Próximo
                                        Pago</label>
                                    <input type="date" name="next_payment_date" id="next_payment_date" required
                                        value="{{ date('Y-m-d', strtotime('+1 month')) }}"
                                        class="mt-1 block w-full rounded-lg border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    <p class="mt-1 text-xs text-brand-600">Fecha de pago individual configurable.</p>
                                </div>

                                <!-- Price Override -->
                                <div>
                                    <label for="price_override"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">Precio
                                        Personalizado
                                        (Opcional)</label>
                                    <div class="relative mt-1">
                                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                            <span class="text-gray-500 sm:text-sm">$</span>
                                        </div>
                                        <input type="number" name="price_override" id="price_override" step="0.01"
                                            class="block w-full rounded-lg border-gray-300 bg-gray-50 p-2.5 pl-7 text-sm text-gray-900 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                            placeholder="Dejar vacío para usar precio de lista">
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="flex flex-col gap-3">
                            <button type="submit"
                                class="btn btn-primary inline-flex w-full items-center justify-center gap-2 rounded-lg bg-brand-600 px-4 py-3 text-sm font-bold text-white transition-all hover:bg-brand-700 hover:shadow-lg hover:shadow-brand-500/30 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                Confirmar Venta
                            </button>
                            <a href="{{ route('sales.index') }}"
                                class="btn btn-secondary inline-flex w-full items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-gray-200">
                                Cancelar
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function updatePrice() {
            // Optional: Auto-fill override price or visual feedback
            // const select = document.getElementById('contract_type_id');
            // const price = select.options[select.selectedIndex].getAttribute('data-price');
            // document.getElementById('price_override').placeholder = price ? "Precio lista: $" + price : "";
        }
    </script>
@endsection
