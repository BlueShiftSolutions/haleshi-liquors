<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Services\ProductImageUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_brand_is_consistent_in_the_storefront_admin_and_verified_metadata(): void
    {
        DB::table('store_settings')->insert(['id' => 1, 'address' => 'Review address']);
        $this->assertDatabaseHas('store_settings', ['id' => 1, 'business_name' => 'Halesi Liquors']);
        $this->get('/')->assertOk()->assertSee('<strong>Halesi</strong><small>LIQUORS</small>', false)
            ->assertSee('property="og:site_name" content="Halesi Liquors"', false)
            ->assertSee('Halesi Liquors home');
        $this->get('/admin/login')->assertOk()->assertSee('Halesi Liquors');

        $this->production();
        config(['site.business_verified' => true]);
        $this->get('https://shop.example.test/')->assertOk()
            ->assertSee('"name":"Halesi Liquors"', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_canonical_and_open_graph_metadata_use_configured_origin_and_escape_text(): void
    {
        config(['app.url' => 'https://catalogue.example.test']);
        $product = $this->product('bottle', ['name' => 'Example " <Bottle>', 'description' => '<b>Clean</b> & clear']);
        $product->variants()->create(['volume_ml' => 375, 'price_npr' => '1200.50']);
        $key = (string) Str::uuid();
        $product->images()->create(['object_key' => $key, 'alt_text' => 'Front of the bottle', 'width' => 100, 'height' => 100, 'sort_order' => 0]);

        $this->get('http://untrusted.example.test/catalogue/bottle?size=375')
            ->assertOk()
            ->assertSee('<title>Example &quot; &lt;Bottle&gt; by Test Brand | Halesi Liquors</title>', false)
            ->assertSee('content="Clean &amp; clear"', false)
            ->assertSee('rel="canonical" href="https://catalogue.example.test/catalogue/bottle"', false)
            ->assertSee('property="og:url" content="https://catalogue.example.test/catalogue/bottle"', false)
            ->assertSee('property="og:image:alt" content="Front of the bottle"', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->get('/catalogue?category=group')->assertSee('rel="canonical" href="https://catalogue.example.test/catalogue/category/group"', false);
        $this->get('/catalogue/category/group')->assertOk()->assertSee('Group catalogue');
        $this->get('/catalogue/category/does-not-exist')->assertNotFound()->assertDontSee('rel="canonical"', false);
        $this->get('/catalogue?page=92')->assertNotFound();
    }

    public function test_sitemap_lists_canonicals_only_and_robots_does_not_advertise_preview(): void
    {
        $visible = $this->product('released-bottle', ['release_approved_at' => now()]);
        $this->product('unapproved');
        $this->product('archived', ['archived_at' => now(), 'release_approved_at' => now()]);
        $this->product('draft', ['published_at' => null, 'release_approved_at' => now()]);
        $this->product('scheduled', ['published_at' => now()->addDay(), 'release_approved_at' => now()]);
        $this->product('marked-preview', ['is_preview' => true, 'release_approved_at' => now()]);
        $this->product('demo-legacy', ['release_approved_at' => now()]);
        DB::table('product_urls')->insert(['slug' => 'past-url', 'product_id' => $visible->id, 'was_public' => true]);

        $this->production();
        $response = $this->get('https://shop.example.test/sitemap.xml')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringStartsWith('application/xml', $response->headers->get('Content-Type'));
        $xml = simplexml_load_string($response->getContent());
        $indexed = [];
        foreach ($xml->url as $entry) {
            $indexed[] = (string) $entry->loc;
        }
        $this->assertSame([
            'https://shop.example.test/', 'https://shop.example.test/catalogue',
            'https://shop.example.test/about', 'https://shop.example.test/website-reviews', 'https://shop.example.test/contact',
            'https://shop.example.test/catalogue/category/group', 'https://shop.example.test/catalogue/released-bottle',
        ], $indexed);
        $this->get('https://shop.example.test/robots.txt')->assertSee('Disallow: /')->assertDontSee('Sitemap:');
    }

    public function test_business_metadata_and_index_controls_require_explicit_verification(): void
    {
        StoreSetting::create(['business_name' => 'Review <shop>', 'address' => 'Review </script><script>not executable</script>', 'phone' => '+977 1234567']);
        $this->production();
        config(['site.indexable' => true]);

        $this->get('https://shop.example.test/')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertDontSee('application/ld+json')->assertDontSee('Review shop')->assertDontSee('storefront-640.webp');
        $this->get('https://shop.example.test/contact')->assertDontSee('not executable');

        // Exercise the future branch only in this isolated application instance.
        config(['site.business_verified' => true]);
        $response = $this->get('https://shop.example.test/')->assertOk()
            ->assertHeaderMissing('X-Robots-Tag')->assertDontSee('</script><script>not executable</script>', false);
        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $response->getContent(), $match);
        $schema = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('LocalBusiness', $schema['@type']);
        $this->assertSame('Review </script><script>not executable</script>', $schema['address']['streetAddress']);
        $this->assertArrayNotHasKey('aggregateRating', $schema);
        StoreSetting::firstOrFail()->hours()->create(['iso_weekday' => 7, 'opens_at' => '10:00', 'closes_at' => '00:00', 'closes_next_day' => true]);
        $contact = $this->get('https://shop.example.test/contact')->assertOk();
        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $contact->getContent(), $match);
        $hours = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['openingHoursSpecification'][0];
        $this->assertSame('https://schema.org/Sunday', $hours['dayOfWeek']);
        $this->assertSame('10:00', $hours['opens']);
        $this->assertSame('00:00', $hours['closes']);
        $this->get('https://shop.example.test/robots.txt')->assertSee('Disallow: /admin')->assertSee('Sitemap: https://shop.example.test/sitemap.xml');
        $this->get('https://shop.example.test/privacy')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('https://shop.example.test/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_production_blocks_wrong_origin_and_inherited_development_administrator(): void
    {
        $admin = Administrator::create(['email' => 'review@example.test', 'password' => 'private fixture password']);
        $this->production();

        $this->get('http://shop.example.test/')->assertStatus(400);
        $this->get('https://untrusted.example.test/')->assertStatus(400);
        $this->get('https://shop.example.test/')->assertOk()->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->actingAs($admin)->get('https://shop.example.test/admin')->assertForbidden();
        $admin->production_provisioned = true;
        $admin->save();
        $this->actingAs($admin)->get('https://shop.example.test/admin')->assertOk();
        config(['app.url' => 'http://shop.example.test']);
        $this->get('https://shop.example.test/')->assertStatus(503);
    }

    public function test_production_draft_and_unapproved_media_are_inaccessible(): void
    {
        Storage::fake('local');
        $product = $this->product('unverified');
        $key = (string) Str::uuid();
        $product->images()->create(['object_key' => $key, 'alt_text' => 'Test image', 'width' => 1, 'height' => 1, 'sort_order' => 0]);
        Storage::disk('local')->put(ProductImageUpload::path($key), 'fixture bytes');

        $this->production();
        $this->get('https://shop.example.test/catalogue/unverified')->assertNotFound();
        $this->get("https://shop.example.test/media/{$key}")->assertNotFound();
        $product->forceFill(['release_approved_at' => now()])->save();
        $this->get("https://shop.example.test/media/{$key}")->assertOk();
        $product->update(['archived_at' => now()]);
        $this->get("https://shop.example.test/media/{$key}")->assertNotFound();
        $this->get('https://shop.example.test/media/..%2F.env')->assertNotFound();
    }

    public function test_trusted_release_review_marks_only_the_selected_genuine_product(): void
    {
        $genuine = $this->product('genuine');
        $fixture = $this->product('preview', ['is_preview' => true]);
        $this->artisan('product:review-release', ['id' => $fixture->id])->assertFailed();
        $this->artisan('product:review-release', ['id' => $genuine->id])
            ->expectsConfirmation('Has the owner verified this genuine product and all its media for publication?', 'yes')->assertSuccessful();
        $this->assertNotNull($genuine->fresh()->release_approved_at);
        $this->assertNull($fixture->fresh()->release_approved_at);
        $this->artisan('product:review-release', ['id' => $genuine->id, '--revoke' => true])
            ->expectsConfirmation('Revoke production approval?', 'yes')->assertSuccessful();
        $this->assertNull($genuine->fresh()->release_approved_at);
    }

    private function production(): void
    {
        $this->app->instance('env', 'production');
        config(['app.url' => 'https://shop.example.test', 'site.indexable' => false, 'site.business_verified' => false]);
    }

    private function product(string $slug, array $attributes = []): Product
    {
        $category = Category::firstOrCreate(['slug' => 'group'], ['name' => 'Group']);

        return $category->products()->forceCreate($attributes + ['slug' => $slug, 'name' => 'Test Bottle', 'brand' => 'Test Brand', 'published_at' => now()]);
    }
}
