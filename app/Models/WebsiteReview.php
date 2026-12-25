<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteReview extends Model
{
    protected $fillable = ['visitor_name', 'rating', 'review_text'];

    public static function summary(): object
    {
        return static::query()->selectRaw('COUNT(*) AS total, AVG(rating) AS average')->first();
    }
}
