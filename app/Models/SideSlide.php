<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SideSlide extends Model
{
    public $timestamps = false;

    protected $fillable = ['side', 'product_id', 'object_key', 'position', 'enabled'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    #[Scope]
    protected function eligible(Builder $query): void
    {
        $query->where('enabled', true)
            ->whereIn('side', fn ($query) => $query->select('side')->from('side_slideshows')->where('enabled', true))
            ->whereHas('product', fn ($query) => $query->published());
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
