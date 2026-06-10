<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Hash;

test('next day staff users can be seeded independently', function () {
    $this->seed(UserSeeder::class);

    expect(User::query()->count())->toBe(10)
        ->and(User::query()->where('email', 'kevin@nextday.com')->first())
        ->role->toBe(UserRole::Admin)
        ->is_active->toBeTrue()
        ->and(User::query()->where('email', 'ioana@nextday.com')->first())
        ->role->toBe(UserRole::Prospector)
        ->and(User::query()->where('email', 'jay@nextday.com')->first())
        ->role->toBe(UserRole::Setter)
        ->and(User::query()->where('email', 'ryan@nextday.com')->first())
        ->role->toBe(UserRole::FieldRep);

    expect(Hash::check('password', User::query()->where('email', 'kevin@nextday.com')->value('password')))->toBeTrue();
});
