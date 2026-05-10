<?php

namespace App\Http\Requests\Distribution;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmDropDistributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'verification_code' => 'required|string',
            'delivered_gps' => 'nullable|array',
            'delivered_gps.*' => 'integer|exists:distribution_drop_items,id',
            'delivered_materials' => 'nullable|array',
            'delivered_materials.*' => 'integer|min:0',
            'returns' => 'nullable|array',
            'returns.*.type' => 'required|in:gps,material',
            'returns.*.item_id' => 'required',
            'returns.*.quantity' => 'required|integer|min:1',
            'returns.*.reason' => 'required|string|max:255',
        ];
    }
}
