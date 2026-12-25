<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Services\GoogleReviews;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReviewsTest extends TestCase
{
    use RefreshDatabase;

    private const ID = 'test_place_12345';
    private const URL = 'https://search.google.com/local/writereview?placeid='.self::ID;
    private const HEADERS = ['X-Requested-With' => 'XMLHttpRequest'];

    private function enable(): void
    {
        config(['reviews.key' => 'server-only-fixture']);
        DB::table('review_settings')->update(['enabled' => true, 'place_id' => self::ID, 'review_url' => self::URL]);
    }

    public function test_disabled_by_default_and_admin_configuration_is_guarded(): void
    {
        Http::fake();
        config(['reviews.key' => null]);
        $this->get('/')->assertOk()->assertDontSee('data-reviews', false);
        $this->postJson('/reviews', [], self::HEADERS)->assertStatus(503);
        $this->get('/admin/reviews')->assertRedirect('/admin/login');
        $this->actingAs(Administrator::create(['email' => 'admin@example.test', 'password' => 'test-password-only']));
        $this->get('/admin/reviews')->assertOk()->assertSee('0 / 30')->assertSee('0 / 900');
        $values = ['enabled' => 1, 'daily_limit' => 30, 'monthly_limit' => 900, 'place_id' => self::ID, 'review_url' => self::URL];
        $this->put('/admin/reviews', $values)->assertSessionHasErrors('enabled');
        config(['reviews.key' => 'server-only-fixture']);
        $this->put('/admin/reviews', ['daily_limit' => 31, 'monthly_limit' => 901] + $values)
            ->assertSessionHasErrors(['daily_limit', 'monthly_limit']);
        $this->put('/admin/reviews', ['review_url' => 'https://g.page.evil.test/r/a/review'] + $values)
            ->assertSessionHasErrors('review_url');
        $this->put('/admin/reviews', $values)->assertSessionHasNoErrors();
        $this->get('/website-reviews')->assertSee('Show Reviews')->assertSee(self::URL)->assertDontSee('server-only-fixture');
        $this->put('/admin/reviews', ['enabled' => 0] + $values)->assertSessionHasNoErrors();
        $this->get('/website-reviews')->assertDontSee('Show Reviews');
        Http::assertNothingSent();
    }

    public function test_only_one_explicit_request_with_minimal_fields_and_no_storage(): void
    {
        $this->enable();
        Http::fake(['places.googleapis.com/*' => Http::response(['id' => self::ID, 'reviews' => array_fill(0, 6, [])])]);
        $home = $this->get('/website-reviews')->assertSee('Write a Review');
        $cookie = config('session.cookie');
        $this->withCredentials()->withCookie($cookie, $home->getCookie($cookie)->getValue());
        Http::assertNothingSent();
        $this->postJson('/reviews', [], self::HEADERS)->assertOk()->assertJsonCount(5, 'reviews')
            ->assertHeader('Cache-Control', 'no-store, private')->assertDontSee('server-only-fixture');
        $this->postJson('/reviews', [], self::HEADERS)->assertStatus(429);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === 'https://places.googleapis.com/v1/places/'.self::ID
            && $request->hasHeader('X-Goog-Api-Key', 'server-only-fixture') && $request->hasHeader('X-Goog-FieldMask'));
        $this->assertDatabaseHas('review_settings', ['daily_used' => 1, 'monthly_used' => 1]);
    }

    public function test_daily_monthly_rollover_and_failures_count_without_retries(): void
    {
        $this->enable();
        Http::fake(['*' => Http::response([], 500)]);
        DB::table('review_settings')->update(['daily_limit' => 1, 'monthly_limit' => 2]);
        $this->travelTo(now('Asia/Kathmandu')->setDate(2026, 6, 9)->setTime(23, 59));
        $service = app(GoogleReviews::class);
        $this->assertNull($service->fetch());
        $this->assertNull($service->fetch());
        Http::assertSentCount(1);
        $this->travel(2)->minutes();
        $service->fetch();
        $this->travel(1)->day();
        $service->fetch();
        Http::assertSentCount(2);
        $this->travel(1)->month();
        $service->fetch();
        Http::assertSentCount(3);
        $this->assertDatabaseHas('review_settings', ['daily_used' => 1, 'monthly_used' => 1]);
    }

    public function test_missing_key_and_mismatched_place_fail_closed(): void
    {
        $this->enable();
        Http::fake(['*' => Http::response(['id' => 'different_place'])]);
        config(['reviews.key' => null]);
        $this->assertNull(app(GoogleReviews::class)->fetch());
        Http::assertNothingSent();
        config(['reviews.key' => 'server-only-fixture']);
        $this->assertNull(app(GoogleReviews::class)->fetch());
        Http::assertSentCount(1);
        $this->assertDatabaseHas('review_settings', ['daily_used' => 1, 'monthly_used' => 1]);
    }

    public function test_rejects_cross_site_and_throttles_without_contacting_google(): void
    {
        $this->enable();
        Http::fake();
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/reviews', [], self::HEADERS + ['Sec-Fetch-Site' => 'cross-site'])->assertForbidden();
        }
        $this->postJson('/reviews', [], self::HEADERS)->assertStatus(429);
        Http::assertNothingSent();
    }
}
