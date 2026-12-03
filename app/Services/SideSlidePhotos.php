<?php

namespace App\Services;

use App\Models\SideSlide;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SideSlidePhotos
{
    public static function path(string $key): string
    {
        abort_unless(Str::isUuid($key), 404);

        return "side-slides/{$key}.webp";
    }

    public function response(string $key): StreamedResponse
    {
        $disk = Storage::disk('local');
        $path = self::path($key);
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store']);
    }

    public function discardUnreferenced(string $key): void
    {
        try {
            if (! SideSlide::where('object_key', $key)->exists()) {
                Storage::disk('local')->delete(self::path($key));
            }
        } catch (Throwable $failure) {
            report($failure);
        }
    }
}
