<?php

namespace Tests\Feature;

use App\Models\Exhibitor;
use App\Models\Lead;
use App\Models\Participation;
use App\Models\User;
use App\Models\VoiceNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VoiceNoteTest extends TestCase
{
    use RefreshDatabase;

    private Exhibitor $exhibitor;
    private User $user;
    private Participation $stall;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->exhibitor = Exhibitor::factory()->create();
        $this->user = User::factory()->exhibitor($this->exhibitor)->create();
        $this->stall = Participation::factory()->create(['exhibitor_id' => $this->exhibitor->id]);
    }

    private function webm(string $name = 'voice-1.webm'): UploadedFile
    {
        $bytes = "\x1A\x45\xDF\xA3\x9F\x42\x86\x81\x01\x42\xF7\x81\x01\x42\xF2\x81\x04\x42\xF3\x81\x08\x42\x82\x84webm\x42\x87\x81\x04\x42\x85\x81\x02".str_repeat("\0", 2000);

        return $this->realUpload($name, $bytes);
    }

    /** A real upload (not a testing fake), so the MIME type is sniffed from the content like in production. */
    private function realUpload(string $name, string $bytes): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'vn');
        file_put_contents($path, $bytes);

        return new UploadedFile($path, $name, null, null, true);
    }

    private function wav(): UploadedFile
    {
        $bytes = 'RIFF'.pack('V', 36 + 4000).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16).'data'.pack('V', 4000).str_repeat("\0", 4000);

        return $this->realUpload('voice-2.wav', $bytes);
    }

    private function lead(): Lead
    {
        return Lead::factory()->forParticipation($this->stall)->create();
    }

    public function test_voice_notes_upload_with_the_lead_form(): void
    {
        $this->actingAs($this->user)->post(route('exhibitor.leads.store'), [
            'participation_id' => $this->stall->id, 'name' => 'Asha Rao', 'mobile' => '9845011111', 'company_name' => 'Rao & Co',
            'voice_consent' => '1',
            'voice_notes' => [$this->webm(), $this->wav()],
            'voice_durations' => [42, 7],
        ], ['Accept' => 'application/json'])->assertCreated();

        $lead = Lead::firstOrFail();
        $this->assertTrue($lead->voice_consent);
        $notes = $lead->voiceNotes()->oldest('id')->get();
        $this->assertCount(2, $notes);
        $this->assertSame('video/webm', $notes[0]->mime_type);
        $this->assertSame(42, $notes[0]->duration_seconds);
        $this->assertStringStartsWith('voice-notes/'.$lead->id.'/', $notes[0]->path);
        $this->assertMatchesRegularExpression('/\/[0-9a-f-]{36}\.webm$/', $notes[0]->path);
        Storage::disk('local')->assertExists($notes[1]->path);
    }

    public function test_consent_is_required_for_voice_notes(): void
    {
        $this->actingAs($this->user)->post(route('exhibitor.leads.store'), [
            'participation_id' => $this->stall->id, 'name' => 'Asha Rao', 'mobile' => '9845011111', 'company_name' => 'Rao & Co',
            'voice_notes' => [$this->webm()], 'voice_durations' => [5],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('voice_consent');
    }

    public function test_fake_audio_and_oversized_or_too_long_notes_are_rejected(): void
    {
        $lead = $this->lead();
        $html = $this->realUpload('evil.webm', '<html><script>alert(1)</script></html>');

        $this->actingAs($this->user)->postJson(route('voice-notes.store', $lead), ['voice_note' => $html, 'duration' => 3, 'voice_consent' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('voice_note');

        settings()->set(['voice.max_kb' => 1]);
        $this->actingAs($this->user)->postJson(route('voice-notes.store', $lead), ['voice_note' => $this->wav(), 'duration' => 3, 'voice_consent' => 1])
            ->assertJsonValidationErrors('voice_note');

        settings()->set(['voice.max_kb' => 10240, 'voice.max_seconds' => 60]);
        $this->actingAs($this->user)->postJson(route('voice-notes.store', $lead), ['voice_note' => $this->wav(), 'duration' => 61, 'voice_consent' => 1])
            ->assertJsonValidationErrors('duration');
    }

    public function test_attach_later_and_stream_with_range_support(): void
    {
        $lead = $this->lead();
        $this->actingAs($this->user)->postJson(route('voice-notes.store', $lead), ['voice_note' => $this->webm(), 'duration' => 12, 'voice_consent' => 1])->assertCreated();
        $note = VoiceNote::firstOrFail();
        $this->assertTrue($lead->fresh()->voice_consent);

        $this->actingAs($this->user)->get(route('voice-notes.stream', $note))
            ->assertOk()
            ->assertHeader('Content-Type', 'audio/webm')
            ->assertHeader('Accept-Ranges', 'bytes')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($this->user)->get(route('voice-notes.stream', $note), ['Range' => 'bytes=0-9'])
            ->assertStatus(206)->assertHeader('Content-Length', '10');

        $this->actingAs($this->user)->get(route('exhibitor.leads.show', $lead))->assertOk()->assertSee(route('voice-notes.stream', $note), false);
    }

    public function test_other_exhibitor_cannot_stream_or_delete_or_attach(): void
    {
        $lead = $this->lead();
        $note = VoiceNote::query()->create(['lead_id' => $lead->id, 'uploaded_by' => $this->user->id, 'path' => 'voice-notes/x.webm', 'mime_type' => 'video/webm', 'size_bytes' => 10, 'duration_seconds' => 3]);
        Storage::disk('local')->put('voice-notes/x.webm', 'x');

        $other = User::factory()->exhibitor(Exhibitor::factory()->create(['can_delete_voice_notes' => true]))->create();
        $this->actingAs($other)->get(route('voice-notes.stream', $note))->assertNotFound();
        $this->actingAs($other)->withSession(['auth.password_confirmed_at' => time()])->delete(route('voice-notes.destroy', $note))->assertNotFound();
        $this->actingAs($other)->postJson(route('voice-notes.store', $lead), ['voice_note' => $this->wav(), 'duration' => 2, 'voice_consent' => 1])->assertNotFound();
        $this->assertNotSoftDeleted($note);
    }

    public function test_delete_permission(): void
    {
        $lead = $this->lead();
        $note = VoiceNote::query()->create(['lead_id' => $lead->id, 'uploaded_by' => $this->user->id, 'path' => 'voice-notes/y.webm', 'mime_type' => 'video/webm', 'size_bytes' => 10, 'duration_seconds' => 3]);

        $this->actingAs($this->user)->withSession(['auth.password_confirmed_at' => time()])->delete(route('voice-notes.destroy', $note))->assertForbidden();

        $this->exhibitor->update(['can_delete_voice_notes' => true]);
        $this->actingAs($this->user->fresh())->withSession(['auth.password_confirmed_at' => time()])->delete(route('voice-notes.destroy', $note))->assertRedirect();
        $this->assertSoftDeleted($note);
        $this->assertDatabaseHas('activity_logs', ['action' => 'voice_note.deleted']);

        $note2 = VoiceNote::query()->create(['lead_id' => $lead->id, 'path' => 'voice-notes/z.webm', 'mime_type' => 'video/webm', 'size_bytes' => 10, 'duration_seconds' => 3]);
        $admin = User::factory()->create();
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])->delete(route('voice-notes.destroy', $note2))->assertRedirect();
        $this->assertSoftDeleted($note2);
    }
}
