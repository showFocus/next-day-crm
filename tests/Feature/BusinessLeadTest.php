<?php

use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->withoutVite();
});

test('legacy business lead and prospect routes are removed', function () {
    expect(Route::has('business-leads.index'))->toBeFalse()
        ->and(Route::has('prospects.index'))->toBeFalse()
        ->and(Route::has('prospects.create'))->toBeFalse()
        ->and(Route::has('prospects.store'))->toBeFalse()
        ->and(Route::has('prospects.edit'))->toBeFalse()
        ->and(Route::has('prospects.update'))->toBeFalse()
        ->and(Route::has('prospects.convert-to-lead'))->toBeFalse()
        ->and(Route::has('appointments.create'))->toBeFalse()
        ->and(Route::has('appointments.store'))->toBeFalse()
        ->and(Route::has('appointments.edit'))->toBeFalse()
        ->and(Route::has('appointments.update'))->toBeFalse()
        ->and(Route::has('appointments.complete'))->toBeFalse();
});

test('prospectors create supplier acquisition leads in the canonical pipeline', function () {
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
