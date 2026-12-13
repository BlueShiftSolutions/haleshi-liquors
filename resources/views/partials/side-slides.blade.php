@if (!empty($sideSlides) && $sideSlides->isNotEmpty())
    <div id="bottle-photographs" class="shelf-stack shell home-shelves">
        @foreach ($sideSlides as $side => $slides)
            <section class="shelf" aria-label="{{ ucfirst($side) }} product highlights" data-side-slideshow data-product-highlight>
                @foreach ($slides as $slide)
                    <a @if($loop->first) class="slide-visible" @else hidden @endif data-slide-item href="{{ route('products.show', $slide->product->slug) }}">
                        <img {{ $loop->first ? 'src' : 'data-src' }}="{{ route('side-media.show', $slide->object_key) }}" width="280" height="700" alt="" loading="lazy" decoding="async">
                        <span><small>{{ $slide->product->category->name }}</small><strong>{{ $slide->product->name }}</strong></span>
                    </a>
                @endforeach
            </section>
        @endforeach
    </div>
@endif
