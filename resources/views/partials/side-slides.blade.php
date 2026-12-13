@if (!empty($sideSlides) && $sideSlides->isNotEmpty())
    @php($highlight = $isProductHighlight ?? false)
    <div id="bottle-photographs" class="shelf-stack {{ $slideshowClass ?? '' }}">
        @foreach ($sideSlides as $side => $slides)
            <section class="shelf" aria-label="{{ ucfirst($side) }} {{ $highlight ? 'product highlights' : 'product photographs' }}" data-side-slideshow @if($highlight) data-product-highlight @endif>
                @foreach ($slides as $slide)
                    <a @if($loop->first) class="slide-visible" @else hidden @endif data-slide-item href="{{ route('products.show', $slide->product->slug) }}">
                        <img {{ $loop->first ? 'src' : 'data-src' }}="{{ route('side-media.show', $slide->object_key) }}" width="280" height="700" alt="" loading="lazy" decoding="async">
                        <span><small>{{ $highlight ? $slide->product->category->name : 'Bottle photographs' }}</small><strong>{{ $slide->product->name }}</strong></span>
                    </a>
                @endforeach
                @if (!$highlight && $slides->count() > 1)
                    <div class="slide-controls" data-slide-controls hidden>
                        <button type="button" data-slide-step="-1" aria-label="Previous photograph">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 6-6 6 6 6"/></svg>
                        </button>
                        <button type="button" data-slide-pause aria-label="Pause slideshow">
                            <svg viewBox="0 0 24 24" aria-hidden="true" data-pause-icon><path d="M9 6v12m6-12v12"/></svg>
                            <svg viewBox="0 0 24 24" aria-hidden="true" data-play-icon hidden><path d="m9 6 9 6-9 6z"/></svg>
                        </button>
                        <button type="button" data-slide-step="1" aria-label="Next photograph">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m10 6 6 6-6 6"/></svg>
                        </button>
                    </div>
                @endif
            </section>
        @endforeach
    </div>
@endif
