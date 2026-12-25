<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreSetting extends Model
{
    public $incrementing = false;

    protected $attributes = ['id' => 1, 'business_name' => 'Halesi Liquors'];

    protected $fillable = ['description', 'address', 'phone', 'email', 'maps_place_id', 'maps_embed_url', 'business_name', 'facebook_url', 'instagram_url', 'tiktok_url'];

    protected function casts(): array
    {
        return ['homepage_content' => 'array'];
    }

    public function homepageCopy(): array
    {
        $name = $this->business_name ?: 'Halesi Liquors';

        return ($this->homepage_content ?? []) + [
            'heading' => "Your local\nbottle shop.",
            'description' => "Explore the {$name} catalogue, compare bottle sizes and check availability before you visit.",
            'search_heading' => 'Search the catalogue',
            'search_placeholder' => 'Product or brand',
            'search_button' => 'Search',
            'catalogue_link' => 'Explore the full catalogue',
        ];
    }

    public const MAP_PATTERN = '~\Ahttps://www\.google\.com/maps/embed\?pb=![a-zA-Z0-9!%._:+-]+\z~';

    public function mapUrl(bool $directions = false): string
    {
        $id = $this->maps_place_id ?: config('store_map.place_id');
        $name = $id === config('store_map.place_id') ? config('store_map.listing_name') : $this->business_name;

        return $directions
            ? 'https://www.google.com/maps/dir/?'.http_build_query(['api' => 1, 'destination' => $name, 'destination_place_id' => $id])
            : 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => $name, 'query_place_id' => $id]);
    }

    public function displayHours(): array
    {
        $ranges = $this->hours->map(fn (StoreHour $hour) => $hour->displayRange());
        if ($ranges->count() === 7 && $this->hours->unique('iso_weekday')->count() === 7 && $ranges->unique()->count() === 1) {
            return ['Every day · '.$ranges->first()];
        }

        return $this->hours->map(fn (StoreHour $hour) => $hour->dayName().' · '.$hour->displayRange())->all();
    }

    public function hours(): HasMany
    {
        return $this->hasMany(StoreHour::class, 'store_id')->orderBy('iso_weekday')->orderBy('opens_at');
    }
}
