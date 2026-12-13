@if ($items->isEmpty())
    <div class="message">
        <p>{{ $emptyMessage ?? 'No products to show.' }}</p>
        @if (isset($resetUrl))<a class="quiet-link" href="{{ $resetUrl }}">Clear search and filters</a>@endif
    </div>
@else
    <div class="products">
        @foreach ($items as $item)
            @php($cover = $item->images->first())
            @php($offer = $item->variants->first())
            <article class="product-card">
                <a href="{{ route('products.show', ['slug' => $item->slug, 'size' => $offer?->volume_ml]) }}">
                    <div class="thumb">
                        @if ($cover)
                            <img src="{{ route('product-images.show', ['key' => $cover->object_key, 'size' => 'card']) }}" width="{{ $cover->width }}" height="{{ $cover->height }}" alt="" decoding="async" @if(($prioritizeFirst ?? false) && $loop->first) fetchpriority="high" @else loading="lazy" @endif>
                        @else
                            <span class="missing">Photo unavailable</span>
                        @endif
                    </div>
                    <div class="card-info">
                        <p class="bottle-meta">{{ $item->category->name }} @if($offer) · {{ $offer->volume_ml }} ml @endif</p>
                        <h3>{{ $item->name }}</h3>
                        <div class="card-end">
                            <div>
                                @if ($offer)
                                    <strong>{{ $item->variants->count() > 1 ? 'From ' : '' }}@include('partials.price', ['amount' => $offer->price_npr])</strong>
                                    <p @class(['stock', 'out-of-stock' => ! $offer->in_stock])>{{ $offer->in_stock ? 'In stock' : 'Out of stock' }}</p>
                                @else
                                    <p class="bottle-meta">Price and stock pending</p>
                                @endif
                            </div>
                            <span class="card-arrow" aria-hidden="true">↗</span>
                        </div>
                    </div>
                </a>
            </article>
        @endforeach
    </div>
@endif
