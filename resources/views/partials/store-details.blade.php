<dl class="store-details">
    <div>
        <dt>Opening hours</dt>
        <dd>
            @forelse ($store?->hours ?? [] as $hours)
                @php($day = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][$hours->iso_weekday - 1])
                <span>{{ $day }} · {{ substr($hours->opens_at, 0, 5) }}–{{ substr($hours->closes_at, 0, 5) }}{{ $hours->closes_next_day ? ' (next day)' : '' }}</span>
            @empty
                Hours pending confirmation.
            @endforelse
        </dd>
    </div>
    <div>
        <dt>Address</dt>
        <dd>{{ $store?->address ?: 'Address pending confirmation.' }}</dd>
    </div>
    <div>
        <dt>Contact</dt>
        <dd>
            @if ($store?->phone)
                <span><a class="text-link" href="tel:{{ preg_replace('/[^+0-9]/', '', $store->phone) }}">{{ $store->phone }}</a></span>
            @endif
            @if ($store?->email)
                <span><a class="text-link" href="mailto:{{ $store->email }}">{{ $store->email }}</a></span>
            @endif
            @unless ($store?->phone || $store?->email)
                Contact details pending confirmation.
            @endunless
        </dd>
    </div>
    @if ($showDirections ?? false)
        <div class="directions">
            <dt>Directions</dt>
            <dd>
                @if ($store?->address && $store?->maps_place_id)
                    <a class="quiet-link" href="https://www.google.com/maps/search/?{{ http_build_query(['api' => 1, 'query' => $store->address, 'query_place_id' => $store->maps_place_id], '', '&', PHP_QUERY_RFC3986) }}">Open in Google Maps</a>
                @else
                    Google Maps will be available once the store location is confirmed.
                @endif
            </dd>
        </div>
    @endif
</dl>
