<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreGpsBatchRequest extends FormRequest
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
            'equipment_model_id' => 'required|exists:equipment_models,id',
            'imeis' => 'required_without:file|nullable|string',
            'file' => 'required_without:imeis|nullable|file|mimes:xls,xlsx,csv',
            'type' => 'required|in:individual,box',
            'apply_validation' => 'nullable|boolean',
            'warehouse_id' => 'required_if:apply_validation,1|nullable|exists:warehouses,id',
        ];
    }
}
