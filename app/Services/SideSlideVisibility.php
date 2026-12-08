<?php

namespace App\Services;

use Illuminate\Http\Request;

class SideSlideVisibility
{
    public static function allows(Request $request): bool
    {
        return config('site.side_slideshows') || (
            app()->environment('local')
            && config('site.side_slideshow_preview')
            && in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]'], true)
            && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
        );
    }
}
