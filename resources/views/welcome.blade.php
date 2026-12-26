@extends('storefront')

@section('content')
    @php
        $heroProduct = $products->first(fn ($item) => $item->images->isNotEmpty());
        $heroPhoto = $heroProduct?->images->first();
        $showHeroImage = $store?->hero_key || $heroPhoto || app()->environment('local');
    @endphp
    <section @class(['shell', 'hero', 'hero--uploaded' => (bool) $store?->hero_key, 'hero--text' => ! $showHeroImage]) aria-labelledby="hero-title">
        <div class="hero-copy">
            <p class="eyebrow">The in-store catalogue</p>
            <h1 id="hero-title">{{ $copy['heading'] }}</h1>
            <p class="hero-desc">{{ $copy['description'] }}</p>
            <form class="hero-search" action="{{ route('catalogue') }}" method="get" role="search">
                <label class="sr" for="home-search">{{ $copy['search_heading'] }}</label>
                <input id="home-search" name="q" type="search" maxlength="100" placeholder="{{ $copy['search_placeholder'] }}">
                <button class="button" type="submit">{{ $copy['search_button'] }} <span aria-hidden="true">→</span></button>
            </form>
            <a class="quiet-link" href="{{ route('catalogue') }}">{{ $copy['catalogue_link'] }} <span aria-hidden="true">↗</span></a>
        </div>
        @if ($showHeroImage)
            <figure class="hero-figure">
                @if ($store?->hero_key)
                    @php($heroUrl = route('store-media.show', ['hero', $store->hero_key]))
                    <div class="hero-image">
                        <img src="{{ $heroUrl }}?w=640"
                            srcset="{{ $heroUrl }}?w=400 400w, {{ $heroUrl }}?w=640 640w, {{ $heroUrl }}?w=880 880w, {{ $heroUrl }}?w=1280 1280w"
                            sizes="(max-width: 900px) 92vw, (max-width: 1350px) 44vw, 589px"
                            alt="" loading="eager" fetchpriority="high">
                    </div>
                @elseif ($heroPhoto)
                    <a class="hero-image" href="{{ route('products.show', $heroProduct->slug) }}" aria-label="View {{ $heroProduct->name }}">
                        <img src="{{ route('product-images.show', $heroPhoto->object_key) }}" width="{{ $heroPhoto->width }}" height="{{ $heroPhoto->height }}" alt="{{ $heroPhoto->alt_text }}" fetchpriority="high">
                    </a>
                    <figcaption><span><small>From the catalogue</small><strong>{{ $heroProduct->name }}</strong></span></figcaption>
                @else
                    <div class="hero-image">
                        <img src="{{ asset('images/storefront-640.webp') }}" srcset="{{ asset('images/storefront-640.webp') }} 640w, {{ asset('images/storefront-1200.webp') }} 1200w" sizes="(min-width: 641px) 45vw, 100vw" width="1200" height="800" alt="" fetchpriority="high">
                    </div>
                @endif
            </figure>
        @endif
    </section>

    @include('partials.side-slides')

    <section class="shell section category-section" aria-labelledby="categories-title">
        <div class="section-head">
            <h2 id="categories-title">Browse by category</h2>
            <a class="quiet-link" href="{{ route('catalogue') }}">View all <span aria-hidden="true">→</span></a>
        </div>
        @forelse ($categories as $category)
            @if ($loop->first)<ul class="categories">@endif
            <li><a href="{{ route('categories.show', $category->slug) }}">{{ $category->name }} <span aria-hidden="true">↗</span></a></li>
            @if ($loop->last)</ul>@endif
        @empty
            <p class="message">Categories will appear when products are published.</p>
        @endforelse
    </section>

    <section class="shell section" aria-labelledby="featured-title">
        <div class="section-head">
            <h2 id="featured-title">Explore bottles</h2>
            <a class="quiet-link" href="{{ route('catalogue') }}">Full catalogue <span aria-hidden="true">→</span></a>
        </div>
        @include('partials.products', ['items' => $products, 'emptyMessage' => 'Featured products will appear here as the catalogue is updated.'])
    </section>

    @include('partials.visit')
    <section class="shell section about" aria-labelledby="about-heading">
        <h2 id="about-heading">About {{ $store?->business_name ?: 'Halesi Liquors' }}</h2>
        <p>{{ $aboutIntro }}</p>
        <a class="quiet-link" href="{{ route('about') }}">Read about the store <span aria-hidden="true">→</span></a>
    </section>
@endsection
