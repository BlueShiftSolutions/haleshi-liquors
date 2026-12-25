@extends('admin.layout')

@section('heading', 'About Page')

@section('actions')
    <div class="admin-actions">
        <a class="button admin-secondary" href="{{ route('admin.about-page.preview') }}" target="_blank" rel="noopener">Preview Saved Draft</a>
        <form method="post" action="{{ route('admin.about-page.publish') }}" data-confirm="Publish the saved About page draft?">
            @csrf
            <input type="hidden" name="revision" value="{{ $about->revision }}">
            <button class="button" @disabled($about->draft === $about->published)>Publish Saved Draft</button>
        </form>
    </div>
@endsection

@section('admin-content')
    @php
        $draft = $about->draft;
        $oldSections = old('sections', old('revision') ? [] : $draft['sections']);
        $sections = is_array($oldSections) ? array_values(array_filter($oldSections, 'is_array')) : $draft['sections'];
        $savedSections = array_column($draft['sections'], null, 'id');
    @endphp
    <p class="admin-alert">{{ $draft === $about->published ? 'The saved draft matches the published page.' : 'There are unpublished changes in the saved draft.' }}</p>
    <form method="post" action="{{ route('admin.about-page.save') }}" enctype="multipart/form-data" id="about-page-editor">
        @csrf @method('PUT')
        <input type="hidden" name="revision" value="{{ is_scalar(old('revision')) ? old('revision') : $about->revision }}">
        @include('admin.partials.store-gallery')
        @foreach ([
            'Introduction' => [
                'title' => ['Page title', 180, 1, true],
                'intro' => ['Introductory description', 3000, 4, true],
            ],
            'Plan Your Visit' => [
                'visit_heading' => ['Heading', 180, 1, false],
                'visit_description' => ['Description', 1500, 3, false],
                'catalogue_label' => ['First button label', 100, 1, false],
                'catalogue_url' => ['First button destination', 500, 1, false],
                'contact_label' => ['Second button label', 100, 1, false],
                'contact_url' => ['Second button destination', 500, 1, false],
            ],
            'Search appearance' => [
                'seo_title' => ['SEO title', 100, 1, true],
                'seo_description' => ['Meta description', 155, 3, true],
            ],
        ] as $group => $fields)
            <section class="admin-panel">
                <div class="admin-panel-header"><h2>{{ $group }}</h2></div>
                <div class="admin-fields about-editor-text">
                    @foreach ($fields as $key => [$label, $limit, $rows, $required])
                        @php
                            $value = is_string(old($key)) ? old($key) : ($draft[$key] ?? '');
                        @endphp
                        <label @class(['admin-field', 'full' => $rows > 1])>
                            {{ $label }}
                            @if ($rows > 1)
                                <textarea name="{{ $key }}" maxlength="{{ $limit }}" rows="{{ $rows }}" @required($required)>{{ $value }}</textarea>
                            @else
                                <input name="{{ $key }}" value="{{ $value }}" maxlength="{{ $limit }}" @required($required)>
                            @endif
                        </label>
                    @endforeach
                    @if ($group === 'Plan Your Visit')
                        <p class="full">Use a path such as /catalogue or a full HTTPS URL. Leave a button’s label and destination empty to hide it.</p>
                    @endif
                </div>
            </section>
        @endforeach
        <section class="admin-panel">
            <div class="admin-panel-header">
                <div>
                    <h2>Content sections</h2>
                    <p>Use Markdown for formatting, such as **bold**, *italic*, lists, and [linked text](https://example.com). Add photos using the image field.</p>
                </div>
                <button class="button admin-secondary" type="button" data-about-add>Add section</button>
            </div>
            <div data-about-sections class="about-editor-text">
                @foreach ($sections as $index => $section)
                    @php
                        $id = is_string($section['id'] ?? null) ? $section['id'] : null;
                        $photo = $savedSections[$id]['photo'] ?? null;
                    @endphp
                    @include('admin.partials.about-section', compact('index', 'section', 'id', 'photo'))
                @endforeach
            </div>
            <template data-about-section-template>
                @include('admin.partials.about-section', ['index' => '__index__', 'section' => ['enabled' => true], 'id' => null, 'photo' => null])
            </template>
        </section>
        <div class="admin-actions">
            <button class="button" type="submit">Save Draft</button>
        </div>
    </form>
    <script src="{{ asset('js/about-editor.js') }}" defer></script>
@endsection
