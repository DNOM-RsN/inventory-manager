<?php

namespace App\Http\Requests\InventoryAudit;

use Illuminate\Foundation\Http\FormRequest;

class ProcessExcelInventoryAuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => 'required|file|mimes:xls,xlsx,csv',
        ];
    }
}
