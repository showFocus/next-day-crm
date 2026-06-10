<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            ['Kevin', 'kevin@nextday.com', UserRole::Admin],
            ['Liam', 'liam@nextday.com', UserRole::Admin],
            ['Dev', 'dev@nextday.com', UserRole::Admin],
            ['Ioana', 'ioana@nextday.com', UserRole::Prospector],
            ['Dan', 'dan@nextday.com', UserRole::Prospector],
            ['Jay', 'jay@nextday.com', UserRole::Setter],
            ['Sian', 'sian@nextday.com', UserRole::Setter],
            ['Hannah', 'hannah@nextday.com', UserRole::Setter],
            ['Emma', 'emma@nextday.com', UserRole::Setter],
            ['Ryan', 'ryan@nextday.com', UserRole::FieldRep],
        ] as [$name, $email, $role]) {
            User::query()->updateOrCreate(['email' => $email], [
                'name' => $name,
                'role' => $role,
                'is_active' => true,
                'password' => Hash::make('password'),
            ]);
        }

        $this->call(LeadSeeder::class);
    }
}
