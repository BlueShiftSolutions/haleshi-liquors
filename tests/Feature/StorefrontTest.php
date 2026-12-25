<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_publish_midnight_hours_and_only_embed_google_maps(): void
    {
        $this->actingAs(\App\Models\Administrator::create(['email' => 'visit@example.test', 'password' => 'test-password-only']));
        $url = route('admin.settings.update');
        $this->put($url, ['maps_embed_url' => 'https://www.google.com.example.org/maps/embed?pb=!1'])
            ->assertSessionHasErrors('maps_embed_url');

        $fields = [
            'address' => 'Test shop', 'phone' => '+977 1234567',
            'maps_place_id' => 'demo-id', 'maps_embed_url' => 'https://www.google.com/maps/embed?pb=!1m18!1sDemo%20Shop',
            'hours' => array_map(fn ($day) => [
                'iso_weekday' => $day, 'opens_at' => '10:00', 'closes_at' => '00:00', 'closes_next_day' => true,
            ], range(1, 7)),
        ];
        $this->put($url, $fields)->assertSessionHasNoErrors();
        $this->get('/contact')->assertOk()->assertSee('Every day · 10:00 AM – Midnight')
            ->assertSee('tel:+9771234567')->assertSee('Call Store')->assertSee($fields['maps_embed_url']);
        foreach (['/', '/website-reviews'] as $path) {
            $this->get($path)->assertOk()->assertSee('Every day · 10:00 AM – Midnight')->assertDontSee($fields['maps_embed_url']);
        }
        $fields['maps_place_id'] = 'other-id';
        $this->put($url, $fields)->assertSessionHasNoErrors();
        $this->assertNull(StoreSetting::findOrFail(1)->maps_embed_url);
    }

    public function test_public_pages_have_titles_and_preview_indexing_is_disabled(): void
    {
        foreach ([
            '/' => 'Your local',
            '/catalogue' => 'Product catalogue',
            '/about' => 'About Halesi Liquors',
            '/contact' => 'Contact and location',
            '/privacy' => 'Privacy policy draft',
        ] as $path => $heading) {
            $this->get($path)->assertOk()->assertSee($heading)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }

        $this->get('/missing-page')->assertNotFound()->assertSee('Page not found')->assertSee('Browse catalogue');
    }

    public function test_store_details_read_verified_fields_and_keep_unknown_fields_unspecified(): void
    {
        $this->get('/contact')->assertDontSee('pending confirmation')->assertDontSee('Get Directions');
        $settings = StoreSetting::create(['address' => 'Test fixture address', 'maps_place_id' => 'fixture-id']);
        $settings->hours()->create(['iso_weekday' => 1, 'opens_at' => '17:00', 'closes_at' => '00:00', 'closes_next_day' => true]);

        $this->get('/contact')->assertSee('Test fixture address')->assertSee('Monday · 5:00 PM – Midnight')
            ->assertSee('Get Directions')->assertSee('destination_place_id=fixture-id');
    }

    public function test_search_matches_name_and_brand_and_escapes_wildcards(): void
    {
        $this->bottle('amber-blend', 'Amber Blend', 'High Peak');
        $this->bottle('cabernet', 'Cabernet', 'High Peak');
        $this->bottle('wildcard', 'Literal % Bottle');

        $this->get('/catalogue?q=Amber+Peak')->assertOk()->assertSee('Amber Blend')->assertDontSee('Cabernet');
        $this->get('/catalogue?q=%25')->assertSee('Literal % Bottle')->assertDontSee('Amber Blend');
        $this->get('/catalogue?q=missing')->assertSee('No products match your filters.');
    }

    public function test_category_and_range_filter_require_a_single_matching_variant(): void
    {
        $outside = $this->bottle('split-prices', 'Split prices');
        $outside->variants()->create(['volume_ml' => 100, 'price_npr' => '90']);
        $outside->variants()->create(['volume_ml' => 200, 'price_npr' => '201']);

        $matching = $this->bottle('matched-range', 'Matched range');
        $matching->variants()->create(['volume_ml' => 100, 'price_npr' => '50']);
        $matching->variants()->create(['volume_ml' => 200, 'price_npr' => '150']);

        $other = $this->bottle('wrong-category', 'Wrong category', category: 'beer');
        $other->variants()->create(['volume_ml' => 200, 'price_npr' => '150']);

        $this->get('/catalogue?category=wine&min=100&max=200')->assertOk()
            ->assertSee('Matched range')->assertSee('NPR 150.00')->assertDontSee('NPR 50.00')
            ->assertDontSee('Split prices')->assertDontSee('Wrong category');
        $this->get('/catalogue?min=200&max=100')->assertSee('Maximum price must be at least the minimum price.');
        $this->get('/catalogue?min[]=100')->assertSee('min field format is invalid');
    }

    public function test_paginated_filters_are_preserved_and_catalogue_queries_are_bounded(): void
    {
        $category = Category::create(['name' => 'Wine', 'slug' => 'wine']);
        foreach (array_chunk(range(1, 1020), 100) as $batch) {
            DB::table('products')->insert(array_map(fn (int $i) => [
                'category_id' => $category->id,
                'slug' => sprintf('wine-%04d', $i),
                'name' => sprintf('Wine %04d', $i),
                'brand' => 'Performance fixture',
                'is_featured' => true,
                'published_at' => now(),
            ], $batch));
        }

        foreach (Product::query()->whereBelongsTo($category)->orderBy('slug')->pluck('id')->chunk(100) as $batch) {
            DB::table('product_variants')->insert($batch->map(fn ($id, $index) => [
                'product_id' => $id, 'volume_ml' => 750, 'price_npr' => $index + 101,
            ])->values()->all());
            DB::table('product_images')->insert($batch->flatMap(fn ($id) => array_map(fn ($position) => [
                'product_id' => $id, 'sort_order' => $position, 'object_key' => (string) Str::uuid(),
                'width' => 400, 'height' => 800, 'alt_text' => 'Test bottle',
            ], [0, 1]))->values()->all());
        }

        $query = 'q=Wine&category=wine&min=100&max=1200&sort=high';
        DB::enableQueryLog();
        DB::flushQueryLog();
        $first = $this->get('/catalogue?'.$query);
        $selects = collect(DB::getQueryLog())->filter(fn ($entry) => str_starts_with(strtolower($entry['query']), 'select'));
        DB::disableQueryLog();

        $first->assertOk()->assertSeeInOrder(['Wine 1020', 'Wine 0997'])->assertDontSee('Wine 0996')
            ->assertSeeText('1–24 of')->assertSeeText('1,020 products')
            ->assertSee('aria-current="page" aria-label="Page 1"', false)
            ->assertSee('q=Wine&amp;category=wine&amp;min=100&amp;max=1200&amp;sort=high&amp;page=2', false);
        $this->assertCount(24, $first->viewData('products'));
        $this->assertSame(23, substr_count($first->getContent(), 'loading="lazy"'));
        $this->assertCount(7, $selects);
        $resultsQuery = $selects->first(fn ($entry) => str_contains(strtolower($entry['query']), 'limit 24'));
        $this->assertNotNull($resultsQuery);
        $this->assertNotEmpty(DB::select('EXPLAIN '.$resultsQuery['query'], $resultsQuery['bindings']));

        $this->get('/catalogue?'.$query.'&page=2')->assertOk()
            ->assertSeeInOrder(['Wine 0996', 'Wine 0973'])->assertDontSee('Wine 0997')
            ->assertSeeText('25–48 of')->assertSee('rel="prev"', false)->assertSee('rel="next"', false);
        $last = $this->get('/catalogue?'.$query.'&page=43')->assertOk()->assertSeeText('1,009–1,020 of');
        $this->assertCount(12, $last->viewData('products'));
        $this->get('/catalogue?'.$query.'&page=44')->assertNotFound();
        $home = $this->get('/')->assertOk()->assertSee('Full catalogue');
        $this->assertCount(8, $home->viewData('products'));
    }

    public function test_price_sorting_uses_the_cheapest_matching_variant_and_keeps_unpriced_bottles_last(): void
    {
        $first = $this->bottle('amber', 'Amber');
        $first->variants()->create(['volume_ml' => 375, 'price_npr' => '50']);
        $first->variants()->create(['volume_ml' => 750, 'price_npr' => '250']);
        $this->bottle('bronze', 'Bronze')->variants()->create(['volume_ml' => 750, 'price_npr' => '150']);
        $this->bottle('copper', 'Copper');

        $this->get('/catalogue?sort=low')->assertOk()->assertSeeInOrder(['>Amber<', '>Bronze<', '>Copper<'], false);
        $this->get('/catalogue?sort=high')->assertOk()->assertSeeInOrder(['>Bronze<', '>Amber<', '>Copper<'], false);
        $this->get('/catalogue?sort=low&min=100')->assertOk()
            ->assertSeeInOrder(['>Bronze<', '>Amber<'], false)->assertDontSee('>Copper<', false);
    }

    public function test_variant_selection_displays_matching_price_and_stock_and_safe_related_products(): void
    {
        $product = $this->bottle('reserve', 'Reserve');
        $product->variants()->create(['volume_ml' => 375, 'price_npr' => '990', 'in_stock' => true]);
        $product->variants()->create(['volume_ml' => 750, 'price_npr' => '1700.50']);
        $this->bottle('related-bottle', 'Related bottle');
        $this->bottle('archived-bottle', 'Archived bottle')->update(['archived_at' => now()]);

        $this->get('/catalogue/reserve?size=750')->assertOk()->assertSee('NPR 1,700.50')->assertSee('Out of stock')
            ->assertSee('Related bottle')->assertDontSee('Archived bottle')->assertSee('Breadcrumb');
        $this->get('/catalogue/reserve?size=invalid')->assertSee('NPR 990.00')->assertSee('In stock');
        $this->get('/catalogue/reserve?size[]=750')->assertSee('NPR 990.00');
    }

    public function test_public_product_routes_exclude_drafts_scheduled_and_archived_items(): void
    {
        $this->bottle('published', 'Published fixture');
        $this->bottle('draft', 'Draft fixture')->update(['published_at' => null]);
        $this->bottle('scheduled', 'Scheduled fixture')->update(['published_at' => now()->addDay()]);
        $this->bottle('archived', 'Archived fixture')->update(['archived_at' => now()]);
        $this->get('/')->assertSee('Published fixture')->assertDontSee('Draft fixture');
        $this->get('/catalogue')->assertSee('Published fixture')->assertDontSee('Draft fixture')
            ->assertDontSee('Scheduled fixture')->assertDontSee('Archived fixture');
        foreach (['draft', 'scheduled', 'archived'] as $slug) {
            $this->get('/catalogue/'.$slug)->assertNotFound()->assertSee('Page not found');
        }
    }

    public function test_production_preview_fixtures_are_hidden_and_indexing_stays_disabled(): void
    {
        $this->bottle('demo-fixture', 'Sample bottle');
        $this->app->instance('env', 'production');
        config(['app.url' => 'https://shop.example.test']);

        $this->get('https://shop.example.test/catalogue')->assertOk()->assertDontSee('Sample bottle')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('https://shop.example.test/catalogue/demo-fixture')->assertNotFound();
    }

    private function bottle(string $slug, string $name, string $brand = 'Sample brand', string $category = 'wine'): Product
    {
        $group = Category::firstOrCreate(['slug' => $category], ['name' => ucfirst($category)]);

        return $group->products()->create([
            'slug' => $slug, 'name' => $name, 'brand' => $brand, 'published_at' => now(), 'is_featured' => true,
        ]);
    }
}
