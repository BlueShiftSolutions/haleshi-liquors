@foreach ($sideSlides ?? [] as $side => $slides)
    <div class="side-slideshow side-slideshow-{{ $side }}" aria-label="{{ ucfirst($side) }} product photographs" role="region" data-side-slideshow>
        @foreach ($slides as $slide)
            <template data-photo="{{ route('side-media.show', $slide->object_key) }}"
                data-product="{{ route('products.show', $slide->product->slug) }}"
                data-label="View {{ $slide->product->name }}"></template>
        @endforeach
        @if ($slides->count() > 1)
            <button type="button" class="side-slideshow-control" data-slideshow-control>Pause slideshow</button>
        @endif
    </div>
@endforeach
@if (!empty($sideSlides) && $sideSlides->isNotEmpty())
    <script src="{{ asset('js/side-slides.js') }}" defer></script>
@endif
