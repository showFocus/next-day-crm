<?php

use App\Enums\ActivityType;
use App\Enums\AppointmentOutcome;
use App\Enums\LeadStage;
use App\Models\Appointment;
use App\Models\Lead;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('field reps see their own open appointments grouped by day', function () {
    $fieldRep = User::factory()->fieldRep()->create();
    $otherFieldRep = User::factory()->fieldRep()->create();
    $setter = User::factory()->setter()->create();
    $lead = Lead::factory()->appointmentSet()->create(['owner_id' => $setter->id]);

    $appointment = Appointment::factory()->upcoming()->create([
        'lead_id' => $lead->id,
        'set_by' => $setter->id,
        'assigned_to' => $fieldRep->id,
        'scheduled_at' => now()->addDay()->setTime(10, 30),
    ]);
    Appointment::factory()->upcoming()->create([
        'assigned_to' => $otherFieldRep->id,
        'scheduled_at' => now()->addDay()->setTime(11, 30),
    ]);
    Appointment::factory()->attended()->create([
        'assigned_to' => $fieldRep->id,
        'scheduled_at' => now()->subDay(),
    ]);

    $this->actingAs($fieldRep)
        ->get(route('appointments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('appointments/index')
            ->has('groups', 1)
            ->has('groups.0.appointments', 1)
            ->where('groups.0.appointments.0.id', $appointment->id)
            ->where('groups.0.appointments.0.lead.business_name', $lead->business_name));
});

test('admins see open appointments across field reps', function () {
    $admin = User::factory()->admin()->create();

    Appointment::factory()->upcoming()->count(2)->create([
        'scheduled_at' => now()->addDay()->setTime(9, 30),
    ]);

    $this->actingAs($admin)
        ->get(route('appointments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('appointments/index')
            ->has('groups.0.appointments', 2));
});

test('field reps see unassigned open appointments in the claim pool', function () {
    $fieldRep = User::factory()->fieldRep()->create();
    $setter = User::factory()->setter()->create();
    $lead = Lead::factory()->appointmentSet()->create(['owner_id' => $setter->id]);
    $appointment = Appointment::factory()->upcoming()->create([
        'lead_id' => $lead->id,
        'set_by' => $setter->id,
        'assigned_to' => null,
        'scheduled_at' => now()->addDay()->setTime(10, 30),
    ]);

    $this->actingAs($fieldRep)
        ->get(route('appointments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('appointments/index')
            ->where('groups.0.appointments.0.id', $appointment->id)
            ->where('groups.0.appointments.0.can_claim', true)
            ->where('groups.0.appointments.0.can_record_outcome', false));
});

test('field reps can claim unassigned appointments before recording outcomes', function () {
    $fieldRep = User::factory()->fieldRep()->create();
    $setter = User::factory()->setter()->create();
    $lead = Lead::factory()->appointmentSet()->create(['owner_id' => $setter->id]);
    $appointment = Appointment::factory()->upcoming()->create([
        'lead_id' => $lead->id,
        'set_by' => $setter->id,
        'assigned_to' => null,
    ]);

    $this->actingAs($fieldRep)
        ->post(route('appointments.claim', $appointment))
        ->assertRedirect(route('appointments.index'));

    expect($appointment->fresh())
        ->assigned_to->toBe($fieldRep->id)
        ->and($lead->activities()->where('type', ActivityType::Assignment)->exists())->toBeTrue();
});

test('attended outcomes move appointment set leads to negotiation', function () {
    $setter = User::factory()->setter()->create();
    $fieldRep = User::factory()->fieldRep()->create();
    $lead = Lead::factory()->appointmentSet()->create(['owner_id' => $setter->id]);
    $appointment = Appointment::factory()->upcoming()->create([
        'lead_id' => $lead->id,
        'set_by' => $setter->id,
        'assigned_to' => $fieldRep->id,
    ]);

    $this->actingAs($fieldRep)
        ->post(route('appointments.outcome', $appointment), [
            'outcome' => 'attended',
            'outcome_notes' => 'Owner wants supplier pack.',
        ])
        ->assertRedirect(route('appointments.index'));

    expect($lead->fresh())
        ->stage->toBe(LeadStage::Negotiation)
        ->owner_id->toBe($fieldRep->id)
        ->and($appointment->fresh()->outcome)->toBe(AppointmentOutcome::Attended);
});

test('no show outcomes move leads back to contacting for the setter', function () {
    $setter = User::factory()->setter()->create();
    $fieldRep = User::factory()->fieldRep()->create();
    $lead = Lead::factory()->appointmentSet()->create(['owner_id' => $setter->id]);
    $appointment = Appointment::factory()->upcoming()->create([
        'lead_id' => $lead->id,
        'set_by' => $setter->id,
        'assigned_to' => $fieldRep->id,
    ]);

    $this->actingAs($fieldRep)
        ->post(route('appointments.outcome', $appointment), [
            'outcome' => 'no_show',
            'outcome_notes' => 'No answer at meeting time.',
        ])
        ->assertRedirect(route('appointments.index'));

    expect($lead->fresh())
        ->stage->toBe(LeadStage::Contacting)
        ->owner_id->toBe($setter->id)
        ->and($appointment->fresh()->outcome)->toBe(AppointmentOutcome::NoShow);
});

test('rescheduled outcomes create a linked replacement appointment', function () {
    $setter = User::factory()->setter()->create();
    $fieldRep = User::factory()->fieldRep()->create();
    $lead = Lead::factory()->appointmentSet()->create(['owner_id' => $setter->id]);
    $appointment = Appointment::factory()->upcoming()->create([
        'lead_id' => $lead->id,
        'set_by' => $setter->id,
        'assigned_to' => $fieldRep->id,
    ]);

    $this->actingAs($fieldRep)
        ->post(route('appointments.outcome', $appointment), [
            'outcome' => 'rescheduled',
            'outcome_notes' => 'Owner asked for Friday.',
            'rescheduled_scheduled_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
        ])
        ->assertRedirect(route('appointments.index'));

    expect($lead->fresh())
        ->stage->toBe(LeadStage::AppointmentSet)
        ->owner_id->toBe($setter->id)
        ->and($appointment->fresh()->outcome)->toBe(AppointmentOutcome::Rescheduled)
        ->and(Appointment::query()->where('rescheduled_from_id', $appointment->id)->exists())->toBeTrue();
});

test('other field reps cannot record outcomes for assigned appointments', function () {
    $assignedFieldRep = User::factory()->fieldRep()->create();
    $otherFieldRep = User::factory()->fieldRep()->create();
    $appointment = Appointment::factory()->upcoming()->create([
        'assigned_to' => $assignedFieldRep->id,
    ]);

    $this->actingAs($otherFieldRep)
        ->post(route('appointments.outcome', $appointment), [
            'outcome' => 'attended',
        ])
        ->assertForbidden();

    expect($appointment->fresh()->outcome)->toBeNull();
});

test('field reps cannot record outcomes for unassigned appointments before claiming them', function () {
    $fieldRep = User::factory()->fieldRep()->create();
    $appointment = Appointment::factory()->upcoming()->create([
        'assigned_to' => null,
    ]);

    $this->actingAs($fieldRep)
        ->post(route('appointments.outcome', $appointment), [
            'outcome' => 'attended',
        ])
        ->assertForbidden();

    expect($appointment->fresh()->outcome)->toBeNull();
});
