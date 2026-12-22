<?php

namespace Tests\Feature;

use App\Enums\ExportStatus;
use App\Enums\UserRole;
use App\Jobs\GenerateExport;
use App\Models\ActivityLog;
use App\Models\Exhibitor;
use App\Models\Export;
use App\Models\Lead;
use App\Models\Participation;
use App\Models\User;
use App\Support\SpreadsheetSafe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ExportAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Exhibitor $exhibitor;
    private User $exhibitorUser;
    private Participation $stall;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->create();
        $this->exhibitor = Exhibitor::factory()->create(['can_export' => true]);
        $this->exhibitorUser = User::factory()->exhibitor($this->exhibitor)->create();
        $this->stall = Participation::factory()->create(['exhibitor_id' => $this->exhibitor->id]);
    }

    private function confirmed(User $user): static
    {
        return $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
    }

    /** @return list<list<string|null>> */
    private function sheetRows(Export $export): array
    {
        return IOFactory::load(Storage::disk('local')->path($export->file_path))->getActiveSheet()->toArray();
    }

    public function test_spreadsheet_safe_escapes_formulas_but_keeps_phone_numbers(): void
    {
        $this->assertSame("'=HYPERLINK(\"http://evil\")", SpreadsheetSafe::cell('=HYPERLINK("http://evil")'));
        $this->assertSame("'+1+2", SpreadsheetSafe::cell('+1+2'));
        $this->assertSame("'-2+3", SpreadsheetSafe::cell('-2+3'));
        $this->assertSame("'@SUM(A1)", SpreadsheetSafe::cell('@SUM(A1)'));
        $this->assertSame("'\tcmd", SpreadsheetSafe::cell("\tcmd"));
        $this->assertSame('+919825012345', SpreadsheetSafe::cell('+919825012345'));
        $this->assertSame('Normal text', SpreadsheetSafe::cell('Normal text'));
        $this->assertNull(SpreadsheetSafe::cell(null));
    }

    public function test_admin_export_is_logged_downloaded_and_formula_safe(): void
    {
        Lead::factory()->forParticipation($this->stall)->create(['name' => '=cmd|calc', 'mobile' => '+919825012345', 'reference_no' => 'EXP-X-000001']);

        $response = $this->confirmed($this->admin)->post(route('admin.leads.export'));
        $response->assertOk()->assertDownload();

        $export = Export::query()->sole();
        $this->assertSame(ExportStatus::Completed, $export->status);
        $this->assertNull($export->exhibitor_id);
        $this->assertSame(1, $export->row_count);
        $this->assertNotNull($export->downloaded_at);
        $this->assertTrue(ActivityLog::query()->where('action', 'export.requested')->exists());

        $rows = $this->sheetRows($export);
        $this->assertSame('Reference no', $rows[0][0]);
        $this->assertSame('EXP-X-000001', $rows[1][0]);
        $this->assertContains("'=cmd|calc", $rows[1]);
        $this->assertContains('+919825012345', $rows[1]);
    }

    public function test_exhibitor_export_contains_only_own_leads_even_with_forged_filter(): void
    {
        $other = Participation::factory()->create();
        Lead::factory()->forParticipation($this->stall)->create(['name' => 'Mine']);
        Lead::factory()->forParticipation($other)->create(['name' => 'Theirs']);

        $this->actingAs($this->exhibitorUser)
            ->post(route('exhibitor.leads.export'), ['exhibitor_id' => $other->exhibitor_id])
            ->assertOk()->assertDownload();

        $export = Export::query()->sole();
        $this->assertSame($this->exhibitor->id, $export->exhibitor_id);
        $names = array_column(array_slice($this->sheetRows($export), 1), 6 - 1); // no exhibitor column for exhibitors
        $this->assertSame(['Mine'], $names);
    }

    public function test_export_permission_and_download_isolation(): void
    {
        $intruderExhibitor = Exhibitor::factory()->create(['can_export' => true]);
        $intruder = User::factory()->exhibitor($intruderExhibitor)->create();
        Lead::factory()->forParticipation($this->stall)->create();

        $this->actingAs($this->exhibitorUser)->post(route('exhibitor.leads.export'))->assertOk();
        $export = Export::query()->sole();

        $this->actingAs($intruder)->get(route('exports.download', $export))->assertForbidden();
        $this->actingAs($this->exhibitorUser)->get(route('exports.download', $export))->assertOk();
        $this->actingAs($this->admin)->get(route('exports.download', $export))->assertOk();

        // Export switched off for the exhibitor.
        $this->exhibitor->update(['can_export' => false]);
        $this->actingAs($this->exhibitorUser->fresh())->post(route('exhibitor.leads.export'))->assertForbidden();
        $this->actingAs($this->exhibitorUser->fresh())->get(route('exports.download', $export))->assertForbidden();

        // Exhibitors only see their own exports in the list.
        $this->actingAs($intruder)->get(route('exhibitor.exports.index'))->assertOk()->assertDontSee(route('exports.download', $export));
    }

    public function test_large_exports_are_queued(): void
    {
        Queue::fake();
        settings()->set(['exports.queue_threshold' => 100]);
        Lead::factory()->count(101)->forParticipation($this->stall)->create();

        $this->confirmed($this->admin)->post(route('admin.leads.export'))->assertRedirect(route('admin.exports.index'));

        Queue::assertPushed(GenerateExport::class);
        $export = Export::query()->sole();
        $this->assertSame(ExportStatus::Pending, $export->status);

        (new GenerateExport($export->id))->handle(app(\App\Services\ExportService::class));
        $this->assertTrue($export->fresh()->isReady());
        $this->assertCount(102, $this->sheetRows($export->fresh()));
    }

    public function test_dashboards_reports_and_admin_pages_render(): void
    {
        Lead::factory()->count(3)->forParticipation($this->stall)->create();

        foreach (['admin.dashboard', 'admin.reports.index', 'admin.exports.index', 'admin.settings.edit', 'admin.activity.index', 'admin.users.index'] as $route) {
            $response = $this->actingAs($this->admin)->get(route($route))->assertOk();
            if ($route === 'admin.dashboard') {
                $response->assertSee('expotracker_logo.png', false)
                    ->assertSee('width: 9rem', false)
                    ->assertSee('width: 10rem', false)
                    ->assertSee('theaditech_logo.svg', false)
                    ->assertSee('max-width: 10rem', false)
                    ->assertSee('https://theaditech.com', false);
            }
        }
        $this->actingAs($this->admin)->get(route('admin.dashboard', ['from' => 'garbage', 'to' => '2026-01-01']))->assertOk();
        $this->actingAs($this->exhibitorUser)->get(route('exhibitor.dashboard'))
            ->assertOk()
            ->assertSee('Capture a new lead')
            ->assertSee('expotracker_logo.png', false)
            ->assertSee('width: 4rem', false)
            ->assertSee('theaditech_logo.svg', false)
            ->assertSee('https://theaditech.com', false);

        // Exhibitors never reach admin pages.
        foreach (['admin.dashboard', 'admin.reports.index', 'admin.settings.edit', 'admin.activity.index', 'admin.users.index'] as $route) {
            $this->actingAs($this->exhibitorUser)->get(route($route))->assertForbidden();
        }
    }

    public function test_exhibitor_dashboard_counts_only_own_leads(): void
    {
        Lead::factory()->count(2)->forParticipation($this->stall)->create();
        Lead::factory()->count(5)->forParticipation(Participation::factory()->create(['event_id' => $this->stall->event_id]))->create();

        $this->actingAs($this->exhibitorUser)->get(route('exhibitor.dashboard'))
            ->assertOk()
            ->assertViewHas('totals', fn ($t) => $t['total'] === 2);
    }

    public function test_settings_update_changes_behaviour(): void
    {
        $payload = [
            'ocr_driver' => 'null', 'voice_max_seconds' => 120, 'voice_max_kb' => 4096,
            'duplicate_match_fields' => ['mobile', 'email'], 'whatsapp_enabled' => '0', 'exports_queue_threshold' => 500,
        ];

        $this->confirmed($this->admin)->put(route('admin.settings.update'), $payload)->assertSessionHasNoErrors();

        settings()->flush();
        $this->assertSame('null', settings('ocr.driver'));
        $this->assertSame(120, settings()->int('voice.max_seconds'));
        $this->assertSame(['mobile', 'email'], settings('duplicate.match_fields'));
        $this->assertFalse(settings()->bool('whatsapp.enabled'));

        $this->confirmed($this->admin)->put(route('admin.settings.update'), ['ocr_driver' => 'evil'] + $payload)->assertSessionHasErrors('ocr_driver');
    }

    public function test_admin_users_create_and_last_admin_protection(): void
    {
        $this->confirmed($this->admin)->post(route('admin.users.store'), [
            'name' => 'Second Admin', 'username' => 'Second.Admin', 'email' => 'second@example.test', 'password' => 'Panda@2026',
        ])->assertRedirect(route('admin.users.index'))->assertSessionHas('generated_admin_credentials');

        $second = User::query()->where('username', 'second.admin')->sole();
        $this->assertSame(UserRole::SuperAdmin, $second->role);
        $this->assertFalse($second->must_change_password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Panda@2026', $second->password));

        // Set a new password for the other admin (e.g. they forgot it), then they can log in with it.
        $this->actingAs($this->admin)->put(route('admin.users.password', $second), ['new_password' => 'Quartz@7788'])
            ->assertSessionHasNoErrors()->assertSessionHas('generated_admin_credentials');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Quartz@7788', $second->fresh()->password));
        $this->actingAs($this->admin)->get(route('admin.users.index'))->assertOk()->assertSee('Quartz@7788');

        // Cannot deactivate yourself.
        $this->confirmed($this->admin)->patch(route('admin.users.toggle', $this->admin))->assertSessionHasErrors('user');

        // Can deactivate the other admin…
        $this->confirmed($this->admin)->patch(route('admin.users.toggle', $second))->assertSessionHasNoErrors();
        $this->assertFalse($second->fresh()->is_active);

        // …but the model still refuses to remove the last active super admin.
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->admin->update(['is_active' => false]);
    }

    public function test_admin_users_routes_cannot_touch_exhibitor_accounts(): void
    {
        $this->confirmed($this->admin)->delete(route('admin.users.destroy', $this->exhibitorUser))->assertNotFound();
        $this->assertNotNull($this->exhibitorUser->fresh());
    }
}
