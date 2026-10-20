<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\InstallationDocument;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ClientInstallationReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:reports.view'),
        ];
    }

    public function index(Request $request)
    {
        $month = (int) $request->get('month', Carbon::now()->month);
        $year = (int) $request->get('year', Carbon::now()->year);

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = Carbon::createFromDate($year, $month, 1)->endOfMonth();

        // Get clients that have at least one installation document in the specified date range
        $clients = Client::whereHas('installationDocuments', function ($query) use ($startDate, $endDate) {
            $query->whereBetween('created_at', [$startDate, $endDate])
                ->where('status', 'completed'); // Only count completed installations
        })
            ->withCount(['installationDocuments' => function ($query) use ($startDate, $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate])
                    ->where('status', 'completed');
            }])
            ->orderByDesc('installation_documents_count')
            ->get();

        $totalInstallations = $clients->sum('installation_documents_count');

        $allInstallations = InstallationDocument::with(['client', 'technical', 'sensors'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'completed')
            ->orderByDesc('created_at')
            ->get();

        return view('pages.reports.client-installations.index', [
            'title' => 'Reporte de Instalaciones por Cliente',
            'clients' => $clients,
            'allInstallations' => $allInstallations,
            'month' => $month,
            'year' => $year,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalInstallations' => $totalInstallations,
        ]);
    }

    public function show(Request $request, Client $client)
    {
        $month = (int) $request->get('month', Carbon::now()->month);
        $year = (int) $request->get('year', Carbon::now()->year);

        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = Carbon::createFromDate($year, $month, 1)->endOfMonth();

        $installations = $client->installationDocuments()
            ->with(['technical', 'sensors'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'completed')
            ->orderByDesc('created_at')
            ->get();

        return view('pages.reports.client-installations.show', [
            'title' => 'Detalle de Instalaciones: '.$client->name,
            'client' => $client,
            'installations' => $installations,
            'month' => $month,
            'year' => $year,
        ]);
    }
}
