<?php

namespace App\Http\Controllers;

use App\Http\Requests\Warehouse\StoreWarehouseRequest;
use App\Http\Requests\Warehouse\UpdateWarehouseRequest;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $warehouses = Warehouse::latest()->paginate(10);
        $editingWarehouse = null;

        if ($request->has('edit')) {
            $editingWarehouse = Warehouse::find($request->edit);
        }

        return view('pages.warehouses.index', compact('warehouses', 'editingWarehouse') + ['title' => 'Gestión de Almacenes']);
    }

    // Combined into index - remove separate create
    public function create()
    {
        return redirect()->route('warehouses.index');
    }

    // Combined into index - remove separate edit
    public function edit(Warehouse $warehouse)
    {
        return redirect()->route('warehouses.index', ['edit' => $warehouse->id]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreWarehouseRequest $request)
    {
        Warehouse::create($request->all());

        return redirect()->route('warehouses.index')->with('success', 'Warehouse created successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateWarehouseRequest $request, Warehouse $warehouse)
    {
        $warehouse->update($request->all());

        return redirect()->route('warehouses.index')->with('success', 'Warehouse updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Warehouse $warehouse)
    {
        $warehouse->delete();

        return redirect()->route('warehouses.index')->with('success', 'Warehouse deleted successfully.');
    }
}
