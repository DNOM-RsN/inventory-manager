<?php

namespace App\Http\Requests\Distribution;

use Illuminate\Foundation\Http\FormRequest;

class StoreDropDistributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'location_name' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'items' => 'array',
            'items.*.id' => 'required|exists:distribution_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'returned_gps_count' => 'nullable|integer|min:0',
        ];
    }
}
