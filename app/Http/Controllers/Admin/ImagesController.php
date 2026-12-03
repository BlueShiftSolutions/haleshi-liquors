<?php

namespace App\Http\Controllers\Admin;

use App\Models\Product;
use App\Services\ProductImageUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImagesController
{
    public function preview(Product $product, int $image): StreamedResponse
    {
        $record = $product->images()->findOrFail($image);
        $path = ProductImageUpload::path($record->object_key);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Content-Type' => 'image/webp']);
    }

    public function replace(Request $request, Product $product, int $image, ProductImageUpload $upload): RedirectResponse
    {
        $data = $request->validate([
            'image' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp'],
            'alt_text' => 'required|string|max:240',
        ]);
        $upload->store($product, $data['image'], $data['alt_text'], $image);

        return $this->backToImages($product, 'Image replaced.');
    }

    public function move(Request $request, Product $product, int $image): RedirectResponse
    {
        $direction = $request->validate(['direction' => 'required|in:up,down'])['direction'];
        DB::transaction(function () use ($direction, $product, $image): void {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
            $files = $locked->images()->get()->all();
            $index = array_search($image, array_column($files, 'id'), true);
            abort_if($index === false, 404);
            $neighbor = $files[$index + ($direction === 'up' ? -1 : 1)] ?? null;

            if ($neighbor) {
                $record = $files[$index];
                $original = $record->sort_order;
                $record->update(['sort_order' => end($files)->sort_order + 1]);
                $target = $neighbor->sort_order;
                $neighbor->update(['sort_order' => $original]);
                $record->update(['sort_order' => $target]);
                $locked->touch();
            }
        });

        return $this->backToImages($product, 'Image order saved.');
    }

    public function destroy(Product $product, int $image, ProductImageUpload $upload): RedirectResponse
    {
        $key = DB::transaction(function () use ($product, $image): string {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
            $record = $locked->images()->findOrFail($image);
            $record->delete();
            $locked->touch();

            return $record->object_key;
        });
        $upload->discard(ProductImageUpload::path($key));

        return $this->backToImages($product, 'Image removed.');
    }

    private function backToImages(Product $product, string $message): RedirectResponse
    {
        return redirect(route('admin.products.edit', $product).'#images')->with('status', $message);
    }
}
