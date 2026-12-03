@extends('storefront')

@section('title', 'Page not found | Haleshi Liquors')

@section('content')
    <div class="shell page-section prose-page">
        <p class="card-meta">Error 404</p>
        <h1>Page not found</h1>
        <p class="page-intro">The page may have moved or the product may no longer be listed.</p>
        <div class="page-actions">
            <a class="button" href="{{ route('catalogue') }}">Browse catalogue</a>
            <a class="text-link" href="{{ route('home') }}">Return home</a>
        </div>
    </div>
@endsection
