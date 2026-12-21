@extends('layouts.app')

@php
    $currencySymbol = app_setting('currency_symbol', 'L.');
    $currentPlate = $contrato->gpsDevice?->vehicle_plate ?? $contrato->externalDevice?->vehicle_plate ?? 'Sin Placa';
    $currentPlanTotal = number_format((float) $contrato->total_plan_amount, 2, '.', '');
    $initialPlanId = old('contract_type_id', $contrato->contract_type_id);
    $initialMode = (string) $initialPlanId === (string) $contrato->contract_type_id ? 'same' : 'change';
@endphp

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Renovar Contrato de Monitoreo" />
            <a href="{{ route('crm.contratos.show', $contrato) }}"
                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                <span class="material-symbols-outlined text-[18px]!">arrow_back</span>
                Volver al Contrato
            </a>
        </div>

        <x-common.component-card title="Renovación o Cambio de Plan"
            desc="Elija mantener el plan actual o cambiar a otro plan activo disponible y defina las fechas del nuevo período.">
            @if ($errors->any())
                <div class="mb-6 rounded-2xl bg-red-50 p-4 border border-red-200 dark:bg-red-900/20 dark:border-red-800">
                    <div class="flex items-center gap-2 text-red-700 dark:text-red-400 font-bold mb-1 text-sm">
                        <span class="material-symbols-outlined text-base">error</span>
                        Ocurrieron errores al procesar la renovación:
                    </div>
                    <ul class="list-disc list-inside text-xs text-red-600 dark:text-red-400 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Data of current plan -->
            <div class="mb-6 p-4 rounded-2xl bg-brand-50/50 border border-brand-100 dark:bg-brand-500/5 dark:border-brand-500/15">
                <div class="flex items-center gap-3 text-brand-700 dark:text-brand-400 font-bold mb-3 text-xs uppercase tracking-wider">
                    <span class="material-symbols-outlined text-lg">info</span>
                    Estado Actual del Contrato
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                    <div>
                        <span class="block text-gray-400 font-bold mb-0.5">Cliente:</span>
                        <span class="font-black text-gray-900 dark:text-white">{{ $contrato->client->name }}</span>
                    </div>
                    <div>
                        <span class="block text-gray-400 font-bold mb-0.5">Placa:</span>
                        <span class="font-black text-gray-900 dark:text-white uppercase">{{ $currentPlate }}</span>
                    </div>
                    <div>
                        <span class="block text-gray-400 font-bold mb-0.5">Plan Actual:</span>
                        <span class="font-black text-gray-900 dark:text-white">{{ $contrato->contractType->name ?? 'N/D' }}</span>
                        <span class="block text-[10px] text-gray-500 mt-0.5">
                            {{ $currencySymbol }} {{ number_format((float) $contrato->monthly_amount, 2) }}/mes · Total {{ $currencySymbol }} {{ number_format((float) $contrato->total_plan_amount, 2) }}
                        </span>
                    </div>
                    <div>
                        <span class="block text-gray-400 font-bold mb-0.5">Vencimiento:</span>
                        <span class="font-black text-red-500">{{ $contrato->next_payment_date ? $contrato->next_payment_date->format('d/m/Y') : 'Sin fecha' }}</span>
                    </div>
                </div>
            </div>

            <!-- Form -->
            <form action="{{ route('crm.contratos.renew.post', $contrato) }}" method="POST" enctype="multipart/form-data"
                x-data="{
                    plans: {{ $types->toJson() }},
                    currentPlanId: '{{ $contrato->contract_type_id }}',
                    currentPlanTotal: '{{ $currentPlanTotal }}',
                    renewalMode: '{{ old('renewal_mode', $initialMode) }}',
                    selectedPlanId: '{{ $initialPlanId }}',
                    amount: '{{ old('amount', $currentPlanTotal) }}',
                    startDate: '{{ old('start_date', date('Y-m-d')) }}',
                    nextPaymentDate: '{{ old('next_payment_date', '') }}',
                    periodStart: '{{ old('period_start', old('start_date', date('Y-m-d'))) }}',
                    periodEnd: '{{ old('period_end', '') }}',
                    invoiceDate: '{{ old('invoice_date', date('Y-m-d')) }}',
                    immediatePayment: {{ old('immediate_payment') ? 'true' : 'false' }},
                    requiresInvoice: {{ old('invoice_number') ? 'true' : 'false' }},
                    separateInvoiceFile: false,
                    init() {
                        this.recalculateDates();
                    },
                    get selectedPlan() {
                        return this.plans.find(p => String(p.id) === String(this.selectedPlanId)) || null;
                    },
                    get selectedMonths() {
                        return this.selectedPlan ? Math.max(1, parseInt(this.selectedPlan.billing_period_months || 1, 10)) : 1;
                    },
                    get monthlyEquivalent() {
                        const total = parseFloat(this.amount || 0);
                        if (isNaN(total) || total <= 0) {
                            return '0.00';
                        }
                        return (total / this.selectedMonths).toFixed(2);
                    },
                    setMode(mode) {
                        this.renewalMode = mode;
                        if (mode === 'same') {
                            this.selectedPlanId = this.currentPlanId;
                            this.amount = this.currentPlanTotal;
                            this.recalculateDates();
                        } else {
                            const otherPlan = this.plans.find(p => String(p.id) !== String(this.currentPlanId) && p.is_active);
                            if (String(this.selectedPlanId) === String(this.currentPlanId) && otherPlan) {
                                this.selectPlan(otherPlan.id);
                            }
                        }
                    },
                    selectPlan(planId) {
                        this.selectedPlanId = String(planId);
                        this.renewalMode = (String(planId) === String(this.currentPlanId)) ? 'same' : 'change';
                        this.updatePrice();
                    },
                    useCatalogPrice() {
                        if (this.selectedPlan) {
                            this.amount = parseFloat(this.selectedPlan.price).toFixed(2);
                        }
                    },
                    updatePrice() {
                        const plan = this.selectedPlan;
                        if (plan) {
                            if (String(plan.id) === String(this.currentPlanId)) {
                                this.renewalMode = 'same';
                                this.amount = this.currentPlanTotal;
                            } else {
                                this.renewalMode = 'change';
                                this.amount = parseFloat(plan.price).toFixed(2);
                            }
                        }
                        this.recalculateDates();
                    },
                    recalculateDates() {
                        const months = this.selectedMonths;
                        if (this.startDate) {
                            const parts = this.startDate.split('-');
                            if (parts.length === 3) {
                                const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
                                d.setMonth(d.getMonth() + months);
                                const y = d.getFullYear();
                                const m = String(d.getMonth() + 1).padStart(2, '0');
                                const day = String(d.getDate()).padStart(2, '0');
                                this.nextPaymentDate = `${y}-${m}-${day}`;
                                this.periodStart = this.startDate;
                                this.periodEnd = this.nextPaymentDate;
                            }
                        }
                    }
                }">
                @csrf
                <input type="hidden" name="renewal_mode" :value="renewalMode">

                <div class="space-y-6">
                    <!-- Tipo de Renovación: Mismo Plan vs Cambiar de Plan -->
                    <div class="space-y-2">
                        <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Modalidad de Renovación</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button type="button" @click="setMode('same')"
                                :class="renewalMode === 'same'
                                    ? 'border-brand-600 bg-brand-50 text-brand-700 ring-2 ring-brand-600/20 dark:bg-brand-500/15 dark:text-brand-300 dark:border-brand-500 dark:hover:bg-brand-500/20'
                                    : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:border-gray-600 dark:hover:text-white'"
                                class="flex items-start gap-3 rounded-2xl border p-4 text-left transition-all cursor-pointer">
                                <span class="material-symbols-outlined text-xl mt-0.5">verified</span>
                                <div>
                                    <span class="block text-xs font-black uppercase tracking-wider">Mantener Mismo Plan</span>
                                    <span class="block text-[11px] opacity-80 mt-0.5">Renueva con {{ $contrato->contractType->name ?? 'el plan actual' }} conservando condiciones actuales.</span>
                                </div>
                            </button>

                            <button type="button" @click="setMode('change')"
                                :class="renewalMode === 'change'
                                    ? 'border-emerald-600 bg-emerald-50 text-emerald-700 ring-2 ring-emerald-600/20 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500 dark:hover:bg-emerald-500/20'
                                    : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:border-gray-600 dark:hover:text-white'"
                                class="flex items-start gap-3 rounded-2xl border p-4 text-left transition-all cursor-pointer">
                                <span class="material-symbols-outlined text-xl mt-0.5">swap_horiz</span>
                                <div>
                                    <span class="block text-xs font-black uppercase tracking-wider">Cambiar a Otro Plan</span>
                                    <span class="block text-[11px] opacity-80 mt-0.5">Habilita y activa cualquiera de los planes activos disponibles.</span>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Planes disponibles para activar -->
                    <div class="space-y-2">
                        <label class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Planes Habilitados para Activar</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                            @foreach ($types as $type)
                                @php
                                    $months = (int) ($type->billing_period_months ?: 1);
                                    $monthlyRef = $months > 1 ? round((float) $type->price / $months, 2) : (float) $type->price;
                                    $isCurrentPlan = (int) $type->id === (int) $contrato->contract_type_id;
                                    $canActivate = $type->is_active || $isCurrentPlan;
                                @endphp
                                @if ($canActivate)
                                    <button type="button" @click="selectPlan({{ $type->id }})"
                                        :class="String(selectedPlanId) === '{{ $type->id }}'
                                            ? 'border-brand-600 bg-brand-50 ring-2 ring-brand-600/20 dark:border-brand-500 dark:bg-brand-500/15 dark:hover:bg-brand-500/20'
                                            : 'border-gray-200 bg-gray-50/50 hover:bg-gray-100 hover:border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:hover:bg-gray-800 dark:hover:border-gray-600'"
                                        class="flex items-center justify-between rounded-2xl border p-3.5 text-left transition-all cursor-pointer">
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs font-black text-gray-900 dark:text-white">{{ $type->name }}</span>
                                                @if ($isCurrentPlan)
                                                    <span class="rounded-full bg-brand-100 px-2 py-0.5 text-[9px] font-black uppercase text-brand-700 dark:bg-brand-500/20 dark:text-brand-300">Actual</span>
                                                @endif
                                                @if (! $type->is_active)
                                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[9px] font-black uppercase text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Legado</span>
                                                @endif
                                            </div>
                                            <span class="block text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                                {{ $months }} {{ $months > 1 ? 'Meses' : 'Mes' }} · {{ $currencySymbol }} {{ number_format($monthlyRef, 2) }}/mes
                                            </span>
                                        </div>
                                        <span class="text-sm font-black text-brand-600 dark:text-brand-400">
                                            {{ $currencySymbol }} {{ number_format((float) $type->price, 2) }}
                                        </span>
                                    </button>
                                @endif
                            @endforeach
                        </div>

                        <div class="relative group">
                            <select name="contract_type_id" id="contract_type_id" x-model="selectedPlanId" @change="updatePrice()" required
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm font-semibold text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                @foreach ($types as $type)
                                    @php
                                        $months = (int) ($type->billing_period_months ?: 1);
                                        $isCurrentPlan = (int) $type->id === (int) $contrato->contract_type_id;
                                    @endphp
                                    @if ($type->is_active || $isCurrentPlan)
                                        <option value="{{ $type->id }}" class="bg-white text-gray-800 dark:bg-gray-900 dark:text-white">
                                            {{ $type->name }} ({{ $currencySymbol }} {{ number_format($type->price, 2) }} / {{ $months }} {{ $months > 1 ? 'Meses' : 'Mes' }})@if ($isCurrentPlan) - Plan Actual @endif
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-700 dark:text-gray-400">
                                <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                        <!-- Amount -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between px-1">
                                <label for="amount" class="block text-sm font-medium text-gray-700 dark:text-gray-400">Monto Total ({{ $currencySymbol }})</label>
                                <button type="button" @click="useCatalogPrice()"
                                    x-show="selectedPlan && parseFloat(amount || 0).toFixed(2) !== parseFloat(selectedPlan.price).toFixed(2)"
                                    class="text-[11px] font-semibold text-brand-600 hover:underline dark:text-brand-400">
                                    Usar estándar
                                </button>
                            </div>
                            <input type="number" name="amount" id="amount" x-model="amount" required step="0.01" min="0"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm font-bold text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                placeholder="0.00">
                            <p class="px-1 text-xs text-gray-500 dark:text-gray-400">
                                Equivalente mensual: <span class="font-bold text-gray-800 dark:text-white">{{ $currencySymbol }} <span x-text="monthlyEquivalent"></span> / mes</span>
                            </p>
                        </div>

                        <!-- Renewal Start Date -->
                        <div class="space-y-1.5">
                            <label for="start_date" class="block text-sm font-medium text-gray-700 dark:text-gray-400">Inicio de la Renovación</label>
                            <input type="date" name="start_date" id="start_date" x-model="startDate" @change="recalculateDates()" required
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>

                        <!-- Next Payment Date / Próximo Cobro -->
                        <div class="space-y-1.5">
                            <label for="next_payment_date" class="block text-sm font-medium text-gray-700 dark:text-gray-400">Fin de Vigencia / Próximo Cobro</label>
                            <input type="date" name="next_payment_date" id="next_payment_date" x-model="nextPaymentDate"
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm font-bold text-brand-600 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-brand-400">
                        </div>
                    </div>

                    <!-- Registrar pago inmediato / Paga de un solo -->
                    <div class="border-t border-gray-100 dark:border-gray-700/50 pt-4 mt-2">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="immediate_payment" value="1" x-model="immediatePayment"
                                class="h-4.5 w-4.5 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300">
                                ¿El cliente realiza el pago total de la renovación de forma inmediata ahora? (Paga de un solo)
                            </span>
                        </label>
                    </div>

                    <!-- Campos de pago inmediato -->
                    <div class="space-y-4 bg-gray-50/50 dark:bg-gray-900/30 p-4 rounded-2xl border border-gray-100 dark:border-gray-800"
                         x-show="immediatePayment" x-transition>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Método de pago -->
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-400">Método de Pago</label>
                                <select name="payment_method" :required="immediatePayment"
                                    class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    <option value="transferencia">Transferencia Bancaria</option>
                                    <option value="efectivo">Efectivo</option>
                                    <option value="tarjeta">Tarjeta de Crédito/Débito</option>
                                    <option value="cheque">Cheque</option>
                                </select>
                            </div>

                            <!-- Comprobante / Voucher / Factura -->
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-400">Foto / Comprobante de Pago o Factura</label>
                                <input type="file" name="voucher" accept="image/*,application/pdf"
                                    class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/10 dark:file:text-brand-400">
                                <p class="text-[10px] text-gray-400 mt-1">Sube la foto del depósito bancario, recibo o factura emitida.</p>
                            </div>

                            <!-- Checkbox registrar factura fiscal -->
                            <div class="md:col-span-2">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" x-model="requiresInvoice"
                                        class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-700">
                                    <span class="text-xs font-bold text-gray-600 dark:text-gray-400">¿Registrar Factura Fiscal para este pago?</span>
                                </label>
                            </div>

                            <!-- Campos de factura -->
                            <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-gray-100 dark:border-gray-800"
                                 x-show="requiresInvoice" x-transition>
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-400">Número de Factura</label>
                                    <input type="text" name="invoice_number" :required="immediatePayment && requiresInvoice" placeholder="Ej: FAC-001"
                                        class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-400">Fecha de Emisión Fiscal</label>
                                    <input type="date" name="invoice_date" x-model="invoiceDate"
                                        class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-400">Periodo Desde</label>
                                        <input type="date" name="period_start" x-model="periodStart"
                                            class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-400">Periodo Hasta</label>
                                        <input type="date" name="period_end" x-model="periodEnd"
                                            class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    </div>
                                </div>
                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block text-xs font-bold uppercase tracking-widest text-gray-400">Archivo de Factura</label>
                                        <label class="text-[10px] text-brand-600 dark:text-brand-400 cursor-pointer flex items-center gap-1 font-semibold">
                                            <input type="checkbox" x-model="separateInvoiceFile" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                            <span>¿Es un archivo por separado?</span>
                                        </label>
                                    </div>
                                    <div x-show="separateInvoiceFile" x-transition>
                                        <input type="file" name="invoice_file" accept="image/*,application/pdf"
                                            class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/10 dark:file:text-brand-400">
                                        <p class="text-[10px] text-gray-400 mt-1">Usa esto si tienes un PDF fiscal distinto al voucher bancario.</p>
                                    </div>
                                    <div x-show="!separateInvoiceFile" class="flex items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800/40 p-2.5 rounded-xl border border-dashed border-gray-200 dark:border-gray-700">
                                        <span class="material-symbols-outlined text-sm text-brand-500">check_circle</span>
                                        <span>Se usará automáticamente la foto/comprobante adjuntado arriba.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Observaciones del pago -->
                            <div class="md:col-span-2">
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-400">Notas del Pago</label>
                                <input type="text" name="payment_notes" value="{{ old('payment_notes') }}" placeholder="Ej. Renovación pagada por adelantado"
                                    class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                        </div>
                    </div>

                </div>

                <div class="mt-8 flex justify-end gap-3 pt-6 border-t border-gray-100 dark:border-gray-800">
                    <a href="{{ route('crm.contratos.show', $contrato) }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                        Cancelar
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white shadow-theme-xs transition-colors hover:bg-brand-600 focus:outline-hidden focus:ring-3 focus:ring-brand-500/20">
                        <span class="material-symbols-outlined text-[18px]!">autorenew</span>
                        <span x-text="renewalMode === 'change' ? 'Renovar y Cambiar Plan' : 'Renovar Contrato'"></span>
                    </button>
                </div>
            </form>
        </x-common.component-card>
    </div>
@endsection
