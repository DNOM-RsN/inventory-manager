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
            'file' => [
                'required',
                'file',
                'extensions:xls,xlsx,csv',
                'mimetypes:application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv,text/plain,application/csv,application/octet-stream',
            ],
        ];
    }
}
