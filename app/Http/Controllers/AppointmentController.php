<?php

namespace App\Http\Controllers;

use App\Enums\ActivityType;
use App\Enums\AppointmentOutcome;
use App\Http\Requests\RecordAppointmentOutcomeRequest;
use App\Models\Appointment;
use App\Models\User;
use App\Services\LeadStageService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    public function index(Request $request): Response
    {
        $appointments = Appointment::query()
            ->with(['lead:id,business_name,stage,phone,normalized_domain,city,category', 'setter:id,name', 'assignee:id,name'])
            ->whereNull('outcome')
            ->tap(fn (Builder $query) => $this->scopeForUser($query, $request->user()))
            ->orderBy('scheduled_at')
            ->get();

        return Inertia::render('appointments/index', [
            'groups' => $appointments
                ->groupBy(fn (Appointment $appointment): string => $appointment->scheduled_at->timezone('Europe/London')->format('Y-m-d'))
                ->map(fn ($group, string $date): array => [
                    'date' => $date,
                    'label' => CarbonImmutable::parse($date, 'Europe/London')->format('D j M'),
                    'appointments' => $group->map(fn (Appointment $appointment): array => $this->appointmentPayload($appointment, $request->user()))->values()->all(),
                ])
                ->values()
                ->all(),
            'outcomes' => collect(AppointmentOutcome::cases())
                ->map(fn (AppointmentOutcome $outcome): array => [
                    'value' => $outcome->value,
                    'label' => str($outcome->value)->replace('_', ' ')->title()->toString(),
                ])
                ->all(),
            'defaultOutcome' => AppointmentOutcome::Attended->value,
            'rescheduledOutcome' => AppointmentOutcome::Rescheduled->value,
        ]);
    }

    public function claim(Request $request, Appointment $appointment): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user?->isFieldRep(), 403);

        if ($appointment->outcome !== null) {
            throw ValidationException::withMessages([
                'appointment' => 'Completed appointments cannot be claimed.',
            ]);
        }

        if ($appointment->assigned_to !== null) {
            throw ValidationException::withMessages([
                'assigned_to' => 'This appointment has already been claimed.',
            ]);
        }

        $appointment->update([
            'assigned_to' => $user->id,
        ]);

        $appointment->lead()->firstOrFail()->activities()->create([
            'user_id' => $user->id,
            'type' => ActivityType::Assignment,
            'body' => 'Appointment claimed by field rep.',
            'meta' => [
                'appointment_id' => $appointment->id,
                'from_user_id' => null,
                'to_user_id' => $user->id,
            ],
            'occurred_at' => now(),
        ]);

        return to_route('appointments.index');
    }

    public function recordOutcome(
        RecordAppointmentOutcomeRequest $request,
        Appointment $appointment,
        LeadStageService $stageService,
    ): RedirectResponse {
        $validated = $request->validated();

        $stageService->recordAppointmentOutcome(
            actor: $request->user(),
            appointment: $appointment,
            outcome: AppointmentOutcome::from($validated['outcome']),
            notes: $validated['outcome_notes'] ?? null,
            rescheduledAt: isset($validated['rescheduled_scheduled_at'])
                ? CarbonImmutable::parse($validated['rescheduled_scheduled_at'])->utc()
                : null,
        );

        return to_route('appointments.index');
    }

    private function scopeForUser(Builder $query, ?User $user): void
    {
        if (! $user || $user->isAdmin()) {
            return;
        }

        if ($user->isFieldRep()) {
            $query->where(function (Builder $query) use ($user): void {
                $query
                    ->whereNull('assigned_to')
                    ->orWhere('assigned_to', $user->id);
            });

            return;
        }

        $query->whereRaw('1 = 0');
    }

    /**
     * @return array<string, mixed>
     */
    private function appointmentPayload(Appointment $appointment, ?User $user): array
    {
        return [
            'id' => $appointment->id,
            'scheduled_at' => $appointment->scheduled_at->timezone('Europe/London')->format('d M Y H:i'),
            'format' => $appointment->format->value,
            'format_label' => str($appointment->format->value)->replace('_', ' ')->title()->toString(),
            'location_notes' => $appointment->location_notes,
            'can_claim' => $user?->isFieldRep() && $appointment->assigned_to === null,
            'can_record_outcome' => $appointment->assigned_to !== null
                && ($user?->isAdmin() || $appointment->assigned_to === $user?->id),
            'set_by_name' => $appointment->setter?->name,
            'assigned_to_name' => $appointment->assignee?->name,
            'lead' => [
                'id' => $appointment->lead->id,
                'business_name' => $appointment->lead->business_name,
                'stage' => $appointment->lead->stage->value,
                'stage_label' => $appointment->lead->stage->label(),
                'phone' => $appointment->lead->phone,
                'normalized_domain' => $appointment->lead->normalized_domain,
                'city' => $appointment->lead->city,
                'category' => $appointment->lead->category,
            ],
        ];
    }
}
