<?php

namespace App\Http\Requests\Ticket;

use Illuminate\Foundation\Http\FormRequest;

class StoreAttachmentTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'attachment' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
            'message_id' => 'required|exists:ticket_messages,id',
        ];
    }
}
