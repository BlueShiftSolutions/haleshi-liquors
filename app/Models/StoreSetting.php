<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreSetting extends Model
{
    public $incrementing = false;

    protected $attributes = ['id' => 1, 'business_name' => 'Haleshi Liquors'];

    protected $fillable = ['description', 'address', 'phone', 'email', 'maps_place_id', 'business_name', 'facebook_url', 'instagram_url', 'tiktok_url'];

    protected function casts(): array
    {
        return ['homepage_content' => 'array'];
    }

    public function homepageCopy(): array
    {
        $name = $this->business_name ?: 'Haleshi Liquors';

        return ($this->homepage_content ?? []) + [
            'heading' => "Your local\nbottle shop.",
            'description' => "Explore the {$name} catalogue, compare bottle sizes and check availability before you visit.",
            'search_heading' => 'Search the catalogue',
            'search_placeholder' => 'Product or brand',
            'search_button' => 'Search',
            'catalogue_link' => 'Explore the full catalogue',
        ];
    }

    public function hours(): HasMany
    {
        return $this->hasMany(StoreHour::class, 'store_id')->orderBy('iso_weekday')->orderBy('opens_at');
    }
}
