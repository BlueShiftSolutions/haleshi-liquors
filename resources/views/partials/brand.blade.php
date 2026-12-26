<a class="brand" href="{{ route('home') }}" aria-label="{{ $business }} home">
    @if ($store?->logo_key)
        @php($logoUrl = route('store-media.show', ['logo', $store->logo_key]))
        <img src="{{ $logoUrl }}?w=160" srcset="{{ $logoUrl }}?w=160 1x, {{ $logoUrl }}?w=320 2x" alt="" width="72" height="51">
    @endif
    @if ($business === 'Halesi Liquors')
        <span><strong>Halesi</strong><small>LIQUORS</small></span>
    @else
        <span><strong>{{ $business }}</strong></span>
    @endif
</a>
