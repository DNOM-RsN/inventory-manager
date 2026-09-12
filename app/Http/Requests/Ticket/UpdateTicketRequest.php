<?php

namespace App\Http\Requests\Ticket;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class UpdateTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Auth::check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $rules = [
            'status' => ['required', 'in:open,in_progress,waiting_client,planned_review,revision_process,resolved,closed,reopened'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:255'],
            'distribution_point_id' => ['nullable', 'exists:distribution_points,id'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'client_phone' => ['nullable', 'string', 'max:50'],
            'vehicle_model' => ['nullable', 'string', 'max:255'],
            'vehicle_plate' => ['nullable', 'string', 'max:20'],
            'imei' => ['nullable', 'string', 'max:50'],
            'asset_type' => ['nullable', 'in:Domicilio,Financiera'],
            'description' => ['nullable', 'string'],
        ];

        // Conditional validation for closing a ticket
        $ticket = $this->route('ticket');
        if ($this->input('status') === 'closed' && $ticket && $ticket->status !== 'closed') {
            $rules['evidence'] = ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'];
            $rules['closure_reason'] = ['required', 'string', 'max:1000'];
        }

        return $rules;
    }
}
