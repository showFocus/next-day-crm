<?php

namespace Database\Factories;

use App\Models\Callback;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Callback>
 */
class CallbackFactory extends Factory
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
            'user_id' => User::factory()->setter(),
            'due_at' => fake()->dateTimeBetween('-2 days', '+7 days'),
            'notes' => fake()->optional(0.7)->sentence(),
            'completed_at' => fake()->optional(0.25)->dateTimeBetween('-5 days', 'now'),
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'completed_at' => null,
        ]);
    }
}
