<?php

use App\Services\ActivityLogger;
use App\Services\SettingsService;

if (! function_exists('settings')) {
    /** Read an app setting (settings table, falling back to config defaults). */
    function settings(?string $key = null, mixed $default = null): mixed
    {
        $service = app(SettingsService::class);

        return $key === null ? $service : $service->get($key, $default);
    }
}

if (! function_exists('activity')) {
    function activity(): ActivityLogger
    {
        return app(ActivityLogger::class);
    }
}
