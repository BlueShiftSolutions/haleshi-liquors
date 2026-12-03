<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Haleshi Mart')</title>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
</head>
<body>
    <main class="mx-auto max-w-site px-6 py-16">
        @yield('content')
    </main>
</body>
</html>
