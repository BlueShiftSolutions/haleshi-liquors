<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\Category;
use App\Models\Product;
use App\Models\SideSlide;
use App\Services\ProductImageUpload;
use App\Services\ProductUrls;
use App\Services\SideSlidePhotos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Tests\TestCase;

class SideSlidesAndDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_independent_panels_ordering_and_public_eligibility(): void
    {
        $this->signIn();
        Storage::fake('local');
        $first = $this->product('First');
        $second = $this->product('Second');
        $left = $this->slide($first, 'left');
        $next = $this->slide($second, 'left');
        $right = $this->slide($first, 'right');

        $this->get('/')->assertDontSee('data-side-slideshow', false);
        config(['site.side_slideshows' => true]);
        $this->get('/')->assertDontSee('id="bottle-photographs"', false);
        $this->put(route('admin.slides.toggle', 'left'), ['enabled' => 1])->assertRedirect();
        $this->get('/')->assertSeeInOrder([$left->object_key, $next->object_key])->assertDontSee($right->object_key);
        $this->post(route('admin.slides.move', $next), ['direction' => 'up'])->assertRedirect();
        $this->get('/')->assertSeeInOrder([$next->object_key, $left->object_key]);
        $this->put(route('admin.slides.toggle', 'right'), ['enabled' => 1])->assertRedirect();
        $this->get('/')->assertSeeInOrder([
            'id="hero-title"', 'id="bottle-photographs"', $next->object_key, $right->object_key,
            'id="categories-title"', 'id="about-heading"',
        ], false)->assertDontSee('data-slide-controls', false)
            ->assertSee('class="slide-visible"', false)
            ->assertSee('src="'.route('side-media.show', $next->object_key).'"', false)
            ->assertSee('data-src="'.route('side-media.show', $left->object_key).'"', false);
        foreach ([
            route('catalogue'),
            route('categories.show', $first->category->slug),
            route('products.show', $first->slug),
            route('about'),
            route('contact'),
            route('privacy'),
        ] as $url) {
            $this->get($url)->assertOk()
                ->assertDontSee('data-side-slideshow', false)
                ->assertDontSee('id="bottle-photographs"', false)
                ->assertDontSee($right->object_key);
        }

        $this->put(route('admin.slides.update', $next), ['enabled' => 0, 'product_id' => $second->id])->assertRedirect();
        $this->get('/')->assertDontSee($next->object_key);
        $media = route('side-media.show', $left->object_key);
        $this->get($media)->assertOk()->assertHeader('Content-Type', 'image/webp')
            ->assertHeader('Cache-Control', 'no-cache, private');
        $cache = ['If-None-Match' => '"'.$left->object_key.'"'];
        $this->get($media, $cache)->assertStatus(304);
        $first->update(['archived_at' => now()]);
        $this->get('/')->assertDontSee('data-side-slideshow', false);
        $this->get($media, $cache)->assertNotFound();
        $first->update(['archived_at' => null, 'published_at' => null]);
        $this->get(route('side-media.show', $right->object_key))->assertNotFound();
    }

    public function test_local_preview_keeps_public_homepage_and_media_gated(): void
    {
        $this->signIn();
        Storage::fake('local');
        $slide = $this->slide($this->product('Preview bottle'), 'left');
        $this->put(route('admin.slides.toggle', 'left'), ['enabled' => 1])->assertRedirect();
        $media = route('side-media.show', $slide->object_key, false);
        config(['site.side_slideshows' => false, 'site.side_slideshow_preview' => true]);
        $this->app->instance('env', 'production');

        $local = ['HTTP_HOST' => '127.0.0.1', 'REMOTE_ADDR' => '127.0.0.1'];
        config(['app.url' => 'https://127.0.0.1']);
        $this->get('https://127.0.0.1/')->assertOk()->assertDontSee($slide->object_key);
        $this->get('https://127.0.0.1/catalogue')->assertOk()->assertDontSee($slide->object_key);
        $this->get('https://127.0.0.1'.$media)->assertNotFound();

        $this->app->instance('env', 'local');
        config(['app.url' => 'http://127.0.0.1']);
        $this->call('GET', '/', server: $local)->assertSee($slide->object_key);
        $this->call('GET', '/catalogue', server: $local)->assertDontSee($slide->object_key);
        $this->call('GET', $media, server: $local)->assertOk();
        $this->get('http://example.test/')->assertDontSee($slide->object_key);
        $this->get('http://example.test'.$media)->assertNotFound();

        $remote = ['REMOTE_ADDR' => '192.0.2.1'] + $local;
        $this->call('GET', '/', server: $remote)->assertDontSee($slide->object_key);
        $this->call('GET', $media, server: $remote)->assertNotFound();

        config(['site.side_slideshow_preview' => false]);
        $this->call('GET', '/', server: $local)->assertDontSee($slide->object_key);
        $this->call('GET', $media, server: $local)->assertNotFound();
    }

    public function test_photo_validation_replacement_and_removal(): void
    {
        $this->signIn();
        Storage::fake('local');
        $product = $this->product('Photo Bottle');
        $data = ['enabled' => 1, 'product_id' => $product->id];
        foreach ([UploadedFile::fake()->image('landscape.png', 400, 200), UploadedFile::fake()->createWithContent('bad.png', 'invalid')] as $file) {
            $this->post(route('admin.slides.store', 'left'), $data + ['image' => $file])->assertSessionHasErrors('image');
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
        $slide = $this->slide($product, 'left');
        $old = SideSlidePhotos::path($slide->object_key);
        $this->put(route('admin.slides.update', $slide), $data + ['image' => UploadedFile::fake()->image('replacement.png', 120, 300)])->assertRedirect();
        $new = SideSlidePhotos::path($slide->fresh()->object_key);
        Storage::disk('local')->assertMissing($old)->assertExists($new);
        $this->delete(route('admin.slides.destroy', $slide))->assertRedirect();
        Storage::disk('local')->assertMissing($new);
    }

    public function test_delete_requires_admin_and_exact_confirmation(): void
    {
        $product = $this->product('Keep This Bottle');
        $url = route('admin.products.destroy', $product);
        $this->deleteJson($url, ['confirmation_name' => $product->name])->assertUnauthorized();
        $this->signIn();
        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee('Cancel')->assertSee('Delete permanently');
        $this->get($url)->assertMethodNotAllowed();
        $this->deleteJson($url)->assertJsonValidationErrors('confirmation_name');
        $this->deleteJson($url, ['confirmation_name' => 'keep this bottle'])->assertJsonValidationErrors('confirmation_name');
        $this->deleteJson($url, ['confirmation_name' => $product->name.' '])->assertJsonValidationErrors('confirmation_name');
        $this->assertModelExists($product);
    }

    public function test_confirmed_deletion_cleans_dependents_and_reserves_urls(): void
    {
        $this->signIn();
        Storage::fake('local');
        $audit = \Mockery::mock(LoggerInterface::class);
        Log::shouldReceive('channel')->with('catalogue_audit')->once()->andReturn($audit);
        $product = $this->product('Fixture Bottle');
        $audit->shouldReceive('notice')->once()->with('Catalogue product deleted', [
            'product_id' => $product->id, 'administrator_id' => auth()->id(),
        ]);
        $product->update(['is_featured' => true]);
        app(ProductUrls::class)->remember($product);
        $product->update(['slug' => 'current-fixture']);
        $variant = $product->variants()->create(['volume_ml' => 375, 'price_npr' => '1200.00', 'in_stock' => true]);
        $image = app(ProductImageUpload::class)->store($product, UploadedFile::fake()->image('bottle.png'), 'Fixture');
        $slide = $this->slide($product, 'left');
        $other = $this->product('Unaffected Bottle', $product->category);
        $otherSlide = $this->slide($other, 'right');
        $this->get('/')->assertSee($product->name);
        $this->get(route('catalogue', ['q' => 'Fixture']))->assertSee($product->name);
        $this->get(route('categories.show', $other->category->slug))->assertSee($product->name);
        $this->get(route('products.show', $other->slug))->assertSee($product->name);
        $this->get('/sitemap.xml')->assertSee('current-fixture');
        $this->get(route('admin.home'))->assertViewHas('stats', fn (array $stats) => $stats['Total products'] === 2);

        $this->delete(route('admin.products.destroy', $product), ['confirmation_name' => $product->name])
            ->assertRedirect(route('admin.products.index'));
        $this->assertModelMissing($product);
        $this->assertModelMissing($variant);
        $this->assertModelMissing($slide);
        $this->assertModelMissing($image);
        $this->assertModelExists($other);
        $this->assertModelExists($otherSlide);
        Storage::disk('local')->assertMissing(ProductImageUpload::path($image->object_key))
            ->assertMissing(SideSlidePhotos::path($slide->object_key))
            ->assertExists(SideSlidePhotos::path($otherSlide->object_key));
        foreach (['fixture-bottle', 'current-fixture'] as $slug) {
            $this->assertDatabaseHas('product_urls', ['slug' => $slug, 'product_id' => null]);
            $this->get(route('products.show', $slug))->assertNotFound();
            $this->postJson(route('admin.products.store'), [
                'name' => 'New Draft', 'brand' => 'Fixture', 'category_id' => $other->category_id,
                'slug' => $slug, 'variants' => [['volume_ml' => 375, 'price_npr' => '1200']],
            ])->assertJsonValidationErrors('slug');
        }
        $this->get('/')->assertDontSee($product->name);
        $this->get(route('catalogue', ['q' => 'Fixture']))->assertDontSee($product->name);
        $this->get(route('categories.show', $other->category->slug))->assertDontSee($product->name);
        $this->get(route('products.show', $other->slug))->assertDontSee($product->name);
        $this->get('/sitemap.xml')->assertDontSee('current-fixture');
        $this->get(route('admin.home'))->assertViewHas('stats', fn (array $stats) => $stats['Total products'] === 1);
        $this->delete(route('admin.products.destroy', $product), ['confirmation_name' => $product->name])->assertNotFound();
    }

    public function test_failed_deletion_rolls_back_database_and_leaves_files(): void
    {
        $this->signIn();
        Storage::fake('local');
        $product = $this->product('Protected Bottle');
        $slide = $this->slide($product, 'right');
        $image = app(ProductImageUpload::class)->store($product, UploadedFile::fake()->image('bottle.png'), 'Fixture');
        Product::deleted(function (): void {
            throw new RuntimeException('Simulated failure after deleting the row');
        });

        $this->delete(route('admin.products.destroy', $product), ['confirmation_name' => $product->name])->assertServerError();
        $this->assertModelExists($product);
        $this->assertModelExists($slide);
        $this->assertModelExists($image);
        $this->assertDatabaseMissing('product_urls', ['slug' => $product->slug]);
        Storage::disk('local')->assertExists(SideSlidePhotos::path($slide->object_key))
            ->assertExists(ProductImageUpload::path($image->object_key));
    }

    private function signIn(): void
    {
        $this->actingAs(Administrator::create(['email' => 'milestone@example.test', 'password' => 'test password only']));
    }

    private function product(string $name, ?Category $category = null): Product
    {
        $category ??= Category::firstOrCreate(['slug' => 'fixture-category'], ['name' => 'Fixture category']);

        return Product::create([
            'name' => $name, 'brand' => 'Fixture', 'slug' => str($name)->slug()->toString(),
            'category_id' => $category->id, 'published_at' => now(),
        ]);
    }

    private function slide(Product $product, string $side): SideSlide
    {
        $this->post(route('admin.slides.store', $side), [
            'product_id' => $product->id, 'enabled' => 1,
            'image' => UploadedFile::fake()->image('portrait.png', 120, 300),
        ])->assertRedirect()->assertSessionHasNoErrors();

        return SideSlide::latest('id')->firstOrFail();
    }
}
