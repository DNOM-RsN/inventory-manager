<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGpsBatchRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'imeis' => 'nullable|string',
            'file' => 'nullable|file|mimes:xls,xlsx,csv',
            'apply_validation' => 'nullable|boolean',
            'warehouse_id' => 'required_if:apply_validation,1|nullable|exists:warehouses,id',
        ];
    }
}
