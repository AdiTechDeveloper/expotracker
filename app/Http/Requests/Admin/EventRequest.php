<?php

namespace App\Http\Requests\Admin;

use App\Enums\EventStatus;
use App\Services\ImageProcessor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event ? $this->user()->can('update', $event) : $this->user()->can('create', \App\Models\Event::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
    }

    public function rules(): array
    {
        $event = $this->route('event');

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/', Rule::unique('events', 'code')->ignore($event?->id)],
            'venue' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:80'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(EventStatus::class)],
            'logo' => ['nullable', ...ImageProcessor::rules(2048)],
            'banner' => ['nullable', ...ImageProcessor::rules(5120)],
        ];
    }

    public function messages(): array
    {
        return ['code.regex' => 'Use only letters, numbers and dashes for the short code.'];
    }
}
