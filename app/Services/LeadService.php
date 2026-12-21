<?php

namespace App\Services;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Events\LeadRegistered;
use App\Models\Event;
use App\Models\Lead;
use App\Models\Participation;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LeadService
{
    public function __construct(private VoiceNoteService $voiceNotes) {}

    /**
     * Save a new lead (and its voice notes) in one transaction. The WhatsApp
     * thank-you is triggered by LeadRegistered after commit.
     *
     * @param  array<string, mixed>  $data  validated visitor/enquiry fields
     * @param  array{path: string, raw_text: ?string}|null  $card  processed card image from the OCR step
     * @param  list<array{file: UploadedFile, duration: int}>  $voice
     */
    public function create(array $data, Participation $participation, User $by, ?array $card = null, array $voice = [], ?Lead $duplicateOf = null): Lead
    {
        $lead = DB::transaction(function () use ($data, $participation, $by, $card, $voice, $duplicateOf) {
            $lead = Lead::query()->withoutGlobalScopes()->create([
                ...$this->visitorFields($data),
                'reference_no' => $this->nextReference($participation->event_id),
                'participation_id' => $participation->id,
                'event_id' => $participation->event_id,
                'exhibitor_id' => $participation->exhibitor_id,
                'created_by' => $by->id,
                'lead_status' => $data['lead_status'] ?? LeadStatus::New->value,
                'source' => $card ? LeadSource::VcardScan : LeadSource::Manual,
                'card_image_path' => $card['path'] ?? null,
                'ocr_raw_text' => $card['raw_text'] ?? null,
                'duplicate_of_id' => $duplicateOf?->id,
                'voice_consent' => (bool) ($data['voice_consent'] ?? false),
            ]);

            foreach ($voice as $note) {
                $this->voiceNotes->store($lead, $note['file'], $note['duration'], $by);
            }

            return $lead;
        });

        activity()->log('lead.created', $lead, ['reference_no' => $lead->reference_no, 'source' => $lead->source->value], $by);
        LeadRegistered::dispatch($lead);

        return $lead;
    }

    /** @param  array<string, mixed>  $data */
    public function update(Lead $lead, array $data, User $by): Lead
    {
        $lead->fill($this->visitorFields($data));
        if (isset($data['lead_status'])) {
            $lead->lead_status = $data['lead_status'];
        }
        $changed = array_keys($lead->getDirty());
        $lead->save();

        if ($changed) {
            activity()->log('lead.updated', $lead, ['changed' => $changed], $by);
        }

        return $lead;
    }

    /**
     * Thread-safe running number per event: EXP-{CODE}-000123.
     * Must be called inside a transaction (the event row is locked).
     */
    public function nextReference(int $eventId): string
    {
        $event = Event::query()->withTrashed()->whereKey($eventId)->lockForUpdate()->firstOrFail();
        $next = $event->lead_sequence + 1;
        Event::query()->withTrashed()->whereKey($eventId)->update(['lead_sequence' => $next]);

        return sprintf('EXP-%s-%06d', $event->code, $next);
    }

    /**
     * Duplicate detection for one exhibitor: an existing lead with the same mobile
     * (and/or email, per settings) at the same event, plus earlier leads of the same
     * visitor at this exhibitor's stalls in other events.
     *
     * @return array{same_event: ?Lead, other_events: Collection<int, Lead>}
     */
    public function findDuplicates(int $exhibitorId, int $eventId, ?string $mobile, ?string $email = null, ?int $ignoreId = null): array
    {
        $fields = (array) settings('duplicate.match_fields', ['mobile']);
        $mobile = Phone::normalize($mobile);
        $email = filled($email) ? mb_strtolower(trim($email)) : null;

        $criteria = array_filter([
            'mobile' => in_array('mobile', $fields, true) ? $mobile : null,
            'email' => in_array('email', $fields, true) ? $email : null,
        ]);

        if ($criteria === []) {
            return ['same_event' => null, 'other_events' => collect()];
        }

        $base = Lead::query()->withoutGlobalScopes()->whereNull('deleted_at')
            ->where('exhibitor_id', $exhibitorId)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where(function ($q) use ($criteria) {
                foreach ($criteria as $column => $value) {
                    $q->orWhere($column, $value);
                }
            });

        return [
            'same_event' => (clone $base)->where('event_id', $eventId)->oldest('id')->first(),
            'other_events' => (clone $base)->where('event_id', '!=', $eventId)->with('event:id,name,code')->latest('id')->limit(5)->get(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function visitorFields(array $data): array
    {
        $fields = [
            'name', 'mobile', 'email', 'company_name', 'designation', 'website', 'address', 'city',
            'enquiry_category_id', 'product_interest', 'enquiry_details', 'remarks', 'follow_up_date',
        ];
        $out = array_intersect_key($data, array_flip($fields));

        if (array_key_exists('mobile', $out)) {
            $out['mobile'] = Phone::normalize($out['mobile']);
        }
        if (array_key_exists('email', $out)) {
            $out['email'] = filled($out['email']) ? mb_strtolower(trim($out['email'])) : null;
        }
        foreach ($out as $k => $v) {
            if (is_string($v)) {
                $out[$k] = trim($v) === '' ? null : trim($v);
            }
        }

        return $out;
    }
}
