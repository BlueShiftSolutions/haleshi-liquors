<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Services\ProductImageUpload;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_schema_enforces_relationships_and_exact_prices(): void
    {
        foreach (['administrators', 'categories', 'products', 'product_variants', 'product_images', 'store_settings', 'store_hours'] as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }

        $product = $this->product();

        $variant = $product->variants()->create(['volume_ml' => 100, 'price_npr' => '1234.50']);
        $this->assertSame('1234.50', $variant->fresh()->price_npr);
        $product->delete();
        $this->assertDatabaseMissing('product_variants', ['id' => $variant->id]);

        $store = StoreSetting::create(['description' => 'Fixture only']);
        $store->hours()->create(['iso_weekday' => 1, 'opens_at' => '17:00', 'closes_at' => '00:00', 'closes_next_day' => true]);
        $this->assertCount(1, $store->hours);
    }

    public function test_database_rejects_negative_prices(): void
    {
        $this->expectException(QueryException::class);
        DB::table('product_variants')->insert(['product_id' => $this->product()->id, 'volume_ml' => 100, 'price_npr' => '-1.00']);
    }

    public function test_database_rejects_duplicate_variant_sizes(): void
    {
        $product = $this->product();
        $variant = ['volume_ml' => 100, 'price_npr' => '0.00'];
        $product->variants()->create($variant);

        $this->expectException(QueryException::class);
        $product->variants()->create($variant);
    }

    #[DataProvider('invalidPrices')]
    public function test_application_rejects_invalid_prices(mixed $price): void
    {
        $this->expectException(ValidationException::class);
        $this->product()->variants()->create(['volume_ml' => 100, 'price_npr' => $price]);
    }

    public static function invalidPrices(): array
    {
        return [['-0.01'], ['100000000.00'], ['12.345'], ['NaN'], ['1e2'], [12.34]];
    }

    public function test_public_visibility_and_image_delivery_exclude_hidden_products(): void
    {
        Storage::fake('local');

        foreach ([
            'visible' => ['published_at' => now()],
            'draft' => [],
            'scheduled' => ['published_at' => now()->addDay()],
            'archived' => ['published_at' => now(), 'archived_at' => now()],
        ] as $slug => $attributes) {
            $product = $this->product(['slug' => $slug] + $attributes);
            $key = (string) Str::uuid();
            $product->images()->create(['object_key' => $key, 'alt_text' => 'Fixture', 'width' => 10, 'height' => 10, 'sort_order' => 0]);
            Storage::disk('local')->put(ProductImageUpload::path($key), 'fixture bytes');
            $response = $this->get(route('product-images.show', $key));

            if ($slug === 'visible') {
                $response->assertOk()->assertHeader('Content-Type', 'image/webp');
                $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            } else {
                $response->assertNotFound();
            }
        }

        $this->assertSame(['visible'], Product::query()->published()->pluck('slug')->all());
        $this->get('/media/not-a-uuid.webp')->assertNotFound();
    }

    public function test_preview_and_protected_routes(): void
    {
        $this->get('/')->assertOk()->assertSee('Halesi Liquors')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
        $this->get('/not-a-route')->assertNotFound();
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->get('/admin')->assertRedirect(route('login'));
        $this->postJson('/admin/products/1/images')->assertUnauthorized();
        $this->get('/admin/login')->assertOk()->assertSee('name="_token"', false);
    }

    public function test_trusted_command_and_login_logout(): void
    {
        $password = 'fixture password only';
        $this->artisan('admin:provision', ['email' => 'Owner@Example.test'])
            ->expectsQuestion('New password', $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertSuccessful();

        $administrator = Administrator::query()->sole();
        $this->assertSame('owner@example.test', $administrator->email);
        $this->assertNotSame($password, $administrator->password);
        $this->assertTrue(Hash::check($password, $administrator->password));

        $this->post('/admin/login', ['email' => 'OWNER@example.test', 'password' => $password])->assertRedirect(route('admin.home'));
        $this->assertAuthenticatedAs($administrator);
        $this->get('/admin')->assertOk()->assertSee('Sign out');
        $this->post('/admin/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_throttles_repeated_failures(): void
    {
        $payload = ['email' => 'unknown@example.test', 'password' => 'invalid password'];
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/admin/login', $payload)->assertUnprocessable()->assertJsonValidationErrors('email');
        }
        $this->postJson('/admin/login', $payload)->assertTooManyRequests()->assertHeader('Retry-After');
        $this->assertGuest();
    }

    public function test_forgery_middleware_rejects_posts_without_a_matching_token(): void
    {
        // Laravel ordinarily bypasses forgery middleware in automated tests.
        $this->app->instance('env', 'local');
        $payload = ['email' => 'owner@example.test', 'password' => 'fixture password only'];

        $this->withSession(['_token' => 'fixture-csrf-token']);
        $this->postJson('/admin/login', $payload)->assertStatus(419);
        $this->postJson('/admin/login', $payload + ['_token' => 'wrong'])->assertStatus(419);
        $this->postJson('/admin/login', $payload + ['_token' => 'fixture-csrf-token'])->assertUnprocessable();

        $this->actingAs(Administrator::create($payload));
        $this->postJson(route('admin.product-images.store', $this->product()))->assertStatus(419);
    }

    public function test_image_upload_reencodes_and_resizes_the_file(): void
    {
        Storage::fake('local');
        $administrator = Administrator::create(['email' => 'owner@example.test', 'password' => 'fixture password only']);
        $product = $this->product(['published_at' => now()]);

        $response = $this->actingAs($administrator)->postJson(route('admin.product-images.store', $product), [
            'image' => UploadedFile::fake()->image('fixture.png', 1700, 400),
            'alt_text' => 'Fixture bottle',
        ])->assertCreated()->assertJsonPath('width', 1600)->assertJsonPath('height', 376);

        $path = ProductImageUpload::path($response->json('object_key'));
        Storage::disk('local')->assertExists($path);
        $this->assertSame(IMAGETYPE_WEBP, getimagesizefromstring(Storage::disk('local')->get($path))[2]);
        $url = route('product-images.show', $response->json('object_key'));
        $this->get($url)->assertOk();
        $card = $this->get($url.'?size=card')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertSame([640, 150, IMAGETYPE_WEBP], array_slice(getimagesizefromstring($card->getContent()), 0, 3));
        $this->assertLessThan(strlen(Storage::disk('local')->get($path)), strlen($card->getContent()));
        $headers = ['If-None-Match' => $card->getEtag()];
        $this->get($url.'?size=card', $headers)->assertStatus(304);
        $product->update(['archived_at' => now()]);
        $this->get($url.'?size=card', $headers)->assertNotFound();
    }

    public function test_image_upload_rejects_disallowed_names_bytes_and_dimensions(): void
    {
        Storage::fake('local');
        $this->actingAs(Administrator::create(['email' => 'owner@example.test', 'password' => 'fixture password only']));
        $url = route('admin.product-images.store', $this->product());

        foreach ([
            UploadedFile::fake()->createWithContent('bad.jpg', 'invalid bytes'),
            UploadedFile::fake()->createWithContent('vector.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
            UploadedFile::fake()->image('large.png', 2500, 2000),
            UploadedFile::fake()->image('oversize.png')->size(5121),
        ] as $file) {
            $this->postJson($url, ['image' => $file, 'alt_text' => 'Fixture'])
                ->assertUnprocessable()->assertJsonValidationErrors('image');
        }

        $image = UploadedFile::fake()->image('unsafe.png');
        $unsafeName = new UploadedFile($image->getPathname(), '../unsafe.php', 'image/png', null, true);
        $this->postJson($url, ['image' => $unsafeName, 'alt_text' => 'Fixture'])
            ->assertUnprocessable()->assertJsonValidationErrors('image');

        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    private function product(array $attributes = []): Product
    {
        $category = Category::query()->firstOrCreate(['slug' => 'fixtures'], ['name' => 'Fixture category']);

        return $category->products()->create($attributes + ['slug' => 'fixture', 'name' => 'Fixture bottle', 'brand' => 'Fixture brand']);
    }
}
