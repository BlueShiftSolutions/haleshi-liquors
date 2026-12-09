<div class="hero-content homepage-copy">
    @if ($preview ?? false)
        <h2 class="homepage-heading" data-copy="heading">{{ $copy['heading'] }}</h2>
    @else
        <h1 class="homepage-heading" id="hero-title">{{ $copy['heading'] }}</h1>
    @endif
    <p data-copy="description">{{ $copy['description'] }}</p>
    @include('partials.search')
    <a class="text-link" @unless($preview ?? false) href="{{ route('catalogue') }}" @endunless data-copy="catalogue_link">{{ $copy['catalogue_link'] }}</a>
</div>
