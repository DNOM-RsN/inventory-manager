<?php

namespace App\Http\Controllers;

use App\Models\InstallationLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InstallationReportController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->get('month', Carbon::now()->month);
        $year = $request->get('year', Carbon::now()->year);

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = Carbon::createFromDate($year, $month, 1)->endOfMonth();

        // Si es el mes actual, solo contar hasta hoy para el promedio
        $isCurrentMonth = ($month == Carbon::now()->month && $year == Carbon::now()->year);
        $daysInReport = $isCurrentMonth ? Carbon::now()->day : $endDate->day;

        // Totales por Grupo Unificado
        $totalsByGroup = InstallationLog::select('unified_group', DB::raw('count(*) as total'))
            ->whereBetween('installed_at', [$startDate, $endDate])
            ->groupBy('unified_group')
            ->orderBy('total', 'desc')
            ->get();

        // Conteo Diario (Matriz para la tabla dinámica)
        $dailyData = InstallationLog::select(
            'unified_group',
            DB::raw('DATE(installed_at) as date'),
            DB::raw('count(*) as count')
        )
            ->whereBetween('installed_at', [$startDate, $endDate])
            ->groupBy('unified_group', 'date')
            ->get()
            ->groupBy('unified_group');

        // Totales Totales
        $grandTotal = $totalsByGroup->sum('total');
        $dailyAverage = $daysInReport > 0 ? $grandTotal / $daysInReport : 0;
        $weeklyAverage = $dailyAverage * 7;

        return view('pages.reports.installations.index', [
            'title' => 'Historial de Instalaciones',
            'totalsByGroup' => $totalsByGroup,
            'dailyData' => $dailyData,
            'grandTotal' => $grandTotal,
            'dailyAverage' => $dailyAverage,
            'weeklyAverage' => $weeklyAverage,
            'month' => $month,
            'year' => $year,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }
}
