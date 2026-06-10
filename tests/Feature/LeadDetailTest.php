<?php

use App\Enums\ActivityType;
use App\Enums\AppointmentOutcome;
use App\Enums\CallOutcome;
use App\Enums\LeadStage;
use App\Enums\LostReason;
use App\Models\Appointment;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('lead detail renders business panels and timeline data', function () {
    $user = User::factory()->create();
    $lead = Lead::factory()->prospect()->create([
        'business_name' => 'Detail Supplier',
        'created_by' => $user->id,
        'owner_id' => $user->id,
    ]);
    Contact::factory()->decisionMaker()->create([
        'lead_id' => $lead->id,
        'name' => 'Owner Person',
    ]);
    $lead->activities()->create([
        'user_id' => $user->id,
        'type' => ActivityType::Note,
        'body' => 'Initial research note.',
        'occurred_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('leads.show', $lead))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('leads/show')
            ->where('lead.business_name', 'Detail Supplier')
            ->where('lead.contacts.0.name', 'Owner Person')
            ->where('lead.activities.0.body', 'Initial research note.')
            ->has('options.activityTypes')
            ->has('actions'));
});

test('logging a first call claims a qualified lead and can create a callback', function () {
    $setter = User::factory()->setter()->create();
    $lead = Lead::factory()->qualified()->create(['owner_id' => null]);

    $this->actingAs($setter)
        ->post(route('leads.activities.store', $lead), [
            'type' => 'call',
            'outcome' => 'callback_requested',
            'body' => 'Spoke to gatekeeper.',
            'callback_due_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'callback_notes' => 'Call owner tomorrow.',
        ])
        ->assertRedirect(route('leads.show', $lead));

    expect($lead->fresh())
        ->stage->toBe(LeadStage::Contacting)
        ->owner_id->toBe($setter->id)
        ->and($lead->activities()->where('type', ActivityType::Call)->where('outcome', CallOutcome::CallbackRequested)->exists())->toBeTrue()
        ->and($lead->callbacks()->where('user_id', $setter->id)->whereNull('completed_at')->exists())->toBeTrue();
});

test('contacts can be added from lead detail', function () {
    $prospector = User::factory()->create();
    $lead = Lead::factory()->prospect()->create([
        'created_by' => $prospector->id,
        'owner_id' => $prospector->id,
    ]);

    $this->actingAs($prospector)
        ->post(route('leads.contacts.store', $lead), [
            'name' => 'New Owner',
            'role_title' => 'Owner',
            'email' => 'owner@example.com',
            'is_decision_maker' => true,
        ])
        ->assertRedirect(route('leads.show', $lead));

    $this->assertDatabaseHas('contacts', [
        'lead_id' => $lead->id,
        'name' => 'New Owner',
        'is_decision_maker' => true,
    ]);
});

test('contacts can be edited from lead detail', function () {
    $prospector = User::factory()->create();
    $lead = Lead::factory()->prospect()->create([
        'created_by' => $prospector->id,
        'owner_id' => $prospector->id,
    ]);
    $contact = Contact::factory()->create([
        'lead_id' => $lead->id,
        'name' => 'Old Contact',
        'is_decision_maker' => false,
    ]);

    $this->actingAs($prospector)
        ->put(route('leads.contacts.update', [$lead, $contact]), [
            'name' => 'Updated Owner',
            'role_title' => 'Founder',
            'phone' => '020 7946 0555',
            'email' => 'founder@example.com',
            'is_decision_maker' => true,
        ])
        ->assertRedirect(route('leads.show', $lead));

    expect($contact->refresh())
        ->name->toBe('Updated Owner')
        ->role_title->toBe('Founder')
        ->phone->toBe('020 7946 0555')
        ->email->toBe('founder@example.com')
        ->is_decision_maker->toBeTrue();
});

test('contact updates must belong to the lead route', function () {
    $prospector = User::factory()->create();
    $lead = Lead::factory()->prospect()->create([
        'created_by' => $prospector->id,
        'owner_id' => $prospector->id,
    ]);
    $otherLead = Lead::factory()->prospect()->create([
        'created_by' => $prospector->id,
        'owner_id' => $prospector->id,
    ]);
    $contact = Contact::factory()->create(['lead_id' => $otherLead->id]);

    $this->actingAs($prospector)
        ->put(route('leads.contacts.update', [$lead, $contact]), [
            'name' => 'Wrong Lead',
            'is_decision_maker' => true,
        ])
        ->assertNotFound();
});

test('setters can book appointments atomically from contacting leads', function () {
    $setter = User::factory()->setter()->create();
    $lead = Lead::factory()->contacting()->create(['owner_id' => $setter->id]);

    $this->actingAs($setter)
        ->post(route('leads.book-appointment', $lead), [
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'format' => 'in_person',
            'location_notes' => 'Supplier showroom.',
        ])
        ->assertRedirect(route('leads.show', $lead));

    expect($lead->fresh())
        ->stage->toBe(LeadStage::AppointmentSet)
        ->owner_id->toBe($setter->id)
        ->and($lead->appointments()->whereNull('assigned_to')->exists())->toBeTrue();

    $this->actingAs($setter)
        ->get(route('leads.show', $lead))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('lead.appointments.0.can_record_outcome', false));
});

test('attended appointment outcomes move leads into negotiation', function () {
    $setter = User::factory()->setter()->create();
    $fieldRep = User::factory()->fieldRep()->create();
    $lead = Lead::factory()->appointmentSet()->create(['owner_id' => $setter->id]);
    $appointment = Appointment::factory()->upcoming()->create([
        'lead_id' => $lead->id,
        'set_by' => $setter->id,
        'assigned_to' => $fieldRep->id,
    ]);

    $this->actingAs($fieldRep)
        ->post(route('leads.appointments.outcome', [$lead, $appointment]), [
            'outcome' => 'attended',
            'outcome_notes' => 'Good meeting.',
        ])
        ->assertRedirect(route('leads.show', $lead));

    expect($lead->fresh())
        ->stage->toBe(LeadStage::Negotiation)
        ->owner_id->toBe($fieldRep->id)
        ->and($appointment->fresh()->outcome)->toBe(AppointmentOutcome::Attended);
});

test('leads can be marked lost from detail with a reason', function () {
    $fieldRep = User::factory()->fieldRep()->create();
    $lead = Lead::factory()->negotiation()->create(['owner_id' => $fieldRep->id]);

    $this->actingAs($fieldRep)
        ->post(route('leads.lost', $lead), [
            'lost_reason' => 'pricing',
            'lost_reason_notes' => 'Too expensive for supplier.',
            'revisit_at' => now()->addMonth()->format('Y-m-d'),
        ])
        ->assertRedirect(route('leads.show', $lead));

    expect($lead->fresh())
        ->stage->toBe(LeadStage::Lost)
        ->lost_reason->toBe(LostReason::Pricing)
        ->lost_reason_notes->toBe('Too expensive for supplier.')
        ->revisit_at->not->toBeNull();
});
