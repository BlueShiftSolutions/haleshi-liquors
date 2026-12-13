@extends('storefront')

@section('content')
    <div class="shell detail">
        <nav class="crumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
            <a href="{{ route('catalogue') }}">Catalogue</a><span aria-hidden="true">/</span>
            <a href="{{ route('categories.show', $product->category->slug) }}">{{ $product->category->name }}</a>
        </nav>
        <div class="detail-grid">
            <div class="detail-gallery" aria-label="Product photos">
                <figure class="detail-image">
                    @if ($photo = $product->images->first())
                        <img src="{{ route('product-images.show', $photo->object_key) }}" width="{{ $photo->width }}" height="{{ $photo->height }}" alt="{{ $photo->alt_text }}" fetchpriority="high">
                    @else
                        <span class="missing">Photo unavailable</span>
                    @endif
                </figure>
                @if ($product->images->count() > 1)
                    <div class="additional-photos">
                        @foreach ($product->images->skip(1) as $photo)
                            <img src="{{ route('product-images.show', $photo->object_key) }}" width="{{ $photo->width }}" height="{{ $photo->height }}" alt="{{ $photo->alt_text }}" loading="lazy" decoding="async">
                        @endforeach
                    </div>
                @endif
            </div>
            <section class="detail-copy">
                <p class="eyebrow">{{ $product->category->name }}</p>
                <h1>{{ $product->name }}</h1>
                @if ($product->brand !== $product->name)<p>{{ $product->brand }}</p>@endif
                @if ($variant)
                    <div class="offer">
                        <div>
                            <h2>Bottle size</h2>
                            <ul class="size-options">
                                @foreach ($product->variants as $size)
                                    <li><a href="{{ route('products.show', ['slug' => $product->slug, 'size' => $size->volume_ml]) }}" @if($variant->id === $size->id) aria-current="true" @endif>{{ $size->volume_ml }} ml</a></li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="price-stock">
                            <strong>@include('partials.price', ['amount' => $variant->price_npr])</strong>
                            <p @class(['stock', 'out-of-stock' => ! $variant->in_stock])>{{ $variant->in_stock ? 'In stock' : 'Out of stock' }}</p>
                        </div>
                    </div>
                @else
                    <p class="message">Bottle sizes, prices and availability are pending.</p>
                @endif
                @if ($product->description)<p class="product-description">{{ $product->description }}</p>@endif
                <div class="detail-actions">
                    <a class="button" href="{{ route('contact') }}">Plan a store visit <span aria-hidden="true">→</span></a>
                    <a class="quiet-link" href="{{ route('catalogue') }}">Back to catalogue</a>
                </div>
            </section>
        </div>
        @if ($related->isNotEmpty())
            <section class="section related" aria-labelledby="related-title">
                <div class="section-head"><h2 id="related-title">More from the catalogue</h2></div>
                @include('partials.products', ['items' => $related])
            </section>
        @endif
    </div>
@endsection
