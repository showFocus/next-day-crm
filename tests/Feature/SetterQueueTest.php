<?php

use App\Enums\ActivityType;
use App\Enums\CallOutcome;
use App\Enums\LeadStage;
use App\Models\Callback;
use App\Models\Lead;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('setters see their due callbacks ordered oldest first', function () {
    $setter = User::factory()->setter()->create();
    $otherSetter = User::factory()->setter()->create();
    $olderLead = Lead::factory()->contacting()->create(['owner_id' => $setter->id]);
    $newerLead = Lead::factory()->contacting()->create(['owner_id' => $setter->id]);

    Callback::factory()->open()->create([
        'lead_id' => $newerLead->id,
        'user_id' => $setter->id,
        'due_at' => now()->subHour(),
    ]);
    Callback::factory()->open()->create([
        'lead_id' => $olderLead->id,
        'user_id' => $setter->id,
        'due_at' => now()->subDay(),
    ]);
    Callback::factory()->open()->create([
        'lead_id' => Lead::factory()->contacting()->create(['owner_id' => $otherSetter->id])->id,
        'user_id' => $otherSetter->id,
        'due_at' => now()->subDays(2),
    ]);
    Callback::factory()->open()->create([
        'lead_id' => Lead::factory()->contacting()->create(['owner_id' => $setter->id])->id,
        'user_id' => $setter->id,
        'due_at' => now()->addDay(),
    ]);

    $this->actingAs($setter)
        ->get(route('queue.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('queue/index')
            ->has('dueCallbacks', 2)
            ->where('dueCallbacks.0.lead.id', $olderLead->id)
            ->where('dueCallbacks.1.lead.id', $newerLead->id));
});

test('admins see due callbacks across setters', function () {
    $admin = User::factory()->admin()->create();
    $setter = User::factory()->setter()->create();
    $otherSetter = User::factory()->setter()->create();

    Callback::factory()->open()->create([
        'user_id' => $setter->id,
        'due_at' => now()->subHour(),
    ]);
    Callback::factory()->open()->create([
        'user_id' => $otherSetter->id,
        'due_at' => now()->subMinutes(30),
    ]);

    $this->actingAs($admin)
        ->get(route('queue.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('queue/index')
            ->has('dueCallbacks', 2));
});

test('next to contact prefers uncalled leads then oldest call attempts', function () {
    $setter = User::factory()->setter()->create();
    $otherSetter = User::factory()->setter()->create();

    $neverCalled = Lead::factory()->qualified()->create([
        'business_name' => 'Never Called',
        'owner_id' => null,
        'updated_at' => now()->subDays(2),
    ]);
    $oldCall = Lead::factory()->contacting()->create([
        'business_name' => 'Old Call',
        'owner_id' => $setter->id,
    ]);
    $recentCall = Lead::factory()->contacting()->create([
        'business_name' => 'Recent Call',
        'owner_id' => $setter->id,
    ]);
    $otherOwned = Lead::factory()->contacting()->create([
        'owner_id' => $otherSetter->id,
    ]);

    $oldCall->activities()->create([
        'user_id' => $setter->id,
        'type' => ActivityType::Call,
        'outcome' => CallOutcome::NoAnswer,
        'occurred_at' => now()->subDays(4),
    ]);
    $recentCall->activities()->create([
        'user_id' => $setter->id,
        'type' => ActivityType::Call,
        'outcome' => CallOutcome::NoAnswer,
        'occurred_at' => now()->subHour(),
    ]);

    $this->actingAs($setter)
        ->get(route('queue.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('queue/index')
            ->has('nextToContact', 3)
            ->where('nextToContact.0.id', $neverCalled->id)
            ->where('nextToContact.1.id', $oldCall->id)
            ->where('nextToContact.2.id', $recentCall->id));

    expect($otherOwned->fresh()->stage)->toBe(LeadStage::Contacting);
});

test('setters can complete their own callbacks', function () {
    $setter = User::factory()->setter()->create();
    $callback = Callback::factory()->open()->create([
        'user_id' => $setter->id,
        'due_at' => now()->subHour(),
    ]);

    $this->actingAs($setter)
        ->post(route('callbacks.complete', $callback))
        ->assertRedirect(route('queue.index'));

    expect($callback->fresh()->completed_at)->not->toBeNull();
});

test('setters cannot complete another setters callbacks', function () {
    $setter = User::factory()->setter()->create();
    $otherSetter = User::factory()->setter()->create();
    $callback = Callback::factory()->open()->create([
        'user_id' => $otherSetter->id,
        'due_at' => now()->subHour(),
    ]);

    $this->actingAs($setter)
        ->post(route('callbacks.complete', $callback))
        ->assertForbidden();

    expect($callback->fresh()->completed_at)->toBeNull();
});
