<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AboutPageImages
{
    public function __construct(private ProductImageUpload $encoder) {}

    public function store(UploadedFile $file): array
    {
        [$bytes, $width, $height] = $this->encoder->encode($file);
        $key = (string) Str::uuid();

        if (! Storage::disk('local')->put(self::path($key), $bytes)) {
            throw ValidationException::withMessages(['sections' => 'The section image could not be saved. Please try again.']);
        }

        return compact('key', 'width', 'height');
    }

    public function response(array $content, string $key, bool $preview = false): StreamedResponse
    {
        $sections = $content['sections'];
        $allowed = collect($sections)->contains(fn (array $section) => ($preview || $section['enabled']) && ($section['photo']['key'] ?? null) === $key);
        $allowed = $allowed || in_array($key, array_column($content['gallery'] ?? [], 'key'), true);
        $path = self::path($key);
        $disk = Storage::disk('local');

        abort_unless($allowed && $disk->exists($path), 404);

        return $disk->response($path, null, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store']);
    }

    public function discard(string $key): void
    {
        $this->encoder->discard(self::path($key));
    }

    public static function available(string $key): bool
    {
        return Str::isUuid($key) && Storage::disk('local')->exists(self::path($key));
    }

    private static function path(string $key): string
    {
        return "about-sections/{$key}.webp";
    }
}
