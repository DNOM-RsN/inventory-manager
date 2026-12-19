<?php

namespace App\Http\Controllers\Crm;

use App\CrmStatus;
use App\Http\Controllers\Controller;
use App\Models\ClientContract;
use App\Models\Commission;
use App\Models\Payment;
use App\Services\MediaService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class PaymentController extends Controller
{
    /**
     * Store a newly registered payment in storage.
     */
    public function store(Request $request, ClientContract $contrato): RedirectResponse
    {
        $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'period' => ['nullable', 'string', 'max:255'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'string', 'max:255'],
            'voucher' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'invoice_number' => ['nullable', 'string', 'max:255'],
            'invoice_date' => ['nullable', 'date'],
            'invoice_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'subtotal' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $totalAmount = (float) $request->amount;

        // Check for accidental duplicate submission within 15 seconds or duplicate invoice within 5 minutes
        $recentDuplicate = Payment::where('client_contract_id', $contrato->id)
            ->where(function ($q) use ($totalAmount, $request) {
                $q->where(function ($sub) use ($totalAmount) {
                    $sub->where('created_at', '>=', now()->subSeconds(15))
                        ->where('amount', $totalAmount);
                });
                if ($request->filled('invoice_number')) {
                    $q->orWhere(function ($sub) use ($request) {
                        $sub->where('invoice_number', $request->invoice_number)
                            ->where('created_at', '>=', now()->subMinutes(5));
                    });
                }
            })
            ->exists();

        if ($recentDuplicate) {
            return redirect()->back()->with('warning', 'Este pago ya fue registrado recientemente.');
        }

        $lock = Cache::lock('payment_contract_'.$contrato->id, 10);
        if (! $lock->get()) {
            return redirect()->back()->with('warning', 'Se está procesando un pago para este contrato. Por favor espere.');
        }

        try {
            $mediaService = app(MediaService::class);
            $voucherPath = null;
            if ($request->hasFile('voucher')) {
                $voucherPath = $mediaService->savePublicly($request->file('voucher'), 'vouchers');
            }

            $invoicePath = null;
            if ($request->hasFile('invoice_file')) {
                $invoicePath = $mediaService->savePublicly($request->file('invoice_file'), 'invoices');
            }

            if (! $invoicePath && $voucherPath && ! empty($request->invoice_number)) {
                $invoicePath = $voucherPath;
            } elseif (! $voucherPath && $invoicePath) {
                $voucherPath = $invoicePath;
            }

            // Calculate tax breakdown if invoice number is provided
            $subtotal = $request->filled('subtotal') ? (float) $request->subtotal : ($request->filled('invoice_number') ? round($totalAmount / 1.15, 2) : $totalAmount);
            $taxAmount = $request->filled('tax_amount') ? (float) $request->tax_amount : ($request->filled('invoice_number') ? round($totalAmount - $subtotal, 2) : 0);

            // Create payment record
            $gps = $contrato->gpsDevice;
            $ext = $contrato->externalDevice;
            $plan = $contrato->contractType;

            // Find and validate pending payments depending on the paid amount, or fallback to creating a new one
            $pendingPayments = Payment::where('client_contract_id', $contrato->id)
                ->where('status', 'pendiente')
                ->orderBy('due_date', 'asc')
                ->get();

            $remainingAmount = $totalAmount;
            $validatedCount = 0;

            if ($pendingPayments->isNotEmpty()) {
                $firstAmount = (float) $pendingPayments->first()->amount;

                // Si el monto pagado cubre al menos la primera cuota, procesamos en bucle
                if ($remainingAmount >= $firstAmount - 0.01) {
                    foreach ($pendingPayments as $payment) {
                        $payAmount = (float) $payment->amount;
                        if ($remainingAmount >= $payAmount - 0.01) {
                            $payment->update([
                                'validated_by' => Auth::id(),
                                'status' => 'validated',
                                'voucher_path' => $voucherPath ?: $payment->voucher_path,
                                'payment_method' => $request->payment_method ?: 'transferencia',
                                'invoice_number' => $request->invoice_number,
                                'invoice_path' => $invoicePath ?: $payment->invoice_path,
                                'invoice_date' => $request->invoice_date ?: ($request->filled('invoice_number') ? now() : null),
                                'period_start' => $request->period_start ?: $payment->period_start,
                                'period_end' => $request->period_end ?: $payment->period_end,
                                'subtotal' => round($payAmount / 1.15, 2),
                                'tax_amount' => round($payAmount - ($payAmount / 1.15), 2),
                                'notes' => $request->notes ?: $payment->notes,
                                'validated_at' => now(),
                            ]);
                            $remainingAmount -= $payAmount;
                            $validatedCount++;
                        } else {
                            break;
                        }
                    }
                } else {
                    // Pago parcial o menor a una cuota, se actualiza solo la primera pendiente
                    $pendingPayment = $pendingPayments->first();
                    $pendingPayment->update([
                        'validated_by' => Auth::id(),
                        'amount' => $request->amount,
                        'subtotal' => $subtotal,
                        'tax_amount' => $taxAmount,
                        'status' => 'validated',
                        'voucher_path' => $voucherPath ?: $pendingPayment->voucher_path,
                        'payment_method' => $request->payment_method ?: 'transferencia',
                        'invoice_number' => $request->invoice_number,
                        'invoice_path' => $invoicePath ?: $pendingPayment->invoice_path,
                        'invoice_date' => $request->invoice_date ?: ($request->filled('invoice_number') ? now() : null),
                        'notes' => $request->notes ?: $pendingPayment->notes,
                        'period' => $request->period ?: $pendingPayment->period,
                        'period_start' => $request->period_start ?: $pendingPayment->period_start,
                        'period_end' => $request->period_end ?: $pendingPayment->period_end,
                        'validated_at' => now(),
                    ]);
                }
            } else {
                // Si no hay pagos pendientes, creamos uno nuevo
                Payment::create([
                    'client_id' => $contrato->client_id,
                    'client_contract_id' => $contrato->id,
                    'client_name' => $contrato->client?->name,
                    'vehicle_plate' => $gps?->vehicle_plate ?: ($ext?->vehicle_plate ?: 'N/A'),
                    'plan_name' => $plan?->name ?: 'N/A',
                    'validated_by' => Auth::id(),
                    'amount' => $request->amount,
                    'subtotal' => $subtotal,
                    'tax_amount' => $taxAmount,
                    'status' => 'validated',
                    'voucher_path' => $voucherPath,
                    'payment_method' => $request->payment_method ?: 'transferencia',
                    'invoice_number' => $request->invoice_number,
                    'invoice_path' => $invoicePath,
                    'invoice_date' => $request->invoice_date ?: ($request->filled('invoice_number') ? now() : null),
                    'notes' => $request->notes,
                    'period' => $request->period ?: 'Pago de servicio',
                    'period_start' => $request->period_start ?: $contrato->start_date,
                    'period_end' => $request->period_end ?: $contrato->next_payment_date,
                    'due_date' => $contrato->next_payment_date,
                    'validated_at' => now(),
                ]);
            }

            // Determine the next payment date
            if ($request->filled('period_end')) {
                // Si se envió un periodo final explícito personalizado, se establece como la fecha del próximo cobro
                $newPaymentDate = Carbon::parse($request->period_end)->format('Y-m-d');
            } else {
                $nextPending = Payment::where('client_contract_id', $contrato->id)
                    ->where('status', 'pendiente')
                    ->orderBy('due_date', 'asc')
                    ->first();

                if ($nextPending && $nextPending->due_date) {
                    $newPaymentDate = $nextPending->due_date->format('Y-m-d');
                } else {
                    // Automatically extend next_payment_date by billing period months
                    $plan = $contrato->contractType;
                    $months = $plan ? (int) $plan->billing_period_months : 1;
                    if ($months < 1) {
                        $months = 1;
                    }
                    $oldPaymentDate = $contrato->next_payment_date;
                    $newPaymentDate = Carbon::parse($oldPaymentDate)->addMonths($months)->format('Y-m-d');
                }
            }

            $contractUpdates = ['next_payment_date' => $newPaymentDate];
            if ($request->filled('invoice_number')) {
                $contractUpdates['last_invoiced_at'] = $request->invoice_date ? Carbon::parse($request->invoice_date) : now();
            }
            $contrato->update($contractUpdates);

            // Log the payment in the client's status history / bitacora
            $client = $contrato->client;

            $notes = 'Pago registrado por '.app_setting('currency_symbol', 'L.').' '.number_format($request->amount, 2).' para el plan '.$contrato->contractType->name;
            if ($request->payment_method) {
                $notes .= ' (Método: '.ucfirst($request->payment_method).')';
            }
            if ($request->invoice_number) {
                $notes .= ' con Factura N° '.$request->invoice_number;
                if ($request->invoice_date) {
                    $notes .= ' [Emisión: '.Carbon::parse($request->invoice_date)->format('d/m/Y').']';
                }
            }
            if ($request->period_start && $request->period_end) {
                $notes .= ' (Periodo: '.Carbon::parse($request->period_start)->format('d/m/Y').' al '.Carbon::parse($request->period_end)->format('d/m/Y').')';
            } elseif ($request->period) {
                $notes .= ' (Período: '.$request->period.')';
            }
            $notes .= '. Próximo cobro extendido al '.Carbon::parse($newPaymentDate)->format('d/m/Y').'.';

            $client->statusHistories()->create([
                'client_contract_id' => $contrato->id,
                'changed_by' => Auth::id(),
                'old_status' => $client->crm_status?->value,
                'new_status' => CrmStatus::Entregado->value,
                'notes' => $notes,
            ]);

            // Auto transition crm status to Entregado (active) since they paid
            $client->update(['crm_status' => CrmStatus::Entregado]);

            // Unlock pending commissions for this client
            $salesIds = $client->sales()->pluck('id');
            if ($salesIds->isNotEmpty()) {
                Commission::whereIn('sale_id', $salesIds)
                    ->where('client_paid', false)
                    ->update(['client_paid' => true]);
            }

            return redirect()->back()->with('success', 'Pago registrado y próximo cobro del contrato pospuesto correctamente.');
        } finally {
            $lock->release();
        }
    }
}
