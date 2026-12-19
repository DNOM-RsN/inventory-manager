<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ClientController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:clients.view', only: ['index', 'show']),
            new Middleware('can:clients.create', only: ['create', 'store']),
            new Middleware('can:clients.edit', only: ['edit', 'update']),
            new Middleware('can:clients.delete', only: ['destroy']),
        ];
    }

    public function index()
    {
        $clients = Client::with(['contracts' => function ($query) {
            $query->where('status', 'active')->with(['contractType', 'gpsDevice', 'externalDevice']);
        }])->latest()->get();

        return view('pages.clients.index', compact('clients') + ['title' => 'Gestión de Clientes']);
    }

    public function create()
    {
        return view('pages.clients.create', ['title' => 'Nuevo Cliente']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'client_type' => 'required|in:personal,empresarial',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'whatsapp_number' => 'nullable|string|max:20',
            'tax_id' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]);

        Client::create($validated);

        return redirect()->route('clients.index')->with('success', 'Cliente creado exitosamente.');
    }

    public function show(string $id)
    {
        $client = Client::findOrFail($id);
        $client->load(['contracts.contractType', 'sales']);

        return view('pages.clients.show', compact('client') + ['title' => 'Detalle de Cliente']);
    }

    public function edit(string $id)
    {
        $client = Client::findOrFail($id);

        return view('pages.clients.edit', compact('client') + ['title' => 'Editar Cliente']);
    }

    public function update(Request $request, string $id)
    {
        $client = Client::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'client_type' => 'required|in:personal,empresarial',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'whatsapp_number' => 'nullable|string|max:20',
            'tax_id' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]);

        $client->update($validated);

        return redirect()->route('clients.index')->with('success', 'Cliente actualizado exitosamente.');
    }

    public function data(Request $request)
    {
        $query = Client::with(['contracts' => function ($query) {
            $query->where('status', 'active')->with(['contractType', 'gpsDevice', 'externalDevice']);
        }])->latest();

        return datatables()->of($query)
            ->addColumn('status_badge', function ($client) {
                if (! $client->is_active) {
                    return '<span class="ml-2 inline-flex items-center rounded bg-red-100 px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-red-800 dark:bg-red-500/20 dark:text-red-400">Inactivo</span>';
                }

                return '';
            })
            ->addColumn('client_type_html', function ($client) {
                if (strtolower($client->client_type) === 'empresarial') {
                    return '<span class="inline-flex items-center gap-1 rounded-lg bg-blue-50 px-2 py-1 text-[10px] font-black uppercase tracking-widest text-blue-700 dark:bg-blue-500/10 dark:text-blue-400 border border-blue-200/50 dark:border-blue-500/20 shadow-3xs w-fit"><span class="material-symbols-outlined text-[13px]">domain</span>Empresarial</span>';
                } else {
                    return '<span class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2 py-1 text-[10px] font-black uppercase tracking-widest text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400 border border-emerald-200/50 dark:border-emerald-500/20 shadow-3xs w-fit"><span class="material-symbols-outlined text-[13px]">person</span>Personal</span>';
                }
            })
            ->addColumn('contact', function ($client) {
                $html = '';
                if ($client->email) {
                    $html .= '<div class="flex items-center gap-1.5 text-[11px] text-gray-600 dark:text-gray-300 font-bold"><span class="material-symbols-outlined text-[13px] text-brand-500">mail</span>'.$client->email.'</div>';
                } else {
                    $html .= '<span class="text-[11px] text-gray-400 font-medium block">N/A</span>';
                }

                if ($client->phone || $client->whatsapp_number) {
                    $html .= '<div class="flex items-center gap-1.5 text-[11px] text-gray-500 font-bold mt-1"><span class="material-symbols-outlined text-[13px]">call</span>'.($client->phone ?: $client->whatsapp_number).'</div>';
                }

                return $html;
            })
            ->addColumn('services_count', function ($client) {
                $count = $client->contracts->count();
                $color = $count > 0 ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-400';

                return '<span class="font-black text-sm '.$color.'">'.$count.'</span>';
            })
            ->addColumn('actions', function ($client) {
                $actionsHtml = '<div class="flex items-center justify-end gap-2">';

                // Servicios Button
                $servicesJson = htmlspecialchars(json_encode($client->contracts->map(function ($c) {
                    $plate = 'N/A';
                    if ($c->gpsDevice) {
                        $plate = $c->gpsDevice->vehicle_plate ?? 'S/P';
                    } elseif ($c->externalDevice) {
                        $plate = $c->externalDevice->vehicle_plate ?? 'S/P';
                    }

                    $months = (int) ($c->contractType?->billing_period_months ?: 1);

                    return [
                        'id' => $c->id,
                        'plan' => $c->contractType ? $c->contractType->name : 'Servicio Activo',
                        'plate' => $plate,
                        'amount' => $c->total_plan_amount,
                        'monthly_amount' => $c->monthly_amount,
                        'months' => $months,
                        'next_payment' => $c->next_payment_date ? $c->next_payment_date->format(app_setting('date_format', 'Y-m-d')) : 'Pendiente',
                    ];
                })), ENT_QUOTES, 'UTF-8');

                if ($client->contracts->count() > 0) {
                    $actionsHtml .= '<button type="button" onclick="viewClientServices('.$client->id.', \''.addslashes($client->name).'\', \''.route('crm.show', $client).'\', this.getAttribute(\'data-services\'))" data-services="'.$servicesJson.'" class="text-gray-400 hover:text-indigo-500 transition-colors" title="Ver Servicios"><span class="material-symbols-outlined text-[20px]">cases</span></button>';
                }

                // Edit
                $actionsHtml .= '<a href="'.route('clients.edit', $client).'" class="text-gray-400 hover:text-brand-500 transition-colors" title="Editar"><span class="material-symbols-outlined text-[20px]">edit</span></a>';

                // View
                $actionsHtml .= '<a href="'.route('clients.show', $client).'" class="text-gray-400 hover:text-blue-500 transition-colors" title="Ver Detalles"><span class="material-symbols-outlined text-[20px]">visibility</span></a>';

                // Delete
                $actionsHtml .= '<form action="'.route('clients.destroy', $client).'" method="POST" onsubmit="return confirm(\'¿Está seguro de eliminar a este cliente?\');" class="inline m-0 p-0">';
                $actionsHtml .= csrf_field();
                $actionsHtml .= method_field('DELETE');
                $actionsHtml .= '<button type="submit" class="text-gray-400 hover:text-red-500 transition-colors" title="Eliminar"><span class="material-symbols-outlined text-[20px]">delete</span></button>';
                $actionsHtml .= '</form>';

                $actionsHtml .= '</div>';

                return $actionsHtml;
            })
            ->rawColumns(['status_badge', 'client_type_html', 'contact', 'services_count', 'actions'])
            ->toJson();
    }

    public function destroy(string $id)
    {
        $client = Client::findOrFail($id);
        $client->delete();

        return redirect()->route('clients.index')->with('success', 'Cliente eliminado.');
    }
}
