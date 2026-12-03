<section class="admin-panel">
    <div class="admin-panel-header"><h2>Permanent deletion</h2></div>
    <div class="admin-panel-footer">
        <button type="button" class="button admin-danger-solid" data-open-product-delete>Delete product</button>
    </div>
    <dialog class="product-delete-dialog" aria-labelledby="delete-title" aria-describedby="delete-description" data-product-delete>
        <h2 id="delete-title">Delete product permanently?</h2>
        <p id="delete-description">You are about to permanently delete {{ $product->name }}. Its bottle sizes, prices, photographs and slideshow assignments will also be removed. This action cannot be undone.</p>
        <form method="post" action="{{ route('admin.products.destroy', $product) }}" data-delete-form data-product-name="{{ $product->name }}">
            @csrf @method('DELETE')
            <label class="admin-field">Type the product name exactly
                <input name="confirmation_name" required maxlength="160" autocomplete="off" spellcheck="false">
            </label>
            <div class="admin-actions">
                <button type="button" class="button admin-secondary" data-cancel-delete autofocus>Cancel</button>
                <button class="button admin-danger-solid" data-confirm-delete disabled>Delete permanently</button>
            </div>
        </form>
    </dialog>
</section>
