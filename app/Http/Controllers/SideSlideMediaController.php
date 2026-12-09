<?php

namespace App\Http\Controllers;

use App\Models\SideSlide;
use App\Services\SideSlidePhotos;
use App\Services\SideSlideVisibility;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SideSlideMediaController
{
    public function __invoke(Request $request, string $key, SideSlidePhotos $photos): StreamedResponse
    {
        abort_unless(SideSlideVisibility::allows($request), 404);
        abort_unless(SideSlide::query()->eligible()->where('object_key', $key)->exists(), 404);

        $response = $photos->response($key);
        // A replacement receives a new key. Revalidate access before reusing cached bytes.
        $response->headers->set('Cache-Control', 'private, no-cache');
        $response->setEtag($key);
        $response->isNotModified($request);

        return $response;
    }
}
