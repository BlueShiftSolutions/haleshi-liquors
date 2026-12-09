@foreach ($sideSlides ?? [] as $side => $slides)
    <div class="side-slideshow side-slideshow-{{ $side }}" aria-label="{{ ucfirst($side) }} product photographs" role="region" data-side-slideshow>
        @foreach ($slides as $slide)
            @if ($loop->first)
                <a class="slide-visible" href="{{ route('products.show', $slide->product->slug) }}" aria-label="View {{ $slide->product->name }}">
                    <picture>
                        <source media="(min-width: 1280px)" srcset="{{ route('side-media.show', $slide->object_key) }}">
                        <img width="280" height="700" alt="" loading="eager">
                    </picture>
                </a>
            @else
                <template data-photo="{{ route('side-media.show', $slide->object_key) }}"
                    data-product="{{ route('products.show', $slide->product->slug) }}"
                    data-label="View {{ $slide->product->name }}"></template>
            @endif
        @endforeach
        @if ($slides->count() > 1)
            <button type="button" class="side-slideshow-control" data-slideshow-control>Pause slideshow</button>
        @endif
    </div>
@endforeach
@if (!empty($sideSlides) && $sideSlides->isNotEmpty())
    <script src="{{ asset('js/side-slides.js') }}?v={{ filemtime(public_path('js/side-slides.js')) }}" defer></script>
@endif
