<?php

use App\Enums\ActivityType;
use App\Enums\LeadStage;
use App\Enums\LostReason;
use App\Models\Lead;
use App\Models\User;

test('resurface command reopens lost leads whose revisit date is due', function () {
    $admin = User::factory()->admin()->create();
    $prospector = User::factory()->create();
    $dueLead = Lead::factory()->lost()->create([
        'created_by' => $prospector->id,
        'lost_reason' => LostReason::Pricing,
        'lost_reason_notes' => 'Asked to revisit after launch pricing.',
        'revisit_at' => now()->toDateString(),
    ]);
    $futureLead = Lead::factory()->lost()->create([
        'created_by' => $prospector->id,
        'revisit_at' => now()->addDay()->toDateString(),
    ]);

    $this->artisan('leads:resurface')
        ->expectsOutput('Resurfaced 1 lead(s).')
        ->assertSuccessful();

    expect($dueLead->fresh())
        ->stage->toBe(LeadStage::Prospect)
        ->owner_id->toBe($prospector->id)
        ->lost_reason->toBeNull()
        ->lost_reason_notes->toBeNull()
        ->lost_at->toBeNull()
        ->revisit_at->toBeNull()
        ->and($dueLead->activities()->where('user_id', $admin->id)->where('type', ActivityType::Note)->where('body', 'Reopened by revisit flow.')->exists())->toBeTrue()
        ->and($futureLead->fresh()->stage)->toBe(LeadStage::Lost);
});

test('resurface command exits cleanly when no active admin exists', function () {
    User::factory()->admin()->inactive()->create();
    Lead::factory()->lost()->create([
        'revisit_at' => now()->toDateString(),
    ]);

    $this->artisan('leads:resurface')
        ->expectsOutput('No active admin user found. No leads resurfaced.')
        ->assertSuccessful();
});
