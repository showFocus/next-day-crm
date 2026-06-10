<?php

use App\Models\Appointment;
use App\Models\Lead;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('canonical crm index pages render scoped records', function () {
    $prospector = User::factory()->create();
    $fieldRep = User::factory()->fieldRep()->create();

    Lead::factory()->prospect()->create([
        'business_name' => 'Supplier Lead Ltd',
        'created_by' => $prospector->id,
        'owner_id' => $prospector->id,
    ]);

    $appointmentLead = Lead::factory()->appointmentSet()->create([
        'business_name' => 'Meeting Booked Ltd',
    ]);
    Appointment::factory()->upcoming()->create([
        'lead_id' => $appointmentLead->id,
        'assigned_to' => $fieldRep->id,
    ]);

    $this->actingAs($prospector)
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

test('lead create and edit pages render', function () {
    $prospector = User::factory()->create();
    $lead = Lead::factory()->prospect()->create([
        'business_name' => 'Editable Supplier',
        'created_by' => $prospector->id,
        'owner_id' => $prospector->id,
    ]);

    $this->actingAs($prospector)
        ->get(route('leads.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('leads/create')
            ->has('options'));

    $this->actingAs($prospector)
        ->get(route('leads.edit', $lead))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('leads/edit')
            ->where('lead.business_name', 'Editable Supplier')
            ->has('options'));
});

test('lead detail renders for existing supplier leads', function () {
    $user = User::factory()->create();
    $lead = Lead::factory()->prospect()->create([
        'business_name' => 'Visible Supplier',
        'created_by' => $user->id,
        'owner_id' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('leads.show', $lead))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('leads/show')
            ->where('lead.business_name', 'Visible Supplier')
            ->has('lead.stage_label'));
});
