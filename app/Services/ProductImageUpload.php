<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ProductImageUpload
{
    public const CARD_MAX_EDGE = 640;

    public static function path(string $key): string
    {
        abort_unless(Str::isUuid($key), 404);

        return "product-images/{$key}.webp";
    }

    public function store(Product $product, UploadedFile $file, string $alt, ?int $replace = null): ProductImage
    {
        [$bytes, $width, $height] = $this->encode($file);
        $key = (string) Str::uuid();
        $path = self::path($key);
        $disk = Storage::disk('local');

        try {
            [$image, $previous] = DB::transaction(function () use ($product, $disk, $path, $key, $alt, $width, $height, $bytes, $replace): array {
                $locked = Product::query()->lockForUpdate()->findOrFail($product->getKey());
                $images = $locked->images()->reorder();
                $record = $replace !== null ? (clone $images)->findOrFail($replace) : null;
                if ($record === null && (clone $images)->count() >= 12) {
                    throw ValidationException::withMessages(['image' => 'A product can hold up to 12 images.']);
                }

                $lastPosition = $images->max('sort_order');
                $previous = $record?->object_key;
                $disk->put($path, $bytes);
                $values = [
                    'object_key' => $key,
                    'alt_text' => $alt,
                    'width' => $width,
                    'height' => $height,
                ];
                if ($record) {
                    $record->update($values);
                } else {
                    $record = $locked->images()->create($values + ['sort_order' => $lastPosition === null ? 0 : $lastPosition + 1]);
                }
                $locked->touch();

                return [$record, $previous];
            });
        } catch (Throwable $exception) {
            $this->discardUnreferenced($key);
            throw $exception;
        }
        if ($previous !== null) {
            $this->discard(self::path($previous));
        }

        return $image;
    }

    public function discardUnreferenced(string $key): void
    {
        try {
            // A failed commit acknowledgement does not prove that MariaDB rolled back.
            if (! ProductImage::query()->where('object_key', $key)->exists()) {
                $this->discard(self::path($key));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function discard(string $path): void
    {
        try {
            Storage::disk('local')->delete($path);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function encode(UploadedFile $file): array
    {
        $input = $file->get();
        $size = @getimagesizefromstring($input);

        if ($size === false || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $size[0] < 1 || $size[1] < 1 || $size[0] > 4096 || $size[1] > 4096
            || $size[0] * $size[1] > 4_000_000) {
            throw ValidationException::withMessages(['image' => 'Use a JPEG, PNG or WebP image with at most 4 megapixels and 4096 pixels on either side.']);
        }

        $source = @imagecreatefromstring($input);
        if ($source === false) {
            throw ValidationException::withMessages(['image' => 'The image could not be decoded.']);
        }

        return $this->resize($source, 1600);
    }

    public function responsiveWebp(string $original, int $width): string
    {
        $source = @imagecreatefromstring($original);
        if (! $source) {
            return $original;
        }

        // Uploaded artwork may already be smaller than the requested width.
        $scale = min(1, $width / imagesx($source));
        $edge = (int) round(max(imagesx($source), imagesy($source)) * $scale);
        $bytes = $this->resize($source, max(1, $edge))[0];

        return strlen($bytes) < strlen($original) ? $bytes : $original;
    }

    public function cardImage(string $original): string
    {
        $source = @imagecreatefromstring($original);

        return $source === false ? $original : $this->resize($source, self::CARD_MAX_EDGE)[0];
    }

    private function resize(GdImage $source, int $maxEdge): array
    {
        $originalWidth = imagesx($source);
        $originalHeight = imagesy($source);
        $scale = min(1, $maxEdge / max($originalWidth, $originalHeight));
        $width = max(1, (int) round($originalWidth * $scale));
        $height = max(1, (int) round($originalHeight * $scale));
        $target = imagecreatetruecolor($width, $height);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, $originalWidth, $originalHeight);

        ob_start();
        try {
            $encoded = imagewebp($target, null, 82);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        if (! $encoded || ! is_string($bytes) || $bytes === '') {
            throw new RuntimeException('The image could not be encoded as WebP.');
        }

        return [$bytes, $width, $height];
    }
}
