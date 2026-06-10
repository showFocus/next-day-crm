<?php

namespace App\Http\Controllers;

use App\Enums\ActivityType;
use App\Enums\AppointmentOutcome;
use App\Enums\LeadStage;
use App\Models\Activity;
use App\Models\Appointment;
use App\Models\Callback;
use App\Models\Lead;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $validated = $request->validate([
            'range' => ['nullable', Rule::in(['30', '90'])],
        ]);
        $days = (int) ($validated['range'] ?? 30);
        $rangeStart = now()->subDays($days);
        $weekStart = CarbonImmutable::now()->startOfWeek();
        $funnel = $this->funnel($rangeStart);

        return Inertia::render('dashboard', [
            'range' => (string) $days,
            'funnel' => $funnel,
            'summary' => [
                'appointments_set' => $this->countFunnelStage($funnel, LeadStage::AppointmentSet),
                'won' => $this->countFunnelStage($funnel, LeadStage::Won),
            ],
            'activityVolume' => $this->activityVolume($weekStart),
            'showRates' => $this->showRates($rangeStart),
            'riskCounts' => [
                'overdue_callbacks' => Callback::query()
                    ->whereNull('completed_at')
                    ->where('due_at', '<', now())
                    ->count(),
                'stale_contacting' => Lead::query()
                    ->where('stage', LeadStage::Contacting)
                    ->whereDoesntHave('activities', fn (Builder $query) => $query->where('occurred_at', '>=', now()->subDays(7)))
                    ->count(),
            ],
        ]);
    }

    /**
     * @param  array<int, array{stage: string, label: string, count: int, conversion: float|null}>  $funnel
     */
    private function countFunnelStage(array $funnel, LeadStage $stage): int
    {
        $row = collect($funnel)->firstWhere('stage', $stage->value);

        return (int) ($row['count'] ?? 0);
    }

    /**
     * @return array<int, array{stage: string, label: string, count: int, conversion: float|null}>
     */
    private function funnel(mixed $rangeStart): array
    {
        $counts = Lead::query()
            ->where('created_at', '>=', $rangeStart)
            ->get(['stage'])
            ->countBy(fn (Lead $lead): string => $lead->stage->value);

        $previousCount = null;

        return collect(LeadStage::cases())
            ->map(function (LeadStage $stage) use ($counts, &$previousCount): array {
                $count = (int) ($counts[$stage->value] ?? 0);
                $conversion = $previousCount && $previousCount > 0
                    ? round(($count / $previousCount) * 100, 1)
                    : null;
                $previousCount = $count;

                return [
                    'stage' => $stage->value,
                    'label' => $stage->label(),
                    'count' => $count,
                    'conversion' => $conversion,
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array{name: string, calls_logged: int, appointments_set: int, deals_won: int}>
     */
    private function activityVolume(CarbonImmutable $weekStart): array
    {
        $callCounts = Activity::query()
            ->where('type', ActivityType::Call)
            ->where('occurred_at', '>=', $weekStart)
            ->get(['user_id'])
            ->countBy('user_id');

        $appointmentCounts = Appointment::query()
            ->where('created_at', '>=', $weekStart)
            ->get(['set_by'])
            ->countBy('set_by');

        $wonCounts = Lead::query()
            ->whereNotNull('won_at')
            ->where('won_at', '>=', $weekStart)
            ->get(['owner_id'])
            ->countBy('owner_id');

        return User::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => [
                'name' => $user->name,
                'calls_logged' => (int) ($callCounts[$user->id] ?? 0),
                'appointments_set' => (int) ($appointmentCounts[$user->id] ?? 0),
                'deals_won' => (int) ($wonCounts[$user->id] ?? 0),
            ])
            ->filter(fn (array $row): bool => $row['calls_logged'] > 0 || $row['appointments_set'] > 0 || $row['deals_won'] > 0)
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{name: string, attended: int, no_show: int, rate: float|null}>
     */
    private function showRates(mixed $rangeStart): array
    {
        $appointments = Appointment::query()
            ->with('setter:id,name')
            ->where('created_at', '>=', $rangeStart)
            ->whereIn('outcome', [AppointmentOutcome::Attended, AppointmentOutcome::NoShow])
            ->get();

        return $appointments
            ->groupBy('set_by')
            ->map(function ($appointments): array {
                $attended = $appointments->where('outcome', AppointmentOutcome::Attended)->count();
                $noShow = $appointments->where('outcome', AppointmentOutcome::NoShow)->count();
                $total = $attended + $noShow;

                return [
                    'name' => $appointments->first()->setter?->name ?? 'Unknown',
                    'attended' => $attended,
                    'no_show' => $noShow,
                    'rate' => $total > 0 ? round(($attended / $total) * 100, 1) : null,
                ];
            })
            ->values()
            ->all();
    }
}
