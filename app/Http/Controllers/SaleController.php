<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\Client;
use App\Models\ClientContract;
use App\Models\ClientInventory;
use App\Models\ContractType;
use App\Models\CrmExternalDevice;
use App\Models\GpsDevice;
use App\Models\Material;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SimCard;
use App\Services\SaleVoidService;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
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
            new Middleware('can:sales.void', only: ['void']),
        ];
    }

    public function index()
    {
        $sales = Sale::with([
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
        ])->latest()->get();

        return view('pages.sales.index', compact('sales') + ['title' => 'Ventas de Equipos y Servicios']);
    }

    public function create()
    {
        $clients = Client::where('is_active', true)->get();
        $gpsDevices = GpsDevice::where('status', 'stock')->get();
        $simCards = SimCard::where('sim_status', 'stock')->get();
        $accessories = Accessory::where('status', 'available')->get();
        $materials = Material::all();
        $contractTypes = ContractType::where('is_active', true)->get();

        return view('pages.sales.create', compact('clients', 'gpsDevices', 'simCards', 'accessories', 'materials', 'contractTypes') + ['title' => 'Nueva Venta']);
    }

    public function store(Request $request)
    {
        $request->validate([
            'client_id' => 'required|exists:clients,id',
            'gps_device_ids' => 'nullable|array',
            'gps_device_ids.*' => 'exists:gps_devices,id',
            'sim_card_ids' => 'nullable|array',
            'sim_card_ids.*' => 'exists:sim_cards,id',
            'accessory_ids' => 'nullable|array',
            'accessory_ids.*' => 'exists:accessories,id',
            'materials' => 'nullable|array', // [material_id => quantity]
            'contract_type_id' => 'nullable|exists:contract_types,id',
            'start_date' => 'nullable|date',
            'next_payment_date' => 'nullable|date',
            'price_override' => 'nullable|numeric',
        ]);

        DB::transaction(function () use ($request) {
            $sale = Sale::create([
                'client_id' => $request->client_id,
                'user_id' => Auth::id(),
                'total_amount' => 0,
                'status' => 'completed',
            ]);

            $totalAmount = 0;

            // Procesar GPS
            if ($request->has('gps_device_ids')) {
                foreach ($request->gps_device_ids as $gpsId) {
                    $gps = GpsDevice::find($gpsId);

                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'itemable_type' => GpsDevice::class,
                        'itemable_id' => $gps->id,
                        'quantity' => 1,
                        'price' => 0,
                    ]);

                    ClientInventory::create([
                        'client_id' => $request->client_id,
                        'itemable_type' => GpsDevice::class,
                        'itemable_id' => $gps->id,
                        'quantity' => 1,
                        'status' => 'stock',
                    ]);

                    if ($request->contract_type_id) {
                        ClientContract::create([
                            'client_id' => $request->client_id,
                            'contract_type_id' => $request->contract_type_id,
                            'gps_device_id' => $gps->id,
                            'start_date' => $request->start_date,
                            'next_payment_date' => $request->next_payment_date,
                            'amount' => $request->price_override ?? ContractType::find($request->contract_type_id)->price,
                            'status' => 'active',
                        ]);
                    }

                    $gps->update(['status' => 'sold_to_client']);
                }
            }

            // Procesar SIMs
            if ($request->has('sim_card_ids')) {
                foreach ($request->sim_card_ids as $simId) {
                    $sim = SimCard::find($simId);

                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'itemable_type' => SimCard::class,
                        'itemable_id' => $sim->id,
                        'quantity' => 1,
                        'price' => 0,
                    ]);

                    ClientInventory::create([
                        'client_id' => $request->client_id,
                        'itemable_type' => SimCard::class,
                        'itemable_id' => $sim->id,
                        'quantity' => 1,
                        'status' => 'stock',
                    ]);

                    $sim->update(['sim_status' => 'sold_to_client']);
                }
            }

            // Procesar Accesorios
            if ($request->has('accessory_ids')) {
                foreach ($request->accessory_ids as $accId) {
                    $acc = Accessory::find($accId);

                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'itemable_type' => Accessory::class,
                        'itemable_id' => $acc->id,
                        'quantity' => 1,
                        'price' => 0,
                    ]);

                    ClientInventory::create([
                        'client_id' => $request->client_id,
                        'itemable_type' => Accessory::class,
                        'itemable_id' => $acc->id,
                        'quantity' => 1,
                        'status' => 'stock',
                    ]);

                    $acc->update(['status' => 'sold_to_client']);
                }
            }

            // Procesar Materiales
            if ($request->has('materials')) {
                foreach ($request->materials as $matId => $quantity) {
                    if ($quantity > 0) {
                        $material = Material::find($matId);

                        SaleItem::create([
                            'sale_id' => $sale->id,
                            'itemable_type' => Material::class,
                            'itemable_id' => $material->id,
                            'quantity' => $quantity,
                            'price' => 0,
                        ]);

                        ClientInventory::create([
                            'client_id' => $request->client_id,
                            'itemable_type' => Material::class,
                            'itemable_id' => $material->id,
                            'quantity' => $quantity,
                            'status' => 'consumed', // Materiales se consumen al vender
                        ]);

                        $material->decrement('quantity', $quantity);
                    }
                }
            }

            $sale->update(['total_amount' => $totalAmount]);
        });

        return redirect()->route('sales.index')->with('success', 'Venta registrada y equipos añadidos al inventario del cliente.');
    }

    public function show(Sale $sale)
    {
        $sale->load([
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
            'commissions.user',
            'voidedBy',
        ]);

        return view('pages.sales.show', compact('sale') + ['title' => 'Detalle de Venta']);
    }

    public function void(Sale $sale, Request $request, SaleVoidService $saleVoidService): RedirectResponse
    {
        $request->validate([
            'void_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        try {
            $saleVoidService->void($sale, Auth::user(), $request->void_reason);
        } catch (\Exception $e) {
            return back()->withErrors(['void_reason' => $e->getMessage()]);
        }

        return redirect()->route('sales.show', $sale)
            ->with('success', 'Venta anulada correctamente. El inventario y las comisiones pendientes han sido revertidos.');
    }
}
