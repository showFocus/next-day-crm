<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadActivityRequest extends FormRequest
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
            'type' => ['required', Rule::in(['note', 'call', 'email', 'visit'])],
            'outcome' => ['nullable', Rule::in(['no_answer', 'gatekeeper', 'decision_maker_reached', 'callback_requested', 'wrong_number', 'not_interested'])],
            'body' => ['nullable', 'string'],
            'callback_due_at' => ['required_if:outcome,callback_requested', 'nullable', 'date', 'after:now'],
            'callback_notes' => ['nullable', 'string'],
        ];
    }
}
