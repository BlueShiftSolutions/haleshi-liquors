@extends('admin.layout')

@section('heading', $category->exists ? 'Edit category' : 'Add category')
@section('parent-link')<a class="text-link admin-action-link" href="{{ route('admin.categories.index') }}">All categories</a>@endsection

@section('admin-content')
    <form class="admin-panel" method="post" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if($category->exists) @method('PUT') @endif
        <div class="admin-panel-header"><h2>Category details</h2></div>
        <div class="admin-fields">
            <label class="admin-field">Category name<input name="name" required maxlength="120" value="{{ $adminText(old('name', $category->name)) }}" @unless($category->exists) data-slug-source @endunless></label>
            <label class="admin-field">URL slug<input name="slug" required maxlength="160" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ $adminText(old('slug', $category->slug)) }}" data-slug-target><small>Lowercase letters, numbers and hyphens.</small></label>
            <label class="admin-field full">Description<textarea name="description" rows="4" maxlength="3000">{{ $adminText(old('description', $category->description)) }}</textarea></label>
        </div>
        <div class="admin-panel-footer"><button class="button">Save category</button></div>
    </form>
@endsection
