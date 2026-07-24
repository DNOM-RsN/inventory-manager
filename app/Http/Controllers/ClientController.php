<?php

namespace App\Http\Controllers;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Models\Client;
use Illuminate\Http\Request;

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
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'whatsapp_number' => 'nullable|string|max:20',
            'tax_id' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]);

        Client::create($request->all());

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
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'whatsapp_number' => 'nullable|string|max:20',
            'tax_id' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]);

        $client->update($request->all());

        return redirect()->route('clients.index')->with('success', 'Cliente actualizado exitosamente.');
    }

    public function destroy(string $id)
    {
        $client = Client::findOrFail($id);
        $client->delete();

        return redirect()->route('clients.index')->with('success', 'Cliente eliminado.');
    }
}
