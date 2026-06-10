<?php

namespace App\Console\Commands;

use App\Enums\ActivityType;
use App\Enums\LeadStage;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use App\Services\LeadStageService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('leads:resurface')]
#[Description('Move lost leads with due revisit dates back to prospect.')]
class ResurfaceLeadsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(LeadStageService $stageService): int
    {
        $actor = User::query()
            ->where('role', UserRole::Admin)
            ->where('is_active', true)
            ->oldest('id')
            ->first();

        if (! $actor) {
            $this->warn('No active admin user found. No leads resurfaced.');

            return self::SUCCESS;
        }

        $leads = Lead::query()
            ->where('stage', LeadStage::Lost)
            ->whereNotNull('revisit_at')
            ->whereDate('revisit_at', '<=', now()->toDateString())
            ->get();

        $leads->each(function (Lead $lead) use ($actor, $stageService): void {
            DB::transaction(function () use ($actor, $lead, $stageService): void {
                $lead->activities()->create([
                    'user_id' => $actor->id,
                    'type' => ActivityType::Note,
                    'body' => 'Reopened by revisit flow.',
                    'meta' => [
                        'lost_reason' => $lead->lost_reason?->value,
                        'lost_reason_notes' => $lead->lost_reason_notes,
                        'lost_at' => $lead->lost_at?->toISOString(),
                        'revisit_at' => $lead->revisit_at?->toDateString(),
                    ],
                    'occurred_at' => now(),
                ]);

                $stageService->reopen($actor, $lead);
            });
        });

        $this->info("Resurfaced {$leads->count()} lead(s).");

        return self::SUCCESS;
    }
}
