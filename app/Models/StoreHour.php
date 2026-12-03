<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreHour extends Model
{
    protected $fillable = ['iso_weekday', 'opens_at', 'closes_at', 'closes_next_day'];

    protected function casts(): array
    {
        return ['closes_next_day' => 'boolean'];
    }
}
