<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\SitePublication;
use Illuminate\Http\Response;
use XMLWriter;

class IndexingController
{
    public function robots(): Response
    {
        $body = "User-agent: *\nDisallow: /\n";
        if (SitePublication::indexingEnabled()) {
            $body = "User-agent: *\nDisallow: /admin\nSitemap: ".SitePublication::url('sitemap')."\n";
        }

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNs(null, 'urlset', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        $add = function (string $route, array $parameters = []) use ($xml): void {
            $xml->startElement('url');
            $xml->writeElement('loc', SitePublication::url($route, $parameters));
            $xml->endElement();
        };

        foreach (['home', 'catalogue', 'about', 'website-reviews.index', 'contact'] as $route) {
            $add($route);
        }

        foreach (Category::query()->whereHas('products', fn ($query) => $query->published())->select('id', 'slug')->lazyById(250) as $category) {
            $add('categories.show', ['slug' => $category->slug]);
        }
        foreach (Product::query()->published()->select('id', 'slug')->lazyById(250) as $product) {
            $add('products.show', ['slug' => $product->slug]);
        }

        $xml->endElement();
        $xml->endDocument();

        return response($xml->outputMemory(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
