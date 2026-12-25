<?php

namespace App\Services;

use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StorefrontMetadata
{
    public function make(Request $request, array $data): ?array
    {
        $route = $request->route()?->getName();
        $store = $data['store'] ?? null;
        $brand = $store?->business_name ?: 'Halesi Liquors';
        $description = null;
        $product = $data['product'] ?? null;
        $category = $data['seoCategory'] ?? null;
        $parameters = [];

        switch ($route) {
            case 'home':
                $title = "{$brand} | Bottle shop catalogue";
                $description = $store?->description;
                break;
            case 'products.show':
                if ($product === null) {
                    return null;
                }
                $title = "{$product->name} by {$product->brand} | {$brand}";
                $description = $product->description ?: "See bottle sizes and in-store availability for {$product->name} by {$product->brand}.";
                $parameters = ['slug' => $product->slug];
                break;
            case 'catalogue':
            case 'categories.show':
                if ($category) {
                    $route = 'categories.show';
                    $parameters = ['slug' => $category->slug];
                }
                $title = ($category ? "{$category->name} catalogue" : 'Product catalogue')." | {$brand}";
                $description = $category?->description ?: ($category
                    ? "Browse {$category->name} at {$brand} and compare available bottle sizes."
                    : "Browse bottles by category, brand and price at {$brand}.");
                $page = ($data['products'] ?? null)?->currentPage() ?? 1;
                if ($page > 1 && ! SitePublication::isFilteredCatalogue($request)) {
                    $parameters['page'] = $page;
                    $title .= " — Page {$page}";
                }
                break;
            case 'about':
                $title = $data['content']['seo_title'];
                $description = $data['content']['seo_description'];
                break;
            case 'website-reviews.index':
                $title = "Customer Reviews | {$brand}";
                $description = "Read visitor ratings and reviews of {$brand}, share your experience or view separate reviews on Google Maps.";
                $page = $data['entries']->currentPage();
                if ($page > 1) {
                    $parameters['page'] = $page;
                    $title .= " — Page {$page}";
                }
                break;
            case 'contact':
                $title = "Contact and location | {$brand}";
                $description = "View opening hours, contact details and directions for {$brand}.";
                break;
            case 'privacy':
                $title = "Privacy policy draft | {$brand}";
                $description = "Read the draft privacy policy for the {$brand} catalogue.";
                break;
            default:
                return null;
        }

        $cover = $product?->images->first();
        $image = match (true) {
            $cover !== null => ['url' => SitePublication::url('product-images.show', ['key' => $cover->object_key]), 'alt' => $cover->alt_text],
            $store?->hero_key !== null => ['url' => SitePublication::url('store-media.show', ['slot' => 'hero', 'key' => $store->hero_key]), 'alt' => "{$brand} storefront image"],
            default => null,
        };

        return [
            'title' => $title,
            'description' => Str::limit(Str::squish(strip_tags($description ?: "Browse the {$brand} bottle shop catalogue and plan your visit.")), 155),
            'url' => SitePublication::url($route, $parameters),
            'brand' => $brand,
            'image' => $image,
            'jsonLd' => in_array($route, ['home', 'contact'], true) ? $this->business($store) : null,
        ];
    }

    private function business(?StoreSetting $store): ?array
    {
        if (! app()->isProduction() || ! config('site.business_verified') || ! $store?->business_name || ! $store?->address) {
            return null;
        }

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            'name' => $store->business_name,
            'url' => SitePublication::url('home'),
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => $store->address, 'addressCountry' => 'NP'],
        ];
        if ($store->phone) {
            $data['telephone'] = $store->phone;
        }

        if ($store->maps_place_id) {
            $data['hasMap'] = $store->mapUrl();
        }
        foreach ($store->hours as $hour) {
            $data['openingHoursSpecification'][] = [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => 'https://schema.org/'.$hour->dayName(),
                'opens' => substr($hour->opens_at, 0, 5),
                'closes' => substr($hour->closes_at, 0, 5),
            ];
        }

        return $data;
    }
}
