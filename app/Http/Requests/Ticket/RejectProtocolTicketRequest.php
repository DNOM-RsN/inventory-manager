<?php

namespace App\Http\Requests\Ticket;

use Illuminate\Foundation\Http\FormRequest;

class RejectProtocolTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->isAdmin() || auth()->user()->hasPermission('tickets.edit');
    }

    public function rules(): array
    {
        return [
            'step_to_return' => 'required|string',
            'message' => 'required|string',
        ];
    }
}
