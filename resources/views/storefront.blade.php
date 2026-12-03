@extends('layout')

@section('body')
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header">
        <div class="shell header-row">
            <a class="brand" href="{{ route('home') }}" aria-label="Haleshi Mart home">
                <span class="bottle-mark" aria-hidden="true"></span>
                <span>HALESHI<br>MART</span>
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
        @yield('content')
    </main>
    <footer class="site-footer">
        <div class="shell footer-row">
            <div>
                <a href="{{ route('home') }}" class="footer-name">Haleshi Mart</a>
                <p>Bottle shop catalogue</p>
            </div>
            <nav aria-label="Footer navigation">
                <a href="{{ route('catalogue') }}">Catalogue</a>
                <a href="{{ route('about') }}">About</a>
                <a href="{{ route('contact') }}">Contact</a>
                <a href="{{ route('privacy') }}">Privacy</a>
            </nav>
        </div>
    </footer>
@endsection
