<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Services\ProductImageUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_routes_require_authentication_and_disable_indexing(): void
    {
        foreach (['/admin', '/admin/products', '/admin/products/create', '/admin/categories', '/admin/settings', '/admin/password'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $this->postJson('/admin/products', [])->assertUnauthorized();
        $this->putJson('/admin/settings', [])->assertUnauthorized();
        $this->putJson('/admin/password', [])->assertUnauthorized();
        $this->get('/admin/products/1/images/1')->assertRedirect(route('login'));
        $this->actingAs($this->administrator())->get('/admin')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_dashboard_counts_real_products_and_inventory(): void
    {
        $category = $this->category();
        $live = $category->products()->create($this->productData($category) + ['published_at' => now()]);
        $live->variants()->create(['volume_ml' => 375, 'price_npr' => '420.25', 'in_stock' => true]);
        $category->products()->create(['name' => 'Pending fixture', 'slug' => 'pending-fixture', 'brand' => 'Fixture']);
        $category->products()->create(['name' => 'Archived fixture', 'slug' => 'archived-fixture', 'brand' => 'Fixture', 'published_at' => now(), 'archived_at' => now()]);

        $this->actingAs($this->administrator())->get('/admin')->assertOk()
            ->assertViewHas('stats', [
                'Total products' => 3, 'Published products' => 1, 'In-stock products' => 1,
                'Out-of-stock products' => 1, 'Total categories' => 1, 'Draft products' => 1,
            ])->assertSee('Pending fixture');
        $this->get('/admin/products?stock=out&status=draft')->assertOk()->assertSee('Pending fixture')->assertDontSee('Archived fixture');
        $this->get('/admin/products?q=One&category='.$category->id)->assertOk()->assertSee('Fixture One')->assertDontSee('Pending fixture');
    }

    public function test_product_create_edit_stock_price_and_visibility_lifecycle(): void
    {
        $this->actingAs($this->administrator());
        $category = $this->category();
        $data = $this->productData($category) + ['is_featured' => '1', 'variants' => [
            ['volume_ml' => '375', 'price_npr' => '420.25', 'in_stock' => '1'],
            ['volume_ml' => '750', 'price_npr' => '810.70'],
        ]];
        $this->post('/admin/products', $data)->assertRedirect();
        $product = Product::query()->sole();
        $this->assertNull($product->published_at);
        $this->assertSame('810.70', $product->variants()->where('volume_ml', 750)->sole()->price_npr);
        $this->get('/catalogue/fixture-one')->assertNotFound();
        $this->post(route('admin.products.status', $product), ['action' => 'publish'])->assertRedirect();
        $this->get('/catalogue/fixture-one?size=375')->assertOk()->assertSee('420.25')->assertSee('In stock');
        $this->get('/')->assertSee('Fixture One');

        $data['name'] = 'Fixture Two';
        $data['variants'] = [['volume_ml' => '375', 'price_npr' => '430.02']];
        $this->put(route('admin.products.update', $product), $data)->assertRedirect();
        $this->assertDatabaseCount('product_variants', 1);
        $this->get('/catalogue/fixture-one')->assertOk()->assertSee('Fixture Two')->assertSee('430.02')->assertSee('Out of stock');
        $this->post(route('admin.products.status', $product), ['action' => 'unpublish'])->assertRedirect();
        $this->get('/catalogue/fixture-one')->assertNotFound();
        $this->post(route('admin.products.status', $product), ['action' => 'publish']);
        $this->post(route('admin.products.status', $product), ['action' => 'archive'])->assertRedirect();
        $this->get('/catalogue/fixture-one')->assertNotFound();
        $this->postJson(route('admin.products.status', $product), ['action' => 'publish'])->assertJsonValidationErrors('action');
        $this->post(route('admin.products.status', $product), ['action' => 'restore'])->assertRedirect();
        $this->assertNull($product->fresh()->archived_at);
        $this->assertNull($product->fresh()->published_at);
    }

    public function test_product_validation_rejects_invalid_price_size_category_and_slug(): void
    {
        $this->actingAs($this->administrator());
        $category = $this->category();
        $this->postJson('/admin/products', array_replace($this->productData($category), [
            'category_id' => 9999, 'slug' => 'Invalid Slug', 'variants' => [
                ['volume_ml' => 375, 'price_npr' => '12.345'],
                ['volume_ml' => 375, 'price_npr' => '-2'],
            ],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['category_id', 'slug', 'variants.0.price_npr', 'variants.1.volume_ml']);
        $this->postJson('/admin/products', array_replace($this->productData($category), ['slug' => 'demo-reserved']))
            ->assertJsonValidationErrors('slug');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_category_management_orders_public_categories_and_blocks_deleting_assigned_category(): void
    {
        $this->actingAs($this->administrator());
        $first = $this->category();
        $this->post('/admin/categories', ['name' => 'Second group', 'slug' => 'second-group'])->assertRedirect();
        $second = Category::where('slug', 'second-group')->sole();
        $this->put(route('admin.categories.update', $second), ['name' => 'Second edited', 'slug' => 'second-group'])->assertRedirect();
        $first->products()->create($this->productData($first) + ['published_at' => now()]);
        $second->products()->create(['name' => 'Second product', 'brand' => 'Fixture', 'slug' => 'second-product', 'published_at' => now()]);
        $this->post(route('admin.categories.move', $second), ['direction' => 'up'])->assertRedirect();
        $this->assertSame($second->id, Category::query()->ordered()->first()->id);
        $this->get('/')->assertSeeInOrder(['Second edited', 'First group']);
        $this->deleteJson(route('admin.categories.destroy', $second))->assertJsonValidationErrors('category');

        $empty = Category::create(['name' => 'Empty', 'slug' => 'empty']);
        $this->delete(route('admin.categories.destroy', $empty))->assertRedirect();
        $this->assertModelMissing($empty);
    }

    public function test_product_images_can_be_previewed_reordered_replaced_and_removed(): void
    {
        Storage::fake('local');
        $this->actingAs($this->administrator());
        $category = $this->category();
        $product = $category->products()->create($this->productData($category));
        $other = $category->products()->create(['name' => 'Other', 'slug' => 'other', 'brand' => 'Fixture']);
        foreach (['One', 'Two'] as $label) {
            $this->post('/admin/products/'.$product->id.'/images', [
                'image' => UploadedFile::fake()->image('photo.jpg', 300, 400), 'alt_text' => $label,
            ])->assertRedirect();
        }
        [$first, $second] = $product->images()->get()->all();
        $this->get(route('admin.product-images.preview', [$other, $first->id]))->assertNotFound();
        $this->get(route('admin.product-images.preview', [$product, $first->id]))->assertOk();
        $this->get(route('product-images.show', $first->object_key))->assertNotFound();
        $this->post(route('admin.product-images.move', [$product, $second->id]), ['direction' => 'up'])->assertRedirect();
        $this->assertSame($second->id, $product->images()->first()->id);
        $this->put(route('admin.product-images.replace', [$product, $second->id]), [
            'image' => UploadedFile::fake()->image('replacement.png', 500, 400), 'alt_text' => 'Replacement',
        ])->assertRedirect();
        $new = $second->fresh();
        $this->assertSame('Replacement', $new->alt_text);
        Storage::disk('local')->assertMissing(ProductImageUpload::path($second->object_key));
        Storage::disk('local')->assertExists(ProductImageUpload::path($new->object_key));
        $this->post(route('admin.products.status', $product), ['action' => 'publish']);
        $this->get(route('product-images.show', $new->object_key))->assertOk();
        $this->delete(route('admin.product-images.destroy', [$product, $new->id]))->assertRedirect();
        $this->get(route('product-images.show', $new->object_key))->assertNotFound();
        Storage::disk('local')->assertMissing(ProductImageUpload::path($new->object_key));
    }

    public function test_settings_update_public_branding_hours_links_and_images(): void
    {
        Storage::fake('local');
        $this->actingAs($this->administrator());
        $this->put('/admin/settings', [
            'business_name' => 'Fixture Shop', 'description' => 'Fixture description.',
            'address' => 'Fixture address', 'phone' => '+977 1234567', 'maps_place_id' => 'Test_place',
            'instagram_url' => 'https://www.instagram.com/fixture/',
            'hours' => [['iso_weekday' => '1', 'opens_at' => '09:00', 'closes_at' => '17:00']],
            'logo' => UploadedFile::fake()->image('logo.png', 300, 100),
            'hero' => UploadedFile::fake()->image('hero.jpg', 900, 500),
        ])->assertRedirect(route('admin.settings.edit'));

        $store = StoreSetting::findOrFail(1);
        $this->get('/')->assertOk()->assertSee('Fixture Shop')->assertSee('Fixture description.')
            ->assertSee('/store-media/hero/'.$store->hero_key)->assertSee('Instagram');
        $this->get('/catalogue')->assertSee('Fixture Shop')->assertSee('/store-media/logo/'.$store->logo_key);
        $this->get('/contact')->assertSee('Fixture address')->assertSee('Test_place')->assertSee('9:00 AM – 5:00 PM');
        $this->get(route('store-media.show', ['logo', $store->logo_key]))->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get(route('store-media.show', ['hero', $store->logo_key]))->assertNotFound();
        $url = route('store-media.show', ['hero', $store->hero_key]);
        $small = $this->get($url.'?w=400')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertSame([400, 222, IMAGETYPE_WEBP], array_slice(getimagesizefromstring($small->getContent()), 0, 3));
        $this->assertSame(86400, $small->getMaxAge());
        $headers = ['If-None-Match' => $small->getEtag()];
        $this->get($url.'?w=400', $headers)->assertStatus(304);
        $this->get($url.'?w=640', $headers)->assertOk();
        $this->put('/admin/settings', [
            'remove_logo' => '1',
            'hero' => UploadedFile::fake()->image('new.png', 800, 640),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->get($url.'?w=400', $headers)->assertNotFound();
        $this->get(route('store-media.show', ['hero', $store->fresh()->hero_key]).'?w=400', $headers)->assertOk();
        $this->get(route('store-media.show', ['logo', $store->logo_key]))->assertNotFound();
        Storage::disk('local')->assertMissing('store-brand/'.$store->logo_key.'.webp');
    }

    public function test_settings_reject_invalid_social_targets_and_overlapping_overnight_hours(): void
    {
        $this->actingAs($this->administrator());
        $this->putJson('/admin/settings', ['instagram_url' => 'https://www.instagram.com@unrelated.test/user'])
            ->assertJsonValidationErrors('instagram_url');
        $this->putJson('/admin/settings', ['hours' => [
            ['iso_weekday' => 7, 'opens_at' => '22:00', 'closes_at' => '02:00', 'closes_next_day' => '1'],
            ['iso_weekday' => 1, 'opens_at' => '01:00', 'closes_at' => '03:00'],
        ]])->assertJsonValidationErrors('hours');
        $this->assertDatabaseCount('store_settings', 0);
    }

    public function test_password_change_requires_current_password_and_keeps_current_session(): void
    {
        $account = $this->administrator();
        $this->actingAs($account)->get('/admin/password')->assertOk();
        $change = [
            'current_password' => 'wrong password', 'password' => 'next fixture password',
            'password_confirmation' => 'next fixture password',
        ];
        $this->putJson('/admin/password', $change)->assertJsonValidationErrors('current_password');
        $this->put('/admin/password', array_replace($change, ['current_password' => 'fixture password only']))
            ->assertRedirect(route('admin.password.edit'));
        $this->assertTrue(Hash::check('next fixture password', $account->fresh()->password));
        $this->get('/admin/password')->assertOk()->assertSee('Password changed.');
    }

    public function test_invalid_html_submissions_show_errors_and_admin_writes_require_csrf(): void
    {
        $this->actingAs($this->administrator());
        $this->from('/admin/products/create')
            ->post('/admin/products', ['name' => ['malformed'], 'variants' => 'malformed'])
            ->assertRedirect('/admin/products/create')->assertSessionHasErrors(['name', 'variants']);
        $errors = new ViewErrorBag;
        $errors->put('default', new MessageBag(['name' => 'Enter a name.']));
        $this->withSession(['errors' => $errors, '_old_input' => ['name' => ['malformed'], 'variants' => 'malformed']])
            ->get('/admin/products/create')->assertOk();
        $this->get('/admin/products?stock=invalid')->assertRedirect('/admin/products')->assertSessionHasErrors('stock');

        // Enable normal middleware behavior for this test instead of Laravel's test-environment bypass.
        $this->app->instance('env', 'local');
        $this->postJson('/admin/products', [])->assertStatus(419);
        $this->putJson('/admin/settings', [])->assertStatus(419);
    }

    private function administrator(): Administrator
    {
        return Administrator::create(['email' => 'owner@example.test', 'password' => 'fixture password only']);
    }

    private function category(): Category
    {
        return Category::create(['name' => 'First group', 'slug' => 'first-group']);
    }

    private function productData(Category $category): array
    {
        return ['category_id' => $category->id, 'name' => 'Fixture One', 'slug' => 'fixture-one', 'brand' => 'Fixture'];
    }
}
