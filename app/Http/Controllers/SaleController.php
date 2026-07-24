<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientContract;
use App\Models\ContractType;
use App\Models\GpsDevice;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:sales.view', only: ['index', 'show']),
            new Middleware('can:sales.create', only: ['create', 'store']),
            new Middleware('can:sales.edit', only: ['edit', 'update']),
            new Middleware('can:sales.delete', only: ['destroy']),
        ];
    }

    public function index()
    {
        $sales = Sale::with(['client.referrer', 'user', 'items.itemable'])->latest()->get();

        return view('pages.sales.index', compact('sales') + ['title' => 'Ventas GPS']);
    }

    public function create()
    {
        $clients = Client::where('is_active', true)->get();
        // Only stock devices
        $gpsDevices = GpsDevice::where('status', 'stock')->get();
        $contractTypes = ContractType::where('is_active', true)->get();

        return view('pages.sales.create', compact('clients', 'gpsDevices', 'contractTypes') + ['title' => 'Nueva Venta']);
    }

    public function store(Request $request)
    {
        $request->validate([
            'client_id' => 'required|exists:clients,id',
            'gps_device_ids' => 'required|array',
            'gps_device_ids.*' => 'exists:gps_devices,id',
            'contract_type_id' => 'required|exists:contract_types,id',
            'start_date' => 'required|date',
            'next_payment_date' => 'required|date',
            'price_override' => 'nullable|numeric',
        ]);

        DB::transaction(function () use ($request) {
            // 1. Create Sale Record (Hardware Sale?)
            // For now, let's assume the sale records the transaction of the device.
            // If the device has a cost, we sum it up.
            // Let's assume a fixed price or manual input for now, or just record the contract setup.
            // The prompt asks for "control de precios".
            // Let's assume the ContractType has the recurring price.
            // The GPS device might have a one-time price. I'll add a 'hardware_price' input or similar later.

            $sale = Sale::create([
                'client_id' => $request->client_id,
                'user_id' => Auth::id(),
                'total_amount' => 0, // Calculate from items
                'status' => 'completed',
            ]);

            $totalAmount = 0;

            foreach ($request->gps_device_ids as $gpsId) {
                $gps = GpsDevice::find($gpsId);

                // Add to Sale Items
                // Keeping price 0 for now as user didn't specify hardware pricing model yet.
                // Or maybe use the contract price as the update? No, contract is recurring.
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'itemable_type' => GpsDevice::class,
                    'itemable_id' => $gps->id,
                    'quantity' => 1,
                    'price' => 0,
                ]);

                // 2. Create Contract per Device
                ClientContract::create([
                    'client_id' => $request->client_id,
                    'contract_type_id' => $request->contract_type_id,
                    'gps_device_id' => $gps->id,
                    'start_date' => $request->start_date,
                    'next_payment_date' => $request->next_payment_date,
                    'amount' => $request->price_override ?? ContractType::find($request->contract_type_id)->price,
                    'status' => 'active',
                ]);

                // 3. Update GPS Status
                $gps->update(['status' => 'installed']);
            }

            $sale->update(['total_amount' => $totalAmount]);
        });

        return redirect()->route('sales.index')->with('success', 'Venta registrada y contratos creados.');
    }

    public function show(Sale $sale)
    {
        $sale->load(['items.itemable', 'client']);

        return view('pages.sales.show', compact('sale') + ['title' => 'Detalle de Venta']);
    }
}
