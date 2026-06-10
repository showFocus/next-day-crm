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
        User::query()->updateOrCreate(['email' => 'test@example.com'], [
            'name' => 'Admin User',
            'role' => UserRole::Admin,
            'is_active' => true,
            'password' => Hash::make('password'),
        ]);

        foreach ([
            ['Prospector One', 'prospector.one@example.com', UserRole::Prospector],
            ['Prospector Two', 'prospector.two@example.com', UserRole::Prospector],
            ['Setter One', 'setter.one@example.com', UserRole::Setter],
            ['Setter Two', 'setter.two@example.com', UserRole::Setter],
            ['Field Rep One', 'field.rep.one@example.com', UserRole::FieldRep],
            ['Field Rep Two', 'field.rep.two@example.com', UserRole::FieldRep],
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
