<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Exhibitor;
use App\Models\Participation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Participation> */
class ParticipationFactory extends Factory
{
    protected $model = Participation::class;

    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'exhibitor_id' => Exhibitor::factory(),
            'stall_number' => fake()->unique()->bothify('?-###'),
            'hall' => 'Hall '.fake()->numberBetween(1, 8),
            'is_active' => true,
        ];
    }
}
