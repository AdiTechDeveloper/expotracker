<?php

namespace Tests\Feature;

use App\Models\Exhibitor;
use App\Models\Lead;
use App\Models\Participation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Exhibitor A must never reach Exhibitor B's data by any route or ID. */
class DataIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected User $userA;
    protected Lead $leadB;
    protected Exhibitor $exhibitorB;

    protected function setUp(): void
    {
        parent::setUp();
        $exA = Exhibitor::factory()->create();
        $this->exhibitorB = Exhibitor::factory()->create();
        $this->userA = User::factory()->exhibitor($exA)->create();
        Participation::factory()->create(['exhibitor_id' => $exA->id]);
        $this->leadB = Lead::factory()->forParticipation(Participation::factory()->create(['exhibitor_id' => $this->exhibitorB->id]))->create(['name' => 'Secret Visitor']);
    }

    public function test_cannot_view_edit_or_update_another_exhibitors_lead(): void
    {
        $this->actingAs($this->userA)->get(route('exhibitor.leads.show', $this->leadB))->assertNotFound();
        $this->actingAs($this->userA)->get(route('exhibitor.leads.edit', $this->leadB))->assertNotFound();
        $this->actingAs($this->userA)->get(route('exhibitor.leads.saved', $this->leadB))->assertNotFound();
        $this->actingAs($this->userA)->put(route('exhibitor.leads.update', $this->leadB), ['name' => 'x', 'mobile' => '9812312312', 'company_name' => 'x'])->assertNotFound();
        $this->actingAs($this->userA)->post(route('leads.followups.store', $this->leadB), ['note' => 'x'])->assertNotFound();
        $this->assertSame('Secret Visitor', $this->leadB->fresh()->name);
    }

    public function test_list_and_search_never_show_another_exhibitors_lead(): void
    {
        $this->actingAs($this->userA)->get(route('exhibitor.leads.index', ['event_id' => '', 'q' => 'Secret']))->assertOk()->assertDontSee('Secret Visitor');
        $this->actingAs($this->userA)->get(route('exhibitor.leads.index', ['event_id' => $this->leadB->event_id]))->assertDontSee('Secret Visitor');
    }

    public function test_duplicate_check_cannot_probe_another_exhibitors_stall(): void
    {
        $this->actingAs($this->userA)->postJson(route('exhibitor.leads.duplicate-check'), [
            'participation_id' => $this->leadB->participation_id, 'mobile' => $this->leadB->mobile,
        ])->assertNotFound();
    }

    public function test_cannot_see_another_exhibitors_logo(): void
    {
        $this->actingAs($this->userA)->get(route('media.exhibitor-logo', $this->exhibitorB))->assertForbidden();
    }
}
