<?php

namespace Database\Factories;

use App\Enums\AppointmentFormat;
use App\Enums\AppointmentOutcome;
use App\Models\Appointment;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory()->appointmentSet(),
            'set_by' => User::factory()->setter(),
            'assigned_to' => User::factory()->fieldRep(),
            'scheduled_at' => fake()->dateTimeBetween('-10 days', '+21 days'),
            'format' => fake()->randomElement(AppointmentFormat::cases()),
            'location_notes' => fake()->optional(0.55)->sentence(),
            'outcome' => fake()->optional(0.45)->randomElement(AppointmentOutcome::cases()),
            'outcome_notes' => fake()->optional(0.45)->sentence(),
            'rescheduled_from_id' => null,
        ];
    }

    public function upcoming(): static
    {
        return $this->state(fn (array $attributes) => [
            'outcome' => null,
            'outcome_notes' => null,
            'scheduled_at' => fake()->dateTimeBetween('+1 hour', '+21 days'),
        ]);
    }

    public function attended(): static
    {
        return $this->state(fn (array $attributes) => [
            'outcome' => AppointmentOutcome::Attended,
            'scheduled_at' => fake()->dateTimeBetween('-21 days', '-1 day'),
        ]);
    }
}
