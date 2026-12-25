<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AboutController;
use App\Models\AboutPage;
use App\Services\AboutPageImages;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AboutPageController
{
    public function edit(): View
    {
        return view('admin.about-page', ['about' => AboutPage::findOrFail(1)]);
    }

    public function save(Request $request, AboutPageImages $images): RedirectResponse
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:180'],
            'intro' => ['required', 'string', 'max:3000'],
            'visit_heading' => ['nullable', 'string', 'max:180'],
            'visit_description' => ['nullable', 'string', 'max:1500'],
            'catalogue_label' => ['nullable', 'required_with:catalogue_url', 'string', 'max:100'],
            'catalogue_url' => ['nullable', 'required_with:catalogue_label', 'string', 'max:500', $this->safeDestination(...)],
            'contact_label' => ['nullable', 'required_with:contact_url', 'string', 'max:100'],
            'contact_url' => ['nullable', 'required_with:contact_label', 'string', 'max:500', $this->safeDestination(...)],
            'seo_title' => ['required', 'string', 'max:100'],
            'seo_description' => ['required', 'string', 'max:155'],
            'gallery' => ['sometimes', 'array:0,1,2,3', 'size:4'],
            'gallery.*' => ['array:image,caption,alt,remove'],
            'gallery.*.image' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp'],
            'gallery.*.caption' => ['nullable', 'string', 'max:300'],
            'gallery.*.alt' => ['nullable', 'string', 'max:240'],
            'gallery.*.remove' => ['sometimes', 'boolean'],
            'sections' => ['sometimes', 'array', 'max:16'],
            'sections.*' => ['array:id,title,body,enabled,image,alt,remove_photo'],
            'sections.*.id' => ['nullable', 'uuid', 'distinct:strict'],
            'sections.*.title' => ['nullable', 'string', 'max:180'],
            'sections.*.body' => ['nullable', 'string', 'max:6000'],
            'sections.*.enabled' => ['required', 'boolean'],
            'sections.*.image' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp'],
            'sections.*.alt' => ['nullable', 'string', 'max:240'],
            'sections.*.remove_photo' => ['sometimes', 'boolean'],
        ]);

        $uploads = [];
        try {
            DB::transaction(function () use ($data, $images, &$uploads): void {
                $page = $this->lockedPage((int) $data['revision']);
                $previous = $page->imageKeys();
                $existing = array_column($page->draft['sections'], null, 'id');
                $draft = Arr::except($data, ['revision', 'sections', 'gallery']);
                $draft['gallery'] = $page->draft['gallery'] ?? [];
                if (isset($data['gallery'])) {
                    $draft['gallery'] = $this->saveGallery($data['gallery'], $draft['gallery'], $images, $uploads);
                }
                $draft['sections'] = [];

                foreach ($data['sections'] ?? [] as $fields) {
                    $id = $fields['id'] ?? null;
                    if ($id && ! isset($existing[$id])) {
                        throw ValidationException::withMessages(['sections' => 'A section no longer exists. Reload the draft before editing.']);
                    }

                    $photo = empty($fields['remove_photo']) ? ($existing[$id]['photo'] ?? null) : null;
                    if (isset($fields['image'])) {
                        $photo = $images->store($fields['image']);
                        $uploads[] = $photo['key'];
                    }

                    $draft['sections'][] = [
                        'id' => $id ?? (string) Str::uuid(),
                        'title' => $fields['title'] ?? '',
                        'body' => $fields['body'] ?? '',
                        'enabled' => (bool) $fields['enabled'],
                        'photo' => $photo ? [...$photo, 'alt' => $fields['alt'] ?? ''] : null,
                    ];
                }

                $page->draft = $draft;
                $page->revision++;
                $page->save();
                $this->discardAfterCommit($previous, $page, $images);
            });
        } catch (Throwable $failure) {
            if ($uploads !== []) {
                foreach (array_diff($uploads, AboutPage::findOrFail(1)->imageKeys()) as $key) {
                    $images->discard($key);
                }
            }
            throw $failure;
        }

        return to_route('admin.about-page.edit')->with('status', 'About page draft saved.');
    }

    public function preview(AboutController $public): Response
    {
        return $public->page(AboutPage::findOrFail(1)->draft, preview: true);
    }

    public function media(string $key, AboutPageImages $images): StreamedResponse
    {
        return $images->response(AboutPage::findOrFail(1)->draft, $key, preview: true);
    }

    public function publish(Request $request, AboutPageImages $images): RedirectResponse
    {
        $data = $request->validate(['revision' => ['required', 'integer', 'min:1']]);
        DB::transaction(function () use ($data, $images): void {
            $page = $this->lockedPage((int) $data['revision']);
            $previous = $page->imageKeys();
            $page->published = $page->draft;
            $page->revision++;
            $page->save();
            $this->discardAfterCommit($previous, $page, $images);
        });

        return to_route('admin.about-page.edit')->with('status', 'About page published.');
    }

    private function saveGallery(array $rows, array $saved, AboutPageImages $images, array &$uploads): array
    {
        // Form order determines placement. Original slot numbers identify trusted saved files.
        $gallery = [];
        foreach ($rows as $slot => $row) {
            $photo = $saved[$slot] ?? null;
            if (! empty($row['remove'])) {
                $photo = null;
            }
            if (isset($row['image'])) {
                $photo = $images->store($row['image']);
                $uploads[] = $photo['key'];
            }
            if ($photo && blank($row['alt'] ?? null)) {
                throw ValidationException::withMessages(["gallery.$slot.alt" => 'Describe each uploaded store photograph in the alt text field.']);
            }
            $gallery[] = $photo ? [...$photo, 'caption' => $row['caption'] ?? '', 'alt' => $row['alt']] : null;
        }

        return $gallery;
    }

    private function lockedPage(int $revision): AboutPage
    {
        $page = AboutPage::query()->lockForUpdate()->findOrFail(1);

        if ($page->revision !== $revision) {
            throw ValidationException::withMessages(['revision' => 'The saved version has changed. Reload the editor before trying again.']);
        }

        return $page;
    }

    private function discardAfterCommit(array $previous, AboutPage $page, AboutPageImages $images): void
    {
        foreach (array_diff($previous, $page->imageKeys()) as $key) {
            DB::afterCommit(fn () => $images->discard($key));
        }
    }

    private function safeDestination(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/[\x00-\x20\x7f\\\\]/', $value)) {
            $fail('Enter a site-relative path or a valid HTTPS URL.');

            return;
        }

        if ((str_starts_with($value, '/') && ! str_starts_with($value, '//'))
            || (str_starts_with(strtolower($value), 'https://') && filter_var($value, FILTER_VALIDATE_URL))) {
            return;
        }

        $fail('Enter a site-relative path or a valid HTTPS URL.');
    }
}
