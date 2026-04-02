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
            'returns' => 'nullable|array',
            'returns.*.type' => 'required|in:gps,material',
            'returns.*.item_id' => 'required',
            'returns.*.quantity' => 'required|integer|min:1',
            'returns.*.reason' => 'required|string|max:255',
        ];
    }
}
