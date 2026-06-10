<?php

use App\Enums\UserRole;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

test('users have a crm role and active status', function () {
    $user = User::factory()->create();

    expect($user)
        ->role->toBe(UserRole::Prospector)
        ->is_active->toBeTrue();
});

test('admins can access admin user management', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk();
});

test('non admins cannot access admin user management', function () {
    $prospector = User::factory()->create();

    $this->actingAs($prospector)
        ->get(route('users.index'))
        ->assertForbidden();
});

test('setters and admins can access the setter queue', function (User $user) {
    $this->actingAs($user)
        ->get(route('queue.index'))
        ->assertOk();
})->with([
    'setter' => fn () => User::factory()->setter()->create(),
    'admin' => fn () => User::factory()->admin()->create(),
]);

test('prospectors and field reps cannot access the setter queue', function (User $user) {
    $this->actingAs($user)
        ->get(route('queue.index'))
        ->assertForbidden();
})->with([
    'prospector' => fn () => User::factory()->create(),
    'field rep' => fn () => User::factory()->fieldRep()->create(),
]);

test('inactive authenticated users are logged out of protected pages', function () {
    $user = User::factory()->inactive()->create();

    $this->actingAs($user)
        ->get(route('leads.index'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
