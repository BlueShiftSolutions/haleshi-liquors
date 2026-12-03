<section id="images" class="admin-panel">
    <div class="admin-panel-header"><div><h2>Product images</h2><p>The first image is the catalogue cover.</p></div></div>
    @forelse ($product->images as $image)
        <article class="admin-image-row">
            <img src="{{ route('admin.product-images.preview', [$product, $image->id]) }}" width="{{ $image->width }}" height="{{ $image->height }}" loading="lazy" alt="{{ $image->alt_text }}">
            <div>
                <strong>{{ $image->alt_text }}</strong>
                <div class="admin-actions">
                    @foreach (['up' => 'Move up', 'down' => 'Move down'] as $direction => $label)
                        <form method="post" action="{{ route('admin.product-images.move', [$product, $image->id]) }}">
                            @csrf
                            <button class="button admin-secondary" name="direction" value="{{ $direction }}" @disabled($direction === 'up' ? $loop->parent->first : $loop->parent->last)>{{ $label }}</button>
                        </form>
                    @endforeach
                    <form method="post" action="{{ route('admin.product-images.destroy', [$product, $image->id]) }}" data-confirm="Permanently remove this image?">
                        @csrf @method('DELETE')
                        <button class="button admin-secondary admin-danger">Remove image</button>
                    </form>
                </div>
                <details><summary>Replace image</summary>
                    <form class="admin-inline-form" method="post" action="{{ route('admin.product-images.replace', [$product, $image->id]) }}" enctype="multipart/form-data" data-confirm="Replace the current image?">
                        @csrf @method('PUT')
                        <label class="admin-field">Replacement photo<input required type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
                        <label class="admin-field">Image description<input required name="alt_text" maxlength="240" value="{{ $image->alt_text }}"></label>
                        <button class="button admin-secondary">Replace photo</button>
                    </form>
                </details>
            </div>
        </article>
    @empty
        <p class="admin-empty">This product has no photos yet.</p>
    @endforelse

    @if($product->images->count() < 12)
        <form class="admin-fields admin-upload-form" method="post" action="{{ route('admin.product-images.store', $product) }}" enctype="multipart/form-data">
            @csrf
            <label class="admin-field">Add photo<input required type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>JPEG, PNG or WebP, up to 5 MiB and 4 megapixels.</small></label>
            <label class="admin-field">Image description<input required name="alt_text" maxlength="240"></label>
            <button class="button admin-secondary">Upload image</button>
        </form>
    @endif
</section>
