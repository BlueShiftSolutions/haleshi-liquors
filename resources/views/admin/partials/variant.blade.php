<div class="admin-repeat-row variant-row" data-row>
    <label class="admin-field">Bottle size (ml)<input name="variants[{{ $index }}][volume_ml]" value="{{ $adminText($variant['volume_ml'] ?? '') }}" required type="number" min="1" max="100000" step="1" inputmode="numeric"></label>
    <label class="admin-field">Price (NPR)
        <input name="variants[{{ $index }}][price_npr]" value="{{ $adminText($variant['price_npr'] ?? '') }}" required inputmode="decimal" placeholder="1,200.00" maxlength="16" @error('variants.'.$index.'.price_npr') aria-invalid="true" aria-describedby="variant-price-{{ $index }}-error" @enderror>
        @error('variants.'.$index.'.price_npr')
            <small class="admin-field-error" id="variant-price-{{ $index }}-error">{{ $message }}</small>
        @enderror
    </label>
    <label class="admin-check"><input type="checkbox" name="variants[{{ $index }}][in_stock]" value="1" @checked($variant['in_stock'] ?? false)> In stock</label>
    <button type="button" class="button admin-secondary admin-danger" data-remove="Remove this bottle size? The change takes effect when you save.">Remove size</button>
</div>
