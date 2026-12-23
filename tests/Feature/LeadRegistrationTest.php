<?php

namespace Tests\Feature;

use App\Enums\LeadSource;
use App\Events\LeadRegistered;
use App\Models\EnquiryCategory;
use App\Models\Event;
use App\Models\Exhibitor;
use App\Models\Lead;
use App\Models\Participation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event as EventFacade;
use Tests\TestCase;

class LeadRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private Exhibitor $exhibitor;
    private User $user;
    private Participation $stallA;
    private Participation $stallB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->exhibitor = Exhibitor::factory()->create();
        $this->user = User::factory()->exhibitor($this->exhibitor)->create();
        $this->stallA = Participation::factory()->create(['exhibitor_id' => $this->exhibitor->id, 'event_id' => Event::factory()->create(['code' => 'EVA'])->id, 'stall_number' => 'A-1']);
        $this->stallB = Participation::factory()->create(['exhibitor_id' => $this->exhibitor->id, 'event_id' => Event::factory()->create(['code' => 'EVB'])->id, 'stall_number' => 'B-9']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'participation_id' => $this->stallA->id,
            'name' => 'Priya Mehta',
            'mobile' => '098250 12345',
            'company_name' => 'Mehta Traders',
            'email' => 'Priya@Mehta.test',
            'enquiry_category_id' => EnquiryCategory::factory()->create()->id,
            'product_interest' => 'Pumps',
            'remarks' => 'Call next week',
        ], $overrides);
    }

    public function test_create_page_and_list_render(): void
    {
        EnquiryCategory::factory()->create(['name' => 'Bulk purchase']);

        $this->actingAs($this->user)->get(route('exhibitor.leads.create'))
            ->assertOk()
            ->assertSee('Save lead')
            ->assertSee('placeholder="Visitor name (optional)"', false)
            ->assertSee('placeholder="Enter company name"', false)
            ->assertSee('Email address (optional)')
            ->assertSee('Visitor interest (optional)')
            ->assertSee('Bulk purchase')
            ->assertSee('placeholder="What did the visitor ask for? (optional)"', false);
        $this->actingAs($this->user)->get(route('exhibitor.leads.index'))->assertOk();
        $this->actingAs($this->user)->get(route('exhibitor.dashboard'))->assertOk();
        $this->actingAs($this->user)->get(route('exhibitor.profile'))->assertOk()->assertSee('A-1');
    }

    public function test_exhibitor_saves_a_lead_against_exhibitor_and_event(): void
    {
        EventFacade::fake([LeadRegistered::class]);

        $payload = $this->payload();
        $categoryId = $payload['enquiry_category_id'];

        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), $payload)
            ->assertCreated()
            ->assertJsonPath('reference_no', 'EXP-EVA-000001');

        $lead = Lead::firstOrFail();
        $this->assertSame($this->exhibitor->id, $lead->exhibitor_id);
        $this->assertSame($this->stallA->event_id, $lead->event_id);
        $this->assertSame($this->stallA->id, $lead->participation_id);
        $this->assertSame('+919825012345', $lead->mobile);
        $this->assertSame('priya@mehta.test', $lead->email);
        $this->assertSame($categoryId, $lead->enquiry_category_id);
        $this->assertSame($this->user->id, $lead->created_by);
        $this->assertSame(LeadSource::Manual, $lead->source);
        EventFacade::assertDispatched(LeadRegistered::class);

        // Second lead in the same event gets the next number; another event has its own sequence.
        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), $this->payload(['mobile' => '9825099999']))->assertJsonPath('reference_no', 'EXP-EVA-000002');
        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), $this->payload(['participation_id' => $this->stallB->id]))->assertJsonPath('reference_no', 'EXP-EVB-000001');
    }

    public function test_required_fields_are_enforced(): void
    {
        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), [
            'participation_id' => $this->stallA->id, 'email' => 'not-an-email', 'mobile' => '123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['mobile', 'company_name', 'email'])->assertJsonMissingValidationErrors(['name']);
    }

    public function test_only_company_and_mobile_are_needed(): void
    {
        \Illuminate\Support\Facades\Event::fake([LeadRegistered::class]);

        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), [
            'participation_id' => $this->stallA->id, 'company_name' => 'Mehta Traders', 'mobile' => '9825012345', 'email' => '',
        ])->assertCreated();

        $lead = Lead::firstOrFail();
        $this->assertNull($lead->name);
        $this->assertNull($lead->email);
        $this->assertNull($lead->enquiry_category_id);
        $this->assertSame('Mehta Traders', $lead->displayName());
        $this->actingAs($this->user)->get(route('exhibitor.leads.show', $lead))->assertOk()->assertSee('Mehta Traders');
        $this->actingAs($this->user)->get(route('exhibitor.leads.create'))->assertOk()
            ->assertSee('Company name')->assertSee('Comment')->assertDontSee('Designation');
    }

    public function test_duplicate_in_same_event_is_detected_and_can_be_saved_anyway(): void
    {
        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), $this->payload())->assertCreated();
        $first = Lead::firstOrFail();

        $this->actingAs($this->user)->postJson(route('exhibitor.leads.duplicate-check'), ['participation_id' => $this->stallA->id, 'mobile' => '+91 98250 12345'])
            ->assertOk()->assertJsonPath('duplicate.reference_no', $first->reference_no);

        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), $this->payload())
            ->assertStatus(409)->assertJsonPath('duplicate.reference_no', $first->reference_no);
        $this->assertSame(1, Lead::count());

        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), $this->payload(['save_anyway' => 1]))->assertCreated();
        $this->assertSame($first->id, Lead::latest('id')->first()->duplicate_of_id);
    }

    public function test_same_visitor_at_another_event_is_reported_as_info(): void
    {
        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), $this->payload())->assertCreated();

        $this->actingAs($this->user)->postJson(route('exhibitor.leads.duplicate-check'), ['participation_id' => $this->stallB->id, 'mobile' => '9825012345'])
            ->assertOk()->assertJsonPath('duplicate', null)->assertJsonCount(1, 'other_events');

        // Saving at event B is not blocked.
        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), $this->payload(['participation_id' => $this->stallB->id]))->assertCreated();
    }

    public function test_cannot_save_to_an_event_the_exhibitor_is_not_part_of(): void
    {
        $foreign = Participation::factory()->create(); // another exhibitor's stall

        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), $this->payload(['participation_id' => $foreign->id]))->assertForbidden();
        $this->assertSame(0, Lead::count());
    }

    public function test_inactive_participation_or_inactive_event_blocks_new_leads(): void
    {
        $this->stallA->update(['is_active' => false]);
        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), $this->payload())->assertForbidden();

        $this->stallB->event->update(['status' => 'completed']);
        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), $this->payload(['participation_id' => $this->stallB->id]))->assertForbidden();
        $this->assertSame(0, Lead::count());
    }

    public function test_event_switcher_and_list_filter_by_event(): void
    {
        Lead::factory()->forParticipation($this->stallA)->create(['name' => 'Alpha Visitor']);
        Lead::factory()->forParticipation($this->stallB)->create(['name' => 'Bravo Visitor']);

        $this->actingAs($this->user)->post(route('exhibitor.context'), ['participation_id' => $this->stallB->id])->assertRedirect();
        $this->actingAs($this->user)->get(route('exhibitor.leads.index'))->assertSee('Bravo Visitor')->assertDontSee('Alpha Visitor');
        $this->actingAs($this->user)->get(route('exhibitor.leads.index', ['event_id' => '']))->assertSee('Bravo Visitor')->assertSee('Alpha Visitor');

        // Cannot switch to a participation that is not theirs.
        $this->actingAs($this->user)->post(route('exhibitor.context'), ['participation_id' => Participation::factory()->create()->id])->assertNotFound();
    }

    public function test_lead_can_be_viewed_edited_and_followed_up(): void
    {
        $lead = Lead::factory()->forParticipation($this->stallA)->create();

        $this->actingAs($this->user)->get(route('exhibitor.leads.show', $lead))->assertOk()->assertSee($lead->reference_no);
        $this->actingAs($this->user)->get(route('exhibitor.leads.edit', $lead))->assertOk();
        $this->actingAs($this->user)->put(route('exhibitor.leads.update', $lead), [
            'name' => 'New Name', 'mobile' => '9812312312', 'company_name' => 'New Co', 'lead_status' => 'interested',
        ])->assertRedirect(route('exhibitor.leads.show', $lead));
        $this->assertSame('New Name', $lead->fresh()->name);
        $this->assertSame('interested', $lead->fresh()->lead_status->value);

        $this->actingAs($this->user)->post(route('leads.followups.store', $lead), ['note' => 'Sent catalogue', 'follow_up_date' => '2027-01-05', 'lead_status' => 'contacted'])->assertRedirect();
        $this->assertSame(1, $lead->followups()->count());
        $this->assertSame('contacted', $lead->fresh()->lead_status->value);
        $this->assertSame('2027-01-05', $lead->fresh()->follow_up_date->format('Y-m-d'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'lead.updated']);
    }

    public function test_admin_registers_lead_for_any_exhibitor(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.leads.create'))->assertOk()->assertSee($this->exhibitor->company_name);
        $this->actingAs($admin)->postJson(route('admin.leads.store'), $this->payload(['participation_id' => $this->stallB->id]))->assertCreated();

        $lead = Lead::firstOrFail();
        $this->assertSame($this->exhibitor->id, $lead->exhibitor_id);
        $this->assertSame($admin->id, $lead->created_by);

        $this->actingAs($admin)->get(route('admin.leads.index', ['exhibitor_id' => $this->exhibitor->id]))->assertOk()->assertSee($lead->name);
        $this->actingAs($admin)->get(route('admin.leads.show', $lead))->assertOk();

        $this->actingAs($admin)->postJson(route('admin.leads.store'), $this->payload(['participation_id' => null]))->assertForbidden();
    }

    public function test_participation_with_leads_cannot_be_removed(): void
    {
        Lead::factory()->forParticipation($this->stallA)->create();
        $admin = User::factory()->create();

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('admin.participations.destroy', $this->stallA))->assertSessionHas('error');
        $this->assertModelExists($this->stallA);
    }

    public function test_legacy_leads_are_imported(): void
    {
        \Illuminate\Support\Facades\Schema::create('legacy_leads', function ($t) {
            $t->id(); $t->string('name'); $t->string('mobile'); $t->string('company')->nullable(); $t->text('comments')->nullable();
            $t->string('wa_status')->default('pending'); $t->text('wa_error')->nullable(); $t->timestamp('wa_sent_at')->nullable(); $t->timestamps();
        });
        \Illuminate\Support\Facades\DB::table('legacy_leads')->insert([
            ['name' => 'Old One', 'mobile' => '919876543210', 'company' => 'Old Co', 'comments' => 'hi', 'wa_status' => 'accepted', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Bad', 'mobile' => '12', 'company' => null, 'comments' => null, 'wa_status' => 'failed', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->artisan('expotrack:import-legacy-leads', ['participation' => $this->stallA->id])->assertSuccessful();

        $lead = Lead::firstOrFail();
        $this->assertSame('+919876543210', $lead->mobile);
        $this->assertSame('hi', $lead->remarks);
        $this->assertSame(1, Lead::count());
    }
}
