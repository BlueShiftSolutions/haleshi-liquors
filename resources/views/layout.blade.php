<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if (isset($seo))
        <title>{{ $seo['title'] }}</title>
        <meta name="description" content="{{ $seo['description'] }}">
        @include('partials.seo')
    @else
        <title>@yield('title', 'Haleshi Liquors')</title>
    @endif
    @if (! \App\Services\SitePublication::indexingEnabled() || ! isset($seo) || request()->routeIs('privacy') || \App\Services\SitePublication::isFilteredCatalogue(request()))
        <meta name="robots" content="noindex, nofollow">
    @endif
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ is_file(public_path('assets/app.css')) ? filemtime(public_path('assets/app.css')) : 0 }}">
    @stack('preloads')
</head>
<body class="@yield('body-class')">
    @hasSection('body')
        @yield('body')
    @else
        <main class="mx-auto max-w-site px-6 py-16">
            @yield('content')
        </main>
    @endif
</body>
</html>
