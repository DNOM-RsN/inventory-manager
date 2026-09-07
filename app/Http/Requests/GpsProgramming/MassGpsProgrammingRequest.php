<?php

namespace App\Http\Requests\GpsProgramming;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MassGpsProgrammingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('gps_devices.mass_program');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'exists:users,id'],
            'data' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Debe seleccionar un técnico o usuario.',
            'user_id.exists' => 'El usuario seleccionado no es válido.',
            'data.required' => 'Debe ingresar o cargar los datos a procesar.',
        ];
    }
}
