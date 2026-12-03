@extends('admin.layout')

@section('heading', 'Categories')
@section('intro', 'Organize the catalogue and choose how categories appear in the storefront.')
@section('actions')
    <a class="button" href="{{ route('admin.categories.create') }}">Add category</a>
@endsection

@section('admin-content')
    <section class="admin-panel">
        <div class="admin-panel-header"><h2>Catalogue categories</h2></div>
        @if($categories->isEmpty())
            <p class="admin-empty">No categories yet.</p>
        @else
            <table class="admin-table">
                <thead><tr><th scope="col">Category</th><th scope="col">Products</th><th scope="col">Order</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                    @foreach($categories as $category)
                        <tr>
                            <td data-label="Category"><strong>{{ $category->name }}</strong><small>{{ $category->slug }}</small></td>
                            <td data-label="Products">{{ $category->products_count }}</td>
                            <td data-label="Order">
                                <div class="admin-actions">
                                    @foreach(['up' => 'Move up', 'down' => 'Move down'] as $direction => $label)
                                        <form method="post" action="{{ route('admin.categories.move', $category) }}">
                                            @csrf
                                            <button class="button admin-secondary" name="direction" value="{{ $direction }}" aria-label="{{ $label }} {{ $category->name }}" @disabled($direction === 'up' ? $loop->parent->first : $loop->parent->last)>{{ $label }}</button>
                                        </form>
                                    @endforeach
                                </div>
                            </td>
                            <td data-label="Actions">
                                <div class="admin-actions">
                                    <a class="text-link admin-action-link" href="{{ route('admin.categories.edit', $category) }}" aria-label="Edit {{ $category->name }}">Edit</a>
                                    @if($category->products_count === 0)
                                        <form method="post" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Permanently delete this empty category?">
                                            @csrf @method('DELETE')
                                            <button class="button admin-secondary admin-danger" aria-label="Delete {{ $category->name }}">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
