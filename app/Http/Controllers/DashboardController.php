<?php

namespace App\Http\Controllers;

use App\Models\GpsDevice;
use App\Models\SimCard;
use App\Models\Ticket;
use App\Models\Material;
use App\Models\Distribution;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();

        $gpsTotal = 0;
        $gpsStock = 0;
        $gpsDistributed = 0;
        $simTotal = 0;
        $simStock = 0;
        $ticketOpen = 0;
        $ticketResolved = 0;

        // Solo obtenemos métricas globales si el usuario tiene permisos en inventario o tickets
        if ($user->hasPermission('inventory.view') || $user->hasPermission('tickets.view')) {
            // Guardamos las métricas básicas en caché por 5 minutos para ahorrar consultas
            $metrics = \Illuminate\Support\Facades\Cache::remember('dashboard.metrics', 300, function () {
                return [
                    'gpsTotal' => GpsDevice::count(),
                    'gpsStock' => GpsDevice::where('status', 'stock')->count(),
                    'gpsDistributed' => GpsDevice::where('status', 'distributed')->count(),
                    'simTotal' => SimCard::count(),
                    'simStock' => SimCard::where('sim_status', 'stock')->count(),
                    'ticketOpen' => Ticket::whereIn('status', ['open', 'in_process'])->count(),
                    'ticketResolved' => Ticket::whereIn('status', ['resolved', 'closed'])->count(),
                ];
            });

            $gpsTotal = $metrics['gpsTotal'];
            $gpsStock = $metrics['gpsStock'];
            $gpsDistributed = $metrics['gpsDistributed'];
            $simTotal = $metrics['simTotal'];
            $simStock = $metrics['simStock'];
            $ticketOpen = $metrics['ticketOpen'];
            $ticketResolved = $metrics['ticketResolved'];
        }

        // Métricas de Ventas del Mes Actual
        $salesCount = 0;
        $salesRevenue = 0;
        if ($user->hasPermission('sales.view')) {
            $salesData = \Illuminate\Support\Facades\Cache::remember('dashboard.sales_metrics', 300, function () {
                $startOfMonth = now()->startOfMonth();
                return [
                    'count' => \App\Models\Sale::where('created_at', '>=', $startOfMonth)->count(),
                    'revenue' => \App\Models\Sale::where('created_at', '>=', $startOfMonth)->where('status', 'completed')->sum('total_amount')
                ];
            });
            $salesCount = $salesData['count'];
            $salesRevenue = $salesData['revenue'];
        }

        // Top 5 de Técnicos con Mayor Número de Asignaciones
        $topTechnicians = collect();
        if ($user->hasPermission('inventory.view')) {
            $topTechnicians = \Illuminate\Support\Facades\Cache::remember('dashboard.top_technicians', 900, function () {
                return \App\Models\User::join('distributions', 'users.id', '=', 'distributions.user_id')
                    ->select('users.id', 'users.name', 'users.avatar', \Illuminate\Support\Facades\DB::raw('count(distributions.id) as count'))
                    ->groupBy('users.id', 'users.name', 'users.avatar')
                    ->orderByDesc('count')
                    ->take(5)
                    ->get();
            });
        }

        // Top 5 de Programadores de GPS
        $topProgrammers = collect();
        if ($user->hasPermission('gps_devices.create') || $user->hasPermission('inventory.view')) {
            $topProgrammers = \Illuminate\Support\Facades\Cache::remember('dashboard.top_programmers', 900, function () {
                return \App\Models\User::join('gps_devices', 'users.id', '=', 'gps_devices.programmed_by')
                    ->select('users.id', 'users.name', 'users.avatar', \Illuminate\Support\Facades\DB::raw('count(gps_devices.id) as count'))
                    ->groupBy('users.id', 'users.name', 'users.avatar')
                    ->orderByDesc('count')
                    ->take(5)
                    ->get();
            });
        }

        // Métricas de Prioridad de Tickets Abiertos
        $priorityChartData = ['labels' => [], 'data' => [], 'colors' => []];
        if ($user->hasPermission('tickets.view')) {
            $priorityCounts = Ticket::whereIn('status', ['open', 'in_process'])
                ->select('priority', \Illuminate\Support\Facades\DB::raw('count(*) as count'))
                ->groupBy('priority')
                ->pluck('count', 'priority');

            $priorityChartData = [
                'labels' => ['Baja', 'Media', 'Alta'],
                'data' => [
                    $priorityCounts->get('low', 0) ?? $priorityCounts->get('Baja', 0),
                    $priorityCounts->get('medium', 0) ?? $priorityCounts->get('Media', 0),
                    $priorityCounts->get('high', 0) ?? $priorityCounts->get('Alta', 0),
                ],
                'colors' => ['#10B981', '#F59E0B', '#EF4444']
            ];
        }

        // Últimas 5 Ventas Registradas
        $recentSales = collect();
        if ($user->hasPermission('sales.view')) {
            $recentSales = \Illuminate\Support\Facades\Cache::remember('dashboard.recent_sales', 60, function () {
                return \App\Models\Sale::with(['client:id,name'])
                    ->select('id', 'client_id', 'total_amount', 'status', 'created_at')
                    ->latest()
                    ->take(5)
                    ->get();
            });
        }

        // Registros de Actividad Reciente y Entregas
        $recentDistributions = collect();
        if ($user->hasPermission('inventory.view')) {
            $recentDistributions = \Illuminate\Support\Facades\Cache::remember('dashboard.recent_distributions_' . $user->id, 60, function () {
                // Evitamos traer relaciones profundas y pesadas ya que solo listamos información básica
                return Distribution::authorized()->with(['recipient:id,name,avatar'])
                    ->withSum('items', 'quantity')
                    ->select('id', 'user_id', 'recipient_id', 'destination', 'type', 'status', 'created_at')
                    ->latest()
                    ->take(5)
                    ->get();
            });
        }

        $recentActivity = collect();
        if ($user->hasPermission('audit.view')) {
            $recentActivity = \Illuminate\Support\Facades\Cache::remember('dashboard.recent_activity', 60, function () {
                return ActivityLog::with(['user:id,name,avatar'])
                    ->select('id', 'user_id', 'action', 'description', 'created_at')
                    ->latest()
                    ->take(5)
                    ->get();
            });
        }

        // Datos para Gráfica de Torta: Estado de los Equipos GPS
        $gpsChartData = [
            'labels' => ['En Stock', 'Asignados', 'Otros'],
            'data' => [$gpsStock, $gpsDistributed, max(0, $gpsTotal - ($gpsStock + $gpsDistributed))],
            'colors' => ['#10B981', '#3B82F6', '#6B7280']
        ];

        // Datos para Gráfica de Barras: Distribuciones de los últimos 7 días
        $distributionChartData = ['categories' => [], 'data' => []];
        if ($user->hasPermission('inventory.view')) {
            $dates = collect();
            for ($i = 6; $i >= 0; $i--) {
                $dates->push(now()->subDays($i)->format('Y-m-d'));
            }

            $distributionsPerDay = Distribution::authorized()->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->where('created_at', '>=', now()->subDays(6)->startOfDay())
                ->groupBy('date')
                ->pluck('count', 'date');

            $distributionChartData = [
                'categories' => $dates->map(fn($d) => \Carbon\Carbon::parse($d)->format('d M'))->toArray(),
                'data' => $dates->map(fn($d) => $distributionsPerDay->get($d, 0))->toArray()
            ];
        }

        $lowStockMaterials = collect();
        if ($user->hasPermission('inventory.view')) {
            $lowStockMaterials = \Illuminate\Support\Facades\Cache::remember('dashboard.low_stock_materials', 60, function () {
                return Material::where('quantity', '<', 10)->get();
            });
        }

        return view('pages.dashboard.ecommerce', [
            'title' => 'Dashboard Inteligente',
            'gpsTotal' => $gpsTotal,
            'gpsStock' => $gpsStock,
            'gpsDistributed' => $gpsDistributed,
            'simTotal' => $simTotal,
            'simStock' => $simStock,
            'ticketOpen' => $ticketOpen,
            'ticketResolved' => $ticketResolved,
            'recentDistributions' => $recentDistributions,
            'recentActivity' => $recentActivity,
            'lowStockMaterials' => $lowStockMaterials,
            'gpsChartData' => $gpsChartData,
            'distributionChartData' => $distributionChartData,
            'salesCount' => $salesCount,
            'salesRevenue' => $salesRevenue,
            'topTechnicians' => $topTechnicians,
            'topProgrammers' => $topProgrammers,
            'priorityChartData' => $priorityChartData,
            'recentSales' => $recentSales,
        ]);
    }
}
