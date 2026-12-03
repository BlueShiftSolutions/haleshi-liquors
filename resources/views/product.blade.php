@extends('storefront')

@section('title'){{ $product->name }} | Haleshi Mart
@endsection
@section('description')View bottle sizes, prices and availability for {{ $product->name }} at Haleshi Mart.
@endsection

@section('content')
    <div class="shell page-section">
        <nav aria-label="Breadcrumb" class="breadcrumbs">
            <ol>
                <li><a href="{{ route('home') }}">Home</a></li>
                <li><a href="{{ route('catalogue') }}">Catalogue</a></li>
                <li><a href="{{ route('catalogue', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a></li>
                <li aria-current="page">{{ $product->name }}</li>
            </ol>
        </nav>

        <div class="product-detail">
            <section class="gallery" aria-label="Product photos">
                @forelse ($product->images as $photo)
                    <img src="{{ route('product-images.show', $photo->object_key) }}" width="{{ $photo->width }}" height="{{ $photo->height }}" alt="{{ $photo->alt_text }}" @if(!$loop->first) loading="lazy" decoding="async" @else fetchpriority="high" @endif>
                @empty
                    <div class="empty">Photo unavailable</div>
                @endforelse
            </section>
            <div>
                <p class="card-meta">{{ $product->category->name }}</p>
                <h1>{{ $product->name }}</h1>
                <p class="page-intro">{{ $product->brand }}</p>
                @if ($variant)
                    <div class="variant-panel">
                        <h2>Bottle size</h2>
                        <ul class="size-options">
                            @foreach ($product->variants as $size)
                                <li><a href="{{ route('products.show', ['slug' => $product->slug, 'size' => $size->volume_ml]) }}" @if($variant->id === $size->id) aria-current="true" @endif>{{ $size->volume_ml }} ml</a></li>
                            @endforeach
                        </ul>
                        <p class="price">@include('partials.price', ['amount' => $variant->price_npr])</p>
                        <p @class(['availability', 'available' => $variant->in_stock])>{{ $variant->in_stock ? 'In stock' : 'Out of stock' }}</p>
                    </div>
                @else
                    <p class="empty">Bottle sizes, prices and availability are pending.</p>
                @endif
                @if ($product->description)<p class="product-description">{{ $product->description }}</p>@endif
                <a class="text-link" href="{{ route('contact') }}">Store information</a>
            </div>
        </div>

        @if ($related->isNotEmpty())
            <section class="section" aria-labelledby="related-title">
                <div class="section-heading"><h2 id="related-title">Related products</h2></div>
                @include('partials.products', ['items' => $related])
            </section>
        @endif
    </div>
@endsection
