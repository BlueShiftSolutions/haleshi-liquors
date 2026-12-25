@extends('layout')

@section('body-class', 'b41')

@section('body')
    @php($business = $store?->business_name ?: 'Halesi Liquors')
    <a class="skip" href="#main-content">Skip to content</a>
    <header class="header">
        <div class="shell header-inner">
            @include('partials.brand')
            <nav class="desktop-nav" aria-label="Main navigation">@include('partials.navigation')</nav>
            <a class="header-action" href="{{ route('catalogue') }}#q"><span class="magnifier" aria-hidden="true"></span> Search catalogue</a>
            <details class="menu" data-storefront-menu>
                <summary>Menu <span aria-hidden="true">☰</span></summary>
                <nav aria-label="Mobile navigation">@include('partials.navigation')</nav>
            </details>
        </div>
        @if (app()->environment('local'))
            <p class="preview-note">Development preview · Sample products, prices and stock</p>
        @endif
    </header>
    <main id="main-content" tabindex="-1">
        @yield('content')
    </main>
    <footer class="footer">
        <div class="shell footer-main">
            <div class="footer-story">
                @include('partials.brand')
                <p>{{ $store?->description ?: 'Browse the in-store catalogue before planning your visit.' }}</p>
            </div>
            <div>
                <h2>Explore</h2>
                <nav aria-label="Footer navigation">
                    <a href="{{ route('catalogue') }}">Catalogue</a>
                    <a href="{{ route('about') }}">About {{ $business }}</a>
                    @if (!empty($sideSlides) && $sideSlides->isNotEmpty())
                        <a href="#bottle-photographs">Bottle photographs</a>
                    @endif
                </nav>
            </div>
            <div>
                <h2>Store information</h2>
                @if ($store?->address)<p>{{ $store->address }}</p>@endif
                @if ($store?->phone)<a class="quiet-link" href="tel:{{ preg_replace('/[^+0-9]/', '', $store->phone) }}">{{ $store->phone }}</a>@endif
                @foreach ($store?->displayHours() ?? [] as $line)<p>{{ $line }}</p>@endforeach
                <a class="quiet-link" href="{{ route('contact') }}">Plan your visit <span aria-hidden="true">→</span></a>
                @foreach (['facebook_url' => 'Facebook', 'instagram_url' => 'Instagram', 'tiktok_url' => 'TikTok'] as $field => $label)
                    @if ($store?->{$field} && \App\Services\StoreLinks::valid($field, $store->{$field}))
                        <a class="quiet-link" href="{{ $store->{$field} }}" rel="noopener noreferrer">{{ $label }}</a>
                    @endif
                @endforeach
            </div>
        </div>
        <div class="shell footer-end">
            <span>{{ $business }}</span>
            <a href="{{ route('privacy') }}">Privacy information</a>
        </div>
    </footer>
    <script src="{{ asset('js/side-slides.js') }}?v={{ filemtime(public_path('js/side-slides.js')) }}" defer></script>
@endsection
