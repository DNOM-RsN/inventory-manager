<?php

namespace App\Http\Requests\Distribution;

use Illuminate\Foundation\Http\FormRequest;

class StoreDistributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('payload_json') && is_string($this->payload_json)) {
            $decoded = json_decode($this->payload_json, true);
            if (is_array($decoded)) {
                $this->merge($decoded);
            }
        }
    }

    public function rules(): array
    {
        return [
            'recipient_id' => 'required|exists:users,id',
            'type' => 'nullable|string',
            'destination' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'source_id' => 'nullable|string',
            'is_direct' => 'nullable|boolean',
            'drops' => 'nullable|array',
            'drops.*.point_id' => 'required_with:drops|exists:distribution_points,id',
            'drops.*.items' => 'required_with:drops|array|min:1',
            'drops.*.items.*.id' => 'required',
            'drops.*.items.*.type' => 'nullable|string',
            'drops.*.items.*.quantity' => 'nullable|integer',
        ];
    }
}
