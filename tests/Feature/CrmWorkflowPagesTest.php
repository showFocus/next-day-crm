<?php

use App\Models\Appointment;
use App\Models\BusinessLead;
use App\Models\Lead;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('crm workflow index pages render scoped records', function () {
    $user = User::factory()->create();

    BusinessLead::factory()->create([
        'business_name' => 'Prospect Only Ltd',
        'status' => 'prospect_added',
    ]);

    BusinessLead::factory()->create([
        'business_name' => 'Call Queue Ltd',
        'status' => 'ready_to_call',
    ]);

    Lead::factory()->create([
        'business_name' => 'Supplier Lead Ltd',
        'created_by' => $user->id,
        'owner_id' => $user->id,
        'stage' => 'prospect',
    ]);
    $fieldRep = User::factory()->fieldRep()->create();
    $appointmentLead = Lead::factory()->appointmentSet()->create([
        'business_name' => 'Meeting Booked Ltd',
    ]);
    Appointment::factory()->upcoming()->create([
        'lead_id' => $appointmentLead->id,
        'assigned_to' => $fieldRep->id,
    ]);

    $this->actingAs($user)
        ->get(route('prospects.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('prospects/index')
            ->has('prospects', 1)
            ->where('prospects.0.business_name', 'Prospect Only Ltd'));

    $this->actingAs($user)
        ->get(route('leads.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('leads/index')
            ->has('leads', 1)
            ->where('leads.0.business_name', 'Supplier Lead Ltd'));

    $this->actingAs($fieldRep)
        ->get(route('appointments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('appointments/index')
            ->has('groups.0.appointments', 1)
            ->where('groups.0.appointments.0.lead.business_name', 'Meeting Booked Ltd'));
});

test('crm workflow create pages render', function (string $route, string $component) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->has('options'));
})->with([
    ['leads.create', 'leads/create'],
]);

test('legacy workflow create pages render', function (string $route, string $component) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->has('users')
            ->has('statusOptions')
            ->has('appointmentTypeOptions'));
})->with([
    ['prospects.create', 'prospects/create'],
    ['appointments.create', 'appointments/create'],
]);

test('crm workflow edit pages render', function (string $route, string $component) {
    $user = User::factory()->create();
    $lead = BusinessLead::factory()->create([
        'business_name' => 'Editable Business',
    ]);

    $this->actingAs($user)
        ->get(route($route, $lead))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('lead.business_name', 'Editable Business')
            ->has('users')
            ->has('statusOptions')
            ->has('appointmentTypeOptions'));
})->with([
    ['prospects.edit', 'prospects/edit'],
    ['appointments.edit', 'appointments/edit'],
]);

test('lead edit placeholder renders for existing supplier leads', function () {
    $user = User::factory()->create();
    $lead = Lead::factory()->create([
        'business_name' => 'Editable Supplier',
        'created_by' => $user->id,
        'owner_id' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('leads.show', $lead))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('leads/show')
            ->where('lead.business_name', 'Editable Supplier')
            ->has('lead.stage_label'));
});
