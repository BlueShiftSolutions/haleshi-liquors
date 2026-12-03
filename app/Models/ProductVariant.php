<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class ProductVariant extends Model
{
    protected $fillable = ['volume_ml', 'price_npr', 'in_stock'];

    protected function casts(): array
    {
        return ['price_npr' => 'decimal:2', 'in_stock' => 'boolean'];
    }

    protected function priceNpr(): Attribute
    {
        return Attribute::make(set: function (mixed $value): string {
            if ((! is_string($value) && ! is_int($value))
                || ! preg_match('/\A(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?\z/', (string) $value)) {
                throw ValidationException::withMessages(['price_npr' => 'Enter a price from 0 to 99,999,999.99 NPR using up to two decimal places.']);
            }

            return (string) $value;
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
