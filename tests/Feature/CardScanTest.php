<?php

namespace Tests\Feature;

use App\Enums\LeadSource;
use App\Models\Exhibitor;
use App\Models\Lead;
use App\Models\Participation;
use App\Models\User;
use App\Services\Ocr\NullOcrDriver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CardScanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Participation $stall;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $ex = Exhibitor::factory()->create();
        $this->user = User::factory()->exhibitor($ex)->create();
        $this->stall = Participation::factory()->create(['exhibitor_id' => $ex->id]);
    }

    private function card(): UploadedFile
    {
        return UploadedFile::fake()->image('card.jpg', 1200, 700);
    }

    private function useNullOcr(string $text = '', array $fields = []): void
    {
        settings()->set(['ocr.driver' => 'null']);
        $this->app->instance(NullOcrDriver::class, new NullOcrDriver($text, $fields));
    }

    public function test_scan_autofills_fields_and_lead_keeps_card_image(): void
    {
        $this->useNullOcr("Vikram Singh\nDirector\nSingh Exports Pvt Ltd\nMob 98111 22333\nvikram@singhexports.in");

        $res = $this->actingAs($this->user)->post(route('exhibitor.ocr'), ['card' => $this->card()], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('ocr_ok', true)
            ->assertJsonPath('fields.name', 'Vikram Singh')
            ->assertJsonPath('fields.mobile', '+919811122333')
            ->assertJsonPath('fields.company_name', 'Singh Exports Pvt Ltd');

        $token = $res->json('card_token');
        $this->actingAs($this->user)->postJson(route('exhibitor.leads.store'), [
            'participation_id' => $this->stall->id, 'name' => 'Vikram Singh', 'mobile' => '+919811122333',
            'company_name' => 'Singh Exports Pvt Ltd', 'card_token' => $token,
        ])->assertCreated();

        $lead = Lead::firstOrFail();
        $this->assertSame(LeadSource::VcardScan, $lead->source);
        $this->assertNotNull($lead->card_image_path);
        $this->assertStringStartsWith('cards/', $lead->card_image_path);
        $this->assertStringContainsString('Singh Exports', $lead->ocr_raw_text);
        Storage::disk('local')->assertExists($lead->card_image_path);

        $this->actingAs($this->user)->get(route('leads.card-image', $lead))
            ->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_ocr_failure_keeps_the_form_usable(): void
    {
        settings()->set(['ocr.driver' => 'gemini']);
        config(['expotrack.ocr.gemini.key' => null]);

        $this->actingAs($this->user)->post(route('exhibitor.ocr'), ['card' => $this->card()], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('ocr_ok', false)
            ->assertJsonStructure(['card_token', 'message']);
    }

    public function test_gemini_driver_returns_structured_fields(): void
    {
        settings()->set(['ocr.driver' => 'gemini']);
        config(['expotrack.ocr.gemini.key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode([
            'raw_text' => "Meera Iyer\nCEO\nIyer Labs", 'name' => 'Meera Iyer', 'designation' => 'CEO', 'company' => 'Iyer Labs',
            'mobile' => '98450 98450', 'email' => 'meera@iyerlabs.com', 'website' => '', 'address' => '', 'city' => 'Chennai',
        ])]]]]]])]);

        $this->actingAs($this->user)->post(route('exhibitor.ocr'), ['card' => $this->card()], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('fields.company_name', 'Iyer Labs')
            ->assertJsonPath('fields.mobile', '+919845098450')
            ->assertJsonPath('fields.city', 'Chennai');

        Http::assertSent(fn ($r) => $r->hasHeader('x-goog-api-key', 'test-key') && ! str_contains($r->url(), 'test-key'));
    }

    public function test_google_vision_driver_uses_parser(): void
    {
        settings()->set(['ocr.driver' => 'google_vision']);
        config(['expotrack.ocr.google_vision.key' => 'vision-key']);
        Http::fake(['vision.googleapis.com/*' => Http::response(['responses' => [['fullTextAnnotation' => ['text' => "Ravi Kumar\nPartner\nKumar & Sons\nM: 9900990099"]]]])]);

        $this->actingAs($this->user)->post(route('exhibitor.ocr'), ['card' => $this->card()], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('fields.name', 'Ravi Kumar')->assertJsonPath('fields.mobile', '+919900990099');
    }

    public function test_non_images_and_svg_are_rejected(): void
    {
        $svg = UploadedFile::fake()->createWithContent('card.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->actingAs($this->user)->post(route('exhibitor.ocr'), ['card' => $svg], ['Accept' => 'application/json'])->assertUnprocessable();

        $pdf = UploadedFile::fake()->create('card.pdf', 10, 'application/pdf');
        $this->actingAs($this->user)->post(route('exhibitor.ocr'), ['card' => $pdf], ['Accept' => 'application/json'])->assertUnprocessable();
    }

    public function test_card_token_of_another_user_is_ignored_and_card_images_are_isolated(): void
    {
        $this->useNullOcr();
        $token = $this->actingAs($this->user)->post(route('exhibitor.ocr'), ['card' => $this->card()], ['Accept' => 'application/json'])->json('card_token');

        $other = User::factory()->exhibitor($otherEx = Exhibitor::factory()->create())->create();
        $otherStall = Participation::factory()->create(['exhibitor_id' => $otherEx->id]);
        $this->actingAs($other)->postJson(route('exhibitor.leads.store'), [
            'participation_id' => $otherStall->id, 'name' => 'Some One', 'mobile' => '9811111111', 'company_name' => 'X', 'card_token' => $token,
        ])->assertCreated();
        $this->assertNull(Lead::withoutGlobalScopes()->first()->card_image_path);

        $mine = Lead::factory()->forParticipation($this->stall)->create(['card_image_path' => 'cards/x.jpg']);
        Storage::disk('local')->put('cards/x.jpg', 'img');
        $this->actingAs($other)->get(route('leads.card-image', $mine))->assertNotFound();
    }
}
