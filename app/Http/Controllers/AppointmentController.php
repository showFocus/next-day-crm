<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentOutcome;
use App\Http\Requests\RecordAppointmentOutcomeRequest;
use App\Http\Requests\StoreBusinessLeadRequest;
use App\Http\Requests\UpdateBusinessLeadRequest;
use App\Models\Appointment;
use App\Models\BusinessLead;
use App\Models\User;
use App\Services\LeadStageService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                    'appointments' => $group->map(fn (Appointment $appointment): array => $this->appointmentPayload($appointment))->values()->all(),
                ])
                ->values()
                ->all(),
            'outcomes' => collect(AppointmentOutcome::cases())
                ->map(fn (AppointmentOutcome $outcome): array => [
                    'value' => $outcome->value,
                    'label' => str($outcome->value)->replace('_', ' ')->title()->toString(),
                ])
                ->all(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('appointments/create', [
            'lead' => null,
            'users' => $this->users(),
            'statusOptions' => BusinessLead::STATUSES,
            'appointmentTypeOptions' => BusinessLead::APPOINTMENT_TYPES,
        ]);
    }

    public function store(StoreBusinessLeadRequest $request): RedirectResponse
    {
        BusinessLead::query()->create([
            ...$request->validated(),
            'status' => 'follow_up_booked',
            'created_by_user_id' => $request->user()?->id,
        ]);

        return to_route('appointments.index');
    }

    public function edit(BusinessLead $appointment): Response
    {
        $appointment->load(['assignedToUser:id,name', 'callerUser:id,name', 'createdByUser:id,name']);

        return Inertia::render('appointments/edit', [
            'lead' => $this->leadPayload($appointment),
            'users' => $this->users(),
            'statusOptions' => BusinessLead::STATUSES,
            'appointmentTypeOptions' => BusinessLead::APPOINTMENT_TYPES,
        ]);
    }

    public function update(UpdateBusinessLeadRequest $request, BusinessLead $appointment): RedirectResponse
    {
        $appointment->update($request->validated());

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

    public function complete(BusinessLead $appointment): RedirectResponse
    {
        $appointment->update([
            'status' => 'meeting_completed',
        ]);

        return to_route('appointments.index');
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    private function users(): array
    {
        return User::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
            ])
            ->all();
    }

    private function scopeForUser(Builder $query, ?User $user): void
    {
        if (! $user || $user->isAdmin()) {
            return;
        }

        if ($user->isFieldRep()) {
            $query->where('assigned_to', $user->id);

            return;
        }

        $query->whereRaw('1 = 0');
    }

    /**
     * @return array<string, mixed>
     */
    private function appointmentPayload(Appointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'scheduled_at' => $appointment->scheduled_at->timezone('Europe/London')->format('d M Y H:i'),
            'format' => $appointment->format->value,
            'format_label' => str($appointment->format->value)->replace('_', ' ')->title()->toString(),
            'location_notes' => $appointment->location_notes,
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

    /**
     * @return array<string, mixed>
     */
    private function leadPayload(BusinessLead $lead): array
    {
        return [
            'id' => $lead->id,
            'business_name' => $lead->business_name,
            'contact_name' => $lead->contact_name,
            'phone' => $lead->phone,
            'email' => $lead->email,
            'website' => $lead->website,
            'category' => $lead->category,
            'postcode' => $lead->postcode,
            'status' => $lead->status,
            'appointment_type' => $lead->appointment_type,
            'appointment_at' => $lead->appointment_at?->format('Y-m-d\TH:i'),
            'last_contacted_at' => $lead->last_contacted_at?->format('Y-m-d\TH:i'),
            'notes' => $lead->notes,
            'caller_user_id' => $lead->caller_user_id,
            'caller_user_name' => $lead->callerUser?->name,
            'assigned_to_user_id' => $lead->assigned_to_user_id,
            'assigned_to_user_name' => $lead->assignedToUser?->name,
            'created_by_user_name' => $lead->createdByUser?->name,
            'updated_at' => $lead->updated_at?->diffForHumans(),
        ];
    }
}
