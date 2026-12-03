<div class="admin-repeat-row hour-row" data-row>
    <label class="admin-field">Day<select name="hours[{{ $index }}][iso_weekday]" required>
        @foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $day)
            <option value="{{ $loop->iteration }}" @selected(($interval['iso_weekday'] ?? 1) == $loop->iteration)>{{ $day }}</option>
        @endforeach
    </select></label>
    <label class="admin-field">Opens<input type="time" name="hours[{{ $index }}][opens_at]" value="{{ substr($adminText($interval['opens_at'] ?? ''), 0, 5) }}" required></label>
    <label class="admin-field">Closes<input type="time" name="hours[{{ $index }}][closes_at]" value="{{ substr($adminText($interval['closes_at'] ?? ''), 0, 5) }}" required></label>
    <label class="admin-check"><input type="checkbox" name="hours[{{ $index }}][closes_next_day]" value="1" @checked($interval['closes_next_day'] ?? false)> Closes next day</label>
    <button class="button admin-secondary admin-danger" type="button" data-remove="Remove this opening interval? The change takes effect when you save.">Remove interval</button>
</div>
