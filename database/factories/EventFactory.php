<?php

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Event> */
class EventFactory extends Factory
{
    public function definition(): array
    {
        $start = today()->subDay();

        return [
            'name' => fake()->randomElement(['Build India', 'Pharma Tech', 'AgriExpo', 'Plastindia', 'Auto Show']).' '.fake()->year(),
            'code' => Str::upper(Str::random(3)).fake()->unique()->numberBetween(10, 9999),
            'venue' => fake()->randomElement(['Helipad Exhibition Centre', 'Bombay Exhibition Centre', 'Pragati Maidan']),
            'city' => fake()->randomElement(['Gandhinagar', 'Mumbai', 'New Delhi']),
            'start_date' => $start,
            'end_date' => $start->copy()->addDays(3),
            'description' => fake()->sentence(),
            'status' => EventStatus::Active,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => EventStatus::Draft]);
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => EventStatus::Completed]);
    }
}
