<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Exhibitor;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Serves logos/banners from the private disk after an authorization check. */
class MediaController extends Controller
{
    public function exhibitorLogo(Exhibitor $exhibitor): BinaryFileResponse
    {
        $this->authorize('view', $exhibitor);

        return $this->serve($exhibitor->logo_path);
    }

    public function eventImage(Event $event, string $kind): BinaryFileResponse
    {
        $this->authorize('view', $event);

        return $this->serve($kind === 'banner' ? $event->banner_path : $event->logo_path);
    }

    public static function privateFile(?string $path, string $disposition = 'inline', ?string $mime = null): BinaryFileResponse
    {
        abort_if(blank($path) || ! Storage::disk('local')->exists($path), 404);

        $response = response()->file(Storage::disk('local')->path($path), array_filter([
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]));
        $response->setContentDisposition($disposition, basename($path));

        return $response;
    }

    private function serve(?string $path): BinaryFileResponse
    {
        return self::privateFile($path);
    }
}
