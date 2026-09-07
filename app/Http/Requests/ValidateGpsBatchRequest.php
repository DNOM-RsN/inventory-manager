<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ValidateGpsBatchRequest extends FormRequest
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
            'qr_content' => 'required_without:file|nullable|string',
            'file' => 'required_without:qr_content|nullable|file|mimes:xls,xlsx,csv',
            'warehouse_id' => 'required|exists:warehouses,id',
        ];
    }
}
