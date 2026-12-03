@if ($items->isEmpty())
    <p class="empty">{{ $emptyMessage ?? 'No products to show.' }}</p>
@else
    <ul class="product-grid">
        @foreach ($items as $item)
            @php($cover = $item->images->first())
            @php($offer = $item->variants->first())
            <li>
                <article class="product-card">
                    <a class="card-media" href="{{ route('products.show', ['slug' => $item->slug, 'size' => $offer?->volume_ml]) }}" tabindex="-1" aria-hidden="true">
                        @if ($cover)
                            <img src="{{ route('product-images.show', $cover->object_key) }}" width="{{ $cover->width }}" height="{{ $cover->height }}" alt="" decoding="async" @if(($prioritizeFirst ?? false) && $loop->first) fetchpriority="high" @else loading="lazy" @endif>
                        @else
                            <span class="bottle-mark" aria-hidden="true"></span>
                        @endif
                    </a>
                    <div class="card-copy">
                        <p class="card-meta">{{ $item->category->name }}</p>
                        <h3><a href="{{ route('products.show', ['slug' => $item->slug, 'size' => $offer?->volume_ml]) }}">{{ $item->name }}</a></h3>
                        <p class="card-meta">{{ $item->brand }}</p>
                        @if ($offer)
                            <p class="card-sizes">{{ $item->variants->pluck('volume_ml')->sort()->map(fn ($size) => $size.' ml')->join(' · ') }}</p>
                            <p class="price">{{ $item->variants->count() > 1 ? 'From ' : '' }}@include('partials.price', ['amount' => $offer->price_npr])</p>
                            <p @class(['availability', 'available' => $offer->in_stock])>{{ $offer->in_stock ? 'In stock' : 'Out of stock' }} · {{ $offer->volume_ml }} ml</p>
                        @else
                            <p class="card-meta">Price and stock pending</p>
                        @endif
                    </div>
                </article>
            </li>
        @endforeach
    </ul>
@endif
