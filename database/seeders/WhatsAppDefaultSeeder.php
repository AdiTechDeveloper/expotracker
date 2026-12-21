<?php

namespace Database\Seeders;

use App\Enums\WhatsAppProviderType;
use App\Models\WhatsAppAccount;
use Illuminate\Database\Seeder;

/**
 * Creates the default WhatsApp account + template from config/expotrack.php (the
 * original WHATSAPP_* env keys). Runs once: if a default account already exists it is
 * left untouched, so changes made in the admin panel are never overwritten.
 */
class WhatsAppDefaultSeeder extends Seeder
{
    private const FIELD_ALIASES = [
        'name' => 'lead.name',
        'company' => 'lead.company_name',
        'brand' => 'exhibitor.company_name',
        'exhibitor' => 'exhibitor.company_name',
        'event' => 'event.name',
        'stall' => 'participation.stall_number',
    ];

    public function run(): void
    {
        if (WhatsAppAccount::default()) {
            $this->command?->info('Default WhatsApp account already exists: skipped.');

            return;
        }

        $c = config('expotrack.whatsapp.default');
        $provider = WhatsAppProviderType::tryFrom((string) $c['provider']) ?? WhatsAppProviderType::Log;
        $complete = $provider === WhatsAppProviderType::Log || (filled($c['access_token']) && filled($c['phone_number_id']));

        $account = WhatsAppAccount::query()->create([
            'name' => 'Default ('.$provider->label().')',
            'provider' => $provider,
            'api_base_url' => $provider === WhatsAppProviderType::Mart2Meta && str_contains((string) $c['api_base_url'], 'graph.facebook.com') ? null : $c['api_base_url'],
            'api_version' => $c['api_version'],
            'phone_number_id' => $c['phone_number_id'],
            'business_account_id' => $c['business_account_id'],
            'access_token' => $c['access_token'] ?: null,
            'app_secret' => $c['app_secret'] ?: null,
            'webhook_verify_token' => $c['webhook_verify_token'] ?: null,
            'is_default' => true,
            'is_active' => $complete,
        ]);

        $map = [];
        foreach (array_values(array_filter(array_map('trim', explode(',', (string) $c['template_params'])))) as $i => $param) {
            $map[(string) ($i + 1)] = self::FIELD_ALIASES[strtolower($param)] ?? 'lead.name';
        }

        $account->templates()->create([
            'name' => $c['template'] ?: 'stall_thank_you',
            'language' => $c['template_lang'] ?: 'en',
            'body_preview' => "Hi {{1}}, thank you for visiting {{2}} at the exhibition! It was a pleasure meeting you. Our team will get in touch with you shortly.",
            'variable_map' => $map ?: ['1' => 'lead.name', '2' => 'exhibitor.company_name'],
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->command?->info("Default WhatsApp account created ({$provider->value}".($complete ? '' : ', inactive: credentials missing').').');
    }
}
