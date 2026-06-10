<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessLeadRequest;
use App\Http\Requests\UpdateBusinessLeadRequest;
use App\Models\BusinessLead;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('appointments/index', [
            'appointments' => BusinessLead::query()
                ->with(['assignedToUser:id,name', 'callerUser:id,name', 'createdByUser:id,name'])
                ->whereIn('status', ['follow_up_booked', 'meeting_completed'])
                ->latest('appointment_at')
                ->latest('updated_at')
                ->get()
                ->map(fn (BusinessLead $appointment): array => $this->leadPayload($appointment)),
            'statusOptions' => BusinessLead::STATUSES,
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
