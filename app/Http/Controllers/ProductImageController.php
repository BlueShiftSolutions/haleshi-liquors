<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductImageUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function show(string $key): StreamedResponse
    {
        $image = ProductImage::query()
            ->where('object_key', $key)
            ->whereHas('product', fn ($query) => $query->published())
            ->firstOrFail();

        $disk = Storage::disk('local');
        $path = ProductImageUpload::path($image->object_key);
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
