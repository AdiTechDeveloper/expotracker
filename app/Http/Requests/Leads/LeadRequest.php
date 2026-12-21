<?php

namespace App\Http\Requests\Leads;

use App\Enums\LeadStatus;
use App\Models\Participation;
use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for creating (with participation) and editing a lead.
 * The exhibitor is never taken from the request: the participation is looked up
 * within the logged-in exhibitor's own stalls.
 */
class LeadRequest extends FormRequest
{
    private ?Participation $participation = null;

    public function authorize(): bool
    {
        if ($lead = $this->route('lead')) {
            return $this->user()->can('update', $lead);
        }

        $participation = $this->participation();

        return $participation !== null && $this->user()->can('createLead', $participation);
    }

    public function participation(): ?Participation
    {
        if ($this->participation === null && $this->filled('participation_id')) {
            $query = Participation::query()->with(['event', 'exhibitor']);
            if (! $this->user()->isSuperAdmin()) {
                $query->where('exhibitor_id', $this->user()->exhibitor_id ?? 0);
            }
            $this->participation = $query->find((int) $this->input('participation_id'));
        }

        return $this->participation;
    }

    protected function prepareForValidation(): void
    {
        $website = trim((string) $this->input('website'));
        if ($website !== '' && ! preg_match('#^https?://#i', $website)) {
            $this->merge(['website' => 'https://'.$website]);
        }
    }

    public function rules(): array
    {
        $creating = $this->route('lead') === null;
        $maxSeconds = (int) settings('voice.max_seconds');
        $maxKb = (int) settings('voice.max_kb');

        return [
            'participation_id' => [$creating ? 'required' : 'prohibited', 'integer'],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'mobile' => ['required', 'string', 'max:20', new PhoneNumber],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'company_name' => ['required', 'string', 'max:150'],
            'designation' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url:http,https', 'max:200'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:80'],
            'enquiry_category_id' => ['nullable', 'integer', Rule::exists('enquiry_categories', 'id')->where('is_active', true)],
            'product_interest' => ['nullable', 'string', 'max:2000'],
            'enquiry_details' => ['nullable', 'string', 'max:5000'],
            'remarks' => ['nullable', 'string', 'max:5000'],
            'follow_up_date' => ['nullable', 'date'],
            'lead_status' => ['nullable', Rule::enum(LeadStatus::class)],
            'card_token' => ['nullable', 'string', 'uuid'],
            'save_anyway' => ['nullable', 'boolean'],
            'voice_consent' => ['nullable', 'boolean'],
            'voice_notes' => ['nullable', 'array', 'max:5'],
            'voice_notes.*' => ['file', 'max:'.$maxKb,
                'mimetypes:audio/webm,video/webm,audio/ogg,application/ogg,audio/mp4,video/mp4,audio/x-m4a,audio/m4a,audio/aac,audio/mpeg,audio/wav,audio/x-wav,audio/vnd.wave',
                'extensions:webm,ogg,oga,mp4,m4a,aac,mp3,mpeg,wav'],
            'voice_durations' => ['nullable', 'array'],
            'voice_durations.*' => ['integer', 'min:0', 'max:'.$maxSeconds],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Visitor name is required.',
            'mobile.required' => 'Mobile number is required.',
            'company_name.required' => 'Company name is required.',
            'voice_notes.*.max' => 'A voice note is larger than the allowed size.',
            'voice_notes.*.mimetypes' => 'Voice notes must be audio recordings (webm, ogg, m4a, mp3 or wav).',
            'voice_durations.*.max' => 'A voice note is longer than the allowed duration.',
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($this->filled('voice_notes') && ! $this->boolean('voice_consent')) {
                $validator->errors()->add('voice_consent', 'Tick "Visitor consent taken" before attaching voice notes.');
            }
        }];
    }
}
