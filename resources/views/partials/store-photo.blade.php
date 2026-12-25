@php($photo = $content['gallery'][$slot] ?? null)
<figure class="shop-photo">
    @if ($photo && \App\Services\AboutPageImages::available($photo['key']))
        @php($url = route($preview ? 'admin.about-page.media' : 'about.media', $photo['key']))
        <a href="{{ $url }}" aria-label="Enlarge photograph — {{ $photo['alt'] }}">
            <img src="{{ $url }}" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}"
                loading="{{ $slot === 0 ? 'eager' : 'lazy' }}" decoding="async" alt="{{ $photo['alt'] }}">
            <span aria-hidden="true">⤢</span>
        </a>
        @if ($photo['caption'])<figcaption>{{ $photo['caption'] }}</figcaption>@endif
    @else
        <div class="shop-placeholder">
            <svg width="64" height="56" viewBox="0 0 64 56" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 49h52M11 49V24m42 0v25M12 7h40l6 12H6zM6 19a6.5 6.5 0 0 0 13 0 6.5 6.5 0 0 0 13 0 6.5 6.5 0 0 0 13 0 6.5 6.5 0 0 0 13 0M22 7l-3 12M32 7v12M42 7l3 12M17 49V31h10v18m5-18h15v11H32z"/>
            </svg>
            Photo coming soon
        </div>
    @endif
</figure>
