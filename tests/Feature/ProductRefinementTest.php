<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\ProductImageUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ProductRefinementTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('validPrices')]
    public function test_grouped_prices_are_normalized_exactly(string $entry, string $decimal): void
    {
        $this->signIn();
        $data = $this->productData();
        $data['variants'][0]['price_npr'] = $entry;
        $this->post('/admin/products', $data)->assertRedirect();
        $this->assertSame($decimal, ProductVariant::query()->sole()->price_npr);
    }

    public static function validPrices(): array
    {
        return [
            ['1200', '1200.00'], ['1200.00', '1200.00'], ['1,200.00', '1200.00'],
            ['1,20,000.00', '120000.00'], ['9,99,99,999.99', '99999999.99'], ['99,999,999.99', '99999999.99'],
        ];
    }

    #[DataProvider('invalidPrices')]
    public function test_rejects_bad_prices_with_the_offending_row_identified(mixed $price): void
    {
        $this->signIn();
        $data = $this->productData();
        $data['variants'][] = ['volume_ml' => 500, 'price_npr' => $price];
        $response = $this->postJson('/admin/products', $data)->assertUnprocessable()
            ->assertJsonValidationErrors('variants.1.price_npr');
        $this->assertSame(
            'Bottle size 2 price must be 0 to 99,999,999.99 NPR, with valid grouping and up to two decimal places.',
            $response->json('errors')['variants.1.price_npr'][0],
        );
        $this->assertDatabaseCount('products', 0);
    }

    public static function invalidPrices(): array
    {
        return [['12,00'], ['0,120'], ['1,,200'], ['1,200,00'], ['12,000,00,000'], ['1,20,000.001'],
            ['-1,200.00'], ['NPR 1,200'], ['1 200.00'], ['1.200,00'], [12.34], ["1200\0"]];
    }

    public function test_auto_slugs_are_unique_and_explicit_claims_cannot_steal_one(): void
    {
        $this->signIn();
        $data = $this->productData();
        $this->post('/admin/products', $data)->assertRedirect();
        $this->post('/admin/products', $data)->assertRedirect();
        $this->assertDatabaseHas('products', ['slug' => 'fixture-bottle']);
        $this->assertDatabaseHas('products', ['slug' => 'fixture-bottle-2']);
        $this->postJson('/admin/products', $data + ['slug' => 'fixture-bottle'])->assertJsonValidationErrors('slug');
        $this->assertDatabaseCount('product_urls', 2);
    }

    public function test_historical_urls_go_directly_to_current_slug_and_respect_visibility(): void
    {
        $this->signIn();
        $data = $this->productData();
        $this->post('/admin/products', $data)->assertRedirect();
        $product = Product::query()->sole();
        $this->post(route('admin.products.status', $product), ['action' => 'publish'])->assertRedirect();
        $this->put(route('admin.products.update', $product), array_replace($data, ['name' => 'Renamed bottle']))->assertRedirect();
        $this->assertSame('fixture-bottle', $product->fresh()->slug);

        foreach (['edition-two', 'edition-three'] as $slug) {
            $this->put(route('admin.products.update', $product), $data + ['slug' => $slug])->assertRedirect();
        }
        $this->get('/catalogue/fixture-bottle?size=375&other=discard')
            ->assertStatus(301)->assertRedirect(route('products.show', ['slug' => 'edition-three', 'size' => 375]))
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/catalogue/edition-two')->assertStatus(301)->assertRedirect(route('products.show', 'edition-three'));
        $this->putJson(route('admin.products.update', $product), $data + ['slug' => 'fixture-bottle'])->assertJsonValidationErrors('slug');
        $this->postJson('/admin/products', $data + ['slug' => 'edition-two'])->assertJsonValidationErrors('slug');

        $this->post(route('admin.products.status', $product), ['action' => 'archive']);
        $this->get('/catalogue/fixture-bottle')->assertNotFound();
        $this->post(route('admin.products.status', $product), ['action' => 'restore']);
        $this->get('/catalogue/fixture-bottle')->assertNotFound();
        $this->post(route('admin.products.status', $product), ['action' => 'publish']);
        $this->get('/catalogue/fixture-bottle')->assertStatus(301);
        $this->post(route('admin.products.status', $product), ['action' => 'unpublish']);
        $this->get('/catalogue/fixture-bottle')->assertNotFound();
    }

    public function test_renaming_a_never_published_draft_does_not_create_an_alias(): void
    {
        $this->signIn();
        $data = $this->productData();
        $this->post('/admin/products', $data);
        $product = Product::query()->sole();
        $this->put(route('admin.products.update', $product), $data + ['slug' => 'published-edition'])->assertRedirect();
        $this->post(route('admin.products.status', $product), ['action' => 'publish'])->assertRedirect();
        $this->get('/catalogue/fixture-bottle')->assertNotFound();
        $this->assertDatabaseMissing('product_urls', ['slug' => 'fixture-bottle']);
    }

    public function test_a_repeat_submission_reuses_the_saved_draft_and_photo(): void
    {
        Storage::fake('local');
        $this->signIn();
        $data = $this->productData() + ['creation_token' => (string) Str::uuid(), 'initial_alt_text' => 'Test cover'];
        foreach (['first.png', 'second.png'] as $filename) {
            $this->post('/admin/products', $data + ['initial_image' => UploadedFile::fake()->image($filename)])
                ->assertRedirect();
        }
        $product = Product::query()->sole();
        $image = $product->images()->sole();
        $this->assertNull($product->published_at);
        $this->assertSame([ProductImageUpload::path($image->object_key)], Storage::disk('local')->allFiles());
        $this->get(route('product-images.show', $image->object_key))->assertNotFound();
    }

    public function test_bad_or_partial_uploads_leave_no_draft_or_file(): void
    {
        Storage::fake('local');
        $this->signIn();
        $data = $this->productData() + ['initial_alt_text' => 'Test cover'];
        $file = UploadedFile::fake()->image('partial.png');
        $partial = new UploadedFile($file->getPathname(), 'partial.png', 'image/png', UPLOAD_ERR_PARTIAL, true);
        foreach ([UploadedFile::fake()->createWithContent('invalid.png', 'invalid bytes'), $partial] as $upload) {
            $this->post('/admin/products', $data + ['initial_image' => $upload])->assertSessionHasErrors('initial_image');
        }
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_urls', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_failed_variant_write_rolls_back_the_product_and_url(): void
    {
        $this->signIn();
        $data = $this->productData();
        ProductVariant::creating(fn () => throw new RuntimeException('Simulated database write failure.'));

        $this->postJson('/admin/products', $data)->assertServerError();
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_urls', 0);
        $this->assertDatabaseCount('product_variants', 0);
    }

    public function test_an_image_write_failure_cleans_partial_bytes_and_rolls_back_the_draft(): void
    {
        $disk = Storage::fake('local');
        $this->signIn();
        $data = $this->productData();
        $failingDisk = \Mockery::mock();
        $failingDisk->shouldReceive('put')->once()->andReturnUsing(function ($path, $bytes) use ($disk) {
            $disk->put($path, $bytes);
            throw new RuntimeException('Simulated write interruption.');
        });
        $failingDisk->shouldReceive('delete')->once()->andReturnUsing(fn ($path) => $disk->delete($path));
        Storage::set('local', $failingDisk);

        $this->post('/admin/products', $data + [
            'initial_alt_text' => 'Review photo', 'initial_image' => UploadedFile::fake()->image('cover.png'),
        ])->assertServerError();
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_variants', 0);
        $this->assertDatabaseCount('product_urls', 0);
        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_failed_image_replacement_preserves_the_existing_file_and_metadata(): void
    {
        $disk = Storage::fake('local');
        $this->signIn();
        $this->post('/admin/products', $this->productData() + [
            'initial_alt_text' => 'Original photo', 'initial_image' => UploadedFile::fake()->image('original.png'),
        ])->assertRedirect();
        $product = Product::query()->sole();
        $image = $product->images()->sole();
        $originalPath = ProductImageUpload::path($image->object_key);
        $original = $disk->get($originalPath);
        ProductImage::updating(fn () => throw new RuntimeException('Simulated replacement database failure.'));

        $this->put(route('admin.product-images.replace', [$product, $image->id]), [
            'alt_text' => 'New photo', 'image' => UploadedFile::fake()->image('replacement.png'),
        ])->assertServerError();
        $this->assertSame('Original photo', $image->fresh()->alt_text);
        $this->assertSame([$originalPath], $disk->allFiles());
        $this->assertSame($original, $disk->get($originalPath));
    }

    public function test_stale_editor_cannot_overwrite_a_newer_product_revision(): void
    {
        $this->signIn();
        $data = $this->productData();
        $this->post('/admin/products', $data);
        $product = Product::query()->sole();
        $revision = $product->lock_version;
        $this->put(route('admin.products.update', $product), array_replace($data, ['name' => 'Saved first', 'revision' => $revision]))
            ->assertRedirect();
        $this->putJson(route('admin.products.update', $product), array_replace($data, ['name' => 'Stale overwrite', 'revision' => $revision]))
            ->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->assertSame('Saved first', $product->fresh()->name);
    }

    private function signIn(): void
    {
        $this->actingAs(Administrator::create(['email' => 'admin@example.test', 'password' => 'example only password']));
    }

    private function productData(): array
    {
        $category = Category::create(['name' => 'Fixture group', 'slug' => 'fixture-group']);

        return ['name' => 'Fixture Bottle', 'brand' => 'Fixture', 'category_id' => $category->id,
            'variants' => [['volume_ml' => 375, 'price_npr' => '1200', 'in_stock' => '1']]];
    }
}
