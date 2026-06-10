<?php

namespace App\Http\Requests;

use App\Enums\LeadSource;
use App\Enums\LeadStage;
use App\Models\Lead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexLeadsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Lead::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'stage' => ['nullable', Rule::enum(LeadStage::class)],
            'category' => ['nullable', 'string', Rule::in(config('nextday.lead_categories'))],
            'owner' => ['nullable', 'integer', 'exists:users,id'],
            'source' => ['nullable', Rule::enum(LeadSource::class)],
            'city' => ['nullable', 'string', 'max:255'],
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(['business_name', 'stage', 'category', 'city', 'updated_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'view' => ['nullable', Rule::in(['table', 'kanban'])],
        ];
    }
}
