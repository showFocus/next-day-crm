<?php

namespace App\Http\Requests;

use App\Enums\LeadSource;
use App\Models\Lead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Lead::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'category' => ['required', 'string', Rule::in(config('nextday.lead_categories'))],
            'city' => ['nullable', 'string', 'max:255'],
            'postcode' => ['nullable', 'string', 'max:255'],
            'fit_notes' => ['nullable', 'string'],
            'source' => ['required', Rule::enum(LeadSource::class)],
            'contacts' => ['nullable', 'array', 'max:10'],
            'contacts.*.name' => ['required_with:contacts', 'string', 'max:255'],
            'contacts.*.role_title' => ['nullable', 'string', 'max:255'],
            'contacts.*.phone' => ['nullable', 'string', 'max:255'],
            'contacts.*.email' => ['nullable', 'email', 'max:255'],
            'contacts.*.is_decision_maker' => ['nullable', 'boolean'],
            'intent' => ['required', Rule::in(['save', 'submit'])],
            'duplicate_override' => ['nullable', 'boolean'],
        ];
    }
}
