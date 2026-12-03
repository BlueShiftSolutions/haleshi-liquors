<form action="{{ route('catalogue') }}" method="get" role="search" class="search-form">
    <label for="hero-search">Search the catalogue</label>
    <div class="search-row">
        <input id="hero-search" type="search" name="q" maxlength="100" placeholder="Product or brand">
        <button class="button" type="submit">Search</button>
    </div>
</form>
