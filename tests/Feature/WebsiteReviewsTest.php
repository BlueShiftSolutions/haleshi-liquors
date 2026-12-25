<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\WebsiteReview;
use App\Services\WebsiteReviews;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WebsiteReviewsTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/website-reviews';
    private const ADMIN = '/admin/website-reviews';
    private const INPUT = ['visitor_name' => 'परीक्षण', 'rating' => '5', 'review_text' => 'यो केवल परीक्षण सामग्री हो।'];

    public function test_reviews_are_only_on_the_dedicated_page_with_navigation_and_seo(): void
    {
        Http::fake();
        $home = $this->get('/')->assertOk()->assertDontSee('Write a Review')
            ->assertDontSee('View Google Reviews')->assertDontSee('id="customer-reviews"', false)
            ->assertSessionMissing('website_review_opened');
        $this->assertSame(2, substr_count($home->getContent(), '>Reviews</a>'));
        $page = $this->get(self::PATH)->assertOk()->assertSee('Write a Review')->assertSee('View Google Reviews')
            ->assertSee('Customer Reviews | Halesi Liquors')->assertSee('property="og:description"', false)
            ->assertSee('rel="canonical" href="'.url(self::PATH).'"', false);
        $this->assertSame(2, preg_match_all('/aria-current="page"\s*>Reviews</', $page->getContent()));
        $this->get('/sitemap.xml')->assertSee('/website-reviews');
        Http::assertNothingSent();
    }

    private function openForm(): void
    {
        $response = $this->get(self::PATH)->assertOk();
        $cookie = config('session.cookie');
        $this->withCookie($cookie, $response->getCookie($cookie)->getValue());
        $this->travel(3)->seconds();
    }

    private function admin(): void
    {
        $this->actingAs(Administrator::create(['email' => 'reviews@example.test', 'password' => 'review-test-only']));
    }

    public function test_visitor_publishes_immediately_without_google_or_login(): void
    {
        Http::fake();
        $before = DB::table('review_settings')->first();
        $this->get(self::PATH)->assertSee('No website reviews yet')->assertDontSee('0.0 / 5')
            ->assertSee('query_place_id=ChIJdc3CCzwb6zkROSWZURMn8PE')
            ->assertSee('target="_blank" rel="noopener noreferrer"', false)->assertDontSee('data-reviews', false);
        $this->openForm();
        $this->post(self::PATH, self::INPUT)->assertRedirect(route('website-reviews.index').'#customer-reviews');
        $this->get(self::PATH)->assertSee(self::INPUT['review_text'])->assertSee('5.0')->assertSee('now published');
        $this->get(self::PATH)->assertSee(self::INPUT['visitor_name']);
        $this->assertEquals($before, DB::table('review_settings')->first());
        Http::assertNothingSent();
    }

    public function test_validation_honeypot_and_url_rejection(): void
    {
        config(['website_reviews.attempts_per_minute' => 100]);
        $this->openForm();
        foreach ([
            'visitor_name' => ['', 'x', str_repeat('a', 81), 'www.example.org', []],
            'rating' => [0, 6, '2.5', 'bad', ''],
            'review_text' => ['', '123456789', str_repeat('a', 1001), 'https://example.com', 'visit www.example.com', 'visit example.org/path', []],
            'company_site' => ['filled'],
        ] as $key => $values) {
            foreach ($values as $value) {
                $this->post(self::PATH, [$key => $value] + self::INPUT)->assertSessionHasErrors($key);
            }
        }
        $this->assertDatabaseCount('website_reviews', 0);
        $this->assertDatabaseCount('website_review_limits', 0);
    }

    public function test_minimum_rating_and_escaped_content_on_both_surfaces(): void
    {
        $this->openForm();
        $text = '<script>alert(1)</script>';
        $this->post(self::PATH, ['rating' => '1', 'visitor_name' => '<b>Test</b>', 'review_text' => $text])->assertSessionHasNoErrors();
        $this->get(self::PATH)->assertSee($text)->assertDontSee($text, false)->assertSee('1.0');
        $this->admin();
        $this->get(self::ADMIN)->assertSee($text)->assertDontSee($text, false)->assertSee('<b>Test</b>');
    }

    public function test_timing_session_replay_and_rolling_expiry(): void
    {
        $this->post(self::PATH, self::INPUT)->assertSessionHasErrors('review_text');
        $this->openForm();
        $this->post(self::PATH, self::INPUT)->assertSessionHasNoErrors();
        $this->post(self::PATH, ['review_text' => 'another test string'] + self::INPUT)->assertSessionHasErrors('review_text');
        $this->assertDatabaseCount('website_reviews', 1);
        $this->travel(24)->hours();
        $this->openForm();
        $this->post(self::PATH, self::INPUT)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('website_reviews', 2);
        $this->assertDatabaseCount('website_review_limits', 1);
    }

    public function test_normalized_replay_and_ip_limit_across_sessions(): void
    {
        foreach (['Test   string one', 'test STRING one', 'test string two', 'test string three', 'test string four'] as $i => $text) {
            $this->openForm();
            $response = $this->post(self::PATH, ['review_text' => $text] + self::INPUT);
            if (in_array($i, [1, 4])) {
                $response->assertSessionHasErrors('review_text');
            } else {
                $response->assertSessionHasNoErrors();
            }
            $this->app['session']->regenerate();
            $this->defaultCookies = [];
        }
        $this->assertDatabaseCount('website_reviews', 3);
    }

    public function test_untrusted_forwarding_headers_cannot_rotate_the_attempt_bucket(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.13']);
        for ($i = 1; $i <= 6; $i++) {
            $response = $this->withHeaders([
                'Forwarded' => 'for=198.51.100.'.$i,
                'X-Forwarded-For' => '198.51.100.'.$i,
                'X-Real-IP' => '203.0.113.'.$i,
            ])->post(self::PATH);
            $this->assertSame('192.0.2.13', request()->ip());
            $response->assertStatus($i === 6 ? 429 : 302);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.14'])->post(self::PATH)->assertRedirect();
    }

    public function test_forwarded_address_after_edge_replacement(): void
    {
        $request = \Illuminate\Http\Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '10.0.0.2',
            'HTTP_X_FORWARDED_FOR' => '192.0.2.50',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_REAL_IP' => '203.0.113.4',
        ]);
        $previous = $request::getTrustedProxies();
        $mask = $request::getTrustedHeaderSet();
        try {
            $request::setTrustedProxies(['10.0.0.2'], $request::HEADER_X_FORWARDED_PROTO | $request::HEADER_X_FORWARDED_FOR);
            $this->assertSame('192.0.2.50', $request->ip());
            $this->assertTrue($request->isSecure());
        } finally {
            $request::setTrustedProxies($previous, $mask);
        }
    }

    public function test_hourly_scheduler_prunes_only_expired_fingerprints_even_while_paused(): void
    {
        Http::fake();
        $this->openForm();
        $this->travelTo(now()->startOfHour()->addHour());
        $this->post(self::PATH, self::INPUT)->assertSessionHasNoErrors();
        $expires = now()->addHours(24);
        $row = DB::table('website_review_limits')->first();
        $this->assertSame($expires->toDateTimeString(), $row->expires_at);
        foreach (['session_hash', 'network_hash', 'text_hash'] as $key) {
            $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $row->$key);
        }
        DB::table('website_review_controls')->update(['accepting' => false]);
        DB::table('website_review_limits')->insert([
            'session_hash' => str_repeat('a', 64), 'network_hash' => str_repeat('b', 64),
            'text_hash' => str_repeat('c', 64), 'expires_at' => $expires->copy()->addMinute(),
        ]);
        $this->travelTo($expires->copy()->subSecond());
        $this->artisan('schedule:run')->assertSuccessful();
        $this->assertDatabaseCount('website_review_limits', 2);
        $this->travelTo($expires);
        $this->artisan('schedule:run')->assertSuccessful();
        $this->assertDatabaseCount('website_review_limits', 1);
        $this->assertDatabaseMissing('website_review_limits', ['id' => $row->id]);
        $this->travel(1)->hour();
        $this->artisan('schedule:run')->assertSuccessful();
        $this->assertDatabaseCount('website_review_limits', 0);
        $this->assertDatabaseCount('website_reviews', 1);
        Http::assertNothingSent();
    }

    public function test_attempt_limit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(self::PATH)->assertRedirect();
        }
        $this->post(self::PATH)->assertStatus(429);
    }

    public function test_summary_and_pagination(): void
    {
        foreach (range(1, 13) as $id) {
            WebsiteReview::create(['visitor_name' => "Fixture-$id-end", 'rating' => $id === 1 ? 1 : 5] + self::INPUT);
        }
        $this->get(self::PATH)->assertSee('4.7')->assertSee('13 reviews')->assertSeeInOrder(['Fixture-13-end', 'Fixture-8-end']);
        $this->get(self::PATH)->assertSee('Fixture-2-end')->assertDontSee('Fixture-1-end');
        $this->get(self::PATH.'?page=2')->assertSee('Fixture-1-end')->assertDontSee('Fixture-2-end')
            ->assertSee('rel="canonical" href="'.url(self::PATH).'?page=2"', false);
        $this->admin();
        $this->get(self::ADMIN)->assertSee('Fixture-2-end')->assertDontSee('Fixture-1-end');
        $this->get(self::ADMIN.'?page=2')->assertSee('Fixture-1-end');
    }

    public function test_confirmed_admin_deletion_and_emergency_switch(): void
    {
        Http::fake();
        $entry = WebsiteReview::create(self::INPUT);
        $url = self::ADMIN.'/'.$entry->id;
        $switch = self::ADMIN.'/submissions';
        $this->get(self::ADMIN)->assertRedirect('/admin/login');
        $this->delete($url)->assertRedirect('/admin/login');
        $this->put($switch, ['accepting' => 0])->assertRedirect('/admin/login');
        $this->admin();
        $this->delete($url, ['confirm_delete' => '999'])->assertSessionHasErrors('confirm_delete');
        $this->delete($url)->assertSessionHasErrors('confirm_delete');
        $this->put($switch, ['accepting' => 0])->assertRedirect();
        $this->get(self::PATH)->assertSee('temporarily paused')->assertSee(self::INPUT['review_text'])->assertDontSee('id="review-form"', false);
        $this->post(self::PATH, self::INPUT)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->openForm();
        $this->post(self::PATH, self::INPUT)->assertSessionHasErrors('review_text');
        $this->actingAs(Administrator::firstOrFail());
        $this->put($switch, ['accepting' => 1])->assertRedirect();
        $this->get(self::PATH)->assertDontSee('id="review-form"', false);
        $this->assertDatabaseHas('website_review_controls', ['id' => 1, 'accepting' => true]);
        $this->from(self::ADMIN.'?page=2')->delete($url, ['confirm_delete' => (string) $entry->id])
            ->assertRedirect(route('admin.website-reviews.index'));
        $this->assertDatabaseCount('website_reviews', 0);
        $this->assertNull(WebsiteReview::summary()->average);
        Http::assertNothingSent();
    }

    public function test_failed_insert_rolls_back_quota_and_duplicate_check_is_serialized(): void
    {
        $this->openForm();
        $service = app(WebsiteReviews::class);
        try {
            $service->publish(request(), ['rating' => 9] + self::INPUT);
            $this->fail('The database must reject invalid ratings.');
        } catch (\Illuminate\Database\QueryException) {
            $this->assertDatabaseCount('website_review_limits', 0);
        }
        DB::enableQueryLog();
        $service->publish(request(), self::INPUT);
        $this->assertStringContainsString('for update', strtolower(DB::getQueryLog()[0]['query']));
        $this->expectException(ValidationException::class);
        $service->publish(request(), self::INPUT);
    }
}
