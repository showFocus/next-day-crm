<?php

use App\Enums\ActivityType;
use App\Enums\AppointmentFormat;
use App\Enums\AppointmentOutcome;
use App\Enums\LeadStage;
use App\Enums\LostReason;
use App\Models\Appointment;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use App\Services\LeadStageService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

function stageService(): LeadStageService
{
    return app(LeadStageService::class);
}

test('prospectors can submit valid prospects for qualification', function () {
    $prospector = User::factory()->create();
    $lead = Lead::factory()->prospect()->create([
        'created_by' => $prospector->id,
        'phone' => '020 7946 0000',
        'normalized_phone' => '02079460000',
        'owner_id' => $prospector->id,
    ]);
    Contact::factory()->decisionMaker()->create(['lead_id' => $lead->id]);

    $lead = stageService()->submitForQualification($prospector, $lead);

    expect($lead)
        ->stage->toBe(LeadStage::Qualified)
        ->owner_id->toBeNull()
        ->qualified_at->not->toBeNull()
        ->and($lead->activities()->where('type', ActivityType::StageChange)->exists())->toBeTrue()
        ->and($lead->activities()->where('type', ActivityType::Assignment)->exists())->toBeTrue();
});

test('qualification gate rejects incomplete prospects', function () {
    $prospector = User::factory()->create();
    $lead = Lead::factory()->prospect()->create([
        'business_name' => 'Thin Prospect',
        'category' => 'electronics',
        'created_by' => $prospector->id,
        'fit_notes' => 'Too short',
        'owner_id' => $prospector->id,
        'phone' => null,
        'website' => null,
    ]);

    stageService()->submitForQualification($prospector, $lead);
})->throws(ValidationException::class);

test('prospects can be marked lost', function () {
    $prospector = User::factory()->create();
    $lead = Lead::factory()->prospect()->create([
        'created_by' => $prospector->id,
        'owner_id' => $prospector->id,
    ]);

    $lead = stageService()->markLost($prospector, $lead, LostReason::BadFit, 'Poor supplier fit.');

    expect($lead)
        ->stage->toBe(LeadStage::Lost)
        ->lost_reason->toBe(LostReason::BadFit)
        ->lost_reason_notes->toBe('Poor supplier fit.')
        ->lost_at->not->toBeNull();
});

test('setters can claim qualified leads for contacting', function () {
    $setter = User::factory()->setter()->create();
    $lead = Lead::factory()->qualified()->create(['owner_id' => null]);

    $lead = stageService()->claimForContacting($setter, $lead);

    expect($lead)
        ->stage->toBe(LeadStage::Contacting)
        ->owner_id->toBe($setter->id);
});

test('qualified leads can be marked lost by setters', function () {
    $setter = User::factory()->setter()->create();
    $lead = Lead::factory()->qualified()->create(['owner_id' => null]);

    $lead = stageService()->markLost($setter, $lead, LostReason::Unreachable);

    expect($lead)
        ->stage->toBe(LeadStage::Lost)
        ->lost_reason->toBe(LostReason::Unreachable);
});

test('setters can book appointments from contacting leads', function () {
    $setter = User::factory()->setter()->create();
    $fieldRep = User::factory()->fieldRep()->create();
    $lead = Lead::factory()->contacting()->create(['owner_id' => $setter->id]);

    $appointment = stageService()->bookAppointment(
        actor: $setter,
        lead: $lead,
        fieldRep: $fieldRep,
        scheduledAt: now()->addDay(),
        format: AppointmentFormat::InPerson,
        locationNotes: 'Supplier showroom.',
    );

    expect($appointment)
        ->lead_id->toBe($lead->id)
        ->set_by->toBe($setter->id)
        ->assigned_to->toBe($fieldRep->id)
        ->format->toBe(AppointmentFormat::InPerson)
        ->and($lead->fresh()->stage)->toBe(LeadStage::AppointmentSet)
        ->and($lead->fresh()->owner_id)->toBe($setter->id);
});

test('contacting leads can be marked lost by their setter owner', function () {
    $setter = User::factory()->setter()->create();
    $lead = Lead::factory()->contacting()->create(['owner_id' => $setter->id]);

    $lead = stageService()->markLost($setter, $lead, LostReason::NotInterested, revisitAt: now()->addMonth());

    expect($lead)
        ->stage->toBe(LeadStage::Lost)
        ->lost_reason->toBe(LostReason::NotInterested)
        ->revisit_at->not->toBeNull();
});

test('attended appointments move leads into negotiation and assign the field rep', function () {
    $setter = User::factory()->setter()->create();
    $fieldRep = User::factory()->fieldRep()->create();
    $lead = Lead::factory()->appointmentSet()->create(['owner_id' => $setter->id]);
    $appointment = Appointment::factory()->upcoming()->create([
        'lead_id' => $lead->id,
        'set_by' => $setter->id,
        'assigned_to' => $fieldRep->id,
    ]);

    $lead = stageService()->recordAppointmentOutcome($fieldRep, $appointment, AppointmentOutcome::Attended, 'Good meeting.');

    expect($lead)
        ->stage->toBe(LeadStage::Negotiation)
        ->owner_id->toBe($fieldRep->id)
        ->and($appointment->fresh()->outcome)->toBe(AppointmentOutcome::Attended)
        ->and($lead->activities()->where('type', ActivityType::Assignment)->exists())->toBeTrue();
});

test('missed appointments return leads to contacting', function (AppointmentOutcome $outcome) {
    $setter = User::factory()->setter()->create();
    $fieldRep = User::factory()->fieldRep()->create();
    $lead = Lead::factory()->appointmentSet()->create(['owner_id' => $setter->id]);
    $appointment = Appointment::factory()->upcoming()->create([
        'lead_id' => $lead->id,
        'set_by' => $setter->id,
        'assigned_to' => $fieldRep->id,
    ]);

    $lead = stageService()->recordAppointmentOutcome($fieldRep, $appointment, $outcome);

    expect($lead)
        ->stage->toBe(LeadStage::Contacting)
        ->owner_id->toBe($setter->id)
        ->and($appointment->fresh()->outcome)->toBe($outcome);
})->with([
    'no show' => AppointmentOutcome::NoShow,
    'cancelled' => AppointmentOutcome::Cancelled,
]);

test('field reps can mark negotiation leads won', function () {
    $fieldRep = User::factory()->fieldRep()->create();
    $lead = Lead::factory()->negotiation()->create(['owner_id' => $fieldRep->id]);

    $lead = stageService()->markWon($fieldRep, $lead);

    expect($lead)
        ->stage->toBe(LeadStage::Won)
        ->won_at->not->toBeNull();
});

test('field reps can mark negotiation leads lost', function () {
    $fieldRep = User::factory()->fieldRep()->create();
    $lead = Lead::factory()->negotiation()->create(['owner_id' => $fieldRep->id]);

    $lead = stageService()->markLost($fieldRep, $lead, LostReason::Pricing);

    expect($lead)
        ->stage->toBe(LeadStage::Lost)
        ->lost_reason->toBe(LostReason::Pricing);
});

test('admins can reopen lost leads to prospect', function () {
    $admin = User::factory()->admin()->create();
    $prospector = User::factory()->create();
    $lead = Lead::factory()->lost()->create(['created_by' => $prospector->id]);

    $lead = stageService()->reopen($admin, $lead);

    expect($lead)
        ->stage->toBe(LeadStage::Prospect)
        ->owner_id->toBe($prospector->id)
        ->lost_reason->toBeNull()
        ->lost_at->toBeNull()
        ->revisit_at->toBeNull();
});

test('stage service rejects illegal transitions even for admins', function () {
    $admin = User::factory()->admin()->create();
    $lead = Lead::factory()->prospect()->create();

    stageService()->claimForContacting($admin, $lead);
})->throws(ValidationException::class);

test('stage transitions are authorized by policy', function () {
    $setter = User::factory()->setter()->create();
    $lead = Lead::factory()->prospect()->create();

    stageService()->submitForQualification($setter, $lead);
})->throws(AuthorizationException::class);
