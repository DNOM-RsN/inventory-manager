<?php

namespace App\Http\Requests\SimCardBatch;

use Illuminate\Foundation\Http\FormRequest;

class ValidateSimCardBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'warehouse_id' => 'required|exists:warehouses,id',
            'qr_content' => 'required|string',
        ];
    }
}
