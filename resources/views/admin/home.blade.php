@extends('admin.layout')

@section('heading', 'Dashboard')
@section('intro', 'An overview of your catalogue and inventory.')

@section('actions')
    <div class="admin-actions">
        <a class="button admin-secondary" href="{{ route('admin.products.index', ['stock' => 'out']) }}">Manage inventory</a>
        <a class="button" href="{{ route('admin.products.create') }}">Add product</a>
    </div>
@endsection

@section('admin-content')
    <dl class="admin-stats">
        @foreach ($stats as $label => $count)
            <div><dt>{{ $label }}</dt><dd>{{ $count }}</dd></div>
        @endforeach
    </dl>
    <section class="admin-panel">
        <div class="admin-panel-header">
            <h2>Recently updated products</h2>
            <a class="text-link" href="{{ route('admin.products.index') }}">All products</a>
        </div>
        @if ($recent->isEmpty())
            <p class="admin-empty">Products will appear here after you add them.</p>
        @else
            <table class="admin-table">
                <thead><tr><th scope="col">Product</th><th scope="col">Category</th><th scope="col">Publication</th><th scope="col">Updated</th></tr></thead>
                <tbody>
                    @foreach ($recent as $item)
                        <tr>
                            <td data-label="Product"><a class="text-link" href="{{ route('admin.products.edit', $item) }}">{{ $item->name }}</a><small>{{ $item->brand }}</small></td>
                            <td data-label="Category">{{ $item->category->name }}</td>
                            <td data-label="Publication">@include('admin.partials.publication')</td>
                            <td data-label="Updated">{{ $item->updated_at?->timezone('Asia/Kathmandu')->format('j M Y, H:i') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
