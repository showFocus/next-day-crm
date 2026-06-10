<?php

use App\Enums\LeadStage;
use App\Models\Lead;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('prospectors and admins can render the lead create form', function () {
    $prospector = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($prospector)
        ->get(route('leads.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('leads/create')
            ->has('options.categories')
            ->has('options.sources'));

    $this->actingAs($admin)
        ->get(route('leads.create'))
        ->assertOk();
});

test('setters cannot render the lead create form', function () {
    $setter = User::factory()->setter()->create();

    $this->actingAs($setter)
        ->get(route('leads.create'))
        ->assertForbidden();
});

test('prospectors can save a prospect with contacts', function () {
    $prospector = User::factory()->create();

    $this->actingAs($prospector)
        ->post(route('leads.store'), [
            'business_name' => 'Bright Sports',
            'website' => 'https://www.brightsports.test',
            'phone' => '01632 960123',
            'email' => 'owner@brightsports.test',
            'category' => 'sports',
            'city' => 'Manchester',
            'postcode' => 'M1 1AA',
            'fit_notes' => 'Strong next day fit with broad sports stock.',
            'source' => 'online_research',
            'contacts' => [
                [
                    'name' => 'Sam Owner',
                    'role_title' => 'Owner',
                    'phone' => '01632 960123',
                    'email' => 'sam@brightsports.test',
                    'is_decision_maker' => true,
                ],
            ],
            'intent' => 'save',
        ])
        ->assertRedirect(route('leads.index'));

    $lead = Lead::query()->where('business_name', 'Bright Sports')->firstOrFail();

    expect($lead)
        ->stage->toBe(LeadStage::Prospect)
        ->owner_id->toBe($prospector->id)
        ->created_by->toBe($prospector->id)
        ->normalized_domain->toBe('brightsports.test')
        ->normalized_phone->toBe('01632960123')
        ->and($lead->contacts)->toHaveCount(1)
        ->and($lead->contacts->first()->is_decision_maker)->toBeTrue();
});

test('save and submit moves a valid prospect to qualified', function () {
    $prospector = User::factory()->create();

    $this->actingAs($prospector)
        ->post(route('leads.store'), [
            'business_name' => 'Ready Homeware',
            'website' => 'https://ready-homeware.test',
            'category' => 'homeware',
            'fit_notes' => 'Carries local homeware stock that can support next day delivery.',
            'source' => 'referral',
            'intent' => 'submit',
        ])
        ->assertRedirect(route('leads.index'));

    expect(Lead::query()->where('business_name', 'Ready Homeware')->firstOrFail())
        ->stage->toBe(LeadStage::Qualified)
        ->owner_id->toBeNull()
        ->qualified_at->not->toBeNull();
});

test('duplicate endpoint returns matching non-deleted leads', function () {
    $prospector = User::factory()->create();
    $lead = Lead::factory()->create([
        'business_name' => 'Domain Match',
        'website' => 'https://www.match.test',
        'normalized_domain' => 'match.test',
    ]);

    $this->actingAs($prospector)
        ->getJson(route('leads.duplicates', ['website' => 'https://match.test/shop']))
        ->assertOk()
        ->assertJsonPath('duplicates.0.id', $lead->id)
        ->assertJsonPath('duplicates.0.business_name', 'Domain Match');
});

test('duplicate creation is blocked unless an admin overrides it', function () {
    $prospector = User::factory()->create();
    $admin = User::factory()->admin()->create();
    Lead::factory()->create([
        'business_name' => 'Original Supplier',
        'phone' => '020 7946 0999',
        'normalized_phone' => '02079460999',
    ]);

    $payload = [
        'business_name' => 'Copied Supplier',
        'phone' => '020 7946 0999',
        'category' => 'electronics',
        'fit_notes' => 'Good supplier fit for nextday.com marketplace range.',
        'source' => 'online_research',
        'intent' => 'save',
    ];

    $this->actingAs($prospector)
        ->from(route('leads.create'))
        ->post(route('leads.store'), $payload)
        ->assertRedirect(route('leads.create'))
        ->assertSessionHasErrors('duplicates')
        ->assertSessionHas('duplicateLeads.0.business_name', 'Original Supplier');

    $this->actingAs($admin)
        ->post(route('leads.store'), [
            ...$payload,
            'duplicate_override' => true,
        ])
        ->assertRedirect(route('leads.index'));

    expect(Lead::query()->where('business_name', 'Copied Supplier')->count())->toBe(1);
});

test('lead index filters by stage and search for the current role scope', function () {
    $prospector = User::factory()->create();
    Lead::factory()->qualified()->create([
        'business_name' => 'Visible Supplier',
        'created_by' => $prospector->id,
        'normalized_domain' => 'visible.test',
        'owner_id' => null,
    ]);
    Lead::factory()->prospect()->create([
        'business_name' => 'Hidden Supplier',
        'created_by' => $prospector->id,
        'owner_id' => $prospector->id,
    ]);

    $this->actingAs($prospector)
        ->get(route('leads.index', [
            'stage' => 'qualified',
            'search' => 'visible',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('leads/index')
            ->has('leads', 1)
            ->where('leads.0.business_name', 'Visible Supplier')
            ->where('filters.stage', 'qualified')
            ->where('filters.search', 'visible'));
});

test('authorized users can render the lead edit form', function () {
    $prospector = User::factory()->create();
    $lead = Lead::factory()->prospect()->create([
        'created_by' => $prospector->id,
        'owner_id' => $prospector->id,
    ]);

    $this->actingAs($prospector)
        ->get(route('leads.edit', $lead))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('leads/edit')
            ->where('lead.id', $lead->id)
            ->where('lead.business_name', $lead->business_name)
            ->has('options.categories')
            ->has('options.sources'));
});

test('users outside the current stage ownership cannot edit a lead', function () {
    $lead = Lead::factory()->prospect()->create();
    $otherProspector = User::factory()->create();

    $this->actingAs($otherProspector)
        ->get(route('leads.edit', $lead))
        ->assertForbidden();
});

test('authorized users can update lead details and normalized duplicate fields', function () {
    $prospector = User::factory()->create();
    $lead = Lead::factory()->prospect()->create([
        'business_name' => 'Old Supplier',
        'created_by' => $prospector->id,
        'owner_id' => $prospector->id,
        'normalized_domain' => 'old.test',
        'normalized_phone' => '01111111111',
    ]);

    $this->actingAs($prospector)
        ->put(route('leads.update', $lead), [
            'business_name' => 'Updated Supplier',
            'website' => 'https://www.updated-supplier.test/shop',
            'phone' => '(020) 7946 0999',
            'email' => 'owner@updated-supplier.test',
            'category' => 'electronics',
            'city' => 'London',
            'postcode' => 'SW1A 1AA',
            'fit_notes' => 'Updated notes for a strong marketplace supplier fit.',
            'source' => 'referral',
        ])
        ->assertRedirect(route('leads.show', $lead));

    $lead->refresh();

    expect($lead)
        ->business_name->toBe('Updated Supplier')
        ->normalized_domain->toBe('updated-supplier.test')
        ->normalized_phone->toBe('02079460999')
        ->source->value->toBe('referral');
});

test('duplicate update is blocked unless an admin overrides it', function () {
    $prospector = User::factory()->create();
    $admin = User::factory()->admin()->create();
    Lead::factory()->create([
        'business_name' => 'Existing Supplier',
        'phone' => '020 7946 0999',
        'normalized_phone' => '02079460999',
    ]);
    $lead = Lead::factory()->prospect()->create([
        'business_name' => 'Editable Supplier',
        'created_by' => $prospector->id,
        'owner_id' => $prospector->id,
    ]);

    $payload = [
        'business_name' => 'Editable Supplier',
        'phone' => '020 7946 0999',
        'category' => 'electronics',
        'fit_notes' => 'Good supplier fit for nextday.com marketplace range.',
        'source' => 'online_research',
    ];

    $this->actingAs($prospector)
        ->from(route('leads.edit', $lead))
        ->put(route('leads.update', $lead), $payload)
        ->assertRedirect(route('leads.edit', $lead))
        ->assertSessionHasErrors('duplicates')
        ->assertSessionHas('duplicateLeads.0.business_name', 'Existing Supplier');

    $this->actingAs($admin)
        ->put(route('leads.update', $lead), [
            ...$payload,
            'duplicate_override' => true,
        ])
        ->assertRedirect(route('leads.show', $lead));

    expect($lead->refresh()->normalized_phone)->toBe('02079460999');
});

test('qualification gate errors surface when save and submit is incomplete', function () {
    $prospector = User::factory()->create();

    $this->actingAs($prospector)
        ->from(route('leads.create'))
        ->post(route('leads.store'), [
            'business_name' => 'Thin Fit',
            'phone' => '01632 960222',
            'category' => 'toys',
            'fit_notes' => 'Too short',
            'source' => 'other',
            'intent' => 'submit',
        ])
        ->assertRedirect(route('leads.create'))
        ->assertSessionHasErrors('fit_notes');

    expect(Lead::query()->where('business_name', 'Thin Fit')->firstOrFail())
        ->stage->toBe(LeadStage::Prospect);
});
