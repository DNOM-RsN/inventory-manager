<?php

namespace App\Http\Requests\Ticket;

use Illuminate\Foundation\Http\FormRequest;

class ValidateCloseTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->isAdmin() || auth()->user()->hasPermission('tickets.edit');
    }

    public function rules(): array
    {
        $ticket = $this->route('ticket');
        $isCompleted = $ticket && $ticket->protocol && $ticket->protocol->step_current === 'completed';

        return [
            'validation_photo' => 'nullable|image|max:10240',
            'message' => $isCompleted ? 'nullable|string' : 'required|string', // Comentario de Solución Final
            'diagnostic_causes' => $isCompleted ? 'nullable|array' : 'required|array|min:1',
            'diagnostic_causes.*' => 'string',
            'diagnostic_comment' => 'nullable|string',
            'solution_applied' => 'nullable|array',
            'solution_applied.*' => 'string',
        ];
    }
}
