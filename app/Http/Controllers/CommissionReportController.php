<?php

namespace App\Http\Controllers;

use App\Models\Commission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommissionReportController extends Controller
{
    /**
     * Muestra la tabla general de comisiones para administración
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Commission::with(['user', 'sale.client']);

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('client_paid')) {
                $query->where('client_paid', $request->client_paid === '1');
            }

            if ($request->filled('user_id')) {
                $query->where('user_id', $request->user_id);
            }

            if ($request->filled('start_date')) {
                $query->whereDate('created_at', '>=', $request->start_date);
            }

            if ($request->filled('end_date')) {
                $query->whereDate('created_at', '<=', $request->end_date);
            }

            return \Yajra\DataTables\Facades\DataTables::of($query)
                ->editColumn('created_at', function ($comm) {
                    return $comm->created_at->format('d/m/Y') . '<div class="text-[10px] text-gray-400">' . $comm->created_at->format('H:i') . '</div>';
                })
                ->addColumn('technician', function ($comm) {
                    return '<span class="font-bold text-gray-900 dark:text-white">' . ($comm->user->name ?? 'N/A') . '</span>';
                })
                ->addColumn('client', function ($comm) {
                    return '<div class="font-medium text-gray-800 dark:text-gray-200">' . ($comm->sale->client->name ?? 'N/A') . '</div>';
                })
                ->addColumn('plate', function ($comm) {
                    $plate = $comm->sale->vehicle_plate;
                    return '<span class="bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 px-2 py-1 rounded-md text-[10px] font-bold uppercase tracking-widest font-mono whitespace-nowrap"><span class="material-symbols-outlined !text-[12px] align-middle">directions_car</span> ' . $plate . '</span>';
                })
                ->editColumn('concept', function ($comm) {
                    return '<span class="bg-gray-100 text-gray-800 text-xs font-medium px-2.5 py-0.5 rounded dark:bg-gray-700 dark:text-gray-300">' . $comm->concept . '</span>';
                })
                ->editColumn('amount', function ($comm) {
                    $symbol = app_setting('currency_symbol', 'L.');
                    return '<span class="font-black text-brand-600 dark:text-brand-400 text-right block">' . $symbol . ' ' . number_format($comm->amount, 2) . '</span>';
                })
                ->editColumn('status', function ($comm) {
                    if ($comm->status === 'paid_to_technician') {
                        return '<div class="text-center"><span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-black text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400"><span class="material-symbols-outlined text-[12px]">done_all</span> Pagado al Téc.</span></div>';
                    } elseif ($comm->client_paid) {
                        return '<div class="text-center"><span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-0.5 text-[10px] font-black text-blue-600 dark:bg-blue-500/10 dark:text-blue-400"><span class="material-symbols-outlined text-[12px]">payments</span> Listo p/ Pagar</span></div>';
                    } else {
                        return '<div class="text-center"><span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-[10px] font-black text-amber-600 dark:bg-amber-500/10 dark:text-amber-400"><span class="material-symbols-outlined text-[12px]">hourglass_empty</span> Cli. Pendiente</span></div>';
                    }
                })
                ->addColumn('action', function ($comm) {
                    if ($comm->status === 'pending' && $comm->client_paid) {
                        $payRoute = route('reports.commissions.pay', $comm->id);
                        $csrf = csrf_field();
                        return '<div class="text-right"><form action="'.$payRoute.'" method="POST" class="inline-block form-pay-commission">
                                    ' . $csrf . '
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-black text-brand-600 hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-400 dark:hover:bg-brand-500/20 transition-colors">
                                        Desembolsar
                                    </button>
                                </form></div>';
                    }
                    return '';
                })
                ->rawColumns(['created_at', 'technician', 'client', 'plate', 'concept', 'amount', 'status', 'action'])
                ->make(true);
        }
        
        $technicians = \App\Models\User::whereHas('role', function ($q) {
            $q->where('name', 'Técnico');
        })->get();

        $stats = [
            'total_pending' => Commission::where('status', 'pending')->where('client_paid', true)->sum('amount'), // Listo para pagar
            'total_paid' => Commission::where('status', 'paid_to_technician')->sum('amount'),
            'total_unpaid_client' => Commission::where('status', 'pending')->where('client_paid', false)->sum('amount'),
        ];

        return view('pages.reports.commissions.index', compact('technicians', 'stats') + [
            'title' => 'Reporte de Comisiones de Técnicos',
        ]);
    }

    /**
     * Marca una comisión como pagada al técnico
     */
    public function markAsPaid(Request $request, Commission $commission)
    {
        if (!$commission->client_paid) {
            return back()->with('error', 'No se puede desembolsar esta comisión porque el cliente aún no ha pagado.');
        }

        $commission->update([
            'status' => 'paid_to_technician',
            'paid_at' => now(),
        ]);

        // Notificar al técnico sobre el pago
        app(\App\Services\NotificationService::class)->notifyCommissionPaid($commission);

        return back()->with('success', 'Comisión marcada como desembolsada exitosamente.');
    }
}
