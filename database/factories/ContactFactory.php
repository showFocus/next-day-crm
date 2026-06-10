<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'name' => fake()->name(),
            'role_title' => fake()->randomElement(['Owner', 'Founder', 'Store Manager', 'Operations Manager', 'Buyer']),
            'phone' => fake()->optional(0.7)->phoneNumber(),
            'email' => fake()->optional(0.7)->safeEmail(),
            'is_decision_maker' => fake()->boolean(45),
        ];
    }

    public function decisionMaker(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_decision_maker' => true,
        ]);
    }
}
