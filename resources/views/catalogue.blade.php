@extends('storefront')

@section('title', 'Product catalogue | Haleshi Liquors')
@section('description', 'Search the Haleshi Liquors catalogue and filter by category and bottle price.')

@section('content')
    <div class="shell page-section">
        <h1 class="catalogue-title">{{ $categoryPage?->name ?? 'Product catalogue' }}</h1>
        <p class="page-intro">Browse bottles by category, brand and price.</p>

        <form role="search" method="get" action="{{ route('catalogue') }}" class="filters">
            @if ($filterErrors->any())
                <ul class="filter-errors" role="alert">
                    @foreach ($filterErrors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <div class="filter-fields">
                <label>Search<input type="search" name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="Product or brand"></label>
                <label>Category
                    <select name="category">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Min. price (NPR)<input name="min" inputmode="decimal" maxlength="11" value="{{ $filters['min'] ?? '' }}" placeholder="0"></label>
                <label>Max. price (NPR)<input name="max" inputmode="decimal" maxlength="11" value="{{ $filters['max'] ?? '' }}" placeholder="Any"></label>
                <div class="filter-actions">
                    <button class="button" type="submit">Apply filters</button>
                    @if ($filters || $filterErrors->any())
                        <a class="text-link" href="{{ $categoryPage ? route('categories.show', $categoryPage->slug) : route('catalogue') }}">Clear filters</a>
                    @endif
                </div>
            </div>
        </form>

        @if ($products)
            <div class="section-heading results-heading">
                <h2>{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</h2>
            </div>
            @include('partials.products', ['items' => $products, 'prioritizeFirst' => true, 'emptyMessage' => 'No products match your filters. Try another search or clear your filters.'])
            @if ($products->hasPages())
                {{ $products->onEachSide(1)->links('partials.pagination') }}
            @endif
        @endif
    </div>
@endsection
