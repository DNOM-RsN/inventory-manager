<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientContract;
use App\Models\Commission;
use App\Models\CrmExternalDevice;
use App\Models\GpsDevice;
use App\Models\Sale;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

class SalesReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:reports.view'),
            new Middleware('can:reports.export', only: ['export']),
        ];
    }

    /**
     * Muestra el reporte de ventas con filtros interactivos y KPIs.
     */
    public function index(Request $request)
    {
        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->start_date)->startOfDay()
            : Carbon::now()->startOfMonth()->startOfDay();

        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->end_date)->endOfDay()
            : Carbon::now()->endOfDay();

        if ($request->ajax()) {
            $query = $this->buildFilteredQuery($request, $startDate, $endDate);

            return DataTables::of($query)
                ->addColumn('invoice_number', function (Sale $sale) {
                    return '<span class="font-mono text-xs font-bold text-gray-700 dark:text-gray-300">#'.str_pad($sale->id, 4, '0', STR_PAD_LEFT).'</span>';
                })
                ->addColumn('sale_type_badge', function (Sale $sale) {
                    return '<span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-bold '.$sale->sale_type_badge_classes.'">'.$sale->sale_type_label.'</span>';
                })
                ->addColumn('client_name', function (Sale $sale) {
                    $name = e($sale->client?->name ?? 'N/D');
                    $sub = $sale->client?->phone ? '<div class="text-[10px] text-gray-400">'.e($sale->client->phone).'</div>' : '';

                    return '<div class="font-medium text-gray-900 dark:text-white">'.$name.'</div>'.$sub;
                })
                ->addColumn('plate', function (Sale $sale) {
                    $plate = e($sale->vehicle_plate);

                    return '<span class="inline-flex items-center gap-1 font-mono text-xs font-bold bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded border border-gray-200 dark:border-gray-700"><span class="material-symbols-outlined text-xs text-gray-400">directions_car</span> '.$plate.'</span>';
                })
                ->addColumn('plan_concept', function (Sale $sale) {
                    $plan = '<div class="font-semibold text-gray-800 dark:text-gray-200 text-xs">'.e($sale->plan_name).'</div>';
                    $notes = $sale->notes ? '<div class="text-[10px] text-gray-400 truncate max-w-xs" title="'.e($sale->notes).'">'.e(Str::limit($sale->notes, 35)).'</div>' : '';

                    return $plan.$notes;
                })
                ->addColumn('seller_name', function (Sale $sale) {
                    return '<span class="text-xs text-gray-700 dark:text-gray-300">'.e($sale->user?->name ?? 'N/D').'</span>';
                })
                ->addColumn('technician_name', function (Sale $sale) {
                    return '<span class="text-xs text-gray-700 dark:text-gray-300">'.e($sale->client?->referrer?->name ?? 'No asignado').'</span>';
                })
                ->editColumn('total_amount', function (Sale $sale) {
                    $symbol = app_setting('currency_symbol', 'L.');

                    return '<span class="font-bold text-gray-900 dark:text-white block text-right">'.$symbol.' '.number_format($sale->total_amount, 2).'</span>';
                })
                ->editColumn('status', function (Sale $sale) {
                    if ($sale->status === 'completed' || $sale->status === 'active') {
                        return '<span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-400"><span class="h-1.5 w-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400"></span> '.ucfirst($sale->status).'</span>';
                    } elseif ($sale->status === 'voided') {
                        return '<span class="inline-flex items-center gap-1 rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-800 dark:bg-red-500/20 dark:text-red-400"><span class="h-1.5 w-1.5 rounded-full bg-red-600 dark:bg-red-400"></span> Anulada</span>';
                    }

                    return '<span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-bold text-gray-800 dark:bg-gray-500/20 dark:text-gray-400">'.ucfirst($sale->status).'</span>';
                })
                ->editColumn('created_at', function (Sale $sale) {
                    return $sale->created_at->format('d/m/Y').'<div class="text-[10px] text-gray-400">'.$sale->created_at->format('H:i').'</div>';
                })
                ->addColumn('action', function (Sale $sale) {
                    $url = route('sales.show', $sale);

                    return '<div class="text-right"><a href="'.$url.'" class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-400 transition-colors"><span class="material-symbols-outlined text-[15px]">receipt_long</span> Ver</a></div>';
                })
                ->rawColumns(['invoice_number', 'sale_type_badge', 'client_name', 'plate', 'plan_concept', 'seller_name', 'technician_name', 'total_amount', 'status', 'created_at', 'action'])
                ->make(true);
        }

        // Métricas / KPIs del período y filtros actuales
        $metricsQuery = $this->buildFilteredQuery($request, $startDate, $endDate);
        $totalSalesCount = (clone $metricsQuery)->count();
        $activeSalesQuery = (clone $metricsQuery)->where('status', '!=', 'voided');
        $totalAmount = (clone $activeSalesQuery)->sum('total_amount');
        $voidedCount = (clone $metricsQuery)->where('status', 'voided')->count();
        $averageTicket = $totalSalesCount > 0 ? ($totalAmount / max(1, ($totalSalesCount - $voidedCount))) : 0;

        $saleIds = (clone $activeSalesQuery)->pluck('id');
        $totalCommissions = Commission::whereIn('sale_id', $saleIds)->sum('amount');

        $users = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $clients = Client::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('pages.reports.sales.index', [
            'title' => 'Reporte de Ventas',
            'startDate' => $startDate->format('Y-m-d'),
            'endDate' => $endDate->format('Y-m-d'),
            'totalAmount' => $totalAmount,
            'totalSalesCount' => $totalSalesCount,
            'totalCommissions' => $totalCommissions,
            'averageTicket' => $averageTicket,
            'voidedCount' => $voidedCount,
            'users' => $users,
            'clients' => $clients,
        ]);
    }

    /**
     * Exporta el reporte de ventas filtrado a formato CSV compatible con Excel.
     */
    public function export(Request $request): StreamedResponse
    {
        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->start_date)->startOfDay()
            : Carbon::now()->startOfMonth()->startOfDay();

        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->end_date)->endOfDay()
            : Carbon::now()->endOfDay();

        $query = $this->buildFilteredQuery($request, $startDate, $endDate);
        $sales = $query->get();

        $filename = 'Reporte_Ventas_'.Carbon::now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($sales) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 para que Excel lo abra con acentos y caracteres especiales correctamente
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'ID Venta',
                'Fecha',
                'Tipo de Venta',
                'Cliente',
                'Placa',
                'Plan / Concepto',
                'Registrado Por',
                'Técnico / Referente',
                'Monto (L.)',
                'Estado',
                'Notas',
            ]);

            foreach ($sales as $sale) {
                fputcsv($handle, [
                    '#'.str_pad($sale->id, 4, '0', STR_PAD_LEFT),
                    $sale->created_at->format('d/m/Y H:i'),
                    $sale->sale_type_label,
                    $sale->client?->name ?? 'N/D',
                    $sale->vehicle_plate,
                    $sale->plan_name,
                    $sale->user?->name ?? 'N/D',
                    $sale->client?->referrer?->name ?? 'No asignado',
                    number_format($sale->total_amount, 2, '.', ''),
                    ucfirst($sale->status),
                    $sale->notes ?: '',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Construye la consulta Eloquent con los filtros comunes.
     */
    protected function buildFilteredQuery(Request $request, Carbon $startDate, Carbon $endDate): Builder
    {
        $query = Sale::with([
            'client.referrer',
            'client.contracts.contractType',
            'client.payments',
            'user',
            'items.itemable' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    GpsDevice::class => ['contracts.contractType'],
                    CrmExternalDevice::class => ['contracts.contractType'],
                    ClientContract::class => ['contractType'],
                ]);
            },
        ])->whereBetween('created_at', [$startDate, $endDate]);

        if ($request->filled('sale_type') && $request->sale_type !== 'all') {
            $query->where('sale_type', $request->sale_type);
        }

        if ($request->filled('user_id') && $request->user_id !== 'all') {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('client_id') && $request->client_id !== 'all') {
            $query->where('client_id', $request->client_id);
        }

        if ($request->filled('referred_by') && $request->referred_by !== 'all') {
            $query->whereHas('client', function ($q) use ($request) {
                $q->where('referred_by', $request->referred_by);
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        return $query->latest('id');
    }
}
