<?php

namespace App\Models;

use App\Enums\AppointmentFormat;
use App\Enums\AppointmentOutcome;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    protected $fillable = [
        'lead_id',
        'set_by',
        'assigned_to',
        'scheduled_at',
        'format',
        'location_notes',
        'outcome',
        'outcome_notes',
        'rescheduled_from_id',
    ];

    protected function casts(): array
    {
        return [
            'format' => AppointmentFormat::class,
            'outcome' => AppointmentOutcome::class,
            'scheduled_at' => 'immutable_datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function setter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function rescheduledFrom(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'rescheduled_from_id');
    }

    public function reschedules(): HasMany
    {
        return $this->hasMany(Appointment::class, 'rescheduled_from_id');
    }
}
