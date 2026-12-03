<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['category_id', 'slug', 'name', 'brand', 'description', 'is_featured', 'published_at', 'archived_at'];

    protected $hidden = ['creation_key'];

    protected function casts(): array
    {
        return ['is_preview' => 'boolean', 'is_featured' => 'boolean', 'release_approved_at' => 'immutable_datetime', 'published_at' => 'immutable_datetime', 'archived_at' => 'immutable_datetime'];
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNull('archived_at')->where('published_at', '<=', now())
            ->when(app()->isProduction(), fn (Builder $visible) => $visible->whereNotNull('release_approved_at')->where('is_preview', false)->where('slug', 'not like', 'demo-%'));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }
}
