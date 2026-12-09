<form action="{{ route('catalogue') }}" method="get" role="search" class="search-form">
    <label for="hero-search" data-copy="search_heading">{{ $copy['search_heading'] }}</label>
    <div class="search-row">
        <input id="hero-search" type="search" name="q" maxlength="100" placeholder="{{ $copy['search_placeholder'] }}" data-copy="search_placeholder" @disabled($preview ?? false)>
        <button class="button" type="submit" data-copy="search_button" @disabled($preview ?? false)>{{ $copy['search_button'] }}</button>
    </div>
</form>
