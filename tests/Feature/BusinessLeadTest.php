<?php

use App\Models\BusinessLead;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('guests are redirected from business leads', function () {
    $this->get(route('business-leads.index'))
        ->assertRedirect(route('login'));
});

test('authenticated users can view the business lead pipeline', function () {
    $user = User::factory()->create();
    $caller = User::factory()->create(['name' => 'Priya Caller']);
    $meetingOwner = User::factory()->create(['name' => 'Sam Meeting']);

    BusinessLead::factory()->create([
        'business_name' => 'Harbour Homeware',
        'phone' => '020 7946 0000',
        'status' => 'follow_up_booked',
        'caller_user_id' => $caller->id,
        'assigned_to_user_id' => $meetingOwner->id,
        'created_by_user_id' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('business-leads.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('business-leads/index')
            ->has('leads', 1)
            ->where('leads.0.business_name', 'Harbour Homeware')
            ->where('leads.0.caller_user_name', 'Priya Caller')
            ->where('leads.0.assigned_to_user_name', 'Sam Meeting')
            ->where('statusCounts.follow_up_booked.count', 1));
});

test('authenticated users can create business leads', function () {
    $user = User::factory()->create();
    $caller = User::factory()->create();
    $meetingOwner = User::factory()->create();

    $this->actingAs($user)
        ->post(route('business-leads.store'), [
            'business_name' => 'Next Day Cycles',
            'contact_name' => 'Jordan Lee',
            'phone' => '01632 960001',
            'email' => 'jordan@example.com',
            'website' => 'https://example.com',
            'category' => 'Cycling',
            'postcode' => 'M1 1AE',
            'status' => 'follow_up_booked',
            'caller_user_id' => $caller->id,
            'assigned_to_user_id' => $meetingOwner->id,
            'appointment_type' => 'follow_up_call',
            'appointment_at' => '2026-06-11 10:00',
            'last_contacted_at' => '2026-06-10 09:30',
            'notes' => 'Interested in next-day delivery coverage.',
        ])
        ->assertRedirect(route('business-leads.index'));

    $this->assertDatabaseHas('business_leads', [
        'business_name' => 'Next Day Cycles',
        'created_by_user_id' => $user->id,
        'caller_user_id' => $caller->id,
        'assigned_to_user_id' => $meetingOwner->id,
        'status' => 'follow_up_booked',
    ]);
});

test('nullable select placeholders are stored as null', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('business-leads.store'), [
            'business_name' => 'Unassigned Prospect',
            'phone' => '01632 960003',
            'status' => 'prospect_added',
            'caller_user_id' => '__none',
            'assigned_to_user_id' => '__none',
            'appointment_type' => '__none',
        ])
        ->assertRedirect(route('business-leads.index'));

    $this->assertDatabaseHas('business_leads', [
        'business_name' => 'Unassigned Prospect',
        'caller_user_id' => null,
        'assigned_to_user_id' => null,
        'appointment_type' => null,
    ]);
});

test('authenticated users can update lead follow up details', function () {
    $user = User::factory()->create();
    $caller = User::factory()->create();
    $meetingOwner = User::factory()->create();
    $lead = BusinessLead::factory()->create([
        'business_name' => 'City Camera Co',
        'phone' => '01632 960002',
        'status' => 'prospect_added',
        'caller_user_id' => null,
        'assigned_to_user_id' => null,
        'appointment_at' => null,
        'appointment_type' => null,
    ]);

    $this->actingAs($user)
        ->put(route('business-leads.update', $lead), [
            'business_name' => 'City Camera Co',
            'contact_name' => 'Amara Singh',
            'phone' => '01632 960002',
            'email' => '',
            'website' => '',
            'category' => 'Electronics',
            'postcode' => 'B1 1AA',
            'status' => 'follow_up_booked',
            'caller_user_id' => $caller->id,
            'assigned_to_user_id' => $meetingOwner->id,
            'appointment_type' => 'in_person_meeting',
            'appointment_at' => '2026-06-12 14:15',
            'last_contacted_at' => '',
            'notes' => 'Team C to visit showroom.',
        ])
        ->assertRedirect(route('business-leads.index'));

    expect($lead->fresh())
        ->status->toBe('follow_up_booked')
        ->caller_user_id->toBe($caller->id)
        ->assigned_to_user_id->toBe($meetingOwner->id)
        ->appointment_type->toBe('in_person_meeting')
        ->notes->toBe('Team C to visit showroom.');
});

test('business leads require a business name and phone number', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('business-leads.index'))
        ->post(route('business-leads.store'), [
            'status' => 'prospect_added',
        ])
        ->assertRedirect(route('business-leads.index'))
        ->assertSessionHasErrors(['business_name', 'phone']);
});
