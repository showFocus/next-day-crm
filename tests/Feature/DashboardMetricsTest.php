<?php

use App\Enums\ActivityType;
use App\Enums\AppointmentOutcome;
use App\Enums\LeadStage;
use App\Models\Appointment;
use App\Models\Callback;
use App\Models\Lead;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('admin dashboard renders funnel activity show rate and risk metrics', function () {
    $admin = User::factory()->admin()->create();
    $setter = User::factory()->setter()->create(['name' => 'Setter User']);
    $fieldRep = User::factory()->fieldRep()->create(['name' => 'ZZ Field Rep']);

    Lead::factory()->prospect()->create();
    Lead::factory()->appointmentSet()->create();
    Lead::factory()->won()->create([
        'owner_id' => $fieldRep->id,
        'won_at' => now(),
    ]);
    $contactingLead = Lead::factory()->contacting()->create([
        'owner_id' => $setter->id,
    ]);

    $contactingLead->activities()->create([
        'user_id' => $setter->id,
        'type' => ActivityType::Call,
        'outcome' => 'no_answer',
        'occurred_at' => now()->subDays(8),
    ]);

    $contactingLead->activities()->create([
        'user_id' => $setter->id,
        'type' => ActivityType::Call,
        'outcome' => 'no_answer',
        'occurred_at' => now(),
    ]);
    $staleLead = Lead::factory()->contacting()->create([
        'owner_id' => $setter->id,
    ]);
    $staleLead->activities()->create([
        'user_id' => $setter->id,
        'type' => ActivityType::Call,
        'outcome' => 'no_answer',
        'occurred_at' => now()->subDays(8),
    ]);

    Appointment::factory()->create([
        'set_by' => $setter->id,
        'assigned_to' => $fieldRep->id,
        'outcome' => AppointmentOutcome::Attended,
        'created_at' => now(),
    ]);
    Appointment::factory()->create([
        'set_by' => $setter->id,
        'assigned_to' => $fieldRep->id,
        'outcome' => AppointmentOutcome::NoShow,
        'created_at' => now(),
    ]);

    Callback::factory()->open()->create([
        'user_id' => $setter->id,
        'due_at' => now()->subDay(),
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('range', '30')
            ->has('funnel', count(LeadStage::cases()))
            ->where('activityVolume.0.name', 'Setter User')
            ->where('activityVolume.0.calls_logged', 1)
            ->where('activityVolume.0.appointments_set', 2)
            ->where('showRates.0.name', 'Setter User')
            ->where('showRates.0.attended', 1)
            ->where('showRates.0.no_show', 1)
            ->where('showRates.0.rate', 50)
            ->where('riskCounts.overdue_callbacks', 1)
            ->where('riskCounts.stale_contacting', 1));
});

test('dashboard range can be switched to ninety days', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard', ['range' => '90']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('range', '90'));
});
