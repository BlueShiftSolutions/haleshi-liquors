<?php

namespace Tests\Feature;

use App\Models\AboutPage;
use App\Models\Administrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_draft_publish_images_ordering_and_removal(): void
    {
        Storage::fake('local');
        $admin = Administrator::create(['email' => 'about@example.test', 'password' => 'fixture password only']);
        $this->get('/about')->assertOk()->assertSee('About Halesi Liquors')->assertSee('Plan your visit');
        $this->get(route('admin.about-page.preview'))->assertRedirect(route('login'));
        $this->post(route('admin.about-page.publish'), ['revision' => 1])->assertRedirect(route('login'));

        $this->actingAs($admin)->get(route('admin.about-page.edit'))->assertOk()->assertSee('Website Content');
        $copy = [
            'revision' => 1,
            'title' => 'हलेसी लिकर्स · About us',
            'intro' => 'हाम्रो सङ्ग्रह र पसलबारे पढ्नुहोस्।',
            'visit_heading' => 'भेटको योजना',
            'visit_description' => 'पसलमा आउनुहोस्।',
            'catalogue_label' => 'सूची',
            'catalogue_url' => '/catalogue?category=beer',
            'contact_label' => 'Contact us',
            'contact_url' => '/contact',
            'seo_title' => 'हलेसी लिकर्सको परिचय',
            'seo_description' => 'हाम्रो कथा र पसल भ्रमणको जानकारी।',
            'sections' => [
                ['title' => 'पहिलो खण्ड', 'enabled' => '1', 'body' => '**स्वागत** <script>alert(1)</script> [bad](javascript:alert%281%29)'],
                ['title' => 'दोस्रो खण्ड', 'enabled' => '1', 'image' => UploadedFile::fake()->image('section.png', 900, 600), 'alt' => 'पसलको फोटो'],
                ['title' => 'Disabled section', 'enabled' => '0', 'image' => UploadedFile::fake()->image('disabled.png')],
                ['title' => '', 'body' => '', 'enabled' => '1'],
            ],
        ];
        $this->put(route('admin.about-page.save'), $copy)->assertRedirect(route('admin.about-page.edit'))->assertSessionHasNoErrors();
        $page = AboutPage::findOrFail(1);
        [$first, $second, $disabled] = $page->draft['sections'];
        $key = $second['photo']['key'];
        $disabledKey = $disabled['photo']['key'];
        $media = route('about.media', $key);
        $preview = $this->get(route('admin.about-page.preview'))->assertOk()
            ->assertSeeInOrder(['पहिलो खण्ड', 'दोस्रो खण्ड'])->assertSee('<strong>स्वागत</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('href="javascript:', false)
            ->assertDontSee('Disabled section')
            ->assertSee('पसलको फोटो')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame(2, substr_count($preview->getContent(), '<section class="about-section'));
        $this->get(route('admin.about-page.media', $key))->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get($media)->assertNotFound();
        $this->get('/about')->assertDontSee($copy['title']);

        $save = $copy;
        $save['revision'] = $page->revision;
        $save['sections'] = [
            ['id' => $second['id'], 'title' => $second['title'], 'enabled' => '1', 'alt' => $second['photo']['alt']],
            ['id' => $first['id'], 'title' => $first['title'], 'body' => $first['body'], 'enabled' => '1'],
            ['id' => $disabled['id'], 'title' => $disabled['title'], 'enabled' => '0'],
        ];
        $this->put(route('admin.about-page.save'), $save)->assertRedirect()->assertSessionHasNoErrors();
        $this->postJson(route('admin.about-page.publish'), ['revision' => $page->revision])->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->post(route('admin.about-page.publish'), ['revision' => $page->fresh()->revision])->assertRedirect();
        $this->get('/about')->assertOk()->assertSee($copy['title'])->assertSee($copy['seo_title'])
            ->assertSee($copy['seo_description'])->assertSeeInOrder([$second['title'], $first['title']])
            ->assertSee('href="/catalogue?category=beer"', false)->assertDontSee($disabled['title'])
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get($media)->assertOk();
        $this->get(route('about.media', $disabledKey))->assertNotFound();

        $save['revision'] = $page->fresh()->revision;
        $save['sections'] = [];
        $this->put(route('admin.about-page.save'), $save)->assertRedirect()->assertSessionHasNoErrors();
        Storage::disk('local')->assertExists("about-sections/{$key}.webp");
        $this->get($media)->assertOk();
        $this->post(route('admin.about-page.publish'), ['revision' => $page->fresh()->revision])->assertRedirect();
        $this->get($media)->assertNotFound();
        Storage::disk('local')->assertMissing("about-sections/{$key}.webp");
        Storage::disk('local')->assertMissing("about-sections/{$disabledKey}.webp");
    }

    public function test_store_photos_follow_draft_order_and_publication(): void
    {
        Storage::fake('local');
        $this->actingAs(Administrator::create(['email' => 'gallery@example.test', 'password' => 'fixture password only']));
        $page = AboutPage::findOrFail(1);
        $save = route('admin.about-page.save');
        $publish = route('admin.about-page.publish');
        $fields = ['revision' => $page->revision] + $page->draft;
        $rows = array_fill(0, 4, ['alt' => '', 'caption' => '']);
        $this->assertSame(4, substr_count($this->get('/about')->getContent(), 'Photo coming soon'));
        $this->get(route('admin.about-page.edit'))->assertOk()->assertSee('Store photography');
        $rows[1]['image'] = UploadedFile::fake()->create('bad.svg', 12, 'image/svg+xml');
        $this->put($save, ['gallery' => $rows] + $fields)->assertSessionHasErrors('gallery.1.image');
        $rows[1]['image'] = UploadedFile::fake()->image('fixture.jpg', 420, 300);
        $this->put($save, ['gallery' => $rows] + $fields)->assertSessionHasErrors('gallery.1.alt');
        $this->assertEmpty(Storage::disk('local')->allFiles());
        $rows[1]['alt'] = 'Front entrance';
        $rows[1]['caption'] = '<script>test</script>';
        $this->put($save, ['gallery' => $rows] + $fields)->assertSessionHasNoErrors();
        $key = $page->refresh()->draft['gallery'][1]['key'];
        $media = route('about.media', $key);
        $this->get($media)->assertNotFound();
        $this->get(route('admin.about-page.preview'))->assertSee('Front entrance')->assertSee('loading="lazy"', false);
        $this->post($publish, ['revision' => $page->revision])->assertRedirect();
        $this->get($media)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get('/about')->assertSee('&lt;script&gt;test&lt;/script&gt;', false);
        unset($rows[1]['image']);
        $rows[1]['alt'] = 'Updated entrance';
        $rows = [1 => $rows[1]] + $rows;
        $fields['revision'] = $page->refresh()->revision;
        $this->put($save, ['gallery' => $rows] + $fields)->assertSessionHasNoErrors();
        $this->assertSame($key, $page->refresh()->draft['gallery'][0]['key']);
        $this->get(route('admin.about-page.preview'))->assertSee('Updated entrance');
        $rows = array_values($rows);
        $rows[0]['image'] = UploadedFile::fake()->image('replacement.png');
        $fields['revision'] = $page->revision;
        $this->put($save, ['gallery' => $rows] + $fields)->assertSessionHasNoErrors();
        $this->assertNotSame($key, $page->refresh()->draft['gallery'][0]['key']);
        $this->get($media)->assertOk();
        unset($rows[0]['image']);
        $rows[0]['remove'] = true;
        $fields['revision'] = $page->revision;
        $this->put($save, ['gallery' => $rows] + $fields)->assertSessionHasNoErrors();
        $this->post($publish, ['revision' => $page->refresh()->revision])->assertRedirect();
        $this->get($media)->assertNotFound();
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_unsafe_visit_destinations_are_rejected(): void
    {
        $admin = Administrator::create(['email' => 'about@example.test', 'password' => 'fixture password only']);
        $page = AboutPage::findOrFail(1);
        $valid = ['revision' => $page->revision] + $page->draft;
        foreach (['//example.test', 'javascript:alert(1)', '/\\example.test', 'http://example.test'] as $unsafe) {
            $this->actingAs($admin)->putJson(route('admin.about-page.save'), ['catalogue_url' => $unsafe] + $valid)
                ->assertUnprocessable()->assertJsonValidationErrors('catalogue_url');
        }
        $this->assertSame($page->revision, $page->fresh()->revision);
        $this->actingAs($admin)->putJson(route('admin.about-page.save'), ['catalogue_url' => 'https://example.test/visit'] + $valid)
            ->assertRedirect(route('admin.about-page.edit'));
    }
}
