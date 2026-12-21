<?php

namespace Database\Factories;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Participation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Lead> */
class LeadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference_no' => 'EXP-TEST-'.Str::upper(Str::random(8)),
            'participation_id' => Participation::factory(),
            'event_id' => fn (array $a) => Participation::query()->find($a['participation_id'])->event_id,
            'exhibitor_id' => fn (array $a) => Participation::query()->find($a['participation_id'])->exhibitor_id,
            'name' => fake()->name(),
            'mobile' => '+9197'.fake()->unique()->numerify('########'),
            'email' => fake()->optional()->safeEmail(),
            'company_name' => fake()->company(),
            'designation' => fake()->optional()->jobTitle(),
            'city' => fake()->city(),
            'product_interest' => fake()->optional()->sentence(),
            'enquiry_details' => fake()->optional()->paragraph(),
            'lead_status' => LeadStatus::New,
            'source' => fake()->randomElement(LeadSource::cases()),
            'voice_consent' => false,
        ];
    }

    public function forParticipation(Participation $p): static
    {
        return $this->state(fn () => ['participation_id' => $p->id, 'event_id' => $p->event_id, 'exhibitor_id' => $p->exhibitor_id]);
    }
}
