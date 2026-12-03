@extends('admin.layout')

@section('heading', $product->exists ? 'Edit product' : 'Add product')
@section('parent-link')
    <a class="text-link admin-action-link" href="{{ route('admin.products.index') }}">All products</a>
@endsection

@section('actions')
    @if ($product->exists)
        @include('admin.partials.publication', ['item' => $product])
    @endif
@endsection

@section('admin-content')
    @if ($categories->isEmpty())
        <p class="admin-alert">Create a <a class="text-link" href="{{ route('admin.categories.create') }}">category</a> before adding a product.</p>
    @endif

    <form class="admin-panel" data-single-submit @unless($product->exists) enctype="multipart/form-data" @endunless action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" method="post">
        @csrf
        @if ($product->exists)
            @method('PUT')
            <input type="hidden" name="revision" value="{{ $adminText(old('revision', $product->lock_version)) }}">
        @else
            @php($oldToken = $adminText(old('creation_token')))
            <input type="hidden" name="creation_token" value="{{ Str::isUuid($oldToken) ? $oldToken : $creationToken }}">
        @endif
        <div class="admin-panel-header"><h2>Product details</h2></div>
        <div class="admin-fields">
            <label class="admin-field">Product name<input name="name" required maxlength="160" value="{{ $adminText(old('name', $product->name)) }}"></label>
            <label class="admin-field">Brand<input name="brand" required maxlength="120" value="{{ $adminText(old('brand', $product->brand)) }}"></label>
            <label class="admin-field">Category<select name="category_id" required>
                <option value="">Select category</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select></label>
            <details class="admin-advanced full" @if ($errors->has('slug')) open @endif>
                <summary>Advanced URL settings</summary>
                <label class="admin-field">URL slug
                    <input name="slug" maxlength="180" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ $adminText(old('slug', $product->slug)) }}">
                    <small>{{ $product->exists ? 'Leave unchanged to keep the current URL. Use lowercase letters, numbers and hyphens.' : 'Leave blank to generate a unique URL from the product name.' }}</small>
                </label>
            </details>
            <label class="admin-field full">Description<textarea name="description" maxlength="10000" rows="5">{{ $adminText(old('description', $product->description)) }}</textarea></label>
            <label class="admin-check full"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $errors->any() ? false : $product->is_featured))> Feature on the homepage</label>
        </div>

        @php($variants = old('variants', $product->exists ? $product->variants->toArray() : [[]]))
        @php($variants = is_array($variants) ? array_filter($variants, 'is_array') : [])
        <div class="admin-panel-header separated"><div><h2>Bottle sizes and pricing</h2><p>Set price and availability for each size.</p></div></div>
        <div class="admin-fields" data-repeat>
            <div class="admin-repeated full" data-rows data-next="{{ $variants ? max(array_map('intval', array_keys($variants))) + 1 : 0 }}">
                @foreach($variants as $index => $variant)
                    @include('admin.partials.variant', ['index' => $index, 'variant' => $variant])
                @endforeach
            </div>
            <template>@include('admin.partials.variant', ['index' => '__INDEX__', 'variant' => []])</template>
            <button type="button" data-add class="button admin-secondary">Add bottle size</button>
        </div>
        @unless ($product->exists)
            <div class="admin-panel-header separated"><div><h2>First product photo</h2><p>Optional. You can add more photos after saving the draft.</p></div></div>
            <div class="admin-fields">
                <label class="admin-field">Product photo<input type="file" name="initial_image" accept="image/jpeg,image/png,image/webp"><small>Up to 5 MiB and 4 megapixels. Reselect the file if the form returns an error.</small></label>
                <label class="admin-field">Image description<input name="initial_alt_text" maxlength="240" value="{{ $adminText(old('initial_alt_text')) }}"><small>Describe the photo if you are uploading one.</small></label>
            </div>
        @endunless
        <div class="admin-panel-footer admin-actions">
            @error('revision')
                <a class="text-link admin-action-link" href="{{ route('admin.products.edit', $product) }}">Reload saved product</a>
            @enderror
            <button class="button" @disabled($categories->isEmpty())>{{ $product->exists ? 'Save product' : 'Create draft' }}</button>
        </div>
    </form>

    @if ($product->exists)
        @include('admin.products.images')
        @include('admin.products.delete')
        <section class="admin-panel">
            <div class="admin-panel-header"><h2>Publication</h2></div>
            <div class="admin-panel-footer admin-actions">
                @if ($product->archived_at)
                    @include('admin.partials.status-action', ['action' => 'restore', 'label' => 'Restore as draft'])
                @else
                    @if ($product->published_at)
                        @include('admin.partials.status-action', ['action' => 'unpublish', 'label' => 'Move to drafts', 'confirm' => 'Remove this product from the public catalogue?'])
                    @endif
                    @if ($product->published_at === null || $product->published_at->isFuture())
                        @include('admin.partials.status-action', ['action' => 'publish', 'label' => 'Publish product'])
                    @endif
                    @include('admin.partials.status-action', ['action' => 'archive', 'label' => 'Archive product', 'confirm' => 'Archive this product and hide it from the public catalogue?'])
                @endif
            </div>
        </section>
    @endif
@endsection
