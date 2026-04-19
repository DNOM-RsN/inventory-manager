<?php

namespace App\Http\Requests\SimCardBatch;

use Illuminate\Foundation\Http\FormRequest;

class StoreSimCardBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => 'required_without:data|file|mimes:xls,xlsx,csv',
            'data' => 'required_without:file|string',
            'received_at' => 'required|date',
            'brand' => 'required|string|exists:brands,name',
            'apply_validation' => 'nullable|boolean',
            'warehouse_id' => 'required_if:apply_validation,true|nullable|exists:warehouses,id',
        ];
    }
}
