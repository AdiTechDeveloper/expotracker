<?php

namespace Tests\Feature;

use App\Models\EnquiryCategory;
use App\Models\Event;
use App\Models\Exhibitor;
use App\Models\Participation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    private function confirmed(): static
    {
        return $this->actingAs($this->admin)->withSession(['auth.password_confirmed_at' => time()]);
    }

    public function test_admin_can_create_an_event(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), [
            'name' => 'Build India 2026', 'code' => 'bi26', 'venue' => 'Helipad', 'city' => 'Gandhinagar',
            'start_date' => '2026-12-20', 'end_date' => '2026-12-23', 'status' => 'active',
        ])->assertRedirect();

        $event = Event::firstOrFail();
        $this->assertSame('BI26', $event->code);
        $this->assertDatabaseHas('activity_logs', ['action' => 'event.created']);
        $this->actingAs($this->admin)->get(route('admin.events.show', $event))->assertOk()->assertSee('Build India 2026');
        $this->actingAs($this->admin)->get(route('admin.events.index'))->assertOk();
    }

    public function test_event_validation(): void
    {
        Event::factory()->create(['code' => 'DUP1']);

        $this->actingAs($this->admin)->post(route('admin.events.store'), [
            'name' => 'X', 'code' => 'dup1', 'start_date' => '2026-12-20', 'end_date' => '2026-12-01', 'status' => 'nope',
        ])->assertSessionHasErrors(['code', 'end_date', 'status']);
    }

    public function test_admin_can_create_exhibitor_with_full_details(): void
    {
        $this->actingAs($this->admin)->post(route('admin.exhibitors.store'), [
            'company_name' => 'Acme Industries Pvt Ltd', 'contact_person' => 'Ravi Shah', 'designation' => 'Director',
            'mobile' => '98765 43210', 'alternate_mobile' => '+971 50 123 4567', 'email' => 'ravi@acme.test',
            'website' => 'acme.test', 'address' => 'GIDC', 'city' => 'Surat', 'state' => 'Gujarat', 'pincode' => '395003',
            'gst_number' => '24abcde1234f1z5', 'products_services' => 'Pumps', 'admin_note' => 'VIP',
            'is_active' => '1', 'can_export' => '1', 'can_delete_voice_notes' => '0',
        ])->assertRedirect();

        $ex = Exhibitor::firstOrFail();
        $this->assertSame('+919876543210', $ex->mobile);
        $this->assertSame('+971501234567', $ex->alternate_mobile);
        $this->assertSame('https://acme.test', $ex->website);
        $this->assertSame('24ABCDE1234F1Z5', $ex->gst_number);
        $this->assertFalse($ex->can_delete_voice_notes);
        $this->actingAs($this->admin)->get(route('admin.exhibitors.show', $ex))->assertOk()->assertSee('Acme Industries');
        $this->actingAs($this->admin)->get(route('admin.exhibitors.index'))->assertOk();
    }

    public function test_exhibitor_can_join_two_events_with_different_stalls(): void
    {
        $ex = Exhibitor::factory()->create();
        [$a, $b] = Event::factory()->count(2)->create();

        $this->actingAs($this->admin)->post(route('admin.participations.store'), ['event_id' => $a->id, 'exhibitor_id' => $ex->id, 'stall_number' => 'a-12', 'hall' => 'Hall 1'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.participations.store'), ['event_id' => $b->id, 'exhibitor_id' => $ex->id, 'stall_number' => 'B-7'])->assertSessionHasNoErrors();

        $this->assertSame(['A-12', 'B-7'], $ex->participations()->orderBy('event_id')->pluck('stall_number')->all());

        // Same exhibitor twice in one event, and a taken stall number, are rejected.
        $other = Exhibitor::factory()->create();
        $this->actingAs($this->admin)->post(route('admin.participations.store'), ['event_id' => $a->id, 'exhibitor_id' => $ex->id, 'stall_number' => 'Z-1'])
            ->assertSessionHasErrors('exhibitor_id');
        $this->actingAs($this->admin)->post(route('admin.participations.store'), ['event_id' => $a->id, 'exhibitor_id' => $other->id, 'stall_number' => 'A-12'])
            ->assertSessionHasErrors('stall_number');

        $p = Participation::where('event_id', $a->id)->first();
        $this->actingAs($this->admin)->patch(route('admin.participations.toggle', $p));
        $this->assertFalse($p->fresh()->is_active);
    }

    public function test_generating_credentials_requires_password_confirmation(): void
    {
        $ex = Exhibitor::factory()->create();

        $this->actingAs($this->admin)->from(route('admin.exhibitors.show', $ex))
            ->post(route('admin.exhibitors.credentials', $ex))
            ->assertRedirect(route('password.confirm'));
        $this->assertSame(0, $ex->users()->count());
    }

    public function test_generated_credentials_work_and_force_password_change(): void
    {
        $ex = Exhibitor::factory()->create(['company_name' => 'Shree Ganesh Enterprises']);

        $response = $this->confirmed()->post(route('admin.exhibitors.credentials', $ex), ['username' => 'Ganesh.Stall']);
        $response->assertRedirect(route('admin.exhibitors.show', $ex))->assertSessionHas('generated_credentials');

        $creds = session('generated_credentials');
        $user = $ex->users()->firstOrFail();
        $this->assertSame('ganesh.stall', $user->username);
        $this->assertTrue($user->must_change_password);
        $this->assertDatabaseHas('activity_logs', ['action' => 'exhibitor.credentials_generated']);

        // The password is shown once on the next page.
        $this->actingAs($this->admin)->withSession(['generated_credentials' => $creds])
            ->get(route('admin.exhibitors.show', $ex))->assertSee($creds['password']);

        auth()->logout();
        $this->post('/login', ['login' => 'ganesh.stall', 'password' => $creds['password']])->assertRedirect('/');
        $this->get('/exhibitor')->assertRedirect(route('password.change'));
    }

    public function test_exhibitor_cannot_access_admin_area(): void
    {
        $user = User::factory()->exhibitor()->create();

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->get(route('admin.events.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.events.store'), [])->assertForbidden();
    }

    public function test_deactivating_exhibitor_logs_out_its_users_immediately(): void
    {
        $ex = Exhibitor::factory()->create();
        $user = User::factory()->exhibitor($ex)->create();

        $this->actingAs($user)->get('/exhibitor')->assertOk();

        $ex->update(['is_active' => false]);
        $this->get('/exhibitor')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_exhibitor_login_denied_when_exhibitor_inactive(): void
    {
        $ex = Exhibitor::factory()->inactive()->create();
        User::factory()->exhibitor($ex)->create(['username' => 'off']);

        $this->post('/login', ['login' => 'off', 'password' => 'Password@123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_toggle_exhibitor_is_logged(): void
    {
        $ex = Exhibitor::factory()->create();
        $this->actingAs($this->admin)->patch(route('admin.exhibitors.toggle', $ex))->assertRedirect();
        $this->assertFalse($ex->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'exhibitor.deactivated']);
    }

    public function test_delete_requires_confirmation_then_soft_deletes(): void
    {
        $event = Event::factory()->create();
        $this->actingAs($this->admin)->delete(route('admin.events.destroy', $event))->assertRedirect(route('password.confirm'));
        $this->assertNotSoftDeleted($event);

        $this->confirmed()->delete(route('admin.events.destroy', $event))->assertRedirect(route('admin.events.index'));
        $this->assertSoftDeleted($event);
    }

    public function test_enquiry_categories_crud(): void
    {
        $this->actingAs($this->admin)->post(route('admin.categories.store'), ['name' => 'Dealer', 'sort_order' => 5])->assertSessionHasNoErrors();
        $cat = EnquiryCategory::firstOrFail();

        $this->actingAs($this->admin)->put(route('admin.categories.update', $cat), ['name' => 'Dealer enquiry', 'sort_order' => 1, 'is_active' => '0']);
        $this->assertFalse($cat->fresh()->is_active);
        $this->actingAs($this->admin)->get(route('admin.categories.index'))->assertOk()->assertSee('Dealer enquiry');

        $this->confirmed()->delete(route('admin.categories.destroy', $cat));
        $this->assertModelMissing($cat);
    }

    public function test_full_confirm_then_generate_login_flow_in_the_browser(): void
    {
        $ex = Exhibitor::factory()->create();
        $page = route('admin.exhibitors.show', $ex);

        // 1. Press "Generate login": first a security check for the ADMIN's own password.
        $this->actingAs($this->admin)->from($page)->post(route('admin.exhibitors.credentials', $ex))
            ->assertRedirect(route('password.confirm'));
        $this->get(route('password.confirm'))->assertOk()->assertSee('your own login password')->assertSee('not</strong> the exhibitor', false);

        // 2. Admin types their own password: back to the exhibitor page, told to press the button again.
        $this->post(route('password.confirm'), ['password' => 'Password@123'])
            ->assertRedirect($page)->assertSessionHas('status', fn ($m) => str_contains($m, 'press the same button again'));

        // 3. Press it again: the exhibitor's username + temporary password are shown once.
        $this->from($page)->post(route('admin.exhibitors.credentials', $ex))->assertRedirect($page)->assertSessionHas('generated_credentials');
        $password = session('generated_credentials')['password'];
        $this->get($page)->assertOk()->assertSee('Temporary password')->assertSee($password);
        $this->get($page)->assertOk()->assertDontSee($password); // shown only once
    }
}
