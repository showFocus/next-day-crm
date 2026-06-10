<?php

namespace Database\Seeders;

use App\Enums\ActivityType;
use App\Enums\AppointmentOutcome;
use App\Enums\LeadStage;
use App\Models\Activity;
use App\Models\Appointment;
use App\Models\Callback;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class LeadSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $prospectors = User::query()->where('role', 'prospector')->get();
        $setters = User::query()->where('role', 'setter')->get();
        $fieldReps = User::query()->where('role', 'field_rep')->get();

        $this->seedStage(LeadStage::Prospect, 30, $prospectors, $prospectors, $setters, $fieldReps);
        $this->seedStage(LeadStage::Qualified, 25, $prospectors, collect(), $setters, $fieldReps);
        $this->seedStage(LeadStage::Contacting, 35, $prospectors, $setters, $setters, $fieldReps);
        $this->seedStage(LeadStage::AppointmentSet, 25, $prospectors, $setters, $setters, $fieldReps);
        $this->seedStage(LeadStage::Negotiation, 15, $prospectors, $fieldReps, $setters, $fieldReps);
        $this->seedStage(LeadStage::Won, 10, $prospectors, $fieldReps, $setters, $fieldReps);
        $this->seedStage(LeadStage::Lost, 10, $prospectors, $setters, $setters, $fieldReps);
    }

    /**
     * @param  Collection<int, User>  $creators
     * @param  Collection<int, User>  $owners
     * @param  Collection<int, User>  $setters
     * @param  Collection<int, User>  $fieldReps
     */
    private function seedStage(
        LeadStage $stage,
        int $count,
        Collection $creators,
        Collection $owners,
        Collection $setters,
        Collection $fieldReps,
    ): void {
        for ($index = 0; $index < $count; $index++) {
            $creator = $creators->random();
            $owner = $owners->isNotEmpty() ? $owners->random() : null;

            $lead = $this->factoryFor($stage)
                ->create([
                    'created_by' => $creator->id,
                    'owner_id' => $owner?->id,
                ]);

            Contact::factory()
                ->count(fake()->numberBetween(1, 3))
                ->recycle($lead)
                ->create();

            if (! $lead->contacts()->where('is_decision_maker', true)->exists()) {
                Contact::factory()
                    ->decisionMaker()
                    ->recycle($lead)
                    ->create();
            }

            Activity::factory()
                ->count(fake()->numberBetween(1, 5))
                ->recycle($lead)
                ->recycle($owner ?? $creator)
                ->create();

            if (in_array($stage, [LeadStage::Qualified, LeadStage::Contacting], true)) {
                Callback::factory()
                    ->open()
                    ->recycle($lead)
                    ->create([
                        'user_id' => $setters->random()->id,
                    ]);
            }

            if (in_array($stage, [LeadStage::AppointmentSet, LeadStage::Negotiation, LeadStage::Won], true)) {
                $appointment = Appointment::factory()
                    ->recycle($lead)
                    ->create([
                        'set_by' => $setters->random()->id,
                        'assigned_to' => $fieldReps->random()->id,
                        'outcome' => $stage === LeadStage::AppointmentSet
                            ? null
                            : AppointmentOutcome::Attended,
                    ]);

                Activity::factory()
                    ->recycle($lead)
                    ->create([
                        'user_id' => $appointment->assigned_to,
                        'type' => ActivityType::Visit,
                        'outcome' => null,
                        'body' => 'Appointment recorded.',
                        'occurred_at' => $appointment->scheduled_at,
                    ]);
            }
        }
    }

    /**
     * @return Factory<Lead>
     */
    private function factoryFor(LeadStage $stage): Factory
    {
        return match ($stage) {
            LeadStage::Prospect => Lead::factory()->prospect(),
            LeadStage::Qualified => Lead::factory()->qualified(),
            LeadStage::Contacting => Lead::factory()->contacting(),
            LeadStage::AppointmentSet => Lead::factory()->appointmentSet(),
            LeadStage::Negotiation => Lead::factory()->negotiation(),
            LeadStage::Won => Lead::factory()->won(),
            LeadStage::Lost => Lead::factory()->lost(),
        };
    }
}
