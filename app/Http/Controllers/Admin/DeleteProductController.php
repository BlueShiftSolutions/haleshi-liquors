<?php

namespace App\Http\Controllers\Admin;

use App\Models\Product;
use App\Models\SideSlide;
use App\Services\ProductImageUpload;
use App\Services\ProductUrls;
use App\Services\SideSlidePhotos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class DeleteProductController
{
    public function __invoke(Request $request, Product $product, ProductUrls $urls, ProductImageUpload $images, SideSlidePhotos $photos): RedirectResponse
    {
        $name = $request->validate(['confirmation_name' => 'required|string|max:160'])['confirmation_name'];
        $actor = $request->user()->getAuthIdentifier();
        DB::transaction(function () use ($product, $name, $actor, $urls, $images, $photos): void {
            $locked = Product::lockForUpdate()->findOrFail($product->id);
            if ($locked->name !== $name) {
                throw ValidationException::withMessages(['confirmation_name' => 'Type the current product name exactly to confirm deletion.']);
            }

            $urls->remember($locked);
            $imageKeys = $locked->images()->pluck('object_key');
            $slideKeys = SideSlide::where('product_id', $locked->id)->lockForUpdate()->pluck('object_key');
            $locked->delete();

            DB::afterCommit(function () use ($product, $actor, $imageKeys, $slideKeys, $images, $photos): void {
                foreach ($imageKeys as $key) {
                    $images->discardUnreferenced($key);
                }
                foreach ($slideKeys as $key) {
                    $photos->discardUnreferenced($key);
                }
                rescue(fn () => Log::channel('catalogue_audit')->notice('Catalogue product deleted', [
                    'product_id' => $product->id,
                    'administrator_id' => $actor,
                ]));
            });
        }, 3);

        return to_route('admin.products.index')->with('status', 'Product permanently deleted.');
    }
}
