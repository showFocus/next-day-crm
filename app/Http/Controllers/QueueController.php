<?php

namespace App\Http\Controllers;

use App\Enums\ActivityType;
use App\Enums\LeadStage;
use App\Models\Activity;
use App\Models\Callback;
use App\Models\Lead;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QueueController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('queue/index', [
            'dueCallbacks' => Callback::query()
                ->with(['lead:id,business_name,stage,phone,normalized_domain,city,category,owner_id', 'lead.owner:id,name', 'user:id,name'])
                ->whereNull('completed_at')
                ->where('due_at', '<=', now())
                ->tap(fn (Builder $query) => $this->scopeCallbacksForUser($query, $user))
                ->orderBy('due_at')
                ->limit(25)
                ->get()
                ->map(fn (Callback $callback): array => $this->callbackPayload($callback))
                ->all(),
            'nextToContact' => Lead::query()
                ->with(['owner:id,name'])
                ->select('leads.*')
                ->withCount(['contacts', 'callbacks' => fn (Builder $query) => $query->whereNull('completed_at')])
                ->selectSub(
                    Activity::query()
                        ->select('occurred_at')
                        ->whereColumn('activities.lead_id', 'leads.id')
                        ->where('type', ActivityType::Call)
                        ->latest('occurred_at')
                        ->limit(1),
                    'last_call_at',
                )
                ->whereIn('stage', [LeadStage::Qualified, LeadStage::Contacting])
                ->tap(fn (Builder $query) => $this->scopeLeadsForUser($query, $user))
                ->orderByRaw('last_call_at is not null')
                ->orderBy('last_call_at')
                ->oldest('updated_at')
                ->limit(50)
                ->get()
                ->map(fn (Lead $lead): array => $this->leadPayload($lead))
                ->all(),
        ]);
    }

    public function completeCallback(Request $request, Callback $callback): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user?->isAdmin() || $callback->user_id === $user?->id, 403);

        $callback->forceFill([
            'completed_at' => now(),
        ])->save();

        return to_route('queue.index');
    }

    private function scopeCallbacksForUser(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->where('user_id', $user->id);
    }

    private function scopeLeadsForUser(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->where(function (Builder $query) use ($user): void {
            $query
                ->where('stage', LeadStage::Qualified)
                ->orWhere(function (Builder $query) use ($user): void {
                    $query
                        ->where('stage', LeadStage::Contacting)
                        ->where('owner_id', $user->id);
                });
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function callbackPayload(Callback $callback): array
    {
        return [
            'id' => $callback->id,
            'due_at' => $callback->due_at->timezone('Europe/London')->format('d M Y H:i'),
            'is_overdue' => $callback->due_at->isPast(),
            'notes' => $callback->notes,
            'setter_name' => $callback->user?->name,
            'lead' => [
                'id' => $callback->lead->id,
                'business_name' => $callback->lead->business_name,
                'stage' => $callback->lead->stage->value,
                'stage_label' => $callback->lead->stage->label(),
                'phone' => $callback->lead->phone,
                'normalized_domain' => $callback->lead->normalized_domain,
                'city' => $callback->lead->city,
                'category' => $callback->lead->category,
                'owner_name' => $callback->lead->owner?->name,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function leadPayload(Lead $lead): array
    {
        return [
            'id' => $lead->id,
            'business_name' => $lead->business_name,
            'stage' => $lead->stage->value,
            'stage_label' => $lead->stage->label(),
            'phone' => $lead->phone,
            'normalized_domain' => $lead->normalized_domain,
            'city' => $lead->city,
            'category' => $lead->category,
            'owner_name' => $lead->owner?->name,
            'contacts_count' => $lead->contacts_count,
            'callbacks_count' => $lead->callbacks_count,
            'last_call_at' => $lead->last_call_at
                ? CarbonImmutable::parse($lead->last_call_at)->timezone('Europe/London')->format('d M Y H:i')
                : null,
            'updated_at' => $lead->updated_at?->timezone('Europe/London')->format('d M Y H:i'),
        ];
    }
}
