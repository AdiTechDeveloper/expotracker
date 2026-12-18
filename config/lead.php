<?php

return [
    'brand'    => env('LEAD_BRAND', 'My Company'),
    'password' => env('LEAD_PASSWORD'), // user: admin

    'gemini' => [
        'key'   => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
    ],

    'whatsapp' => [
        'driver'   => env('WHATSAPP_DRIVER', 'log'), // log, mart2meta, or cloud
        'token'    => env('WHATSAPP_TOKEN'),
        'api_url'  => env('WHATSAPP_API_URL'),
        'phone_id' => env('WHATSAPP_PHONE_ID', env('WHATSAPP_PHONE_NUMBER_ID')),
        'template' => env('WHATSAPP_TEMPLATE', 'stall_thank_you'),
        'language' => env('WHATSAPP_TEMPLATE_LANG', 'en'),
        // Values for template variables {{1}}, {{2}}: name, company, brand
        'params'   => array_values(array_filter(array_map('trim', explode(',', (string) env('WHATSAPP_TEMPLATE_PARAMS', 'name,brand'))))),
    ],
];
