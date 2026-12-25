@extends('admin.layout')
@section('heading', 'Google Reviews API')
@section('intro', 'Manage the optional Google Places panel on the Reviews page.')
@section('admin-content')
    <form class="admin-panel" method="post" action="{{ route('admin.reviews.update') }}">
        @csrf
        @method('PUT')
        <div class="admin-fields">
            <div class="full">
                <h2>Places API usage</h2>
                <p>Today: {{ $settings->daily_used }} / {{ $settings->daily_limit }} · This month: {{ $settings->monthly_used }} / {{ $settings->monthly_limit }}</p>
                <p>Resets at midnight in Nepal. Failed requests count toward both limits.</p>
                <p>Server key: {{ filled(config('reviews.key')) ? 'Configured' : 'Missing' }}</p>
            </div>
            <label class="admin-field full">Google Place ID
                <input name="place_id" maxlength="255" value="{{ old('place_id', $settings->place_id) }}">
            </label>
            <label class="admin-field full">Google review URL
                <input name="review_url" type="url" maxlength="512" value="{{ old('review_url', $settings->review_url) }}">
                <small>Use https://g.page/r/…/review or https://search.google.com/local/writereview?placeid=… for this business.</small>
            </label>
            @foreach (['daily' => 30, 'monthly' => 900] as $period => $max)
                <label class="admin-field">{{ ucfirst($period) }} limit
                    <input type="number" min="1" max="{{ $max }}" required name="{{ $period }}_limit" value="{{ old($period.'_limit', $settings->{$period.'_limit'}) }}">
                </label>
            @endforeach
            <label class="full">
                <input type="hidden" name="enabled" value="0">
                <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $settings->enabled))>
                Show the Google Places panel on the Reviews page
            </label>
            <p class="full">Before enabling, confirm the profile and review link belong to this store and publish your privacy policy and terms.</p>
        </div>
        <div class="admin-panel-footer"><button class="button">Save settings</button></div>
    </form>
@endsection
