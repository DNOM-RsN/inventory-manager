@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-3xl" x-data="registerDelivery()">
        <div class="mb-8 flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Registrar Entrega</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Punto de Gestión: <span class="font-bold text-brand-600">{{ $drop->location_name }}</span>
                </p>
            </div>
            <div
                class="px-4 py-2 bg-brand-50 rounded-xl border border-brand-100 dark:bg-brand-500/10 dark:border-brand-500/20">
                <span class="text-[10px] font-bold text-brand-600 uppercase block">Código Requerido</span>
                <span class="text-lg font-mono font-black text-brand-700 dark:text-brand-400">*******</span>
            </div>
        </div>

        <form action="{{ route('inventory.drops.confirm', $drop->id) }}" method="POST" id="deliveryForm">
            @csrf

            <div class="grid grid-cols-1 gap-6">
                <!-- 1. GPS CONFIRMATION -->
                @php $gpsItems = $drop->dropItems->where('distributionItem.itemable_type', 'App\Models\GpsDevice'); @endphp
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-bold text-gray-800 dark:text-white flex items-center gap-2">
                            <span class="material-symbols-outlined text-emerald-500">check_circle</span>
                            GPS Entregados ({{ $gpsItems->count() }})
                        </h3>
                        <div class="flex gap-2">
                            <button type="button" @click="markAllGps(true)"
                                class="text-[10px] font-bold text-emerald-600 uppercase hover:underline">Marcar
                                Todos</button>
                        </div>
                    </div>

                    <div class="space-y-3">
                        @foreach ($gpsItems as $dropItem)
                            @php $gps = $dropItem->distributionItem->itemable; @endphp
                            <div class="flex items-center justify-between p-4 rounded-xl border transition-all"
                                :class="confirmedGps['{{ $dropItem->id }}'] ?
                                    'bg-emerald-50 border-emerald-200 dark:bg-emerald-500/5 dark:border-emerald-500/20' :
                                    'bg-gray-50 border-gray-100 dark:bg-gray-900/50 dark:border-gray-700'">
                                <div class="flex items-center gap-4">
                                    <div
                                        class="flex h-10 w-10 items-center justify-center rounded-full bg-white shadow-sm dark:bg-gray-800">
                                        <span class="material-symbols-outlined text-gray-400"
                                            :class="confirmedGps['{{ $dropItem->id }}'] ? 'text-emerald-500' : ''">router</span>
                                    </div>
                                    <div>
                                        <p class="text-sm font-black text-gray-800 dark:text-gray-200">{{ $gps->imei }}
                                        </p>
                                        <p class="text-[10px] uppercase font-bold text-gray-400">{{ $gps->model }}</p>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="delivered_gps[]" value="{{ $dropItem->id }}"
                                        x-model="confirmedGps['{{ $dropItem->id }}']" class="sr-only peer">
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-emerald-500">
                                    </div>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- 2. MATERIAL CONFIRMATION -->
                @php $materialItems = $drop->dropItems->where('distributionItem.itemable_type', 'App\Models\Material'); @endphp
                @if ($materialItems->count() > 0)
                    <div
                        class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <h3 class="mb-4 text-lg font-bold text-gray-800 dark:text-white flex items-center gap-2">
                            <span class="material-symbols-outlined text-amber-500">category</span>
                            Material Entregado
                        </h3>
                        <div class="space-y-4">
                            @foreach ($materialItems as $dropItem)
                                @php $mat = $dropItem->distributionItem->itemable; @endphp
                                <div
                                    class="group relative rounded-xl border border-gray-100 bg-gray-50/50 p-4 dark:border-gray-700 dark:bg-gray-900/30">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <span class="material-symbols-outlined text-gray-400">inventory_2</span>
                                            <div>
                                                <p class="text-sm font-bold text-gray-700 dark:text-gray-300">
                                                    {{ $mat->name }}</p>
                                                <p class="text-[10px] text-gray-500">Programado p/ ruta: <span
                                                        class="font-bold text-gray-700 dark:text-gray-300">{{ $dropItem->quantity }}</span>
                                                </p>
                                            </div>
                                        </div>
                                        <div class="flex flex-col items-end gap-1">
                                            <span class="text-[9px] font-black text-gray-400 uppercase">Entregado</span>
                                            <div class="flex items-center gap-2">
                                                <button type="button"
                                                    @click="adjQty('{{ $dropItem->id }}', -1, {{ $dropItem->quantity }})"
                                                    class="h-8 w-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-600 shadow-sm">-</button>
                                                <input type="number" name="delivered_materials[{{ $dropItem->id }}]"
                                                    x-model.number="materialQtys['{{ $dropItem->id }}']" min="0"
                                                    max="{{ $dropItem->quantity }}"
                                                    class="w-16 h-8 text-center text-sm font-black rounded-lg border-gray-200 dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                                                <button type="button"
                                                    @click="adjQty('{{ $dropItem->id }}', 1, {{ $dropItem->quantity }})"
                                                    class="h-8 w-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-600 shadow-sm">+</button>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Reintegration logic helper -->
                                    <div class="mt-2 text-[10px] flex items-center gap-1.5"
                                        x-show="materialQtys['{{ $dropItem->id }}'] < {{ $dropItem->quantity }}">
                                        <span class="inline-block w-1 h-1 rounded-full bg-brand-500"></span>
                                        <span class="text-brand-600 font-bold italic">Sobrante de <span
                                                x-text="{{ $dropItem->quantity }} - materialQtys['{{ $dropItem->id }}']"></span>
                                            será reintegrado.</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- 3. GPS FOR REVISION (RETURNS) -->
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-bold text-gray-800 dark:text-white flex items-center gap-2">
                            <span class="material-symbols-outlined text-red-500">keyboard_return</span>
                            GPS Recibidos para Revisión
                        </h3>
                        <button type="button" @click="addReturn()"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-red-50 px-3 text-[11px] font-bold text-red-600 hover:bg-red-100 transition-colors dark:bg-red-500/10 dark:text-red-400">
                            <span class="material-symbols-outlined text-base">add</span>
                            Añadir IMEI
                        </button>
                    </div>

                    <div class="space-y-2">
                        <template x-for="(ret, index) in returns" :key="index">
                            <div class="flex items-center gap-2 animate-fadeIn">
                                <div class="relative flex-1">
                                    <span
                                        class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">barcode</span>
                                    <input type="text" x-model="ret.item_id" :name="'returns[' + index + '][item_id]'"
                                        required placeholder="IMEI del equipo defectuoso"
                                        class="h-10 w-full rounded-xl border-gray-200 bg-gray-50 pl-10 text-sm font-bold focus:border-red-400 focus:ring-red-100 dark:bg-gray-900/50 dark:border-gray-700 dark:text-white">
                                    <input type="hidden" :name="'returns[' + index + '][type]'" value="gps">
                                    <input type="hidden" :name="'returns[' + index + '][quantity]'" value="1">
                                    <input type="hidden" :name="'returns[' + index + '][reason]'" value="revision">
                                </div>
                                <button type="button" @click="removeReturn(index)"
                                    class="h-10 w-10 flex items-center justify-center text-gray-400 hover:text-red-500 transition-colors">
                                    <span class="material-symbols-outlined">delete</span>
                                </button>
                            </div>
                        </template>
                        <div x-show="returns.length === 0"
                            class="py-6 border-2 border-dashed border-gray-100 rounded-2xl flex flex-col items-center justify-center dark:border-gray-700">
                            <p class="text-xs text-gray-400 font-medium">¿Recibió equipos para soporte? Regístrelos aquí.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- 4. VALIDATION CODE -->
                <div
                    class="rounded-2xl border border-brand-200 bg-brand-50/20 p-8 shadow-sm dark:border-brand-500/30 dark:bg-brand-500/5">
                    <div class="max-w-xs mx-auto text-center space-y-4">
                        <label class="block text-sm font-black text-brand-600 uppercase tracking-widest">Código de
                            Validación</label>
                        <input type="text" name="verification_code" required maxlength="8"
                            class="w-full text-center text-3xl font-mono font-black tracking-[0.3em] uppercase h-16 rounded-2xl border-2 border-brand-200 bg-white shadow-inner focus:border-brand-500 focus:ring-brand-500/20 dark:bg-gray-900 dark:border-brand-500/30 dark:text-white"
                            placeholder="********">
                        <p class="text-[10px] text-gray-500">Solicite el código al encargado del punto para finalizar la
                            entrega.</p>
                    </div>
                </div>

                <div class="flex gap-4">
                    <a href="{{ route('inventory.distributions.show', $drop->distribution_id) }}"
                        class="flex-1 h-14 flex items-center justify-center rounded-2xl border border-gray-200 bg-white px-6 text-sm font-bold text-gray-700 hover:bg-gray-50 transition-all dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300">
                        Regresar
                    </a>
                    <button type="button" @click="submitForm()"
                        class="flex-[2] h-14 rounded-2xl bg-brand-600 px-8 text-sm font-bold text-white shadow-lg shadow-brand-200 hover:bg-brand-700 hover:scale-[1.01] active:scale-[0.99] transition-all dark:shadow-none">
                        Finalizar y Registrar Entrega
                    </button>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            function registerDelivery() {
                return {
                    confirmedGps: {
                        @foreach ($gpsItems as $gi)
                            '{{ $gi->id }}': true,
                        @endforeach
                    },
                    materialQtys: {
                        @foreach ($materialItems as $mi)
                            '{{ $mi->id }}': {{ $mi->quantity }},
                        @endforeach
                    },
                    returns: [],

                    markAllGps(val) {
                        Object.keys(this.confirmedGps).forEach(k => this.confirmedGps[k] = val);
                    },

                    adjQty(id, delta, max) {
                        let current = this.materialQtys[id] || 0;
                        let newVal = current + delta;
                        if (newVal >= 0 && newVal <= max) {
                            this.materialQtys[id] = newVal;
                        }
                    },

                    addReturn() {
                        this.returns.push({
                            item_id: ''
                        });
                    },

                    removeReturn(index) {
                        this.returns.splice(index, 1);
                    },

                    submitForm() {
                        Swal.fire({
                            title: '¿Confirmar Entrega?',
                            text: "Se registrarán los equipos y materiales marcados. No podrás revertir este paso sin autorización.",
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonColor: '#4f46e5',
                            cancelButtonColor: '#6b7280',
                            confirmButtonText: 'Sí, Registrar',
                            cancelButtonText: 'Revisar de nuevo',
                            backdrop: true,
                            allowOutsideClick: false
                        }).then((result) => {
                            if (result.isConfirmed) {
                                document.getElementById('deliveryForm').submit();
                            }
                        });
                    }
                }
            }
        </script>
        <style>
            @keyframes fadeIn {
                from {
                    opacity: 0;
                    transform: translateY(5px);
                }

                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            .animate-fadeIn {
                animation: fadeIn 0.3s ease-out forwards;
            }
        </style>
    @endpush
@endsection
