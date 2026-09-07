<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\GpsDevice;
use App\Models\SimCard;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->get('q');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $results = [];

        // 1. Search Tickets (Help Desk)
        $tickets = Ticket::where('uuid', 'LIKE', "%{$query}%")
            ->orWhere('subject', 'LIKE', "%{$query}%")
            ->orWhere('imei', 'LIKE', "%{$query}%")
            ->orWhere('license_plate', 'LIKE', "%{$query}%")
            ->limit(5)
            ->get();

        foreach ($tickets as $ticket) {
            $results[] = [
                'type' => 'Tickets',
                'title' => $ticket->uuid.' - '.$ticket->subject,
                'description' => 'Placa: '.($ticket->license_plate ?? 'N/A').' | IMEI: '.($ticket->imei ?? 'N/A'),
                'url' => route('support.tickets.show', $ticket),
            ];
        }

        // 2. Search GPS Devices (Inventory)
        $gpsDevices = GpsDevice::where('imei', 'LIKE', "%{$query}%")
            ->limit(5)
            ->get();

        foreach ($gpsDevices as $gps) {
            $results[] = [
                'type' => 'Dispositivos GPS',
                'title' => 'IMEI: '.$gps->imei,
                'description' => 'Modelo: '.$gps->model.' | Estado: '.__("status.gps.{$gps->status}"),
                'url' => route('inventory.gps.index', ['search' => $gps->imei]),
            ];
        }

        // 3. Search SIM Cards (Inventory)
        $simCards = SimCard::where('iccid', 'LIKE', "%{$query}%")
            ->orWhere('phone_number', 'LIKE', "%{$query}%")
            ->limit(5)
            ->get();

        foreach ($simCards as $sim) {
            $results[] = [
                'type' => 'Tarjetas SIM',
                'title' => 'ICCID: '.$sim->iccid,
                'description' => 'Línea: '.($sim->phone_number ?? 'S/N').' | Estado: '.__("status.sim.{$sim->status}"),
                'url' => route('inventory.sim-cards.index', ['search' => $sim->iccid]),
            ];
        }

        // 4. Search Users (Admin) — Solo para usuarios con permisos
        if (auth()->user()->isAdmin() || auth()->user()->hasPermission('users.view')) {
            $users = User::where('name', 'LIKE', "%{$query}%")
                ->orWhere('email', 'LIKE', "%{$query}%")
                ->limit(5)
                ->get();

            foreach ($users as $user) {
                $results[] = [
                    'type' => 'Usuarios Generales',
                    'title' => $user->name,
                    'description' => $user->email,
                    'url' => route('admin.users.index', ['search' => $user->email]),
                ];
            }
        }

        // 5. Search Clients (Sales/Clients)
        $clients = Client::where('name', 'LIKE', "%{$query}%")
            ->orWhere('email', 'LIKE', "%{$query}%")
            ->orWhere('phone', 'LIKE', "%{$query}%")
            ->orWhere('company_name', 'LIKE', "%{$query}%")
            ->limit(5)
            ->get();

        foreach ($clients as $client) {
            $results[] = [
                'type' => 'Clientes Finales',
                'title' => $client->name,
                'description' => 'Empresa: '.($client->company_name ?? 'N/A').' | Tel: '.($client->phone ?? 'N/A'),
                'url' => route('sales.clients.show', $client),
            ];
        }

        // Group results by type
        $groupedResults = collect($results)->groupBy('type');

        return response()->json($groupedResults);
    }
}
