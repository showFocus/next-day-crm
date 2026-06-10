<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardMetricsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAdminDashboard') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'range' => ['nullable', Rule::in(['30', '90'])],
        ];
    }
}
