<?php

use App\Enums\LeadStage;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('lead index persists kanban view in query filters', function () {
    $user = User::factory()->admin()->create();
    Lead::factory()->qualified()->create([
        'business_name' => 'Kanban Supplier',
    ]);

    $this->actingAs($user)
        ->get(route('leads.index', ['view' => 'kanban']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('leads/index')
            ->where('filters.view', 'kanban')
            ->has('options.stages')
            ->has('leads', 1)
            ->where('leads.0.business_name', 'Kanban Supplier'));
});

test('kanban move can submit a prospect for qualification', function () {
    $prospector = User::factory()->create();
    $lead = Lead::factory()->prospect()->create([
        'created_by' => $prospector->id,
        'owner_id' => $prospector->id,
        'fit_notes' => 'This supplier has strong next day delivery potential.',
        'phone' => '020 7946 0000',
        'normalized_phone' => '02079460000',
    ]);
    Contact::factory()->create(['lead_id' => $lead->id]);

    $this->actingAs($prospector)
        ->post(route('leads.move-stage', $lead), [
            'stage' => 'qualified',
        ])
        ->assertRedirect(route('leads.index'));

    expect($lead->fresh())
        ->stage->toBe(LeadStage::Qualified)
        ->owner_id->toBeNull();
});

test('kanban move can claim a qualified lead for contacting', function () {
    $setter = User::factory()->setter()->create();
    $lead = Lead::factory()->qualified()->create(['owner_id' => null]);

    $this->actingAs($setter)
        ->post(route('leads.move-stage', $lead), [
            'stage' => 'contacting',
        ])
        ->assertRedirect(route('leads.index'));

    expect($lead->fresh())
        ->stage->toBe(LeadStage::Contacting)
        ->owner_id->toBe($setter->id);
});

test('kanban move rejects transitions that need extra details', function () {
    $setter = User::factory()->setter()->create();
    $lead = Lead::factory()->contacting()->create(['owner_id' => $setter->id]);

    $this->actingAs($setter)
        ->from(route('leads.index', ['view' => 'kanban']))
        ->post(route('leads.move-stage', $lead), [
            'stage' => 'appointment_set',
        ])
        ->assertRedirect(route('leads.index', ['view' => 'kanban']))
        ->assertSessionHasErrors('stage');

    expect($lead->fresh()->stage)->toBe(LeadStage::Contacting);
});
