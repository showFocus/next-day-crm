<?php

namespace App\Models;

use App\Enums\LeadSource;
use App\Enums\LeadStage;
use App\Enums\LostReason;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_name',
        'website',
        'phone',
        'email',
        'category',
        'city',
        'postcode',
        'fit_notes',
        'stage',
        'source',
        'owner_id',
        'created_by',
        'lost_reason',
        'lost_reason_notes',
        'revisit_at',
        'qualified_at',
        'won_at',
        'lost_at',
        'normalized_domain',
        'normalized_phone',
    ];

    protected function casts(): array
    {
        return [
            'lost_at' => 'immutable_datetime',
            'lost_reason' => LostReason::class,
            'qualified_at' => 'immutable_datetime',
            'revisit_at' => 'immutable_date',
            'source' => LeadSource::class,
            'stage' => LeadStage::class,
            'won_at' => 'immutable_datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function callbacks(): HasMany
    {
        return $this->hasMany(Callback::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public static function normalizeWebsiteDomain(?string $website): ?string
    {
        if (! $website) {
            return null;
        }

        $url = Str::startsWith($website, ['http://', 'https://'])
            ? $website
            : "https://{$website}";

        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        return Str::of($host)
            ->lower()
            ->remove('www.')
            ->toString();
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        return $digits !== '' ? $digits : null;
    }
}
