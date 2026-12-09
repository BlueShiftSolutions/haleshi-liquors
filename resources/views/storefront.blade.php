@extends('layout')

@push('preloads')
    @foreach ($sideSlides ?? [] as $slides)
        <link rel="preload" as="image" href="{{ route('side-media.show', $slides->first()->object_key) }}" media="(min-width: 1280px)">
    @endforeach
@endpush

@section('body')
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header">
        <div class="shell header-row">
            @php($business = $store?->business_name ?: 'Haleshi Liquors')
            <a @class(['brand', 'brand-custom' => $store?->logo_key]) href="{{ route('home') }}" aria-label="{{ $business }} home">
                @if ($store?->logo_key)
                    <img src="{{ route('store-media.show', ['logo', $store->logo_key]) }}" alt="">
                    <span class="brand-wordmark">
                        @if ($business === 'Haleshi Liquors')
                            <span>Haleshi</span>
                            <span class="brand-wordmark-detail">Liquors</span>
                        @else
                            <span>{{ $business }}</span>
                        @endif
                    </span>
                @else
                    <span class="bottle-mark" aria-hidden="true"></span>
                    @if ($business === 'Haleshi Liquors')<span>HALESHI<br>LIQUORS</span>@else<span>{{ $business }}</span>@endif
                @endif
            </a>
            <nav class="desktop-nav" aria-label="Main navigation">
                @include('partials.navigation')
            </nav>
            <details class="mobile-nav">
                <summary><span aria-hidden="true">☰</span> Menu</summary>
                <nav aria-label="Mobile navigation">@include('partials.navigation')</nav>
            </details>
        </div>
        @if (app()->environment('local'))
            <p class="preview-note">Development preview · Sample products, prices and stock</p>
        @endif
    </header>
    <main id="main-content" tabindex="-1">
        <div class="storefront-content">
            @yield('content')
        </div>
        @include('partials.side-slides')
    </main>
    <footer class="site-footer">
        <div class="shell footer-row">
            <div>
                <a href="{{ route('home') }}" class="footer-name">{{ $business }}</a>
                <p>Bottle shop catalogue</p>
            </div>
            <nav aria-label="Footer navigation">
                <a href="{{ route('catalogue') }}">Catalogue</a>
                <a href="{{ route('about') }}">About</a>
                <a href="{{ route('contact') }}">Contact</a>
                <a href="{{ route('privacy') }}">Privacy</a>
            </nav>
            @if ($store?->facebook_url || $store?->instagram_url || $store?->tiktok_url)
                <nav aria-label="Social media">
                    @foreach (['facebook_url' => 'Facebook', 'instagram_url' => 'Instagram', 'tiktok_url' => 'TikTok'] as $field => $name)
                        @if ($store->{$field} && \App\Services\StoreLinks::valid($field, $store->{$field}))<a href="{{ $store->{$field} }}" rel="noopener noreferrer">{{ $name }}</a>@endif
                    @endforeach
                </nav>
            @endif
        </div>
    </footer>
@endsection
