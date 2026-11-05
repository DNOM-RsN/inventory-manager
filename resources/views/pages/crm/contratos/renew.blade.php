@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <x-common.page-breadcrumb pageTitle="Renovar Contrato de Monitoreo" />
        </div>

        <div class="max-w-3xl rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:p-8">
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
                        <span class="font-black text-gray-900 dark:text-white uppercase">{{ $contrato->gpsDevice->vehicle_plate ?? 'Sin Placa' }}</span>
                    </div>
                    <div>
                        <span class="block text-gray-400 font-bold mb-0.5">Plan Actual:</span>
                        <span class="font-black text-gray-900 dark:text-white">{{ $contrato->contractType->name }}</span>
                    </div>
                    <div>
                        <span class="block text-gray-400 font-bold mb-0.5">Vencimiento:</span>
                        <span class="font-black text-red-500 font-bold">{{ $contrato->next_payment_date->format('d/m/Y') }}</span>
                    </div>
                </div>
            </div>

            <!-- Form -->
            <form action="{{ route('crm.contratos.post-renew', $contrato) }}" method="POST" enctype="multipart/form-data"
                x-data="{ 
                    plans: {{ $types->toJson() }},
                    selectedPlanId: '{{ $contrato->contract_type_id }}',
                    amount: '{{ $contrato->amount }}',
                    startDate: '{{ date('Y-m-d') }}',
                    nextPaymentDate: '',
                    periodStart: '{{ date('Y-m-d') }}',
                    periodEnd: '',
                    invoiceDate: '{{ date('Y-m-d') }}',
                    immediatePayment: false,
                    requiresInvoice: false,
                    separateInvoiceFile: false,
                    init() {
                        this.recalculateDates();
                    },
                    updatePrice() {
                        const plan = this.plans.find(p => p.id == this.selectedPlanId);
                        if (plan) {
                            this.amount = plan.price;
                        }
                        this.recalculateDates();
                    },
                    recalculateDates() {
                        const plan = this.plans.find(p => p.id == this.selectedPlanId);
                        const months = plan ? parseInt(plan.billing_period_months || 1, 10) : 1;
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
                @method('PUT')
                <div class="space-y-6">
                    
                    <!-- Plan -->
                    <div class="space-y-1.5">
                        <label for="contract_type_id" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Seleccionar Plan de Renovación</label>
                        <div class="relative group">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">receipt_long</span>
                            <select name="contract_type_id" id="contract_type_id" x-model="selectedPlanId" @change="updatePrice()" required
                                class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-semibold transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                                @foreach ($types as $type)
                                    <option value="{{ $type->id }}">
                                        {{ $type->name }} ({{ app_setting('currency_symbol', 'L.') }} {{ number_format($type->price, 2) }} / {{ $type->billing_period_months }} {{ $type->billing_period_months > 1 ? 'Meses' : 'Mes' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                        <!-- Amount -->
                        <div class="space-y-1.5">
                            <label for="amount" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Monto Negociado ({{ app_setting('currency_symbol', 'L.') }})</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">payments</span>
                                <input type="number" name="amount" id="amount" x-model="amount" required step="0.01" min="0"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-bold text-gray-900 transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                    placeholder="0.00">
                            </div>
                        </div>

                        <!-- Renewal Start Date -->
                        <div class="space-y-1.5">
                            <label for="start_date" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Inicio de la Renovación</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">calendar_month</span>
                                <input type="date" name="start_date" id="start_date" x-model="startDate" @change="recalculateDates()" required
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-medium transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>

                        <!-- Next Payment Date / Próximo Cobro -->
                        <div class="space-y-1.5">
                            <label for="next_payment_date" class="px-1 text-[10px] font-bold uppercase tracking-wider text-gray-400">Próximo Cobro (Calculado)</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">event_upcoming</span>
                                <input type="date" name="next_payment_date" id="next_payment_date" x-model="nextPaymentDate"
                                    class="w-full rounded-2xl border border-gray-200 bg-gray-50/50 pl-10 pr-4 py-3 text-sm font-bold text-brand-600 transition-all focus:border-brand-600 focus:ring-4 focus:ring-brand-600/5 dark:border-gray-700 dark:bg-gray-900 dark:text-brand-400">
                            </div>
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
                                <input type="text" name="payment_notes" placeholder="Ej. Renovación pagada por adelantado"
                                    class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                        </div>
                    </div>

                </div>

                <div class="mt-8 flex justify-end gap-3 pt-6 border-t border-gray-100 dark:border-gray-700">
                    <a href="{{ route('crm.contratos.index') }}"
                        class="inline-flex items-center gap-2 rounded-2xl px-5 py-2.5 text-xs font-black uppercase tracking-widest text-gray-500 hover:bg-gray-50 hover:text-gray-900 transition-colors dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white">
                        Cancelar
                    </a>
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-2xl bg-brand-600 px-6 py-2.5 text-xs font-black uppercase tracking-widest text-white shadow-lg shadow-brand-500/20 hover:bg-brand-700 transition-all active:scale-95">
                        <span class="material-symbols-outlined text-sm">autorenew</span>
                        Renovar Contrato
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
