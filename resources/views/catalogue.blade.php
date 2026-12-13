@extends('storefront')

@section('title', 'Product catalogue | Haleshi Liquors')
@section('description', 'Search the Haleshi Liquors catalogue and filter by category and bottle price.')

@section('content')
    @php
        $landing = $categoryPage ? route('categories.show', $categoryPage->slug) : route('catalogue');
        $categorySlug = $filters['category'] ?? '';
        $narrowing = Arr::only($filters, ['q', 'min', 'max', 'sort']);
    @endphp
    <div class="shell page catalogue-page">
        <nav class="crumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
            @if ($categoryPage)
                <a href="{{ route('catalogue') }}">Catalogue</a><span aria-hidden="true">/</span>
                <span aria-current="page">{{ $categoryPage->name }}</span>
            @else
                <span aria-current="page">Catalogue</span>
            @endif
        </nav>
        <h1>{{ $categoryPage?->name ?? 'Product catalogue' }}</h1>
        <p class="page-intro">Browse bottles by category, brand and price.</p>

        <form role="search" method="get" action="{{ route('catalogue') }}" class="inline-search">
            <label class="sr" for="q">Search the catalogue</label>
            <input id="q" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="Product or brand">
            @foreach (Arr::only($filters, ['category', 'min', 'max', 'sort']) as $field => $value)
                <input type="hidden" name="{{ $field }}" value="{{ $value }}">
            @endforeach
            <button class="button" type="submit">Search</button>
        </form>

        <nav class="quick-categories" aria-label="Catalogue categories">
            <a href="{{ route('catalogue', $narrowing) }}" @if($categorySlug === '') aria-current="true" @endif>All bottles</a>
            @foreach ($categories as $category)
                <a href="{{ route('categories.show', ['slug' => $category->slug, ...$narrowing]) }}" @if($categorySlug === $category->slug) aria-current="true" @endif>{{ $category->name }}</a>
            @endforeach
        </nav>

        @if ($filterErrors->any())
            <ul class="message" role="alert">
                @foreach ($filterErrors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <div class="catalogue-grid">
            <details class="filters" data-catalogue-filters @if($filterErrors->any()) data-filter-errors @endif open>
                <summary>Filters <span class="plus" aria-hidden="true"></span></summary>
                <form method="get" action="{{ route('catalogue') }}">
                    @foreach (Arr::only($filters, ['q', 'sort']) as $field => $value)
                        <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                    @endforeach
                    <label>Category
                        <select name="category">
                            <option value="">All categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->slug }}" @selected($categorySlug === $category->slug)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Min. price (NPR)<input name="min" inputmode="decimal" maxlength="11" value="{{ $filters['min'] ?? '' }}" placeholder="0"></label>
                    <label>Max. price (NPR)<input name="max" inputmode="decimal" maxlength="11" value="{{ $filters['max'] ?? '' }}" placeholder="Any"></label>
                    <div class="filter-actions">
                        <button class="button" type="submit">Apply filters</button>
                        @if ($filters || $filterErrors->any())
                            <a class="quiet-link" href="{{ $landing }}">Clear filters</a>
                        @endif
                    </div>
                </form>
            </details>

            <section aria-label="Catalogue results">
                @if ($products)
                    <div class="results-bar">
                        <p>
                            @if ($products->total())
                                Showing {{ number_format($products->firstItem()) }}&ndash;{{ number_format($products->lastItem()) }} of
                            @endif
                            {{ number_format($products->total()) }} {{ Str::plural('product', $products->total()) }}
                        </p>
                        <form method="get" action="{{ $landing }}">
                            @foreach (Arr::except($filters, $categoryPage ? ['sort', 'category'] : ['sort']) as $field => $value)
                                <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                            @endforeach
                            <label for="catalogue-sort">Sort by</label>
                            <select id="catalogue-sort" name="sort" data-catalogue-sort>
                                <option value="name">Name A–Z</option>
                                <option value="low" @selected(($filters['sort'] ?? '') === 'low')>Price: low to high</option>
                                <option value="high" @selected(($filters['sort'] ?? '') === 'high')>Price: high to low</option>
                            </select>
                        </form>
                    </div>
                    @include('partials.products', ['items' => $products, 'prioritizeFirst' => true, 'emptyMessage' => 'No products match your filters. Try another search or clear your filters.'])
                    @if ($products->hasPages())
                        {{ $products->onEachSide(0)->links('partials.pagination', ['numbered' => true]) }}
                    @endif
                @endif
            </section>
        </div>
    </div>
@endsection
