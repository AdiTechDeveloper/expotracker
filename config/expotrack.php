<?php

/*
| ExpoTrack application configuration.
| Values here are the *defaults*. Anything that an admin can change at runtime
| (OCR driver, voice-note limits, duplicate rules, WhatsApp switch, ...) is stored
| in the `settings` table and read through App\Services\SettingsService.
*/

$legacyWhatsAppDriver = env('WHATSAPP_DRIVER', 'log');

return [

    'brand' => env('APP_NAME', 'ExpoTrack'),
    'tagline' => 'Track | Engage | Convert',

    // Default region for phone numbers without a country code.
    'default_region' => env('DEFAULT_PHONE_REGION', 'IN'),

    // Local only: `db:seed` also creates demo events, exhibitors and leads.
    'seed_demo' => (bool) env('SEED_DEMO_DATA', false),

    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
        'username' => env('SUPER_ADMIN_USERNAME', 'superadmin'),
        'email' => env('SUPER_ADMIN_EMAIL'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    'security' => [
        // Optional by default: each super admin can turn TOTP 2FA on or off on the
        // Security page. Set REQUIRE_ADMIN_2FA=true to make it mandatory.
        'require_admin_2fa' => (bool) env('REQUIRE_ADMIN_2FA', false),
        // Log out after this many minutes without any request.
        'idle_timeout_minutes' => (int) env('SESSION_IDLE_TIMEOUT', 30),
        // Progressive lockout (minutes) applied after every 5 failed logins.
        'lockout_steps' => [1, 5, 15, 60],
        'lockout_threshold' => 5,
    ],

    'ocr' => [
        'driver' => env('OCR_DRIVER', 'gemini'), // gemini | google_vision | tesseract | null
        'max_image_kb' => (int) env('CARD_IMAGE_MAX_KB', 10240),
        'max_dimension' => 1600,
        'gemini' => [
            'key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        ],
        'google_vision' => [
            'key' => env('GOOGLE_VISION_API_KEY'),
        ],
        'tesseract' => [
            'path' => env('TESSERACT_PATH', 'tesseract'),
        ],
    ],

    'voice' => [
        'max_seconds' => (int) env('VOICE_NOTE_MAX_SECONDS', 300),
        'max_kb' => (int) env('VOICE_NOTE_MAX_KB', 10240),
    ],

    'exports' => [
        // Exports with more rows than this are generated on the queue.
        'queue_threshold' => (int) env('EXPORT_QUEUE_THRESHOLD', 2000),
    ],

    'whatsapp' => [
        'enabled' => (bool) env('WHATSAPP_ENABLED', true),

        // The default account, seeded into `whatsapp_accounts`.
        // Keeps the env keys of the original lead form (WHATSAPP_DRIVER, WHATSAPP_TOKEN,
        // WHATSAPP_API_URL, WHATSAPP_PHONE_ID, WHATSAPP_TEMPLATE, ...).
        'default' => [
            'provider' => env('WHATSAPP_PROVIDER') ?: match ($legacyWhatsAppDriver) {
                'cloud', 'meta_cloud' => 'meta_cloud',
                'mart2meta' => 'mart2meta',
                default => 'log',
            },
            'api_base_url' => env('WHATSAPP_API_URL', env('WHATSAPP_API_BASE_URL', 'https://graph.facebook.com')),
            'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
            'phone_number_id' => env('WHATSAPP_PHONE_ID', env('WHATSAPP_PHONE_NUMBER_ID')),
            'business_account_id' => env('WHATSAPP_BUSINESS_ACCOUNT_ID'),
            'access_token' => env('WHATSAPP_TOKEN', env('WHATSAPP_ACCESS_TOKEN')),
            'app_secret' => env('WHATSAPP_APP_SECRET'),
            'webhook_verify_token' => env('WHATSAPP_WEBHOOK_VERIFY_TOKEN'),
            'template' => env('WHATSAPP_TEMPLATE', env('WHATSAPP_DEFAULT_TEMPLATE', 'stall_thank_you')),
            'template_lang' => env('WHATSAPP_TEMPLATE_LANG', env('WHATSAPP_DEFAULT_TEMPLATE_LANG', 'en')),
            // Comma list, in placeholder order. name | company | brand (brand = exhibitor company).
            'template_params' => env('WHATSAPP_TEMPLATE_PARAMS', 'name,brand'),
        ],
    ],
];
