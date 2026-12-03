<?php

namespace App\Http\Controllers;

use App\Models\SideSlide;
use App\Services\SideSlidePhotos;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SideSlideMediaController
{
    public function __invoke(string $key, SideSlidePhotos $photos): StreamedResponse
    {
        abort_unless(config('site.side_slideshows'), 404);
        abort_unless(SideSlide::query()->eligible()->where('object_key', $key)->exists(), 404);

        return $photos->response($key);
    }
}
