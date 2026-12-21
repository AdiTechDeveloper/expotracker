<?php

namespace Database\Factories;

use App\Models\EnquiryCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EnquiryCategory> */
class EnquiryCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 50),
        ];
    }
}
