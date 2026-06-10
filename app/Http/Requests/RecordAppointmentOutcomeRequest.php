<?php

namespace App\Http\Requests;

use App\Enums\AppointmentOutcome;
use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordAppointmentOutcomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $appointment = $this->route('appointment');
        $user = $this->user();

        if (! $user || ! $appointment instanceof Appointment) {
            return false;
        }

        return $user->isAdmin() || $appointment->assigned_to === $user->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'outcome' => ['required', Rule::enum(AppointmentOutcome::class)],
            'outcome_notes' => ['nullable', 'string'],
            'rescheduled_scheduled_at' => [
                Rule::requiredIf(fn (): bool => $this->string('outcome')->toString() === AppointmentOutcome::Rescheduled->value),
                'nullable',
                'date',
            ],
        ];
    }
}
