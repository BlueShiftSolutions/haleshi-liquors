<form class="admin-inline-form" method="post" action="{{ $existing ? route('admin.slides.update', $existing) : route('admin.slides.store', $side) }}" enctype="multipart/form-data" data-slide-form>
    @csrf
    @if ($existing) @method('PUT') @endif
    <label class="admin-field">Find product<input type="search" data-slide-search placeholder="Search by name or brand"></label>
    <label class="admin-field">Product
        <select name="product_id" required>
            <option value="">Select a product</option>
            @foreach ($products as $product)
                <option value="{{ $product->id }}" @selected($existing?->product_id === $product->id)>{{ $product->name }} · {{ $product->brand }}</option>
            @endforeach
        </select>
    </label>
    <label class="admin-field">{{ $existing ? 'Replace portrait photo' : 'Portrait photo' }}
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-slide-file @required(!$existing)>
        <small>Portrait JPEG, PNG or WebP up to 5 MiB and 4 megapixels. Allow space around the subject for cropping.</small>
    </label>
    <img data-slide-preview hidden width="88" height="220" alt="Selected portrait photo preview">
    <input type="hidden" name="enabled" value="0">
    <label class="admin-check"><input type="checkbox" name="enabled" value="1" @checked($existing?->enabled ?? true)> Enable this slide</label>
    <button class="button">{{ $existing ? 'Save slide' : 'Add slide' }}</button>
</form>
