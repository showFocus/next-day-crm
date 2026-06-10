<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('admins can view staff users', function () {
    $admin = User::factory()->admin()->create(['name' => 'Admin User']);
    User::factory()->setter()->create([
        'name' => 'Setter Person',
        'email' => 'setter@example.com',
    ]);

    $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/index')
            ->has('users', 2)
            ->has('roles')
            ->where('users.1.email', 'setter@example.com'));
});

test('admins can create users', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('users.store'), [
            'name' => 'New Setter',
            'email' => 'new.setter@example.com',
            'password' => 'password123',
            'role' => 'setter',
            'is_active' => true,
        ])
        ->assertRedirect(route('users.index'));

    $user = User::query()->where('email', 'new.setter@example.com')->firstOrFail();

    expect($user)
        ->role->toBe(UserRole::Setter)
        ->is_active->toBeTrue()
        ->and(Hash::check('password123', $user->password))->toBeTrue();
});

test('admins can update role status and password', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->setter()->create([
        'email' => 'team@example.com',
    ]);

    $this->actingAs($admin)
        ->put(route('users.update', $user), [
            'name' => 'Field Team',
            'email' => 'field@example.com',
            'password' => 'new-password',
            'role' => 'field_rep',
            'is_active' => false,
        ])
        ->assertRedirect(route('users.index'));

    expect($user->fresh())
        ->name->toBe('Field Team')
        ->email->toBe('field@example.com')
        ->role->toBe(UserRole::FieldRep)
        ->is_active->toBeFalse()
        ->and(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});

test('admins cannot deactivate themselves', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => '',
            'role' => 'admin',
            'is_active' => false,
        ])
        ->assertRedirect(route('users.index'))
        ->assertSessionHasErrors('is_active');

    expect($admin->fresh()->is_active)->toBeTrue();
});
