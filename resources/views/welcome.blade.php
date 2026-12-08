@extends('storefront')

@section('content')
    <div class="shell homepage-hero">
        @include('partials.side-slides')
        <section @class(['hero', 'hero-text-only' => app()->isProduction() && ! $store?->hero_key]) aria-labelledby="hero-title">
            <div class="hero-content">
                <h1 id="hero-title">Your local<br> bottle shop.</h1>
                <p>Explore the {{ $store?->business_name ?: 'Haleshi Liquors' }} catalogue, compare bottle sizes and check availability before you visit.</p>
                @include('partials.search')
                <a class="text-link" href="{{ route('catalogue') }}">Explore the full catalogue</a>
            </div>
            @if (! app()->isProduction() || $store?->hero_key)
            <div class="hero-photo">
                @if ($store?->hero_key)
                    <img src="{{ route('store-media.show', ['hero', $store->hero_key]) }}" width="1200" height="800" alt="" fetchpriority="high">
                @else
                <img src="{{ asset('images/storefront-640.webp') }}"
                    srcset="{{ asset('images/storefront-640.webp') }} 640w, {{ asset('images/storefront-1200.webp') }} 1200w"
                    sizes="(min-width: 1200px) 655px, (min-width: 800px) 54vw, 100vw"
                    width="1200" height="800" alt="" fetchpriority="high">
                @endif
            </div>
            @endif
        </section>
    </div>

    <div class="shell">
        <section class="section" aria-labelledby="categories-title">
            <div class="section-heading"><h2 id="categories-title">Browse by category</h2></div>
            @if ($categories->isEmpty())
                <p class="empty">Categories will appear when products are published.</p>
            @else
                <ul class="category-grid">
                    @foreach ($categories as $category)
                        <li><a href="{{ route('categories.show', $category->slug) }}">
                            <strong>{{ $category->name }}</strong>
                            <span>{{ $category->products_count }} {{ Str::plural('product', $category->products_count) }}</span>
                        </a></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="section" aria-labelledby="featured-title">
            <div class="section-heading">
                <h2 id="featured-title">Featured products</h2>
                <a class="text-link" href="{{ route('catalogue') }}">View catalogue</a>
            </div>
            @include('partials.products', ['items' => $products, 'emptyMessage' => 'Featured products will appear here as the catalogue is updated.'])
        </section>

        <section class="section visit-panel" aria-labelledby="visit-title">
            <div>
                <h2 id="visit-title">Visit {{ $store?->business_name ?: 'Haleshi Liquors' }}</h2>
                <p>{{ $store?->description ?: 'Find store hours and contact information before planning your visit.' }}</p>
                @include('partials.store-details')
                <a class="text-link" href="{{ route('contact') }}">Contact and location</a>
            </div>
            @include('partials.map')
        </section>
    </div>
@endsection
