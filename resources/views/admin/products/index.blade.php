@extends('admin.layout')

@section('heading', 'Products')
@section('intro', 'Search your catalogue and update prices, stock and publication.')

@section('actions')
    <a class="button" href="{{ route('admin.products.create') }}">Add product</a>
@endsection

@section('admin-content')
    <form class="admin-panel admin-filter" method="get" action="{{ route('admin.products.index') }}" role="search">
        <label class="admin-field">Search <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Product or brand"></label>
        <label class="admin-field">Category
            <select name="category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['category'] ?? null) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="admin-field">Publication
            <select name="status">
                <option value="">Any status</option>
                @foreach (['published' => 'Published', 'draft' => 'Draft', 'scheduled' => 'Scheduled', 'archived' => 'Archived'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="admin-field">Stock
            <select name="stock">
                <option value="">Any stock status</option>
                <option value="in" @selected(($filters['stock'] ?? null) === 'in')>In stock</option>
                <option value="out" @selected(($filters['stock'] ?? null) === 'out')>Out of stock</option>
            </select>
        </label>
        <div class="admin-actions"><button class="button">Apply filters</button><a class="admin-action-link" href="{{ route('admin.products.index') }}">Clear</a></div>
    </form>
    <section class="admin-panel">
        <div class="admin-panel-header"><h2>{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</h2></div>
        @if ($products->isEmpty())
            <p class="admin-empty">No products match these filters.</p>
        @else
            <table class="admin-table">
                <thead><tr><th scope="col">Product</th><th scope="col">Category</th><th scope="col">Publication</th><th scope="col">Stock</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                    @foreach ($products as $item)
                        <tr>
                            <td data-label="Product"><strong>{{ $item->name }}</strong><small>{{ $item->brand }}</small></td>
                            <td data-label="Category">{{ $item->category->name }}</td>
                            <td data-label="Publication">@include('admin.partials.publication')</td>
                            <td data-label="Stock">{{ $item->archived_at ? '—' : ($item->has_stock ? 'In stock' : 'Out of stock') }}</td>
                            <td data-label="Actions"><a class="text-link admin-action-link" href="{{ route('admin.products.edit', $item) }}" aria-label="Edit {{ $item->name }}">Edit</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($products->hasPages()){{ $products->links('partials.pagination') }}@endif
        @endif
    </section>
@endsection
