<?php

namespace App\Http\Requests\InventoryAudit;

use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryAuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'warehouse_id' => 'required|exists:warehouses,id',
            'audit_gps' => 'nullable|boolean',
            'audit_gps_stock' => 'nullable|boolean',
            'audit_gps_programmed' => 'nullable|boolean',
            'audit_sims' => 'nullable|boolean',
        ];
    }
}
