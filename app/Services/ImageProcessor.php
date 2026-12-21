<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;

/**
 * Re-encodes uploaded images: fixes EXIF orientation, resizes, strips metadata,
 * and stores them on the private disk with a random UUID filename.
 */
class ImageProcessor
{
    private ImageManager $manager;

    public function __construct()
    {
        $this->manager = ImageManager::gd(autoOrientation: true);
    }

    public function store(UploadedFile|string $file, string $directory, int $maxDimension = 1600, string $format = 'jpg', string $disk = 'local'): string
    {
        $image = $this->manager->read($file instanceof UploadedFile ? $file->getRealPath() : $file);
        $image->scaleDown($maxDimension, $maxDimension);

        $encoded = $format === 'png' ? $image->toPng() : $image->toJpeg(85);
        $path = trim($directory, '/').'/'.Str::uuid().'.'.$format;

        Storage::disk($disk)->put($path, (string) $encoded);

        return $path;
    }

    /** Validation rules for an uploaded image (raster only, never SVG). */
    public static function rules(int $maxKb = 5120): array
    {
        return ['image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'extensions:jpg,jpeg,png,webp', 'max:'.$maxKb];
    }
}
