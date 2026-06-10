<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessLeadRequest;
use App\Http\Requests\UpdateBusinessLeadRequest;
use App\Models\BusinessLead;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BusinessLeadController extends Controller
{
    public function index(): Response
    {
        $leads = BusinessLead::query()
            ->with(['assignedToUser:id,name', 'callerUser:id,name', 'createdByUser:id,name'])
            ->latest('updated_at')
            ->get()
            ->map(fn (BusinessLead $lead): array => [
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
            ]);

        $statusCounts = BusinessLead::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return Inertia::render('business-leads/index', [
            'leads' => $leads,
            'users' => User::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'statusOptions' => BusinessLead::STATUSES,
            'appointmentTypeOptions' => BusinessLead::APPOINTMENT_TYPES,
            'statusCounts' => collect(BusinessLead::STATUSES)
                ->map(fn (string $label, string $status): array => [
                    'label' => $label,
                    'count' => (int) ($statusCounts[$status] ?? 0),
                ]),
            'appointmentsDueToday' => BusinessLead::query()
                ->whereBetween('appointment_at', [now()->startOfDay(), now()->endOfDay()])
                ->count(),
        ]);
    }

    public function store(StoreBusinessLeadRequest $request): RedirectResponse
    {
        BusinessLead::query()->create([
            ...$request->validated(),
            'created_by_user_id' => $request->user()?->id,
        ]);

        return to_route('business-leads.index');
    }

    public function update(UpdateBusinessLeadRequest $request, BusinessLead $businessLead): RedirectResponse
    {
        $businessLead->update($request->validated());

        return to_route('business-leads.index');
    }
}
