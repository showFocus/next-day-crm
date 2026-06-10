<?php

namespace App\Http\Controllers;

use App\Enums\LeadSource;
use App\Enums\LeadStage;
use App\Enums\UserRole;
use App\Http\Requests\StoreLeadRequest;
use App\Models\Lead;
use App\Models\User;
use App\Services\LeadStageService;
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
            'options' => $this->options(),
        ]);
    }

    public function store(StoreLeadRequest $request, LeadStageService $stageService): RedirectResponse
    {
        $validated = $request->validated();
        $normalizedDomain = Lead::normalizeWebsiteDomain($validated['website'] ?? null);
        $normalizedPhone = Lead::normalizePhone($validated['phone'] ?? null);
        $duplicates = $this->duplicateQuery($normalizedDomain, $normalizedPhone)->get();
        $canOverrideDuplicates = $request->user()?->isAdmin() && $request->boolean('duplicate_override');

        if ($duplicates->isNotEmpty() && ! $canOverrideDuplicates) {
            throw ValidationException::withMessages([
                'duplicates' => 'Possible duplicate found: '.$duplicates->pluck('business_name')->join(', '),
            ]);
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

    public function edit(Lead $lead): Response
    {
        $this->authorize('view', $lead);

        $lead
            ->load(['owner:id,name', 'creator:id,name'])
            ->loadCount(['contacts', 'activities', 'appointments']);

        return Inertia::render('leads/edit', [
            'lead' => $this->leadPayload($lead),
            'options' => $this->options(),
        ]);
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorize('update', $lead);

        return to_route('leads.index');
    }

    public function duplicates(Request $request): JsonResponse
    {
        $this->authorize('create', Lead::class);

        $validated = $request->validate([
            'website' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
        ]);

        $normalizedDomain = Lead::normalizeWebsiteDomain($validated['website'] ?? null);
        $normalizedPhone = Lead::normalizePhone($validated['phone'] ?? null);

        return response()->json([
            'duplicates' => $this->duplicateQuery($normalizedDomain, $normalizedPhone)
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
     * @return Builder<Lead>
     */
    private function duplicateQuery(?string $normalizedDomain, ?string $normalizedPhone): Builder
    {
        $query = Lead::query();

        if (! $normalizedDomain && ! $normalizedPhone) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $query) use ($normalizedDomain, $normalizedPhone): void {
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
            'url' => route('leads.edit', $lead),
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
