<?php

namespace App\Services;

use App\Enums\ActivityType;
use App\Enums\AppointmentFormat;
use App\Enums\AppointmentOutcome;
use App\Enums\LeadStage;
use App\Enums\LostReason;
use App\Models\Appointment;
use App\Models\Lead;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class LeadStageService
{
    public function submitForQualification(User $actor, Lead $lead): Lead
    {
        Gate::forUser($actor)->authorize('transition', [$lead, LeadStage::Qualified]);
        $this->validateQualificationGate($lead);

        return $this->transition($actor, $lead, LeadStage::Qualified, [
            'owner_id' => null,
            'qualified_at' => now(),
        ]);
    }

    public function claimForContacting(User $actor, Lead $lead): Lead
    {
        Gate::forUser($actor)->authorize('transition', [$lead, LeadStage::Contacting]);

        return $this->transition($actor, $lead, LeadStage::Contacting, [
            'owner_id' => $actor->id,
        ]);
    }

    public function bookAppointment(
        User $actor,
        Lead $lead,
        ?User $fieldRep,
        CarbonInterface $scheduledAt,
        AppointmentFormat $format,
        ?string $locationNotes = null,
    ): Appointment {
        Gate::forUser($actor)->authorize('transition', [$lead, LeadStage::AppointmentSet]);

        return DB::transaction(function () use ($actor, $fieldRep, $format, $lead, $locationNotes, $scheduledAt): Appointment {
            $appointment = Appointment::query()->create([
                'lead_id' => $lead->id,
                'set_by' => $actor->id,
                'assigned_to' => $fieldRep?->id,
                'scheduled_at' => $scheduledAt,
                'format' => $format,
                'location_notes' => $locationNotes,
            ]);

            $this->transitionWithoutAuthorization($actor, $lead, LeadStage::AppointmentSet);

            return $appointment;
        });
    }

    public function recordAppointmentOutcome(
        User $actor,
        Appointment $appointment,
        AppointmentOutcome $outcome,
        ?string $notes = null,
        ?CarbonInterface $rescheduledAt = null,
    ): Lead {
        $lead = $appointment->lead()->firstOrFail();
        $targetStage = match ($outcome) {
            AppointmentOutcome::Attended => LeadStage::Negotiation,
            AppointmentOutcome::NoShow, AppointmentOutcome::Cancelled => LeadStage::Contacting,
            AppointmentOutcome::Rescheduled => null,
        };

        if ($outcome === AppointmentOutcome::Rescheduled) {
            Gate::forUser($actor)->authorize('recordAppointmentOutcome', [$lead, $appointment]);

            if (! $rescheduledAt) {
                throw ValidationException::withMessages([
                    'rescheduled_scheduled_at' => 'Choose the new appointment date and time.',
                ]);
            }

            return DB::transaction(function () use ($appointment, $notes, $outcome, $rescheduledAt): Lead {
                $appointment->update([
                    'outcome' => $outcome,
                    'outcome_notes' => $notes,
                ]);

                Appointment::query()->create([
                    'lead_id' => $appointment->lead_id,
                    'set_by' => $appointment->set_by,
                    'assigned_to' => $appointment->assigned_to,
                    'scheduled_at' => $rescheduledAt,
                    'format' => $appointment->format,
                    'location_notes' => $appointment->location_notes,
                    'rescheduled_from_id' => $appointment->id,
                ]);

                return $appointment->lead()->firstOrFail();
            });
        }

        Gate::forUser($actor)->authorize('transition', [$lead, $targetStage]);

        return DB::transaction(function () use ($actor, $appointment, $lead, $notes, $outcome, $targetStage): Lead {
            if (! $appointment->assigned_to) {
                throw ValidationException::withMessages([
                    'assigned_to' => 'A field rep must claim the appointment before recording the outcome.',
                ]);
            }

            $appointment->update([
                'outcome' => $outcome,
                'outcome_notes' => $notes,
            ]);

            $attributes = $outcome === AppointmentOutcome::Attended
                ? ['owner_id' => $appointment->assigned_to]
                : ['owner_id' => $appointment->set_by];

            return $this->transitionWithoutAuthorization($actor, $lead, $targetStage, $attributes);
        });
    }

    public function markWon(User $actor, Lead $lead): Lead
    {
        Gate::forUser($actor)->authorize('transition', [$lead, LeadStage::Won]);

        return $this->transition($actor, $lead, LeadStage::Won, [
            'won_at' => now(),
        ]);
    }

    public function markLost(
        User $actor,
        Lead $lead,
        LostReason $reason,
        ?string $notes = null,
        ?CarbonInterface $revisitAt = null,
    ): Lead {
        Gate::forUser($actor)->authorize('transition', [$lead, LeadStage::Lost]);

        return $this->transition($actor, $lead, LeadStage::Lost, [
            'lost_at' => now(),
            'lost_reason' => $reason,
            'lost_reason_notes' => $notes,
            'revisit_at' => $revisitAt,
        ]);
    }

    public function reopen(User $actor, Lead $lead): Lead
    {
        Gate::forUser($actor)->authorize('transition', [$lead, LeadStage::Prospect]);

        if ($lead->stage !== LeadStage::Lost) {
            throw ValidationException::withMessages([
                'stage' => 'Only lost leads can be reopened.',
            ]);
        }

        return $this->transition($actor, $lead, LeadStage::Prospect, [
            'lost_at' => null,
            'lost_reason' => null,
            'lost_reason_notes' => null,
            'owner_id' => $lead->created_by,
            'revisit_at' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function transition(User $actor, Lead $lead, LeadStage $targetStage, array $attributes = []): Lead
    {
        $this->assertAllowedTransition($lead, $targetStage);

        return DB::transaction(fn (): Lead => $this->transitionWithoutAuthorization($actor, $lead, $targetStage, $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function transitionWithoutAuthorization(User $actor, Lead $lead, LeadStage $targetStage, array $attributes = []): Lead
    {
        $this->assertAllowedTransition($lead, $targetStage);

        $previousStage = $lead->stage;
        $previousOwnerId = $lead->owner_id;

        $lead->update([
            ...$attributes,
            'stage' => $targetStage,
        ]);

        $lead->activities()->create([
            'user_id' => $actor->id,
            'type' => ActivityType::StageChange,
            'body' => null,
            'meta' => [
                'from' => $previousStage->value,
                'to' => $targetStage->value,
            ],
            'occurred_at' => now(),
        ]);

        if ($previousOwnerId !== $lead->owner_id) {
            $lead->activities()->create([
                'user_id' => $actor->id,
                'type' => ActivityType::Assignment,
                'body' => null,
                'meta' => [
                    'from_user_id' => $previousOwnerId,
                    'to_user_id' => $lead->owner_id,
                ],
                'occurred_at' => now(),
            ]);
        }

        return $lead->refresh();
    }

    private function validateQualificationGate(Lead $lead): void
    {
        $messages = [];

        if (! $lead->business_name) {
            $messages['business_name'] = 'A business name is required before qualification.';
        }

        if (! $lead->category) {
            $messages['category'] = 'A category is required before qualification.';
        }

        if (! $lead->phone && ! $lead->website) {
            $messages['contact'] = 'Add a phone number or website before qualification.';
        }

        $hasContacts = $lead->contacts()->exists();
        $hasFitNotes = mb_strlen((string) $lead->fit_notes) >= 20;

        if (! $hasContacts && ! $hasFitNotes) {
            $messages['fit_notes'] = 'Add a contact or at least 20 characters of fit notes before qualification.';
        }

        if ($messages !== []) {
            throw ValidationException::withMessages($messages);
        }
    }

    private function assertAllowedTransition(Lead $lead, LeadStage $targetStage): void
    {
        if (! in_array($targetStage, $this->allowedTargets($lead->stage), true)) {
            throw ValidationException::withMessages([
                'stage' => "Cannot move a {$lead->stage->value} lead to {$targetStage->value}.",
            ]);
        }
    }

    /**
     * @return array<int, LeadStage>
     */
    private function allowedTargets(LeadStage $stage): array
    {
        return match ($stage) {
            LeadStage::Prospect => [LeadStage::Qualified, LeadStage::Lost],
            LeadStage::Qualified => [LeadStage::Contacting, LeadStage::Lost],
            LeadStage::Contacting => [LeadStage::AppointmentSet, LeadStage::Lost],
            LeadStage::AppointmentSet => [LeadStage::Negotiation, LeadStage::Contacting],
            LeadStage::Negotiation => [LeadStage::Won, LeadStage::Lost],
            LeadStage::Lost => [LeadStage::Prospect],
            LeadStage::Won => [],
        };
    }
}
