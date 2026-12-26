<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductImageUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ProductImageController
{
    public function store(Request $request, Product $product, ProductImageUpload $upload): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'image' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp'],
            'alt_text' => ['required', 'string', 'max:240'],
        ]);

        $image = $upload->store($product, $data['image'], $data['alt_text']);

        if (! $request->expectsJson()) {
            return redirect(route('admin.products.edit', $product).'#images')->with('status', 'Product image added.');
        }

        return response()->json($image->only(['object_key', 'alt_text', 'width', 'height', 'sort_order']), 201);
    }

    public function show(string $key, Request $request, ProductImageUpload $upload): Response
    {
        $image = ProductImage::query()
            ->where('object_key', $key)
            ->whereHas('product', fn ($query) => $query->published())
            ->firstOrFail();

        $disk = Storage::disk('local');
        $path = ProductImageUpload::path($image->object_key);
        abort_unless($disk->exists($path), 404);

        $headers = [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store',
        ];

        if ($request->query('size') === 'card') {
            $headers['Cache-Control'] = 'private, no-cache';
            $response = response('', 200, $headers)->setEtag($key.'-card');
            if ($response->isNotModified($request)) {
                return $response;
            }
            if (max($image->width, $image->height) <= ProductImageUpload::CARD_MAX_EDGE) {
                return $disk->response($path, null, $headers)->setEtag($key.'-card');
            }

            // Upload replacement assigns a new object key. Check publication before reading the cache.
            $bytes = Cache::store('file')->remember("product-card-webp:{$image->object_key}", now()->addDay(),
                fn () => $upload->cardImage($disk->get($path)));

            return $response->setContent($bytes);
        }

        return $disk->response($path, null, $headers);
    }
}
