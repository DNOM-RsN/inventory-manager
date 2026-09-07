@extends('layouts.app')

@section('content')
            <h1 class="mb-6 text-xl font-bold text-gray-800 dark:text-white">Nueva Venta y Contrato</h1>

            <form action="{{ route('sales.store') }}" method="POST">
                @csrf
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <!-- Left Column: Sales Details -->
                    <div class="space-y-6 lg:col-span-2">

                        <!-- Client Selection -->
                        <div
                            class="rounded-xl border border-gray-200 bg-white p-4 sm:p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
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
                                            <option value="{{ $client->id }}" class="py-1 px-2">{{ $client->name }} ({{ $client->email }})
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
                            class="rounded-xl border border-gray-200 bg-white p-4 sm:p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                            <h2 class="mb-4 text-lg font-semibold text-gray-800 dark:text-white">2. Equipos y Materiales</h2>
                            
                            <div class="space-y-4">
                                <!-- GPS -->
                                <div>
                                    <label for="gps_device_ids"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">Seleccionar
                                        Dispositivos GPS</label>
                                    <select name="gps_device_ids[]" id="gps_device_ids" multiple
                                        class="mt-1 block h-24 w-full rounded-lg border-gray-300 bg-gray-50 p-2 text-sm text-gray-900 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                        @foreach ($gpsDevices as $gps)
                                            <option value="{{ $gps->id }}" class="py-1 px-2 my-0.5 rounded-md">{{ $gps->imei }} -
                                                {{ $gps->equipmentModel->name ?? 'Sin nombre' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- SIM Cards -->
                                <div>
                                    <label for="sim_card_ids"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">Seleccionar
                                        Tarjetas SIM</label>
                                    <select name="sim_card_ids[]" id="sim_card_ids" multiple
                                        class="mt-1 block h-24 w-full rounded-lg border-gray-300 bg-gray-50 p-2 text-sm text-gray-900 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                        @foreach ($simCards as $sim)
                                            <option value="{{ $sim->id }}" class="py-1 px-2 my-0.5 rounded-md">{{ $sim->iccid }} -
                                                {{ $sim->batch->brand ?? 'N/A' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Accesorios -->
                                <div>
                                    <label for="accessory_ids"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">Seleccionar
                                        Accesorios / Sensores</label>
                                    <select name="accessory_ids[]" id="accessory_ids" multiple
                                        class="mt-1 block h-24 w-full rounded-lg border-gray-300 bg-gray-50 p-2 text-sm text-gray-900 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                        @foreach ($accessories as $acc)
                                            <option value="{{ $acc->id }}" class="py-1 px-2 my-0.5 rounded-md">{{ $acc->unique_code }} -
                                                {{ $acc->accessoryType->name ?? 'N/A' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Materiales -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Materiales (Cantidades)</label>
                                    <div class="grid grid-cols-2 gap-4">
                                        @foreach ($materials as $mat)
                                            <div class="flex items-center justify-between bg-gray-50 dark:bg-gray-800 p-2 rounded-lg border border-gray-200 dark:border-gray-700">
                                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $mat->name }} (Max: {{ $mat->quantity }})</span>
                                                <input type="number" name="materials[{{ $mat->id }}]" min="0" max="{{ $mat->quantity }}" value="0" class="w-20 rounded border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white px-2 py-1 text-sm text-center">
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <p class="mt-1 text-xs text-gray-500">Mantén presionado Ctrl (Windows) o Cmd (Mac) para
                                    seleccionar múltiples en las listas desplegables.</p>
                            </div>
                        </div>

                    </div>

                    <!-- Right Column: Contract & Payment -->
                    <div class="space-y-6 lg:col-span-1">
                        <div
                            class="rounded-xl border border-gray-200 bg-white p-4 sm:p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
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
                                            <option value="{{ $type->id }}" data-price="{{ $type->price }}"
                                                data-months="{{ $type->billing_period_months }}" class="py-1 px-2">
                                                {{ $type->name }} - {{ format_currency($type->price) }} /
                                                {{ $type->billing_period_months }} mes(es)
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Start Date (Flatpickr) -->
                                <div>
                                    <label for="start_date"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        <span class="flex items-center gap-1.5">
                                            <svg class="h-4 w-4 text-brand-500" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            Fecha de Inicio
                                        </span>
                                    </label>
                                    <div class="relative mt-1">
                                        <input type="text" name="start_date" id="start_date" required readonly
                                            placeholder="Seleccionar fecha..."
                                            class="flatpickr-date block w-full cursor-pointer rounded-lg border border-gray-300 bg-gray-50 p-2.5 pr-10 text-sm text-gray-900 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                            <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                        </div>
                                    </div>
                                </div>

                                <!-- Next Payment Date (Flatpickr) -->
                                <div>
                                    <label for="next_payment_date"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        <span class="flex items-center gap-1.5">
                                            <svg class="h-4 w-4 text-green-500" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            Fecha Próximo Pago
                                        </span>
                                    </label>
                                    <div class="relative mt-1">
                                        <input type="text" name="next_payment_date" id="next_payment_date" required
                                            readonly placeholder="Seleccionar fecha..."
                                            class="flatpickr-date block w-full cursor-pointer rounded-lg border border-gray-300 bg-gray-50 p-2.5 pr-10 text-sm text-gray-900 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                            <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24"
                                                stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                        </div>
                                    </div>
                                    <p class="mt-1 text-xs text-brand-600">Se ajusta automáticamente al cambiar el plan.</p>
                                </div>

                                <!-- Price Override -->
                                <div>
                                    <label for="price_override"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300">Precio
                                        Personalizado
                                        (Opcional)</label>
                                    <div class="relative mt-1">
                                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                            <span class="text-gray-500 sm:text-sm">{{ app_setting('currency_symbol', 'L.') }}</span>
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
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Detect dark mode
                const isDark = document.documentElement.classList.contains('dark');

                const flatpickrOptions = {
                    dateFormat: 'Y-m-d',
                    allowInput: false,
                    disableMobile: true,
                };

                // Fecha de inicio – defaults to today
                const startPicker = flatpickr('#start_date', {
                    ...flatpickrOptions,
                    defaultDate: 'today',
                    onChange: function(selectedDates) {
                        // Auto-advance next_payment_date by the selected plan's billing months
                        const select = document.getElementById('contract_type_id');
                        const months = select.options[select.selectedIndex] ?
                            parseInt(select.options[select.selectedIndex].getAttribute('data-months')) ||
                            1 :
                            1;

                        if (selectedDates.length && nextPicker) {
                            const nextDate = new Date(selectedDates[0]);
                            nextDate.setMonth(nextDate.getMonth() + months);
                            nextPicker.setDate(nextDate, true);
                        }
                    }
                });

                // Fecha próximo pago – defaults to today + 1 month
                const defaultNext = new Date();
                defaultNext.setMonth(defaultNext.getMonth() + 1);

                const nextPicker = flatpickr('#next_payment_date', {
                    ...flatpickrOptions,
                    defaultDate: defaultNext,
                });

                // When plan changes: recalculate next payment date from start date
                document.getElementById('contract_type_id').addEventListener('change', function() {
                    const months = parseInt(this.options[this.selectedIndex].getAttribute('data-months')) || 1;
                    const startDate = startPicker.selectedDates[0];
                    if (startDate && nextPicker) {
                        const nextDate = new Date(startDate);
                        nextDate.setMonth(nextDate.getMonth() + months);
                        nextPicker.setDate(nextDate, true);
                    }
                });
            });
        </script>
    @endpush
@endsection
