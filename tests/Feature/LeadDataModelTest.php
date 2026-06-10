<?php

use App\Enums\ActivityType;
use App\Enums\AppointmentFormat;
use App\Enums\LeadStage;
use App\Models\Activity;
use App\Models\Appointment;
use App\Models\Callback;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;

test('lead records expose enum casts and relationships', function () {
    $creator = User::factory()->create();
    $owner = User::factory()->setter()->create();
    $fieldRep = User::factory()->fieldRep()->create();

    $lead = Lead::factory()->contacting()->create([
        'business_name' => 'Example Retail Ltd',
        'website' => 'https://www.example.co.uk/catalogue',
        'phone' => '(020) 7946 0000',
        'category' => 'electronics',
        'created_by' => $creator->id,
        'owner_id' => $owner->id,
        'normalized_domain' => Lead::normalizeWebsiteDomain('https://www.example.co.uk/catalogue'),
        'normalized_phone' => Lead::normalizePhone('(020) 7946 0000'),
    ]);

    Contact::factory()->decisionMaker()->create(['lead_id' => $lead->id]);
    Activity::factory()->create([
        'lead_id' => $lead->id,
        'user_id' => $owner->id,
        'type' => ActivityType::Call,
    ]);
    Callback::factory()->open()->create([
        'lead_id' => $lead->id,
        'user_id' => $owner->id,
    ]);
    Appointment::factory()->upcoming()->create([
        'lead_id' => $lead->id,
        'set_by' => $owner->id,
        'assigned_to' => $fieldRep->id,
        'format' => AppointmentFormat::Call,
    ]);

    $lead->refresh()->load(['activities', 'appointments', 'callbacks', 'contacts', 'creator', 'owner']);

    expect($lead)
        ->stage->toBe(LeadStage::Contacting)
        ->normalized_domain->toBe('example.co.uk')
        ->normalized_phone->toBe('02079460000')
        ->and($lead->contacts)->toHaveCount(1)
        ->and($lead->activities)->toHaveCount(1)
        ->and($lead->callbacks)->toHaveCount(1)
        ->and($lead->appointments)->toHaveCount(1)
        ->and($lead->creator->is($creator))->toBeTrue()
        ->and($lead->owner->is($owner))->toBeTrue();
});

test('database seeder creates the specified supplier acquisition dataset', function () {
    $this->seed();

    expect(User::query()->where('role', 'admin')->count())->toBe(3)
        ->and(User::query()->where('role', 'prospector')->count())->toBe(2)
        ->and(User::query()->where('role', 'setter')->count())->toBe(4)
        ->and(User::query()->where('role', 'field_rep')->count())->toBe(1)
        ->and(User::query()->where('email', 'kevin@nextday.com')->where('role', 'admin')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'liam@nextday.com')->where('role', 'admin')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'dev@nextday.com')->where('role', 'admin')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'ioana@nextday.com')->where('role', 'prospector')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'dan@nextday.com')->where('role', 'prospector')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'jay@nextday.com')->where('role', 'setter')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'sian@nextday.com')->where('role', 'setter')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'hannah@nextday.com')->where('role', 'setter')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'emma@nextday.com')->where('role', 'setter')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'ryan@nextday.com')->where('role', 'field_rep')->exists())->toBeTrue()
        ->and(Lead::query()->count())->toBe(150)
        ->and(Lead::query()->where('stage', 'prospect')->count())->toBe(30)
        ->and(Lead::query()->where('stage', 'qualified')->count())->toBe(25)
        ->and(Lead::query()->where('stage', 'contacting')->count())->toBe(35)
        ->and(Lead::query()->where('stage', 'appointment_set')->count())->toBe(25)
        ->and(Lead::query()->where('stage', 'negotiation')->count())->toBe(15)
        ->and(Lead::query()->where('stage', 'won')->count())->toBe(10)
        ->and(Lead::query()->where('stage', 'lost')->count())->toBe(10)
        ->and(Contact::query()->count())->toBeGreaterThanOrEqual(150)
        ->and(Activity::query()->count())->toBeGreaterThanOrEqual(150)
        ->and(Callback::query()->whereNull('completed_at')->count())->toBeGreaterThan(0)
        ->and(Appointment::query()->count())->toBeGreaterThan(0);
});
