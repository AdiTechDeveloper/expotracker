<?php

namespace Database\Factories;

use App\Enums\WhatsAppProviderType;
use App\Models\WhatsAppAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WhatsAppAccount> */
class WhatsAppAccountFactory extends Factory
{
    protected $model = WhatsAppAccount::class;

    public function definition(): array
    {
        return [
            'name' => 'Account '.fake()->unique()->word(),
            'provider' => WhatsAppProviderType::MetaCloud,
            'api_base_url' => 'https://graph.facebook.com',
            'api_version' => 'v21.0',
            'phone_number_id' => (string) fake()->numerify('1############'),
            'access_token' => 'test-token-'.fake()->bothify('????####'),
            'app_secret' => 'app-secret-'.fake()->bothify('????####'),
            'webhook_verify_token' => 'verify-'.fake()->bothify('????####'),
            'is_default' => false,
            'is_active' => true,
        ];
    }

    public function default(): static
    {
        return $this->state(['is_default' => true]);
    }

    public function mart2meta(): static
    {
        return $this->state([
            'provider' => WhatsAppProviderType::Mart2Meta,
            'api_base_url' => 'https://mart2meta.example.test/api/UID/contact/send-template',
            'api_version' => null,
        ]);
    }

    public function withTemplate(array $attributes = []): static
    {
        return $this->afterCreating(fn (WhatsAppAccount $account) => $account->templates()->create($attributes + [
            'name' => 'stall_thank_you',
            'language' => 'en',
            'body_preview' => 'Hi {{1}}, thank you for visiting {{2}}.',
            'variable_map' => ['1' => 'lead.name', '2' => 'exhibitor.company_name'],
            'is_default' => true,
            'is_active' => true,
        ]));
    }
}
