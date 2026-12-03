<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreSetting extends Model
{
    public $incrementing = false;

    protected $attributes = ['id' => 1, 'business_name' => 'Haleshi Liquors'];

    protected $fillable = ['description', 'address', 'phone', 'email', 'maps_place_id', 'business_name', 'facebook_url', 'instagram_url', 'tiktok_url'];

    public function hours(): HasMany
    {
        return $this->hasMany(StoreHour::class, 'store_id')->orderBy('iso_weekday')->orderBy('opens_at');
    }
}
