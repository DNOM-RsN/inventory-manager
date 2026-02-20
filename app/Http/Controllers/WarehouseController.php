<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Warehouse;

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
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        Warehouse::create($request->all());

        return redirect()->route('warehouses.index')->with('success', 'Warehouse created successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Warehouse $warehouse)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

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
