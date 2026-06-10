<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarkLeadLostRequest extends FormRequest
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
            'lost_reason' => ['required', Rule::in(['not_interested', 'no_decision_maker', 'pricing', 'using_competitor', 'bad_fit', 'unreachable', 'other'])],
            'lost_reason_notes' => ['nullable', 'string'],
            'revisit_at' => ['nullable', 'date'],
        ];
    }
}
