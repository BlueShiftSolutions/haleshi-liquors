<a class="brand" href="{{ route('home') }}" aria-label="{{ $business }} home">
    @if ($store?->logo_key)
        <img src="{{ route('store-media.show', ['logo', $store->logo_key]) }}" alt="" width="72" height="51">
    @endif
    @if ($business === 'Haleshi Liquors')
        <span><strong>Haleshi</strong><small>LIQUORS</small></span>
    @else
        <span><strong>{{ $business }}</strong></span>
    @endif
</a>
