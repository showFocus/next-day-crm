<?php

namespace Database\Factories;

use App\Models\BusinessLead;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BusinessLead>
 */
class BusinessLeadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'created_by_user_id' => User::factory(),
            'caller_user_id' => User::factory(),
            'assigned_to_user_id' => User::factory(),
            'business_name' => fake()->company(),
            'contact_name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->safeEmail(),
            'website' => fake()->url(),
            'category' => fake()->randomElement(['Retail', 'Electronics', 'Homeware', 'Sports']),
            'postcode' => fake()->postcode(),
            'status' => fake()->randomElement(array_keys(BusinessLead::STATUSES)),
            'appointment_type' => fake()->randomElement(array_keys(BusinessLead::APPOINTMENT_TYPES)),
            'appointment_at' => fake()->dateTimeBetween('now', '+2 weeks'),
            'last_contacted_at' => fake()->dateTimeBetween('-1 week', 'now'),
            'notes' => fake()->sentence(),
        ];
    }
}
