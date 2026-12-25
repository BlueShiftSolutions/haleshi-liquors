<section class="admin-panel">
    <div class="admin-panel-header">
        <div>
            <h2>Store photography</h2>
            <p>The first photo appears beside the introduction. Empty frames show “Photo coming soon”.</p>
            <p>JPEG, PNG or WebP up to 5 MiB and 4 megapixels each. A new file replaces the current photo. Save and publish to update the website.</p>
        </div>
    </div>
    <div data-gallery>
        @php($order = old('gallery'))
        @foreach (is_array($order) && count($order) === 4 && !array_diff([0,1,2,3], array_keys($order)) ? array_keys($order) : [0,1,2,3] as $index)
            @php($photo = $draft['gallery'][$index] ?? null)
            <fieldset class="gallery-edit">
                <legend>{{ $loop->first ? 'Featured photograph' : 'Gallery photograph '.$loop->index }}</legend>
                <div class="admin-actions">
                    @if ($photo)
                        <img width="120" src="{{ route('admin.about-page.media', $photo['key']) }}" alt="{{ $photo['alt'] }}" loading="lazy">
                        <label><input type="checkbox" name="gallery[{{ $index }}][remove]" value="1" @checked(old("gallery.$index.remove"))> Remove photograph</label>
                    @else
                        <span>Photo coming soon</span>
                    @endif
                    <button type="button" class="button admin-secondary" data-move="up" @disabled($loop->first)>Move up</button>
                    <button type="button" class="button admin-secondary" data-move="down" @disabled($loop->last)>Move down</button>
                </div>
                <div class="admin-fields">
                    <label class="admin-field full">{{ $photo ? 'Replace' : 'Upload' }} photograph
                        <input type="file" name="gallery[{{ $index }}][image]" accept="image/jpeg,image/png,image/webp">
                    </label>
                    @foreach (['alt' => 'Alt text (required for photos)', 'caption' => 'Caption'] as $field => $label)
                        @php($value = old("gallery.$index.$field", $photo[$field] ?? ''))
                        <label class="admin-field">{{ $label }}
                            <input name="gallery[{{ $index }}][{{ $field }}]" maxlength="{{ $field === 'alt' ? 240 : 300 }}" value="{{ is_string($value) ? $value : '' }}">
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
    </div>
</section>
<script src="{{ asset('js/gallery-editor.js') }}" defer></script>
