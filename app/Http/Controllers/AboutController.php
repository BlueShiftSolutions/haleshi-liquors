<?php

namespace App\Http\Controllers;

use App\Models\AboutPage;
use App\Models\StoreSetting;
use App\Services\AboutPageImages;
use App\Services\SitePublication;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AboutController
{
    public function show(): Response
    {
        return $this->page(AboutPage::findOrFail(1)->published);
    }

    public function media(string $key, AboutPageImages $images): StreamedResponse
    {
        return $images->response(AboutPage::findOrFail(1)->published, $key);
    }

    public function page(array $content, bool $preview = false): Response
    {
        $store = SitePublication::showStoreDetails() ? StoreSetting::with('hours')->find(1) : null;

        return response()->view('about', compact('content', 'store', 'preview'), headers: [
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
