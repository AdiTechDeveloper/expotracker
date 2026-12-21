<?php

namespace Tests\Feature;

use App\Enums\WhatsAppMessageStatus;
use App\Enums\WhatsAppMode;
use App\Enums\WhatsAppSkipReason;
use App\Models\EnquiryCategory;
use App\Models\Exhibitor;
use App\Models\Lead;
use App\Models\Participation;
use App\Models\User;
use App\Models\WhatsAppAccount;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\WhatsAppChannelResolver;
use Database\Seeders\WhatsAppDefaultSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private Exhibitor $exhibitor;
    private User $user;
    private Participation $stall;

    protected function setUp(): void
    {
        parent::setUp();
        $this->exhibitor = Exhibitor::factory()->create(['company_name' => 'Acme Pumps']);
        $this->user = User::factory()->exhibitor($this->exhibitor)->create();
        $this->stall = Participation::factory()->create(['exhibitor_id' => $this->exhibitor->id]);
    }

    private function saveLead(array $overrides = []): Lead
    {
        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), array_merge([
            'participation_id' => $this->stall->id,
            'name' => "Priya\nMehta",
            'mobile' => '98250 12345',
            'company_name' => 'Mehta Traders',
            'enquiry_category_id' => EnquiryCategory::factory()->create()->id,
        ], $overrides))->assertCreated();

        return Lead::query()->withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function message(Lead $lead): WhatsAppMessage
    {
        return WhatsAppMessage::query()->withoutGlobalScopes()->where('lead_id', $lead->id)->sole();
    }

    public function test_default_mart2meta_account_sends_with_mapped_parameters(): void
    {
        WhatsAppAccount::factory()->mart2meta()->default()->withTemplate()->create(['phone_number_id' => '555']);
        Http::fake(['mart2meta.example.test/*' => Http::response(['messages' => [['id' => 'wamid.M2M', 'message_status' => 'accepted']]])]);

        $lead = $this->saveLead();

        Http::assertSent(function (HttpRequest $r) {
            return $r->url() === 'https://mart2meta.example.test/api/UID/contact/send-template'
                && $r->hasHeader('Authorization')
                && $r['phone_number'] === '919825012345'
                && $r['from_phone_number_id'] === '555'
                && $r['template_name'] === 'stall_thank_you'
                && $r['parameters'] === '{Priya Mehta},{Acme Pumps}';
        });
        $message = $this->message($lead);
        $this->assertSame(WhatsAppMessageStatus::Sent, $message->status);
        $this->assertSame('wamid.M2M', $message->provider_message_id);
        $this->assertSame(1, $message->attempts);
        $this->assertSame(WhatsAppMessageStatus::Sent, $lead->fresh()->whatsapp_status);
        $this->assertArrayNotHasKey('access_token', (array) $message->request_payload);
    }

    public function test_mart2meta_200_with_error_body_is_a_failure(): void
    {
        WhatsAppAccount::factory()->mart2meta()->default()->withTemplate()->create();
        Http::fake(['*' => Http::response(['result' => 'failed', 'message' => 'Invalid template id'])]);

        $message = $this->message($this->saveLead());

        $this->assertSame(WhatsAppMessageStatus::Failed, $message->status);
        $this->assertStringContainsString('Invalid template id', $message->error_message);
    }

    public function test_default_meta_cloud_account_sends_template(): void
    {
        WhatsAppAccount::factory()->default()->withTemplate()->create(['phone_number_id' => '1234']);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.META']]])]);

        $message = $this->message($this->saveLead());

        Http::assertSent(fn (HttpRequest $r) => $r->url() === 'https://graph.facebook.com/v21.0/1234/messages'
            && $r['to'] === '919825012345'
            && $r['template']['name'] === 'stall_thank_you'
            && $r['template']['components'][0]['parameters'][0]['text'] === 'Priya Mehta');
        $this->assertSame(WhatsAppMessageStatus::Sent, $message->status);
        $this->assertSame('wamid.META', $message->provider_message_id);
    }

    public function test_provider_outage_never_breaks_lead_capture(): void
    {
        WhatsAppAccount::factory()->default()->withTemplate()->create();
        Http::fake(['*' => Http::response(['error' => ['code' => 131000, 'message' => 'Something went wrong']], 500)]);

        // Lead is saved (201). On the sync queue a retryable error cannot be delayed, so it is marked failed for a manual retry.
        $message = $this->message($this->saveLead());
        $this->assertSame(WhatsAppMessageStatus::Failed, $message->status);
        $this->assertSame('Something went wrong', $message->error_message);
    }

    public function test_retryable_failure_is_released_on_a_real_queue(): void
    {
        WhatsAppAccount::factory()->default()->withTemplate()->create();
        Http::fake(['*' => Http::response([], 503)]);
        $lead = Lead::factory()->forParticipation($this->stall)->create(['mobile' => '+919825012345']);
        $message = WhatsAppMessage::query()->withoutGlobalScopes()->create([
            'lead_id' => $lead->id, 'exhibitor_id' => $lead->exhibitor_id, 'whatsapp_account_id' => WhatsAppAccount::default()->id,
            'whatsapp_template_id' => WhatsAppAccount::default()->defaultTemplate->id, 'to_number' => $lead->mobile, 'status' => WhatsAppMessageStatus::Queued,
        ]);

        $job = (new \App\Jobs\SendLeadThankYouWhatsApp($message->id))->withFakeQueueInteractions();
        $job->handle(app(\App\Services\WhatsApp\WhatsAppService::class));

        $job->assertReleased(60);
        $this->assertSame(WhatsAppMessageStatus::Queued, $message->fresh()->status);
    }

    public function test_disabled_exhibitor_gets_a_skipped_row_and_no_http_call(): void
    {
        WhatsAppAccount::factory()->default()->withTemplate()->create();
        $this->exhibitor->update(['whatsapp_mode' => WhatsAppMode::Disabled]);
        Http::fake();

        $message = $this->message($this->saveLead());

        Http::assertNothingSent();
        $this->assertSame(WhatsAppMessageStatus::Skipped, $message->status);
        $this->assertSame(WhatsAppSkipReason::ExhibitorDisabled->value, $message->skip_reason);
    }

    public function test_global_switch_off_skips_everything(): void
    {
        WhatsAppAccount::factory()->default()->withTemplate()->create();
        settings()->set(['whatsapp.enabled' => false]);
        Http::fake();

        $message = $this->message($this->saveLead());

        Http::assertNothingSent();
        $this->assertSame(WhatsAppSkipReason::GloballyDisabled->value, $message->skip_reason);
    }

    public function test_custom_mode_uses_the_exhibitors_own_account(): void
    {
        WhatsAppAccount::factory()->default()->withTemplate()->create(['phone_number_id' => 'DEFAULT']);
        $own = WhatsAppAccount::factory()->withTemplate(['name' => 'acme_thanks'])->create(['owner_exhibitor_id' => $this->exhibitor->id, 'phone_number_id' => 'OWN']);
        $this->exhibitor->update(['whatsapp_mode' => WhatsAppMode::Custom, 'whatsapp_account_id' => $own->id]);
        Http::fake(['*' => Http::response(['messages' => [['id' => 'wamid.OWN']]])]);

        $message = $this->message($this->saveLead());

        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/OWN/messages') && $r['template']['name'] === 'acme_thanks');
        Http::assertNotSent(fn (HttpRequest $r) => str_contains($r->url(), 'DEFAULT'));
        $this->assertSame($own->id, $message->whatsapp_account_id);
    }

    public function test_resolver_branches(): void
    {
        $resolver = app(WhatsAppChannelResolver::class);

        $this->assertSame(WhatsAppSkipReason::NoDefaultAccount, $resolver->resolve($this->exhibitor)->skipReason);

        $default = WhatsAppAccount::factory()->default()->create(['is_active' => false]);
        $this->assertSame(WhatsAppSkipReason::DefaultAccountInactive, $resolver->resolve($this->exhibitor)->skipReason);

        $default->update(['is_active' => true]);
        $this->assertSame(WhatsAppSkipReason::NoTemplate, $resolver->resolve($this->exhibitor)->skipReason);

        $template = $default->templates()->create(['name' => 'thanks', 'language' => 'en', 'is_default' => true, 'is_active' => true]);
        $this->assertTrue($resolver->resolve($this->exhibitor)->shouldSend());

        // Custom mode without (or with someone else's) account.
        $other = WhatsAppAccount::factory()->create(['owner_exhibitor_id' => Exhibitor::factory()->create()->id]);
        $this->exhibitor->update(['whatsapp_mode' => WhatsAppMode::Custom, 'whatsapp_account_id' => $other->id]);
        $this->assertSame(WhatsAppSkipReason::CustomAccountMissing, $resolver->resolve($this->exhibitor)->skipReason);

        $own = WhatsAppAccount::factory()->create(['owner_exhibitor_id' => $this->exhibitor->id, 'is_active' => false]);
        $this->exhibitor->update(['whatsapp_account_id' => $own->id]);
        $this->assertSame(WhatsAppSkipReason::CustomAccountInactive, $resolver->resolve($this->exhibitor)->skipReason);

        // A template override from another account is ignored; the account default is used.
        $this->exhibitor->update(['whatsapp_mode' => WhatsAppMode::Default, 'whatsapp_template_id' => $own->templates()->create(['name' => 'x', 'language' => 'en'])->id]);
        $this->assertSame($template->id, $resolver->resolve($this->exhibitor)->template->id);
    }

    public function test_invalid_number_is_skipped(): void
    {
        WhatsAppAccount::factory()->default()->withTemplate()->create();
        $lead = Lead::factory()->forParticipation($this->stall)->create(['mobile' => '+911234']);
        Http::fake();

        $message = app(\App\Services\WhatsApp\WhatsAppService::class)->queueThankYou($lead);

        $this->assertSame(WhatsAppSkipReason::InvalidNumber->value, $message->skip_reason);
    }

    public function test_webhook_verifies_signature_and_updates_status_idempotently(): void
    {
        $account = WhatsAppAccount::factory()->default()->withTemplate()->create(['app_secret' => 'shh-secret', 'webhook_verify_token' => 'verify-token-123456']);
        Http::fake(['*' => Http::response(['messages' => [['id' => 'wamid.X']]])]);
        $lead = $this->saveLead();
        auth()->logout();

        $url = route('webhooks.whatsapp', $account->uuid);
        $post = function (string $status, ?string $secret = 'shh-secret') use ($url) {
            $body = json_encode(['entry' => [['changes' => [['value' => ['statuses' => [['id' => 'wamid.X', 'status' => $status, 'timestamp' => (string) now()->timestamp]]]]]]]]);

            return $this->call('POST', $url, [], [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, (string) $secret),
            ], $body);
        };

        // Verification handshake.
        $this->get($url.'?hub_mode=subscribe&hub_verify_token=verify-token-123456&hub_challenge=42')->assertOk()->assertSee('42');
        $this->get($url.'?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=42')->assertForbidden();

        $post('delivered', 'wrong-secret')->assertForbidden();
        $this->assertSame(WhatsAppMessageStatus::Sent, $this->message($lead)->status);

        $post('read')->assertOk();
        $post('delivered')->assertOk(); // late, out-of-order: must not move backwards
        $message = $this->message($lead);
        $this->assertSame(WhatsAppMessageStatus::Read, $message->status);
        $this->assertNotNull($message->read_at);
        $this->assertSame(WhatsAppMessageStatus::Read, $lead->fresh()->whatsapp_status);
    }

    public function test_admin_can_retry_a_failed_message(): void
    {
        WhatsAppAccount::factory()->default()->withTemplate()->create();
        Http::fakeSequence()->push(['error' => ['code' => 132001, 'message' => 'Template does not exist']], 404)
            ->push(['messages' => [['id' => 'wamid.RETRY']]]);
        $lead = $this->saveLead();
        $message = $this->message($lead);
        $this->assertSame(WhatsAppMessageStatus::Failed, $message->status);

        // Exhibitors cannot retry.
        $this->actingAs($this->user)->post(route('admin.whatsapp.messages.retry', $message))->assertForbidden();

        $admin = User::factory()->create();
        $this->actingAs($admin)->post(route('admin.whatsapp.messages.retry', $message))->assertRedirect();

        $message->refresh();
        $this->assertSame(WhatsAppMessageStatus::Sent, $message->status);
        $this->assertSame('wamid.RETRY', $message->provider_message_id);
        $this->assertSame(2, $message->attempts);
    }

    public function test_exhibitor_sees_only_own_message_history(): void
    {
        WhatsAppAccount::factory()->default()->withTemplate()->create();
        Http::fake(['*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);
        $lead = $this->saveLead();

        $this->actingAs($this->user)->get(route('exhibitor.leads.show', $lead))->assertOk()->assertSee('WhatsApp thank-you')->assertSee('Sent');

        $intruder = User::factory()->exhibitor(Exhibitor::factory()->create())->create();
        $this->actingAs($intruder)->get(route('exhibitor.leads.show', $lead))->assertNotFound();
        $this->actingAs($intruder);
        $this->assertSame(0, WhatsAppMessage::query()->count());
    }

    public function test_admin_pages_mask_secrets_and_blank_token_keeps_old_value(): void
    {
        $admin = User::factory()->create();
        $account = WhatsAppAccount::factory()->mart2meta()->default()->withTemplate()->create(['access_token' => 'SECRET-TOKEN-abcd']);

        $this->actingAs($admin)->get(route('admin.whatsapp.accounts.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.whatsapp.templates.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.whatsapp.templates.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.whatsapp.messages.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.exhibitors.whatsapp.edit', $this->exhibitor))->assertOk();
        $this->actingAs($admin)->get(route('admin.whatsapp.accounts.edit', $account))->assertOk()
            ->assertSee('••••abcd')->assertDontSee('SECRET-TOKEN-abcd');

        // Without a recent password confirmation, saving is refused.
        $this->actingAs($admin)->put(route('admin.whatsapp.accounts.update', $account), ['name' => 'X'])->assertRedirect(route('password.confirm'));

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
            ->put(route('admin.whatsapp.accounts.update', $account), [
                'name' => 'Main number',
                'provider' => 'mart2meta',
                'api_base_url' => 'https://mart2meta.example.test/api/UID/contact/send-template',
                'phone_number_id' => '777',
                'access_token' => '',
                'is_default' => '1',
                'is_active' => '1',
            ])->assertSessionHasNoErrors();

        $account->refresh();
        $this->assertSame('Main number', $account->name);
        $this->assertSame('SECRET-TOKEN-abcd', $account->access_token);
        $this->assertNotSame('SECRET-TOKEN-abcd', \DB::table('whatsapp_accounts')->value('access_token'), 'token must be encrypted at rest');

        // Exhibitors cannot reach WhatsApp admin pages.
        $this->actingAs($this->user)->get(route('admin.whatsapp.accounts.index'))->assertForbidden();
    }

    public function test_admin_sets_exhibitor_custom_account(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
            ->put(route('admin.exhibitors.whatsapp.update', $this->exhibitor), [
                'whatsapp_mode' => 'custom',
                'provider' => 'mart2meta',
                'api_base_url' => 'https://mart2meta.example.test/api/OWN/contact/send-template',
                'phone_number_id' => '888',
                'access_token' => 'own-token-9999',
                'template_name' => 'acme_thanks',
                'template_language' => 'en',
                'is_active' => '1',
            ])->assertSessionHasNoErrors();

        $this->exhibitor->refresh();
        $own = $this->exhibitor->whatsappAccount;
        $this->assertSame(WhatsAppMode::Custom, $this->exhibitor->whatsapp_mode);
        $this->assertSame($this->exhibitor->id, $own->owner_exhibitor_id);
        $this->assertFalse($own->is_default);
        $this->assertSame('acme_thanks', $own->defaultTemplate->name);
        $this->assertTrue(app(WhatsAppChannelResolver::class)->resolve($this->exhibitor)->shouldSend());
    }

    public function test_send_test_message_and_test_connection(): void
    {
        $admin = User::factory()->create();
        $account = WhatsAppAccount::factory()->default()->withTemplate()->create(['phone_number_id' => '42']);
        Http::fake([
            'graph.facebook.com/v21.0/42/messages' => Http::response(['messages' => [['id' => 'wamid.T']]]),
            'graph.facebook.com/v21.0/42*' => Http::response(['verified_name' => 'Acme', 'display_phone_number' => '+91 98250 00000', 'quality_rating' => 'GREEN']),
        ]);

        $this->actingAs($admin)->post(route('admin.whatsapp.accounts.test', $account))->assertSessionHas('status');
        $this->assertStringStartsWith('OK', $account->fresh()->last_test_status);

        $this->actingAs($admin)->post(route('admin.whatsapp.accounts.test-message', $account), [
            'to' => '9825012345', 'template_id' => $account->templates()->first()->id,
        ])->assertSessionHas('status');
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/messages') && $r['template']['components'][0]['parameters'][0]['text'] === 'Priya');
    }

    public function test_default_seeder_builds_account_from_config(): void
    {
        config()->set('expotrack.whatsapp.default', [
            'provider' => 'mart2meta', 'api_base_url' => 'https://mart2meta.example.test/api/U/contact/send-template', 'api_version' => 'v21.0',
            'phone_number_id' => '999', 'business_account_id' => null, 'access_token' => 'tok', 'app_secret' => null,
            'webhook_verify_token' => null, 'template' => 'stall_thank_you', 'template_lang' => 'en_US', 'template_params' => 'name,company,brand',
        ]);

        $this->seed(WhatsAppDefaultSeeder::class);
        $this->seed(WhatsAppDefaultSeeder::class); // idempotent

        $this->assertSame(1, WhatsAppAccount::query()->count());
        $account = WhatsAppAccount::default();
        $this->assertTrue($account->is_active);
        $this->assertSame(['1' => 'lead.name', '2' => 'lead.company_name', '3' => 'exhibitor.company_name'], $account->defaultTemplate->variable_map);
    }
}
