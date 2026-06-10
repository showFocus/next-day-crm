<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookLeadAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view', $this->route('lead')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'assigned_to' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'field_rep')->where('is_active', true)],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'format' => ['required', Rule::in(['in_person', 'call'])],
            'location_notes' => ['nullable', 'string'],
        ];
    }
}
