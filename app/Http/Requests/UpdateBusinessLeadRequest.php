<?php

namespace App\Http\Requests;

use App\Models\BusinessLead;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBusinessLeadRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'caller_user_id' => $this->nullableSelectValue('caller_user_id'),
            'assigned_to_user_id' => $this->nullableSelectValue('assigned_to_user_id'),
            'appointment_type' => $this->nullableSelectValue('appointment_type'),
        ]);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'category' => ['nullable', 'string', 'max:120'],
            'postcode' => ['nullable', 'string', 'max:20'],
            'status' => ['required', Rule::in(array_keys(BusinessLead::STATUSES))],
            'caller_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'assigned_to_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'appointment_type' => ['nullable', 'required_with:appointment_at', Rule::in(array_keys(BusinessLead::APPOINTMENT_TYPES))],
            'appointment_at' => ['nullable', 'date'],
            'last_contacted_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function nullableSelectValue(string $key): mixed
    {
        return $this->input($key) === '__none' ? null : $this->input($key);
    }
}
