<?php

namespace Database\Factories;

use App\Enums\ActivityType;
use App\Enums\CallOutcome;
use App\Models\Activity;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(ActivityType::cases());

        return [
            'lead_id' => Lead::factory(),
            'user_id' => User::factory(),
            'type' => $type,
            'outcome' => $type === ActivityType::Call
                ? fake()->randomElement(CallOutcome::cases())
                : null,
            'body' => fake()->optional(0.85)->sentence(12),
            'meta' => null,
            'occurred_at' => fake()->dateTimeBetween('-45 days', 'now'),
        ];
    }

    public function call(?CallOutcome $outcome = null): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => ActivityType::Call,
            'outcome' => $outcome ?? fake()->randomElement(CallOutcome::cases()),
        ]);
    }
}
