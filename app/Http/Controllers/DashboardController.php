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
        // Counts
        $gpsTotal = GpsDevice::count();
        $gpsStock = GpsDevice::where('status', 'stock')->count();
        $gpsDistributed = GpsDevice::where('status', 'distributed')->count();

        $simTotal = SimCard::count();
        $simStock = SimCard::where('sim_status', 'stock')->count();

        $ticketOpen = Ticket::whereIn('status', ['open', 'in_process'])->count();
        $ticketResolved = Ticket::whereIn('status', ['resolved', 'closed'])->count();

        // Recent Activity
        $recentDistributions = Distribution::with(['recipient', 'items.dropItems.drop'])
            ->latest()
            ->take(5)
            ->get();

        $recentActivity = ActivityLog::with('user')
            ->latest()
            ->take(5)
            ->get();

        // Chart Data: GPS Status
        $gpsChartData = [
            'labels' => ['En Stock', 'Asignados', 'Otros'],
            'data' => [
                $gpsStock,
                $gpsDistributed,
                $gpsTotal - ($gpsStock + $gpsDistributed)
            ],
            'colors' => ['#10B981', '#3B82F6', '#6B7280']
        ];

        // Chart Data: Distributions Last 7 Days
        $dates = collect();
        for ($i = 6; $i >= 0; $i--) {
            $dates->push(now()->subDays($i)->format('Y-m-d'));
        }

        $distributionsPerDay = Distribution::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy('date')
            ->pluck('count', 'date');

        $distributionChartData = [
            'categories' => $dates->map(fn($d) => \Carbon\Carbon::parse($d)->format('d M'))->toArray(),
            'data' => $dates->map(fn($d) => $distributionsPerDay->get($d, 0))->toArray()
        ];

        $lowStockMaterials = Material::where('quantity', '<', 10)->get();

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
            'distributionChartData' => $distributionChartData
        ]);
    }
}
