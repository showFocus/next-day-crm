<?php

namespace App\Http\Requests;

use App\Models\Lead;
use Illuminate\Foundation\Http\FormRequest;

class CheckLeadDuplicatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ignoredLead = $this->ignoredLead();

        return $ignoredLead
            ? ($this->user()?->can('update', $ignoredLead) ?? false)
            : ($this->user()?->can('create', Lead::class) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'website' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'ignore_lead' => ['nullable', 'integer', 'exists:leads,id'],
        ];
    }

    public function ignoredLead(): ?Lead
    {
        $leadId = $this->integer('ignore_lead');

        return $leadId > 0 ? Lead::query()->find($leadId) : null;
    }
}
