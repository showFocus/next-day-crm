<?php

namespace App\Policies;

use App\Enums\LeadStage;
use App\Models\Appointment;
use App\Models\Lead;
use App\Models\User;

class LeadPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->isProspector();
    }

    public function update(User $user, Lead $lead): bool
    {
        return match ($lead->stage) {
            LeadStage::Prospect => $user->isProspector() && $this->ownsProspect($user, $lead),
            LeadStage::Qualified, LeadStage::Contacting => $user->isSetter(),
            LeadStage::AppointmentSet, LeadStage::Negotiation => $user->isFieldRep(),
            LeadStage::Won, LeadStage::Lost => false,
        };
    }

    public function delete(User $user, Lead $lead): bool
    {
        return false;
    }

    public function restore(User $user, Lead $lead): bool
    {
        return false;
    }

    public function forceDelete(User $user, Lead $lead): bool
    {
        return false;
    }

    public function transition(User $user, Lead $lead, LeadStage $targetStage): bool
    {
        return match ($lead->stage) {
            LeadStage::Prospect => in_array($targetStage, [LeadStage::Qualified, LeadStage::Lost], true)
                && $user->isProspector()
                && $this->ownsProspect($user, $lead),
            LeadStage::Qualified => in_array($targetStage, [LeadStage::Contacting, LeadStage::Lost], true)
                && $user->isSetter(),
            LeadStage::Contacting => in_array($targetStage, [LeadStage::AppointmentSet, LeadStage::Lost], true)
                && $user->isSetter()
                && $lead->owner_id === $user->id,
            LeadStage::AppointmentSet => in_array($targetStage, [LeadStage::Negotiation, LeadStage::Contacting], true)
                && $user->isFieldRep()
                && $lead->appointments()->where('assigned_to', $user->id)->exists(),
            LeadStage::Negotiation => in_array($targetStage, [LeadStage::Won, LeadStage::Lost], true)
                && $user->isFieldRep()
                && $lead->owner_id === $user->id,
            LeadStage::Won => false,
            LeadStage::Lost => false,
        };
    }

    public function recordAppointmentOutcome(User $user, Lead $lead, Appointment $appointment): bool
    {
        return $lead->stage === LeadStage::AppointmentSet
            && $appointment->lead_id === $lead->id
            && $appointment->assigned_to === $user->id;
    }

    private function ownsProspect(User $user, Lead $lead): bool
    {
        return $lead->owner_id === $user->id || $lead->created_by === $user->id;
    }
}
