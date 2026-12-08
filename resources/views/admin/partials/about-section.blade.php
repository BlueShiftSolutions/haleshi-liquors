<fieldset class="about-editor-section" data-about-section>
    <legend data-about-section-title>Section</legend>
    <input name="sections[{{ $index }}][id]" value="{{ $id }}" type="hidden">
    <div class="admin-fields">
        <label class="admin-field full">
            Section heading
            <input name="sections[{{ $index }}][title]" value="{{ is_string($section['title'] ?? null) ? $section['title'] : '' }}" maxlength="180">
        </label>
        <label class="admin-field full">
            Formatted text (Markdown)
            <textarea name="sections[{{ $index }}][body]" maxlength="6000" rows="5">{{ is_string($section['body'] ?? null) ? $section['body'] : '' }}</textarea>
        </label>
        <label class="admin-field">
            Optional photo
            <input name="sections[{{ $index }}][image]" type="file" accept="image/jpeg,image/png,image/webp">
        </label>
        <label class="admin-field">
            Photo description (leave blank for decorative images)
            <input name="sections[{{ $index }}][alt]" value="{{ is_string($section['alt'] ?? null) ? $section['alt'] : ($photo['alt'] ?? '') }}" maxlength="240">
        </label>
        @if ($photo)
            <div class="admin-asset">
                <img src="{{ route('admin.about-page.media', $photo['key']) }}" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" alt="{{ $photo['alt'] }}" loading="lazy">
                <label class="admin-check">
                    <input type="checkbox" name="sections[{{ $index }}][remove_photo]" value="1" @checked(!empty($section['remove_photo']))>
                    Remove saved photo
                </label>
            </div>
        @endif
        <label class="admin-check">
            <input name="sections[{{ $index }}][enabled]" value="0" type="hidden">
            <input name="sections[{{ $index }}][enabled]" value="1" type="checkbox" @checked(!empty($section['enabled']))>
            Show when published
        </label>
        <div class="admin-actions full">
            <button class="button admin-secondary" type="button" data-about-action="up">Move up</button>
            <button class="button admin-secondary" type="button" data-about-action="down">Move down</button>
            <button class="button admin-secondary admin-danger" type="button" data-about-action="remove">Remove section</button>
        </div>
    </div>
</fieldset>
