<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProductEditor
{
    public function __construct(private ProductUrls $urls, private ProductImageUpload $images) {}

    public function save(Product $product, array $data, int $administratorId): Product
    {
        $creationKey = ! $product->exists && isset($data['creation_token'])
            ? hash('sha256', $administratorId.':'.$data['creation_token'])
            : null;
        $auto = ! $product->exists && ! isset($data['slug']);
        $variants = $data['variants'] ?? [];
        $revision = $data['revision'] ?? $product->lock_version;
        $upload = $data['initial_image'] ?? null;
        $alt = $data['initial_alt_text'] ?? '';
        unset($data['variants'], $data['revision'], $data['creation_token'], $data['initial_image'], $data['initial_alt_text']);

        for ($attempt = 1; ; $attempt++) {
            $stagedKey = null;
            try {
                return DB::transaction(function () use ($product, $data, $variants, $revision, $creationKey, $upload, $alt, &$stagedKey): Product {
                    if ($creationKey && ($existing = $this->findCreation($creationKey))) {
                        return $existing;
                    }
                    // Create a fresh instance on each retry so rolled-back IDs never leak into a new attempt.
                    $locked = $product->exists ? Product::query()->lockForUpdate()->findOrFail($product->id) : new Product;
                    if ($locked->exists && $revision !== null && (int) $revision !== (int) $locked->lock_version) {
                        throw ValidationException::withMessages(['revision' => 'This product changed while you were editing. Reload the saved product before trying again.']);
                    }

                    $former = $locked->slug;
                    $slug = $this->urls->choose($locked, $data['name'], $data['slug'] ?? null);
                    if ($former !== null && $former !== $slug) {
                        $this->urls->remember($locked);
                    }
                    $locked->fill(array_replace($data, ['slug' => $slug]));
                    $locked->forceFill(['lock_version' => (int) $locked->lock_version + 1]);
                    if ($creationKey) {
                        $locked->creation_key = $creationKey;
                    }
                    $locked->save();
                    $this->urls->remember($locked);
                    if ($former !== null && $former !== $slug) {
                        $this->urls->releaseDraftUrl($locked, $former);
                    }

                    foreach ($variants as $variant) {
                        $locked->variants()->updateOrCreate(['volume_ml' => $variant['volume_ml']], [
                            'price_npr' => $variant['price_npr'], 'in_stock' => (bool) ($variant['in_stock'] ?? false),
                        ]);
                    }
                    $locked->variants()->whereNotIn('volume_ml', array_column($variants, 'volume_ml'))->delete();

                    if ($upload !== null) {
                        try {
                            $image = $this->images->store($locked, $upload, $alt);
                        } catch (ValidationException $failure) {
                            throw ValidationException::withMessages([
                                'initial_image' => $failure->errors()['image'] ?? ['The photo could not be processed.'],
                            ]);
                        }
                        $stagedKey = $image->object_key;
                    }

                    return $locked;
                });
            } catch (Throwable $failure) {
                if ($stagedKey !== null) {
                    $this->images->discardUnreferenced($stagedKey);
                }
                if ($failure instanceof UniqueConstraintViolationException) {
                    if ($creationKey && ($existing = $this->findCreation($creationKey))) {
                        return $existing;
                    }
                    if ($auto && $attempt < 5) {
                        continue;
                    }
                    throw ValidationException::withMessages(['slug' => 'Another product saved this URL first. Choose another slug or try again.']);
                }
                if ($attempt < 5 && ($failure instanceof DeadlockException || ($failure instanceof QueryException && in_array($failure->errorInfo[1] ?? null, [1205, 1213], true)))) {
                    continue;
                }
                throw $failure;
            }
        }
    }

    private function findCreation(string $key): ?Product
    {
        return Product::query()->where('creation_key', $key)->first();
    }
}
