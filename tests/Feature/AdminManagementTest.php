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
        $this->actingAs($this->admin)->get(route('admin.events.create'))
            ->assertOk()
            ->assertSee('placeholder="Enter event name"', false)
            ->assertSee('placeholder="Enter venue"', false);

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

    public function test_admin_sets_exhibitor_login_with_own_password_in_one_step(): void
    {
        $ex = Exhibitor::factory()->create(['company_name' => 'Shree Ganesh Enterprises', 'mobile' => '+919825012345']);
        $page = route('admin.exhibitors.show', $ex);

        // The page suggests a username and an easy password; no extra "security check" page.
        $this->actingAs($this->admin)->get($page)->assertOk()->assertSee('Create login')->assertSee('shreeganesh');

        $this->actingAs($this->admin)->from($page)->post(route('admin.exhibitors.credentials', $ex), [
            'username' => 'Ganesh.Stall', 'password' => 'Mango@4821',
        ])->assertRedirect($page)->assertSessionHas('generated_credentials');

        $user = $ex->users()->firstOrFail();
        $this->assertSame('ganesh.stall', $user->username);
        $this->assertFalse($user->must_change_password);
        $this->assertDatabaseHas('activity_logs', ['action' => 'exhibitor.credentials_generated']);

        // Shown once, with copy + WhatsApp share; gone after a refresh.
        $this->get($page)->assertOk()->assertSee('Login is ready')->assertSee('Mango@4821')->assertSee('wa.me/919825012345', false);
        $this->get($page)->assertOk()->assertDontSee('Mango@4821');

        // The exhibitor logs straight in, no forced password change.
        auth()->logout();
        $this->post('/login', ['login' => 'ganesh.stall', 'password' => 'Mango@4821'])->assertRedirect('/');
        $this->get('/exhibitor')->assertOk();
    }

    public function test_optional_forced_password_change_and_weak_password_rejected(): void
    {
        $ex = Exhibitor::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.exhibitors.credentials', $ex), ['username' => 'stall.one', 'password' => 'abc'])
            ->assertSessionHasErrors('password');
        $this->actingAs($this->admin)->post(route('admin.exhibitors.credentials', $ex), ['username' => 'stall.one', 'password' => 'abcdefgh'])
            ->assertSessionHasErrors('password'); // needs a number too

        $this->actingAs($this->admin)->post(route('admin.exhibitors.credentials', $ex), [
            'username' => 'stall.one', 'password' => 'Tiger@1234', 'must_change_password' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertTrue($ex->users()->first()->must_change_password);

        auth()->logout();
        $this->post('/login', ['login' => 'stall.one', 'password' => 'Tiger@1234']);
        $this->get('/exhibitor')->assertRedirect(route('password.change'));
    }

    public function test_new_exhibitor_form_creates_the_login_too(): void
    {
        $this->actingAs($this->admin)->get(route('admin.exhibitors.create'))->assertOk()->assertSee('Create login now');

        $this->actingAs($this->admin)->post(route('admin.exhibitors.store'), [
            'company_name' => 'Sharma Pumps Pvt Ltd', 'contact_person' => 'Rakesh Sharma', 'mobile' => '9876500001',
            'is_active' => '1', 'can_export' => '1',
            'create_login' => '1', 'login_username' => '', 'login_password' => 'Lotus@5555',
        ])->assertSessionHasNoErrors()->assertSessionHas('generated_credentials');

        $ex = Exhibitor::query()->where('company_name', 'Sharma Pumps Pvt Ltd')->sole();
        $user = $ex->users()->sole();
        $this->assertStringStartsWith('sharmapumps', $user->username);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Lotus@5555', $user->password));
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

    public function test_delete_still_asks_for_the_admins_own_password_with_clear_text(): void
    {
        $ex = Exhibitor::factory()->create();
        $page = route('admin.exhibitors.show', $ex);

        $this->actingAs($this->admin)->from($page)->delete(route('admin.exhibitors.destroy', $ex))->assertRedirect(route('password.confirm'));
        $this->get(route('password.confirm'))->assertOk()->assertSee('your own login password');
        $this->post(route('password.confirm'), ['password' => 'Password@123'])
            ->assertRedirect($page)->assertSessionHas('status', fn ($m) => str_contains($m, 'press the same button again'));
    }
}
