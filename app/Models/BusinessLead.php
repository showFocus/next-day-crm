<?php

namespace App\Models;

use Database\Factories\BusinessLeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $created_by_user_id
 * @property int|null $caller_user_id
 * @property int|null $assigned_to_user_id
 * @property string $business_name
 * @property string|null $contact_name
 * @property string $phone
 * @property string|null $email
 * @property string|null $website
 * @property string|null $category
 * @property string|null $postcode
 * @property string $status
 * @property string|null $appointment_type
 * @property Carbon|null $appointment_at
 * @property Carbon|null $last_contacted_at
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'created_by_user_id',
    'caller_user_id',
    'assigned_to_user_id',
    'business_name',
    'contact_name',
    'phone',
    'email',
    'website',
    'category',
    'postcode',
    'status',
    'appointment_type',
    'appointment_at',
    'last_contacted_at',
    'notes',
])]
class BusinessLead extends Model
{
    public const array STATUSES = [
        'prospect_added' => 'Team A: Prospect added',
        'ready_to_call' => 'Team B: Ready to call',
        'introduced' => 'Team B: Introduced',
        'follow_up_booked' => 'Team C: Follow-up booked',
        'meeting_completed' => 'Team C: Meeting completed',
        'not_interested' => 'Not interested',
    ];

    public const array APPOINTMENT_TYPES = [
        'follow_up_call' => 'Follow-up call',
        'in_person_meeting' => 'In-person meeting',
    ];

    /** @use HasFactory<BusinessLeadFactory> */
    use HasFactory;

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function callerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'caller_user_id');
    }

    public function assignedToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'appointment_at' => 'datetime',
            'last_contacted_at' => 'datetime',
        ];
    }
}
