<?php

namespace App\Http\Requests\TicketReplacement;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreTicketReplacementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ticket = $this->route('ticket');
        if (! $ticket) {
            return false;
        }

        if ($ticket->assigned_to !== Auth::id() && Auth::user()->role?->name !== 'Admin') {
            return false;
        }

        return true;
    }

    protected function failedAuthorization()
    {
        throw new AuthorizationException('No tienes permisos para solicitar reemplazos en este ticket.');
    }

    public function rules(): array
    {
        return [
            'old_imei' => 'required|string|max:20',
            'old_iccid' => 'nullable|string|max:25',
            'reason' => 'required|string|max:1000',
            'imei_photo' => 'required|file|mimes:jpg,jpeg,png,webp|max:5120',
            'iccid_photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $ticket = $this->route('ticket');
            if ($ticket && $ticket->replacement()->exists()) {
                $validator->errors()->add('ticket', 'Ya existe una solicitud de reemplazo para este ticket.');
            }
        });
    }
}
