<?php

namespace App\Http\Requests\TicketReplacement;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class RejectTicketReplacementRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (Auth::user()->role?->name !== 'Admin') {
            return false;
        }

        return true;
    }

    protected function failedAuthorization()
    {
        throw new AuthorizationException('No tienes permisos para rechazar reemplazos.');
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => 'required|string|max:500',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $ticket = $this->route('ticket');
            $replacement = $ticket ? $ticket->replacement : null;
            if (! $replacement || $replacement->status !== 'pending') {
                $validator->errors()->add('ticket', 'No hay solicitud pendiente para rechazar.');
            }
        });
    }
}
