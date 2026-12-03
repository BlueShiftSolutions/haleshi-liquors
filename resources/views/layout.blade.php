<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title')@else{{ $store?->business_name ?? 'Haleshi Mart' }} | Bottle shop catalogue @endif</title>
    <meta name="description" content="@yield('description', 'Browse the Haleshi Mart bottle shop catalogue, compare bottle sizes and check store information.')">
    @unless (app()->isProduction() && config('site.indexable') && ! request()->is('admin', 'admin/*'))
        <meta name="robots" content="noindex, nofollow">
    @endunless
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ is_file(public_path('assets/app.css')) ? filemtime(public_path('assets/app.css')) : 0 }}">
</head>
<body>
    @hasSection('body')
        @yield('body')
    @else
        <main class="mx-auto max-w-site px-6 py-16">
            @yield('content')
        </main>
    @endif
</body>
</html>
