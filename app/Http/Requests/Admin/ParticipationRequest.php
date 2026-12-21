<?php

namespace App\Http\Requests\Admin;

use App\Models\Participation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ParticipationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $participation = $this->route('participation');

        return $participation
            ? $this->user()->can('update', $participation)
            : $this->user()->can('create', Participation::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['stall_number' => strtoupper(trim((string) $this->input('stall_number')))]);
    }

    public function rules(): array
    {
        /** @var Participation|null $participation */
        $participation = $this->route('participation');
        $eventId = $participation?->event_id ?? $this->input('event_id');

        $rules = [
            'stall_number' => ['required', 'string', 'max:30',
                Rule::unique('participations', 'stall_number')->where('event_id', $eventId)->ignore($participation?->id)],
            'hall' => ['nullable', 'string', 'max:60'],
            'is_active' => ['boolean'],
        ];

        if (! $participation) {
            $rules['event_id'] = ['required', Rule::exists('events', 'id')->whereNull('deleted_at')];
            $rules['exhibitor_id'] = ['required', Rule::exists('exhibitors', 'id')->whereNull('deleted_at'),
                Rule::unique('participations', 'exhibitor_id')->where('event_id', $eventId)];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'stall_number.unique' => 'This stall number is already taken at this event.',
            'exhibitor_id.unique' => 'This exhibitor is already part of this event.',
        ];
    }
}
