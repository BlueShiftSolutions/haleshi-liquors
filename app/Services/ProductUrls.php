<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductUrls
{
    public function choose(Product $product, string $name, ?string $explicit): string
    {
        if ($explicit === null && $product->exists) {
            return $product->slug;
        }

        if ($explicit !== null) {
            if ($explicit !== $product->slug && (str_starts_with($explicit, 'demo-') || ! $this->available($explicit))) {
                throw ValidationException::withMessages(['slug' => 'This URL is already reserved or unavailable. Choose another slug.']);
            }

            return $explicit;
        }

        $base = Str::slug($name) ?: 'product';
        if (str_starts_with($base, 'demo-')) {
            $base = 'product-'.$base;
        }
        $candidate = rtrim(substr($base, 0, 180), '-');

        for ($number = 2; ! $this->available($candidate); $number++) {
            $suffix = '-'.$number;
            $candidate = rtrim(substr($base, 0, 180 - strlen($suffix)), '-').$suffix;
        }

        return $candidate;
    }

    public function remember(Product $product): void
    {
        $public = $product->published_at !== null && ! $product->published_at->isFuture()
            && ($product->archived_at === null || $product->published_at->lt($product->archived_at));
        $entry = DB::table('product_urls')->where('slug', $product->slug);
        $owner = (clone $entry)->first();

        if ($owner === null) {
            DB::table('product_urls')->insert(['slug' => $product->slug, 'product_id' => $product->id, 'was_public' => $public]);
        } elseif ((int) $owner->product_id !== $product->id) {
            throw ValidationException::withMessages(['slug' => 'This URL is reserved for another product.']);
        } elseif ($public && ! $owner->was_public) {
            $entry->update(['was_public' => true]);
        }
    }

    public function releaseDraftUrl(Product $product, string $former): void
    {
        DB::table('product_urls')->where('slug', $former)->where('product_id', $product->id)->where('was_public', false)->delete();
    }

    private function available(string $slug): bool
    {
        return ! DB::table('product_urls')->where('slug', $slug)->exists()
            && ! Product::query()->where('slug', $slug)->exists();
    }
}
