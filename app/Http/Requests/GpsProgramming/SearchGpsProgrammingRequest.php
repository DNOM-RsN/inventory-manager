<?php

namespace App\Http\Requests\GpsProgramming;

use Illuminate\Foundation\Http\FormRequest;

class SearchGpsProgrammingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'imei' => 'required|string',
        ];
    }
}
