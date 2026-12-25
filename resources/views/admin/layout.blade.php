@extends('layout')

@section('title')@yield('heading') | Halesi Liquors Admin @endsection

@section('body')
    <a class="skip-link" href="#admin-main">Skip to content</a>
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a class="admin-brand" href="{{ route('admin.home') }}">
                <span class="bottle-mark" aria-hidden="true"></span>
                <span>Halesi Liquors<small>Administration</small></span>
            </a>
            <nav aria-label="Administration">
                @foreach ([
                    ['admin.home', 'admin.home', 'Dashboard'],
                    ['admin.products.index', 'admin.products.*', 'Products'],
                    ['admin.categories.index', 'admin.categories.*', 'Categories'],
                    ['admin.settings.edit', 'admin.settings.*', 'Store settings'],
                    ['admin.slides.index', 'admin.slides.*', 'Side Slideshows'],
                    ['admin.website-reviews.index', 'admin.website-reviews.*', 'Website Reviews'],
                    ['admin.reviews.edit', 'admin.reviews.*', 'Google Reviews API'],
                    ['admin.password.edit', 'admin.password.*', 'Password'],
                ] as [$route, $pattern, $label])
                    <a href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
                <span class="admin-nav-group-label" id="website-content-nav">Website Content</span>
                <div class="admin-nav-group" role="group" aria-labelledby="website-content-nav">
                    @if (\Illuminate\Support\Facades\Route::has('admin.homepage-content.edit'))
                        <a href="{{ route('admin.homepage-content.edit') }}" @if(request()->routeIs('admin.homepage-content.*')) aria-current="page" @endif>Homepage Content</a>
                    @endif
                    <a href="{{ route('admin.about-page.edit') }}" @if(request()->routeIs('admin.about-page.*')) aria-current="page" @endif>About Page</a>
                </div>
            </nav>
            <div class="admin-sidebar-end">
                <a href="{{ route('home') }}">View storefront</a>
                <form method="post" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit">Sign out</button>
                </form>
            </div>
        </aside>
        <main id="admin-main" class="admin-main" tabindex="-1">
            <header class="admin-page-header">
                <div>
                    @hasSection('parent-link')@yield('parent-link')@endif
                    <h1>@yield('heading')</h1>
                    @hasSection('intro')<p>@yield('intro')</p>@endif
                </div>
                @yield('actions')
            </header>
            @if (session('status'))
                <div class="admin-alert success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="admin-alert failure" role="alert">
                    <strong>Check the following before saving</strong>
                    <ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('admin-content')
        </main>
    </div>
    <script src="{{ asset('js/admin.js') }}" defer></script>
@endsection
