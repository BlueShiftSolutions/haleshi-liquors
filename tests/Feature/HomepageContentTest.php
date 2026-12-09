<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_publish_and_restore_unicode_homepage_copy(): void
    {
        $store = StoreSetting::create(['business_name' => 'Haleshi Liquors', 'address' => 'Keep this address']);
        $edit = route('admin.homepage-content.edit');
        $update = route('admin.homepage-content.update');
        $restore = route('admin.homepage-content.restore');
        $copy = [
            'heading' => "हलेसी लिकर्स\nYour local bottle shop",
            'description' => "नेपाली सामग्री 🥂\n<script>alert(1)</script>",
            'search_heading' => 'सूचीमा खोज्नुहोस्',
            'search_placeholder' => 'नाम वा ब्रान्ड',
            'search_button' => 'खोज्नुहोस्',
            'catalogue_link' => 'पूरा सूची हेर्नुहोस्',
        ];

        $this->get($edit)->assertRedirect(route('login'));
        $this->put($update, $copy)->assertRedirect(route('login'));
        $this->delete($restore)->assertRedirect(route('login'));

        $admin = Administrator::create(['email' => 'homepage@example.test', 'password' => 'test-password-only']);
        $this->actingAs($admin)->get($edit)->assertOk()->assertSee('Live preview');
        $this->get('/')->assertOk()->assertSee("Your local\nbottle shop.");

        $this->put($update, $copy)->assertRedirect($edit);
        $this->assertSame($copy, $store->fresh()->homepage_content);
        $this->get($edit)->assertOk()->assertSee($copy['heading']);
        $page = $this->get('/')->assertOk()->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('action="'.route('catalogue').'"', false)
            ->assertSee('name="q"', false);
        foreach ($copy as $value) {
            $page->assertSee($value);
        }

        $this->from($edit)->put($update, ['heading' => ['invalid']] + $copy)->assertRedirect($edit)
            ->assertSessionHasErrors('heading');
        $this->get($edit)->assertOk();
        $this->assertSame($copy, $store->fresh()->homepage_content);

        $this->delete($restore)->assertRedirect($edit);
        $this->assertNull($store->fresh()->homepage_content);
        $this->assertSame('Keep this address', $store->fresh()->address);
        $this->get('/')->assertSee("Your local\nbottle shop.")->assertDontSee($copy['heading']);
    }
}
