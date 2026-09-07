<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MassTransferDistributionPointRequest extends FormRequest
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
            'type' => 'required|in:individual,box',
            'target_point_id' => 'required|exists:distribution_points,id',
            'gps_ids' => 'nullable|array',
            'gps_ids.*' => 'exists:gps_devices,id',
            'box_code' => 'nullable|string',
        ];
    }
}
