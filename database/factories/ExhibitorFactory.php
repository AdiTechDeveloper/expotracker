<?php

namespace Database\Factories;

use App\Enums\WhatsAppMode;
use App\Models\Exhibitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Exhibitor> */
class ExhibitorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_name' => fake()->company().' '.fake()->randomElement(['Pvt Ltd', 'Industries', 'Enterprises', 'Solutions LLP']),
            'contact_person' => fake()->name(),
            'designation' => fake()->randomElement(['Director', 'Sales Manager', 'Proprietor', 'CEO']),
            'mobile' => '+9198'.fake()->unique()->numerify('########'),
            'email' => fake()->unique()->companyEmail(),
            'website' => 'https://'.fake()->domainName(),
            'address' => fake()->streetAddress(),
            'city' => fake()->randomElement(['Ahmedabad', 'Mumbai', 'Pune', 'Delhi', 'Surat']),
            'state' => fake()->randomElement(['Gujarat', 'Maharashtra', 'Delhi']),
            'pincode' => (string) fake()->numberBetween(110001, 400099),
            'products_services' => fake()->sentence(10),
            'is_active' => true,
            'can_export' => true,
            'can_delete_voice_notes' => false,
            'whatsapp_mode' => WhatsAppMode::Default,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
