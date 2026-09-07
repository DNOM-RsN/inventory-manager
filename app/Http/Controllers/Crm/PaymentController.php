<?php

namespace App\Http\Controllers\Crm;

use App\CrmStatus;
use App\Http\Controllers\Controller;
use App\Models\ClientContract;
use App\Models\Commission;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
            'payment_method' => ['nullable', 'string', 'max:255'],
            'voucher' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'invoice_number' => ['required', 'string', 'max:255'],
            'invoice_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        // Process uploads
        $voucherPath = $request->hasFile('voucher') ? $request->file('voucher')->store('vouchers', 'public') : null;
        $invoicePath = $request->hasFile('invoice_file') ? $request->file('invoice_file')->store('invoices', 'public') : ($voucherPath);

        // Create payment record
        $gps = $contrato->gpsDevice;
        $ext = $contrato->externalDevice;
        $plan = $contrato->contractType;

        // Find and validate pending payments depending on the paid amount, or fallback to creating a new one
        $pendingPayments = Payment::where('client_contract_id', $contrato->id)
            ->where('status', 'pendiente')
            ->orderBy('due_date', 'asc')
            ->get();

        $remainingAmount = (float) $request->amount;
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
                    'status' => 'validated',
                    'voucher_path' => $voucherPath ?: $pendingPayment->voucher_path,
                    'payment_method' => $request->payment_method ?: 'transferencia',
                    'invoice_number' => $request->invoice_number,
                    'invoice_path' => $invoicePath ?: $pendingPayment->invoice_path,
                    'notes' => $request->notes ?: $pendingPayment->notes,
                    'period' => $request->period ?: $pendingPayment->period,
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
                'status' => 'validated',
                'voucher_path' => $voucherPath,
                'payment_method' => $request->payment_method ?: 'transferencia',
                'invoice_number' => $request->invoice_number,
                'invoice_path' => $invoicePath,
                'notes' => $request->notes,
                'period' => $request->period ?: 'Pago de servicio',
                'due_date' => $contrato->next_payment_date,
                'validated_at' => now(),
            ]);
        }

        // Determine the next payment date based on the next pending payment in line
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

        $contrato->update([
            'next_payment_date' => $newPaymentDate,
        ]);

        // Log the payment in the client's status history / bitacora
        $client = $contrato->client;

        $notes = 'Pago registrado por '.app_setting('currency_symbol', 'L.').' '.number_format($request->amount, 2).' para el plan '.$contrato->contractType->name;
        if ($request->payment_method) {
            $notes .= ' (Método: '.ucfirst($request->payment_method).')';
        }
        if ($request->invoice_number) {
            $notes .= ' con Factura N° '.$request->invoice_number;
        }
        $notes .= ' (Período: '.($request->period ?: 'N/A').'). Próximo cobro extendido al '.Carbon::parse($newPaymentDate)->format('d/m/Y').'.';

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
    }
}
