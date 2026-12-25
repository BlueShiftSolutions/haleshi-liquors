@extends('storefront')

@section('title'){{ $preview ? 'About page draft preview' : $content['seo_title'] }}@endsection

@section('content')
    <div class="shell page-section about-page">
        @if ($preview)
            <p class="admin-alert">Draft preview · <a class="text-link" href="{{ route('admin.about-page.edit') }}">Return to the editor</a></p>
        @endif
        <div class="shop-story">
            <header class="about-intro">
                <h1>{{ $content['title'] }}</h1>
                <p class="page-intro">{{ $content['intro'] }}</p>
            </header>
            @include('partials.store-photo', ['slot' => 0])
        </div>
        <section class="shop-gallery" aria-label="Store photographs">
            @foreach ([1, 2, 3] as $slot)
                @include('partials.store-photo', compact('slot'))
            @endforeach
        </section>
        @if (array_filter($content['gallery'] ?? []))
            <dialog class="shop-viewer" aria-label="Enlarged store photograph">
                <button type="button" autofocus>Close ×</button>
                <img alt="">
                <p></p>
            </dialog>
            <script src="{{ asset('js/store-gallery.js') }}" defer></script>
        @endif

        @foreach ($content['sections'] as $section)
            @php
                $body = strip_tags(
                    \Illuminate\Support\Str::markdown($section['body'], ['html_input' => 'escape', 'allow_unsafe_links' => false, 'max_nesting_level' => 16]),
                    '<p><a><strong><em><ul><ol><li><blockquote><code><pre><h1><h2><h3><h4><h5><h6><br><hr>'
                );
                $hasText = filled($section['title']) || filled(trim(strip_tags($body)));
                $photo = $section['photo'];
            @endphp
            @continue(! $section['enabled'] || (! $hasText && ! $photo))
            <section @class(['about-section', 'about-section-with-image' => $photo && $hasText])>
                @if ($hasText)
                    <div class="about-section-copy">
                        @if (filled($section['title']))<h2>{{ $section['title'] }}</h2>@endif
                        @if (filled(trim(strip_tags($body))))
                            <div class="about-rich-text">{!! $body !!}</div>
                        @endif
                    </div>
                @endif
                @if ($photo)
                    <img class="about-section-image"
                        src="{{ route($preview ? 'admin.about-page.media' : 'about.media', $photo['key']) }}"
                        width="{{ $photo['width'] }}" height="{{ $photo['height'] }}"
                        alt="{{ $photo['alt'] }}" loading="lazy" decoding="async">
                @endif
            </section>
        @endforeach

        @php
            $links = collect(['catalogue', 'contact'])->filter(fn ($link) => filled($content[$link.'_label'] ?? null) && filled($content[$link.'_url'] ?? null));
        @endphp
        @if (filled($content['visit_heading'] ?? null) || filled($content['visit_description'] ?? null) || $links->isNotEmpty())
            <section class="information-panel about-visit">
                @if (filled($content['visit_heading'] ?? null))<h2>{{ $content['visit_heading'] }}</h2>@endif
                @if (filled($content['visit_description'] ?? null))<p>{{ $content['visit_description'] }}</p>@endif
                @if ($links->isNotEmpty())
                    <div class="page-actions">
                        @foreach ($links as $link)
                            <a class="{{ $loop->first ? 'button' : 'text-link' }}" href="{{ $content[$link.'_url'] }}">{{ $content[$link.'_label'] }}</a>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
    </div>
@endsection
