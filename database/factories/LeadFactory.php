<?php

namespace Database\Factories;

use App\Enums\LeadSource;
use App\Enums\LeadStage;
use App\Enums\LostReason;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $website = fake()->optional(0.75)->url();
        $phone = fake()->optional(0.8)->phoneNumber();
        $category = fake()->randomElement(config('nextday.lead_categories'));

        return [
            'business_name' => fake()->company(),
            'website' => $website,
            'phone' => $phone,
            'email' => fake()->optional(0.65)->companyEmail(),
            'category' => $category,
            'city' => fake()->optional(0.85)->city(),
            'postcode' => fake()->optional(0.85)->postcode(),
            'fit_notes' => fake()->optional(0.85)->sentence(14),
            'stage' => LeadStage::Prospect,
            'source' => fake()->randomElement(LeadSource::cases()),
            'owner_id' => User::factory(),
            'created_by' => User::factory(),
            'lost_reason' => null,
            'lost_reason_notes' => null,
            'revisit_at' => null,
            'qualified_at' => null,
            'won_at' => null,
            'lost_at' => null,
            'normalized_domain' => Lead::normalizeWebsiteDomain($website),
            'normalized_phone' => Lead::normalizePhone($phone),
        ];
    }

    public function prospect(): static
    {
        return $this->state(fn (array $attributes) => [
            'stage' => LeadStage::Prospect,
            'owner_id' => $attributes['created_by'] ?? User::factory(),
        ]);
    }

    public function qualified(): static
    {
        return $this->state(fn (array $attributes) => [
            'stage' => LeadStage::Qualified,
            'owner_id' => null,
            'qualified_at' => now()->subDays(fake()->numberBetween(1, 20)),
        ]);
    }

    public function contacting(): static
    {
        return $this->state(fn (array $attributes) => [
            'stage' => LeadStage::Contacting,
            'qualified_at' => now()->subDays(fake()->numberBetween(3, 30)),
        ]);
    }

    public function appointmentSet(): static
    {
        return $this->state(fn (array $attributes) => [
            'stage' => LeadStage::AppointmentSet,
            'qualified_at' => now()->subDays(fake()->numberBetween(5, 35)),
        ]);
    }

    public function negotiation(): static
    {
        return $this->state(fn (array $attributes) => [
            'stage' => LeadStage::Negotiation,
            'qualified_at' => now()->subDays(fake()->numberBetween(10, 45)),
        ]);
    }

    public function won(): static
    {
        return $this->state(fn (array $attributes) => [
            'stage' => LeadStage::Won,
            'qualified_at' => now()->subDays(fake()->numberBetween(20, 70)),
            'won_at' => now()->subDays(fake()->numberBetween(0, 15)),
        ]);
    }

    public function lost(): static
    {
        return $this->state(fn (array $attributes) => [
            'stage' => LeadStage::Lost,
            'lost_at' => now()->subDays(fake()->numberBetween(0, 30)),
            'lost_reason' => fake()->randomElement(LostReason::cases()),
            'lost_reason_notes' => fake()->optional(0.55)->sentence(),
            'revisit_at' => fake()->optional(0.35)->dateTimeBetween('-5 days', '+45 days'),
        ]);
    }
}
