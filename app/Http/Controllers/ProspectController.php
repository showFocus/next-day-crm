<?php

namespace App\Http\Controllers;

use App\Enums\LeadSource;
use App\Enums\LeadStage;
use App\Http\Requests\StoreBusinessLeadRequest;
use App\Http\Requests\UpdateBusinessLeadRequest;
use App\Models\BusinessLead;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProspectController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('prospects/index', [
            'prospects' => BusinessLead::query()
                ->with(['assignedToUser:id,name', 'callerUser:id,name', 'createdByUser:id,name'])
                ->where('status', 'prospect_added')
                ->latest('updated_at')
                ->get()
                ->map(fn (BusinessLead $prospect): array => $this->leadPayload($prospect)),
            'statusOptions' => BusinessLead::STATUSES,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('prospects/create', [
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
            'status' => 'prospect_added',
            'created_by_user_id' => $request->user()?->id,
        ]);

        return to_route('prospects.index');
    }

    public function edit(BusinessLead $prospect): Response
    {
        $prospect->load(['assignedToUser:id,name', 'callerUser:id,name', 'createdByUser:id,name']);

        return Inertia::render('prospects/edit', [
            'lead' => $this->leadPayload($prospect),
            'users' => $this->users(),
            'statusOptions' => BusinessLead::STATUSES,
            'appointmentTypeOptions' => BusinessLead::APPOINTMENT_TYPES,
        ]);
    }

    public function update(UpdateBusinessLeadRequest $request, BusinessLead $prospect): RedirectResponse
    {
        $prospect->update($request->validated());

        return to_route('prospects.index');
    }

    public function convertToLead(BusinessLead $prospect): RedirectResponse
    {
        $lead = DB::transaction(function () use ($prospect): Lead {
            $prospect->update([
                'status' => 'ready_to_call',
            ]);

            $lead = Lead::query()->create([
                'business_name' => $prospect->business_name,
                'website' => $prospect->website,
                'phone' => $prospect->phone,
                'email' => $prospect->email,
                'category' => in_array($prospect->category, config('nextday.lead_categories'), true)
                    ? $prospect->category
                    : 'other',
                'postcode' => $prospect->postcode,
                'fit_notes' => $prospect->notes,
                'stage' => LeadStage::Prospect,
                'source' => LeadSource::OnlineResearch,
                'owner_id' => $prospect->created_by_user_id,
                'created_by' => $prospect->created_by_user_id,
                'normalized_domain' => Lead::normalizeWebsiteDomain($prospect->website),
                'normalized_phone' => Lead::normalizePhone($prospect->phone),
            ]);

            if ($prospect->contact_name) {
                $lead->contacts()->create([
                    'name' => $prospect->contact_name,
                    'phone' => $prospect->phone,
                    'email' => $prospect->email,
                    'is_decision_maker' => false,
                ]);
            }

            return $lead;
        });

        return to_route('leads.edit', $lead);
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
