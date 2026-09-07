<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Distribution;
use App\Models\GpsBatch;
use App\Models\GpsDevice;
use App\Models\Material;
use App\Models\Sale;
use App\Models\SimCard;
use App\Models\SimCardBatch;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\TicketProtocol;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        /** @var User $user */
        $user = auth()->user();

        $gpsTotal = 0;
        $gpsStock = 0;
        $gpsProgrammed = 0;
        $gpsDistributed = 0;
        $gpsInstalled = 0;
        $simTotal = 0;
        $simStock = 0;
        $simPending = 0;
        $ticketOpen = 0;
        $ticketResolved = 0;

        // Solo obtenemos métricas globales si el usuario tiene permisos en inventario o tickets
        if ($user->hasPermission('inventory.view') || $user->hasPermission('tickets.view')) {
            // Guardamos las métricas básicas en caché por 1 minuto para mayor dinamismo
            $metrics = Cache::remember('dashboard.metrics', 60, function () {
                return [
                    'gpsTotal' => GpsDevice::count(),
                    'gpsStock' => GpsDevice::whereIn('status', ['stock', 'desinstalado'])->count(),
                    'gpsProgrammed' => GpsDevice::whereIn('status', ['programmed', 'Programado'])->count(),
                    'gpsDistributed' => GpsDevice::where('status', 'distributed')->count(),
                    'gpsInstalled' => GpsDevice::where('status', 'installed')->count(),
                    'simTotal' => SimCard::whereNotIn('sim_status', ['programmed'])->count(),
                    'simStock' => SimCard::where('sim_status', 'stock')->count(),
                    'simPending' => SimCard::where('sim_status', 'pending_reception')->count(),
                    'ticketOpen' => Ticket::whereIn('status', ['open', 'in_process'])->count(),
                    'ticketResolved' => Ticket::whereIn('status', ['resolved', 'closed'])->count(),
                ];
            });

            $gpsTotal = $metrics['gpsTotal'];
            $gpsStock = $metrics['gpsStock'];
            $gpsProgrammed = $metrics['gpsProgrammed'] ?? 0;
            $gpsDistributed = $metrics['gpsDistributed'];
            $gpsInstalled = $metrics['gpsInstalled'] ?? 0;
            $simTotal = $metrics['simTotal'];
            $simStock = $metrics['simStock'];
            $simPending = $metrics['simPending'] ?? 0;
            $ticketOpen = $metrics['ticketOpen'];
            $ticketResolved = $metrics['ticketResolved'];
        }

        // Métricas de Ventas del Mes Actual
        $salesCount = 0;
        $salesRevenue = 0;
        if ($user->hasPermission('sales.view')) {
            $salesData = Cache::remember('dashboard.sales_metrics', 300, function () {
                $startOfMonth = now()->startOfMonth();

                return [
                    'count' => Sale::where('created_at', '>=', $startOfMonth)->count(),
                    'revenue' => Sale::where('created_at', '>=', $startOfMonth)->where('status', 'completed')->sum('total_amount'),
                ];
            });
            $salesCount = $salesData['count'];
            $salesRevenue = $salesData['revenue'];
        }

        // Top 5 de Técnicos con Mayor Número de Asignaciones
        $topTechnicians = collect();
        if ($user->hasPermission('inventory.view')) {
            $topTechnicians = Cache::remember('dashboard.top_technicians', 900, function () {
                return User::join('distributions', 'users.id', '=', 'distributions.recipient_id')
                    ->select('users.id', 'users.name', 'users.avatar', DB::raw('count(distributions.id) as count'))
                    ->groupBy('users.id', 'users.name', 'users.avatar')
                    ->orderByDesc('count')
                    ->take(5)
                    ->get();
            });
        }

        // Top 5 de Programadores de GPS
        $topProgrammers = collect();
        if ($user->hasPermission('gps_devices.create') || $user->hasPermission('inventory.view')) {
            $topProgrammers = Cache::remember('dashboard.top_programmers', 900, function () {
                return User::join('gps_devices', 'users.id', '=', 'gps_devices.programmed_by')
                    ->select('users.id', 'users.name', 'users.avatar', DB::raw('count(gps_devices.id) as count'))
                    ->groupBy('users.id', 'users.name', 'users.avatar')
                    ->orderByDesc('count')
                    ->take(5)
                    ->get();
            });
        }

        // Métricas de Prioridad de Tickets Abiertos
        $priorityChartData = ['labels' => [], 'data' => [], 'colors' => []];
        $ticketRevisionChartData = ['labels' => [], 'data' => [], 'colors' => []];
        $ticketProblemChartData = ['labels' => [], 'data' => [], 'colors' => []];

        if ($user->hasPermission('tickets.view')) {
            $priorityCounts = Ticket::whereIn('status', ['open', 'in_progress', 'reopened'])
                ->select('priority', DB::raw('count(*) as count'))
                ->groupBy('priority')
                ->pluck('count', 'priority');

            $priorityChartData = [
                'labels' => ['Baja', 'Media', 'Alta', 'Urgente'],
                'data' => [
                    (int) ($priorityCounts->get('low', 0) ?? 0),
                    (int) ($priorityCounts->get('medium', 0) ?? 0),
                    (int) ($priorityCounts->get('high', 0) ?? 0),
                    (int) ($priorityCounts->get('urgent', 0) ?? 0),
                ],
                'colors' => ['#10B981', '#F59E0B', '#F97316', '#EF4444'],
            ];

            // Revision Type (Domicilio vs Financiera)
            $revisionCounts = Ticket::select('asset_type', DB::raw('count(*) as count'))
                ->whereIn('status', ['open', 'in_progress', 'reopened'])
                ->whereNotNull('asset_type')
                ->where('asset_type', '!=', '')
                ->groupBy('asset_type')
                ->pluck('count', 'asset_type');

            $ticketRevisionChartData = [
                'labels' => $revisionCounts->keys()->toArray(),
                'data' => $revisionCounts->values()->map(fn ($v) => (int) $v)->toArray(),
                'colors' => ['#3B82F6', '#8B5CF6', '#EC4899'], // Blue, Purple, Pink
            ];

            // Problem Types (Top 5 causes from recent protocols)
            $recentProtocols = TicketProtocol::whereHas('ticket', function ($q) {
                $q->whereIn('status', ['resolved', 'closed']);
            })->latest()->take(200)->get();

            $causesCount = [];
            foreach ($recentProtocols as $p) {
                if (! empty($p->diagnostic['causes']) && is_array($p->diagnostic['causes'])) {
                    foreach ($p->diagnostic['causes'] as $cause) {
                        $causesCount[$cause] = ($causesCount[$cause] ?? 0) + 1;
                    }
                }
            }
            arsort($causesCount);
            $topCauses = array_slice($causesCount, 0, 5, true);

            $ticketProblemChartData = [
                'labels' => array_keys($topCauses),
                'data' => array_values($topCauses),
                'colors' => ['#F43F5E', '#FB923C', '#FACC15', '#4ADE80', '#2DD4BF'],
            ];
        }

        // Últimas 5 Ventas Registradas
        $recentSales = collect();
        if ($user->hasPermission('sales.view')) {
            $recentSales = Cache::remember('dashboard.recent_sales', 60, function () {
                return Sale::with(['client:id,name'])
                    ->select('id', 'client_id', 'total_amount', 'status', 'created_at')
                    ->latest()
                    ->take(5)
                    ->get();
            });
        }

        // Registros de Actividad Reciente y Entregas
        $recentDistributions = collect();
        if ($user->hasPermission('inventory.view')) {
            $recentDistributions = Cache::remember('dashboard.recent_distributions_'.$user->id, 60, function () {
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
            $recentActivity = Cache::remember('dashboard.recent_activity', 60, function () {
                return ActivityLog::with(['user:id,name,avatar'])
                    ->select('id', 'user_id', 'action', 'description', 'created_at')
                    ->latest()
                    ->take(5)
                    ->get();
            });
        }

        // -------------------------
        // Entradas y Salidas (Movimientos)
        // -------------------------
        $recentInputs = collect();
        $recentOutputs = collect();

        if ($user->hasPermission('inventory.view')) {
            $recentInputs = Cache::remember('dashboard.recent_inputs', 60, function () {
                $gps = GpsBatch::latest()->take(10)->get()->map(function ($item) {
                    return (object) [
                        'type' => 'GPS',
                        'title' => 'Lote GPS: '.$item->name,
                        'quantity' => $item->quantity,
                        'date' => $item->created_at,
                        'icon' => 'memory',
                        'color' => 'emerald',
                    ];
                });

                $sims = SimCardBatch::latest()->take(10)->get()->map(function ($item) {
                    return (object) [
                        'type' => 'SIM',
                        'title' => 'Lote SIM: '.$item->name,
                        'quantity' => $item->quantity,
                        'date' => $item->created_at,
                        'icon' => 'sim_card',
                        'color' => 'teal',
                    ];
                });

                return $gps->concat($sims)->sortByDesc('date')->take(10)->values();
            });

            $recentOutputs = Cache::remember('dashboard.recent_outputs', 60, function () {
                $distributions = Distribution::with(['recipient:id,name'])->withSum('items', 'quantity')->latest()->take(10)->get()->map(function ($item) {
                    return (object) [
                        'type' => 'Distribución',
                        'title' => 'Hacia: '.($item->recipient->name ?? 'Técnico'),
                        'quantity' => $item->items_sum_quantity ?? 0,
                        'date' => $item->created_at,
                        'icon' => 'engineering',
                        'color' => 'amber',
                    ];
                });

                $sales = Sale::with(['client:id,name'])
                    ->whereHas('items', function ($query) {
                        $query->whereIn('itemable_type', [
                            GpsDevice::class,
                            SimCard::class,
                            Material::class,
                        ]);
                    })
                    ->withSum(['items' => function ($query) {
                        $query->whereIn('itemable_type', [
                            GpsDevice::class,
                            SimCard::class,
                            Material::class,
                        ]);
                    }], 'quantity')
                    ->latest()
                    ->take(10)
                    ->get()
                    ->map(function ($item) {
                        return (object) [
                            'type' => 'Venta',
                            'title' => 'Cliente: '.($item->client->name ?? 'Público'),
                            'quantity' => $item->items_sum_quantity ?? 0,
                            'date' => $item->created_at,
                            'icon' => 'shopping_cart',
                            'color' => 'orange',
                            'status' => $item->status,
                        ];
                    });

                $tasks = Task::with(['technicians:id,name'])
                    ->withSum('items', 'assigned_quantity')
                    ->latest()
                    ->take(10)
                    ->get()
                    ->map(function ($item) {
                        return (object) [
                            'type' => 'Tarea: '.ucfirst(str_replace('_', ' ', $item->type)),
                            'title' => 'Técnico: '.($item->technicians->first()->name ?? 'N/A'),
                            'quantity' => $item->items_sum_assigned_quantity ?? 0,
                            'date' => $item->created_at,
                            'icon' => 'build',
                            'color' => 'blue',
                        ];
                    });

                return $distributions->concat($sales)->concat($tasks)->sortByDesc('date')->take(10)->values();
            });
        }

        // Datos para Gráfica de Torta: Estado de los Equipos GPS
        $gpsChartData = [
            'labels' => ['En Stock', 'Programados', 'Asignados', 'Instalados', 'Otros'],
            'data' => [
                $gpsStock,
                $gpsProgrammed,
                $gpsDistributed,
                $gpsInstalled,
                max(0, $gpsTotal - ($gpsStock + $gpsProgrammed + $gpsDistributed + $gpsInstalled)),
            ],
            'colors' => ['#10B981', '#8B5CF6', '#3B82F6', '#6366F1', '#94A3B8'],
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
                'categories' => $dates->map(fn ($d) => Carbon::parse($d)->format('d M'))->toArray(),
                'data' => $dates->map(fn ($d) => $distributionsPerDay->get($d, 0))->toArray(),
            ];
        }

        $lowStockMaterials = collect();
        if ($user->hasPermission('inventory.view')) {
            $lowStockMaterials = Cache::remember('dashboard.low_stock_materials', 60, function () {
                return Material::where('quantity', '<', 10)->get();
            });
        }

        return view('pages.dashboard.ecommerce', [
            'title' => 'Dashboard Inteligente',
            'gpsTotal' => $gpsTotal,
            'gpsStock' => $gpsStock,
            'gpsProgrammed' => $gpsProgrammed,
            'gpsDistributed' => $gpsDistributed,
            'gpsInstalled' => $gpsInstalled,
            'simTotal' => $simTotal,
            'simStock' => $simStock,
            'simPending' => $simPending,
            'ticketOpen' => $ticketOpen,
            'ticketResolved' => $ticketResolved,
            'recentDistributions' => $recentDistributions,
            'recentActivity' => $recentActivity,
            'recentInputs' => $recentInputs,
            'recentOutputs' => $recentOutputs,
            'lowStockMaterials' => $lowStockMaterials,
            'gpsChartData' => $gpsChartData,
            'distributionChartData' => $distributionChartData,
            'salesCount' => $salesCount,
            'salesRevenue' => $salesRevenue,
            'topTechnicians' => $topTechnicians,
            'topProgrammers' => $topProgrammers,
            'priorityChartData' => $priorityChartData,
            'ticketRevisionChartData' => $ticketRevisionChartData,
            'ticketProblemChartData' => $ticketProblemChartData,
            'recentSales' => $recentSales,
        ]);
    }
}
