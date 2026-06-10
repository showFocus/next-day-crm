<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessLeadRequest;
use App\Http\Requests\UpdateBusinessLeadRequest;
use App\Models\BusinessLead;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('leads/index', [
            'leads' => BusinessLead::query()
                ->with(['assignedToUser:id,name', 'callerUser:id,name', 'createdByUser:id,name'])
                ->whereIn('status', ['ready_to_call', 'introduced', 'not_interested'])
                ->latest('updated_at')
                ->get()
                ->map(fn (BusinessLead $lead): array => $this->leadPayload($lead)),
            'statusOptions' => BusinessLead::STATUSES,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('leads/create', [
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
            'status' => $request->validated('status') === 'prospect_added'
                ? 'ready_to_call'
                : $request->validated('status'),
            'created_by_user_id' => $request->user()?->id,
        ]);

        return to_route('leads.index');
    }

    public function edit(BusinessLead $lead): Response
    {
        $lead->load(['assignedToUser:id,name', 'callerUser:id,name', 'createdByUser:id,name']);

        return Inertia::render('leads/edit', [
            'lead' => $this->leadPayload($lead),
            'users' => $this->users(),
            'statusOptions' => BusinessLead::STATUSES,
            'appointmentTypeOptions' => BusinessLead::APPOINTMENT_TYPES,
        ]);
    }

    public function update(UpdateBusinessLeadRequest $request, BusinessLead $lead): RedirectResponse
    {
        $lead->update($request->validated());

        return to_route('leads.index');
    }

    public function bookAppointment(Request $request, BusinessLead $lead): RedirectResponse
    {
        $lead->update([
            'status' => 'follow_up_booked',
            'caller_user_id' => $lead->caller_user_id ?? $request->user()?->id,
            'last_contacted_at' => $lead->last_contacted_at ?? now(),
        ]);

        return to_route('appointments.edit', $lead);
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
