<?php

namespace App\Http\Controllers;

use App\Enums\ActivityType;
use App\Enums\AppointmentFormat;
use App\Enums\AppointmentOutcome;
use App\Enums\CallOutcome;
use App\Enums\LeadSource;
use App\Enums\LeadStage;
use App\Enums\LostReason;
use App\Enums\UserRole;
use App\Http\Requests\BookLeadAppointmentRequest;
use App\Http\Requests\MarkLeadLostRequest;
use App\Http\Requests\MoveLeadStageRequest;
use App\Http\Requests\RecordAppointmentOutcomeRequest;
use App\Http\Requests\StoreLeadActivityRequest;
use App\Http\Requests\StoreLeadContactRequest;
use App\Http\Requests\StoreLeadRequest;
use App\Http\Requests\UpdateLeadRequest;
use App\Models\Appointment;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use App\Services\LeadStageService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Lead::class);

        $filters = $request->validate([
            'stage' => ['nullable', Rule::enum(LeadStage::class)],
            'category' => ['nullable', 'string', Rule::in(config('nextday.lead_categories'))],
            'owner' => ['nullable', 'integer', 'exists:users,id'],
            'source' => ['nullable', Rule::enum(LeadSource::class)],
            'city' => ['nullable', 'string', 'max:255'],
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(['business_name', 'stage', 'category', 'city', 'updated_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'view' => ['nullable', Rule::in(['table', 'kanban'])],
        ]);

        $sort = $filters['sort'] ?? 'updated_at';
        $direction = $filters['direction'] ?? 'desc';

        return Inertia::render('leads/index', [
            'canCreate' => $request->user()?->can('create', Lead::class) ?? false,
            'filters' => [
                'stage' => $filters['stage'] ?? '',
                'category' => $filters['category'] ?? '',
                'owner' => $filters['owner'] ?? '',
                'source' => $filters['source'] ?? '',
                'city' => $filters['city'] ?? '',
                'search' => $filters['search'] ?? '',
                'sort' => $sort,
                'direction' => $direction,
                'view' => $filters['view'] ?? 'table',
            ],
            'leads' => Lead::query()
                ->with(['owner:id,name', 'creator:id,name'])
                ->withCount(['contacts', 'activities', 'appointments'])
                ->tap(fn (Builder $query) => $this->scopeForUser($query, $request->user()))
                ->when($filters['stage'] ?? null, fn (Builder $query, string $stage) => $query->where('stage', $stage))
                ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
                ->when($filters['owner'] ?? null, fn (Builder $query, int $ownerId) => $query->where('owner_id', $ownerId))
                ->when($filters['source'] ?? null, fn (Builder $query, string $source) => $query->where('source', $source))
                ->when($filters['city'] ?? null, fn (Builder $query, string $city) => $query->where('city', 'like', "%{$city}%"))
                ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query
                            ->where('business_name', 'like', "%{$search}%")
                            ->orWhere('normalized_domain', 'like', "%{$search}%")
                            ->orWhere('normalized_phone', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
                })
                ->orderBy($sort, $direction)
                ->get()
                ->map(fn (Lead $lead): array => $this->leadPayload($lead)),
            'options' => $this->options(),
            'owners' => $this->owners(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Lead::class);

        return Inertia::render('leads/create', [
            'canOverrideDuplicates' => request()->user()?->isAdmin() ?? false,
            'duplicateLeads' => session('duplicateLeads', []),
            'options' => $this->options(),
        ]);
    }

    public function store(StoreLeadRequest $request, LeadStageService $stageService): RedirectResponse
    {
        $validated = $request->validated();
        $normalizedDomain = Lead::normalizeWebsiteDomain($validated['website'] ?? null);
        $normalizedPhone = Lead::normalizePhone($validated['phone'] ?? null);
        $duplicates = $this->duplicateQuery($normalizedDomain, $normalizedPhone)
            ->with('owner:id,name')
            ->get();
        $canOverrideDuplicates = $request->user()?->isAdmin() && $request->boolean('duplicate_override');

        if ($duplicates->isNotEmpty() && ! $canOverrideDuplicates) {
            return back()
                ->withInput()
                ->withErrors(['duplicates' => 'Possible duplicate found. Review the existing lead links before continuing.'])
                ->with('duplicateLeads', $duplicates->map(fn (Lead $lead): array => $this->duplicatePayload($lead))->all());
        }

        $lead = DB::transaction(function () use ($normalizedDomain, $normalizedPhone, $request, $validated): Lead {
            $lead = Lead::query()->create([
                'business_name' => $validated['business_name'],
                'website' => $validated['website'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'category' => $validated['category'],
                'city' => $validated['city'] ?? null,
                'postcode' => $validated['postcode'] ?? null,
                'fit_notes' => $validated['fit_notes'] ?? null,
                'stage' => LeadStage::Prospect,
                'source' => $validated['source'],
                'owner_id' => $request->user()?->id,
                'created_by' => $request->user()?->id,
                'normalized_domain' => $normalizedDomain,
                'normalized_phone' => $normalizedPhone,
            ]);

            foreach ($validated['contacts'] ?? [] as $contact) {
                $lead->contacts()->create([
                    'name' => $contact['name'],
                    'role_title' => $contact['role_title'] ?? null,
                    'phone' => $contact['phone'] ?? null,
                    'email' => $contact['email'] ?? null,
                    'is_decision_maker' => $contact['is_decision_maker'] ?? false,
                ]);
            }

            return $lead;
        });

        if ($validated['intent'] === 'submit') {
            $stageService->submitForQualification($request->user(), $lead);
        }

        return to_route('leads.index');
    }

    public function show(Lead $lead): Response
    {
        $this->authorize('view', $lead);

        $lead
            ->load([
                'owner:id,name',
                'creator:id,name',
                'contacts' => fn ($query) => $query->orderByDesc('is_decision_maker')->orderBy('name'),
                'activities' => fn ($query) => $query->with('user:id,name')->latest('occurred_at')->latest('id'),
                'appointments' => fn ($query) => $query->with(['setter:id,name', 'assignee:id,name'])->latest('scheduled_at'),
            ])
            ->loadCount(['contacts', 'activities', 'appointments']);

        return Inertia::render('leads/show', [
            'lead' => $this->leadDetailPayload($lead),
            'options' => $this->options(),
            'fieldReps' => $this->fieldReps(),
            'actions' => $this->actionPayload($lead, request()->user()),
        ]);
    }

    public function edit(Lead $lead): Response
    {
        $this->authorize('update', $lead);

        return Inertia::render('leads/edit', [
            'canOverrideDuplicates' => request()->user()?->isAdmin() ?? false,
            'duplicateLeads' => session('duplicateLeads', []),
            'lead' => [
                'id' => $lead->id,
                'business_name' => $lead->business_name,
                'website' => $lead->website,
                'phone' => $lead->phone,
                'email' => $lead->email,
                'category' => $lead->category,
                'city' => $lead->city,
                'postcode' => $lead->postcode,
                'fit_notes' => $lead->fit_notes,
                'source' => $lead->source->value,
            ],
            'options' => $this->options(),
        ]);
    }

    public function update(UpdateLeadRequest $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validated();
        $normalizedDomain = Lead::normalizeWebsiteDomain($validated['website'] ?? null);
        $normalizedPhone = Lead::normalizePhone($validated['phone'] ?? null);
        $duplicates = $this->duplicateQuery($normalizedDomain, $normalizedPhone, $lead->id)
            ->with('owner:id,name')
            ->get();
        $canOverrideDuplicates = $request->user()?->isAdmin() && $request->boolean('duplicate_override');

        if ($duplicates->isNotEmpty() && ! $canOverrideDuplicates) {
            return back()
                ->withInput()
                ->withErrors(['duplicates' => 'Possible duplicate found. Review the existing lead links before continuing.'])
                ->with('duplicateLeads', $duplicates->map(fn (Lead $lead): array => $this->duplicatePayload($lead))->all());
        }

        $lead->update([
            'business_name' => $validated['business_name'],
            'website' => $validated['website'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'category' => $validated['category'],
            'city' => $validated['city'] ?? null,
            'postcode' => $validated['postcode'] ?? null,
            'fit_notes' => $validated['fit_notes'] ?? null,
            'source' => LeadSource::from($validated['source']),
            'normalized_domain' => $normalizedDomain,
            'normalized_phone' => $normalizedPhone,
        ]);

        return to_route('leads.show', $lead);
    }

    public function storeActivity(StoreLeadActivityRequest $request, Lead $lead, LeadStageService $stageService): RedirectResponse
    {
        $validated = $request->validated();
        $type = ActivityType::from($validated['type']);
        $outcome = isset($validated['outcome']) ? CallOutcome::from($validated['outcome']) : null;

        if ($type === ActivityType::Call && $lead->stage === LeadStage::Qualified) {
            $stageService->claimForContacting($request->user(), $lead);
            $lead->refresh();
        }

        DB::transaction(function () use ($lead, $outcome, $request, $type, $validated): void {
            $lead->activities()->create([
                'user_id' => $request->user()->id,
                'type' => $type,
                'outcome' => $type === ActivityType::Call ? $outcome : null,
                'body' => $validated['body'] ?? null,
                'occurred_at' => now(),
            ]);

            if ($outcome === CallOutcome::CallbackRequested) {
                $lead->callbacks()->create([
                    'user_id' => $request->user()->id,
                    'due_at' => CarbonImmutable::parse($validated['callback_due_at'])->utc(),
                    'notes' => $validated['callback_notes'] ?? $validated['body'] ?? null,
                ]);
            }
        });

        return to_route('leads.show', $lead);
    }

    public function storeContact(StoreLeadContactRequest $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validated();

        $lead->contacts()->create([
            'name' => $validated['name'],
            'role_title' => $validated['role_title'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'is_decision_maker' => $validated['is_decision_maker'] ?? false,
        ]);

        return to_route('leads.show', $lead);
    }

    public function updateContact(StoreLeadContactRequest $request, Lead $lead, Contact $contact): RedirectResponse
    {
        abort_unless($contact->lead_id === $lead->id, 404);

        $validated = $request->validated();

        $contact->update([
            'name' => $validated['name'],
            'role_title' => $validated['role_title'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'is_decision_maker' => $validated['is_decision_maker'] ?? false,
        ]);

        return to_route('leads.show', $lead);
    }

    public function submitForQualification(Request $request, Lead $lead, LeadStageService $stageService): RedirectResponse
    {
        $stageService->submitForQualification($request->user(), $lead);

        return to_route('leads.show', $lead);
    }

    public function claimForContacting(Request $request, Lead $lead, LeadStageService $stageService): RedirectResponse
    {
        $stageService->claimForContacting($request->user(), $lead);

        return to_route('leads.show', $lead);
    }

    public function bookAppointment(BookLeadAppointmentRequest $request, Lead $lead, LeadStageService $stageService): RedirectResponse
    {
        $validated = $request->validated();
        $fieldRep = User::query()->findOrFail($validated['assigned_to']);

        $stageService->bookAppointment(
            actor: $request->user(),
            lead: $lead,
            fieldRep: $fieldRep,
            scheduledAt: CarbonImmutable::parse($validated['scheduled_at'])->utc(),
            format: AppointmentFormat::from($validated['format']),
            locationNotes: $validated['location_notes'] ?? null,
        );

        return to_route('leads.show', $lead);
    }

    public function recordAppointmentOutcome(
        RecordAppointmentOutcomeRequest $request,
        Lead $lead,
        Appointment $appointment,
        LeadStageService $stageService,
    ): RedirectResponse {
        abort_unless($appointment->lead_id === $lead->id, 404);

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

        return to_route('leads.show', $lead);
    }

    public function markWon(Request $request, Lead $lead, LeadStageService $stageService): RedirectResponse
    {
        $stageService->markWon($request->user(), $lead);

        return to_route('leads.show', $lead);
    }

    public function markLost(MarkLeadLostRequest $request, Lead $lead, LeadStageService $stageService): RedirectResponse
    {
        $validated = $request->validated();

        $stageService->markLost(
            actor: $request->user(),
            lead: $lead,
            reason: LostReason::from($validated['lost_reason']),
            notes: $validated['lost_reason_notes'] ?? null,
            revisitAt: isset($validated['revisit_at'])
                ? CarbonImmutable::parse($validated['revisit_at'])->utc()
                : null,
        );

        return to_route('leads.show', $lead);
    }

    public function reopen(Request $request, Lead $lead, LeadStageService $stageService): RedirectResponse
    {
        $stageService->reopen($request->user(), $lead);

        return to_route('leads.show', $lead);
    }

    public function moveStage(MoveLeadStageRequest $request, Lead $lead, LeadStageService $stageService): RedirectResponse
    {
        $targetStage = LeadStage::from($request->validated('stage'));

        match ($targetStage) {
            LeadStage::Qualified => $stageService->submitForQualification($request->user(), $lead),
            LeadStage::Contacting => $stageService->claimForContacting($request->user(), $lead),
            LeadStage::Won => $stageService->markWon($request->user(), $lead),
            LeadStage::Prospect => $stageService->reopen($request->user(), $lead),
            default => throw ValidationException::withMessages([
                'stage' => 'This stage change needs extra details. Open the lead to continue.',
            ]),
        };

        return to_route('leads.index');
    }

    public function duplicates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'website' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'ignore_lead' => ['nullable', 'integer', 'exists:leads,id'],
        ]);

        $ignoredLead = isset($validated['ignore_lead'])
            ? Lead::query()->findOrFail($validated['ignore_lead'])
            : null;

        $ignoredLead
            ? $this->authorize('update', $ignoredLead)
            : $this->authorize('create', Lead::class);

        $normalizedDomain = Lead::normalizeWebsiteDomain($validated['website'] ?? null);
        $normalizedPhone = Lead::normalizePhone($validated['phone'] ?? null);

        return response()->json([
            'duplicates' => $this->duplicateQuery($normalizedDomain, $normalizedPhone, $ignoredLead?->id)
                ->with('owner:id,name')
                ->latest('updated_at')
                ->limit(5)
                ->get()
                ->map(fn (Lead $lead): array => $this->duplicatePayload($lead))
                ->all(),
        ]);
    }

    /**
     * @return array<string, array<int, array{value: string, label: string}>|array<int, string>>
     */
    private function options(): array
    {
        return [
            'categories' => config('nextday.lead_categories'),
            'stages' => collect(LeadStage::cases())
                ->map(fn (LeadStage $stage): array => ['value' => $stage->value, 'label' => $stage->label()])
                ->all(),
            'sources' => collect(LeadSource::cases())
                ->map(fn (LeadSource $source): array => ['value' => $source->value, 'label' => $source->label()])
                ->all(),
            'activityTypes' => collect([ActivityType::Note, ActivityType::Call, ActivityType::Email, ActivityType::Visit])
                ->map(fn (ActivityType $type): array => ['value' => $type->value, 'label' => str($type->value)->replace('_', ' ')->title()->toString()])
                ->all(),
            'callOutcomes' => collect(CallOutcome::cases())
                ->map(fn (CallOutcome $outcome): array => ['value' => $outcome->value, 'label' => str($outcome->value)->replace('_', ' ')->title()->toString()])
                ->all(),
            'appointmentFormats' => collect(AppointmentFormat::cases())
                ->map(fn (AppointmentFormat $format): array => ['value' => $format->value, 'label' => str($format->value)->replace('_', ' ')->title()->toString()])
                ->all(),
            'appointmentOutcomes' => collect(AppointmentOutcome::cases())
                ->map(fn (AppointmentOutcome $outcome): array => ['value' => $outcome->value, 'label' => str($outcome->value)->replace('_', ' ')->title()->toString()])
                ->all(),
            'lostReasons' => collect(LostReason::cases())
                ->map(fn (LostReason $reason): array => ['value' => $reason->value, 'label' => $reason->label()])
                ->all(),
            'defaults' => [
                'activityType' => ActivityType::Note->value,
                'callActivityType' => ActivityType::Call->value,
                'callbackRequestedOutcome' => CallOutcome::CallbackRequested->value,
                'appointmentFormat' => AppointmentFormat::Call->value,
                'appointmentOutcome' => AppointmentOutcome::Attended->value,
                'leadSource' => LeadSource::OnlineResearch->value,
            ],
            'kanbanTransitions' => [
                LeadStage::Prospect->value => [LeadStage::Qualified->value],
                LeadStage::Qualified->value => [LeadStage::Contacting->value],
                LeadStage::Negotiation->value => [LeadStage::Won->value],
                LeadStage::Lost->value => [LeadStage::Prospect->value],
            ],
        ];
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    private function owners(): array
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

    /**
     * @return array<int, array{id: int, name: string}>
     */
    private function fieldReps(): array
    {
        return User::query()
            ->where('role', UserRole::FieldRep)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function leadPayload(Lead $lead): array
    {
        return [
            'id' => $lead->id,
            'business_name' => $lead->business_name,
            'website' => $lead->website,
            'normalized_domain' => $lead->normalized_domain,
            'phone' => $lead->phone,
            'normalized_phone' => $lead->normalized_phone,
            'email' => $lead->email,
            'category' => $lead->category,
            'city' => $lead->city,
            'postcode' => $lead->postcode,
            'stage' => $lead->stage->value,
            'stage_label' => $lead->stage->label(),
            'source' => $lead->source->value,
            'source_label' => $lead->source->label(),
            'owner_id' => $lead->owner_id,
            'owner_name' => $lead->owner?->name,
            'created_by' => $lead->created_by,
            'creator_name' => $lead->creator?->name,
            'contacts_count' => $lead->contacts_count,
            'activities_count' => $lead->activities_count,
            'appointments_count' => $lead->appointments_count,
            'updated_at' => $lead->updated_at?->timezone('Europe/London')->format('d M Y H:i'),
            'created_at' => $lead->created_at?->timezone('Europe/London')->format('d M Y H:i'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function leadDetailPayload(Lead $lead): array
    {
        return [
            ...$this->leadPayload($lead),
            'fit_notes' => $lead->fit_notes,
            'lost_reason' => $lead->lost_reason?->value,
            'lost_reason_label' => $lead->lost_reason?->label(),
            'lost_reason_notes' => $lead->lost_reason_notes,
            'revisit_at' => $lead->revisit_at?->format('Y-m-d'),
            'qualified_at' => $lead->qualified_at?->timezone('Europe/London')->format('d M Y H:i'),
            'won_at' => $lead->won_at?->timezone('Europe/London')->format('d M Y H:i'),
            'lost_at' => $lead->lost_at?->timezone('Europe/London')->format('d M Y H:i'),
            'contacts' => $lead->contacts->map(fn ($contact): array => [
                'id' => $contact->id,
                'name' => $contact->name,
                'role_title' => $contact->role_title,
                'phone' => $contact->phone,
                'email' => $contact->email,
                'is_decision_maker' => $contact->is_decision_maker,
            ])->all(),
            'activities' => $lead->activities->map(fn ($activity): array => [
                'id' => $activity->id,
                'type' => $activity->type->value,
                'type_label' => str($activity->type->value)->replace('_', ' ')->title()->toString(),
                'outcome' => $activity->outcome?->value,
                'outcome_label' => $activity->outcome ? str($activity->outcome->value)->replace('_', ' ')->title()->toString() : null,
                'body' => $activity->body,
                'meta' => $activity->meta,
                'user_name' => $activity->user?->name,
                'occurred_at' => $activity->occurred_at?->timezone('Europe/London')->format('d M Y H:i'),
            ])->all(),
            'appointments' => $lead->appointments->map(fn (Appointment $appointment): array => [
                'id' => $appointment->id,
                'scheduled_at' => $appointment->scheduled_at?->timezone('Europe/London')->format('Y-m-d\TH:i'),
                'scheduled_label' => $appointment->scheduled_at?->timezone('Europe/London')->format('d M Y H:i'),
                'format' => $appointment->format->value,
                'format_label' => str($appointment->format->value)->replace('_', ' ')->title()->toString(),
                'location_notes' => $appointment->location_notes,
                'outcome' => $appointment->outcome?->value,
                'outcome_label' => $appointment->outcome ? str($appointment->outcome->value)->replace('_', ' ')->title()->toString() : null,
                'outcome_notes' => $appointment->outcome_notes,
                'set_by_name' => $appointment->setter?->name,
                'assigned_to_name' => $appointment->assignee?->name,
            ])->all(),
        ];
    }

    /**
     * @return array<string, bool>
     */
    private function actionPayload(Lead $lead, ?User $user): array
    {
        if (! $user) {
            return [];
        }

        return [
            'submitForQualification' => $user->can('transition', [$lead, LeadStage::Qualified]),
            'claimForContacting' => $user->can('transition', [$lead, LeadStage::Contacting]),
            'bookAppointment' => $user->can('transition', [$lead, LeadStage::AppointmentSet]),
            'markNegotiation' => $user->can('transition', [$lead, LeadStage::Negotiation]),
            'markWon' => $user->can('transition', [$lead, LeadStage::Won]),
            'markLost' => $user->can('transition', [$lead, LeadStage::Lost]),
            'reopen' => $user->can('transition', [$lead, LeadStage::Prospect]),
            'addContact' => $user->can('update', $lead),
            'editLead' => $user->can('update', $lead),
        ];
    }

    /**
     * @return Builder<Lead>
     */
    private function duplicateQuery(?string $normalizedDomain, ?string $normalizedPhone, ?int $ignoreLeadId = null): Builder
    {
        $query = Lead::query();

        if (! $normalizedDomain && ! $normalizedPhone) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->when($ignoreLeadId, fn (Builder $query, int $leadId) => $query->whereKeyNot($leadId))
            ->where(function (Builder $query) use ($normalizedDomain, $normalizedPhone): void {
                $query
                    ->when($normalizedDomain, fn (Builder $query, string $domain) => $query->orWhere('normalized_domain', $domain))
                    ->when($normalizedPhone, fn (Builder $query, string $phone) => $query->orWhere('normalized_phone', $phone));
            });
    }

    /**
     * @return array{id: int, business_name: string, stage: string, stage_label: string, owner_name: string|null, normalized_domain: string|null, normalized_phone: string|null, url: string}
     */
    private function duplicatePayload(Lead $lead): array
    {
        return [
            'id' => $lead->id,
            'business_name' => $lead->business_name,
            'stage' => $lead->stage->value,
            'stage_label' => $lead->stage->label(),
            'owner_name' => $lead->owner?->name,
            'normalized_domain' => $lead->normalized_domain,
            'normalized_phone' => $lead->normalized_phone,
            'url' => route('leads.show', $lead),
        ];
    }

    private function scopeForUser(Builder $query, ?User $user): void
    {
        if (! $user || $user->role === UserRole::Admin) {
            return;
        }

        if ($user->role === UserRole::Prospector) {
            $query->where(function (Builder $query) use ($user): void {
                $query
                    ->where('created_by', $user->id)
                    ->orWhere('owner_id', $user->id);
            });

            return;
        }

        if ($user->role === UserRole::Setter) {
            $query->where(function (Builder $query) use ($user): void {
                $query
                    ->where('stage', LeadStage::Qualified)
                    ->orWhere(function (Builder $query) use ($user): void {
                        $query
                            ->where('stage', LeadStage::Contacting)
                            ->where('owner_id', $user->id);
                    });
            });

            return;
        }

        $query->where(function (Builder $query) use ($user): void {
            $query
                ->where('owner_id', $user->id)
                ->orWhereHas('appointments', fn (Builder $query) => $query->where('assigned_to', $user->id));
        });
    }
}
