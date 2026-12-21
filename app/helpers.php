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

if (! function_exists('lead_route')) {
    /**
     * Route to a lead page for the current user's area: admin.leads.* or exhibitor.leads.*.
     *
     * @param  array<string, mixed>|mixed  $parameters
     */
    function lead_route(string $action, mixed $parameters = []): string
    {
        $prefix = auth()->user()?->isSuperAdmin() ? 'admin' : 'exhibitor';

        return route("{$prefix}.leads.{$action}", $parameters);
    }
}
