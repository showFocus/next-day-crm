<?php

use App\Models\BusinessLead;
use App\Models\Lead;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

test('guests are redirected from crm workflow pages', function (string $route) {
    $this->get(route($route))
        ->assertRedirect(route('login'));
})->with([
    'prospects.index',
    'leads.index',
    'appointments.index',
]);

test('the old business leads page redirects to prospects', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('business-leads.index'))
        ->assertRedirect(route('prospects.index'));
});

test('team a can create prospects', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('prospects.store'), [
            'business_name' => 'Next Day Cycles',
            'contact_name' => 'Jordan Lee',
            'phone' => '01632 960001',
            'email' => 'jordan@example.com',
            'website' => 'https://example.com',
            'category' => 'Cycling',
            'postcode' => 'M1 1AE',
            'status' => 'prospect_added',
            'notes' => 'Found online.',
        ])
        ->assertRedirect(route('prospects.index'));

    $this->assertDatabaseHas('business_leads', [
        'business_name' => 'Next Day Cycles',
        'created_by_user_id' => $user->id,
        'status' => 'prospect_added',
    ]);
});

test('prospectors can create supplier acquisition leads', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('leads.store'), [
            'business_name' => 'Harbour Homeware',
            'phone' => '020 7946 0000',
            'category' => 'homeware',
            'source' => 'online_research',
            'fit_notes' => 'Good range of locally delivered homeware products.',
            'contacts' => [
                [
                    'name' => 'Priya Shah',
                    'role_title' => 'Owner',
                    'is_decision_maker' => true,
                ],
            ],
            'intent' => 'save',
        ])
        ->assertRedirect(route('leads.index'));

    $this->assertDatabaseHas('leads', [
        'business_name' => 'Harbour Homeware',
        'created_by' => $user->id,
        'stage' => 'prospect',
        'normalized_phone' => '02079460000',
    ]);
});

test('team c can create appointments', function () {
    $user = User::factory()->create();
    $caller = User::factory()->create();
    $meetingOwner = User::factory()->create();

    $this->actingAs($user)
        ->post(route('appointments.store'), [
            'business_name' => 'City Camera Co',
            'contact_name' => 'Amara Singh',
            'phone' => '01632 960002',
            'status' => 'follow_up_booked',
            'caller_user_id' => $caller->id,
            'assigned_to_user_id' => $meetingOwner->id,
            'appointment_type' => 'in_person_meeting',
            'appointment_at' => '2026-06-12 14:15',
            'notes' => 'Team C to visit showroom.',
        ])
        ->assertRedirect(route('appointments.index'));

    $this->assertDatabaseHas('business_leads', [
        'business_name' => 'City Camera Co',
        'caller_user_id' => $caller->id,
        'assigned_to_user_id' => $meetingOwner->id,
        'appointment_type' => 'in_person_meeting',
        'status' => 'follow_up_booked',
    ]);
});

test('nullable select placeholders are stored as null', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('appointments.store'), [
            'business_name' => 'Unassigned Prospect',
            'phone' => '01632 960003',
            'status' => 'follow_up_booked',
            'caller_user_id' => '__none',
            'assigned_to_user_id' => '__none',
            'appointment_type' => '__none',
        ])
        ->assertRedirect(route('appointments.index'));

    $this->assertDatabaseHas('business_leads', [
        'business_name' => 'Unassigned Prospect',
        'caller_user_id' => null,
        'assigned_to_user_id' => null,
        'appointment_type' => null,
    ]);
});

test('prospects can be converted to leads', function () {
    $user = User::factory()->create();
    $prospect = BusinessLead::factory()->create([
        'business_name' => 'Legacy Prospect',
        'contact_name' => 'Alex Owner',
        'phone' => '01632 960009',
        'status' => 'prospect_added',
    ]);

    $response = $this->actingAs($user)
        ->post(route('prospects.convert-to-lead', $prospect));

    $lead = Lead::query()->where('business_name', 'Legacy Prospect')->firstOrFail();

    $response->assertRedirect(route('leads.show', $lead));

    expect($prospect->fresh())
        ->status->toBe('ready_to_call')
        ->and($lead)
        ->stage->value->toBe('prospect')
        ->normalized_phone->toBe('01632960009')
        ->and($lead->contacts()->count())->toBe(1);
});

test('appointments can be marked as completed', function () {
    $user = User::factory()->create();
    $appointment = BusinessLead::factory()->create([
        'status' => 'follow_up_booked',
    ]);

    $this->actingAs($user)
        ->post(route('appointments.complete', $appointment))
        ->assertRedirect(route('appointments.index'));

    expect($appointment->fresh())
        ->status->toBe('meeting_completed');
});

test('new lead duplicate checks block repeated supplier records', function () {
    $user = User::factory()->create();
    Lead::factory()->create([
        'business_name' => 'Existing Supplier',
        'website' => 'https://www.example.co.uk',
        'normalized_domain' => 'example.co.uk',
    ]);

    $this->actingAs($user)
        ->from(route('leads.create'))
        ->post(route('leads.store'), [
            'business_name' => 'Duplicate Supplier',
            'website' => 'https://example.co.uk/catalogue',
            'category' => 'electronics',
            'source' => 'online_research',
            'fit_notes' => 'Looks like a strong marketplace supplier fit.',
            'intent' => 'save',
        ])
        ->assertRedirect(route('leads.create'))
        ->assertSessionHasErrors('duplicates');
});

test('appointments can be updated', function () {
    $user = User::factory()->create();
    $caller = User::factory()->create();
    $meetingOwner = User::factory()->create();
    $appointment = BusinessLead::factory()->create([
        'business_name' => 'Town Sports',
        'phone' => '01632 960004',
        'status' => 'follow_up_booked',
    ]);

    $this->actingAs($user)
        ->put(route('appointments.update', $appointment), [
            'business_name' => 'Town Sports',
            'contact_name' => 'Mo Evans',
            'phone' => '01632 960004',
            'email' => '',
            'website' => '',
            'category' => 'Sports',
            'postcode' => 'B1 1AA',
            'status' => 'meeting_completed',
            'caller_user_id' => $caller->id,
            'assigned_to_user_id' => $meetingOwner->id,
            'appointment_type' => 'follow_up_call',
            'appointment_at' => '2026-06-13 11:00',
            'last_contacted_at' => '',
            'notes' => 'Meeting completed.',
        ])
        ->assertRedirect(route('appointments.index'));

    expect($appointment->fresh())
        ->status->toBe('meeting_completed')
        ->caller_user_id->toBe($caller->id)
        ->assigned_to_user_id->toBe($meetingOwner->id)
        ->notes->toBe('Meeting completed.');
});

test('business records require a business name and phone number', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('prospects.create'))
        ->post(route('prospects.store'), [
            'status' => 'prospect_added',
        ])
        ->assertRedirect(route('prospects.create'))
        ->assertSessionHasErrors(['business_name', 'phone']);
});
