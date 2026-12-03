<div class="map-panel">
    <span class="map-pin" aria-hidden="true"></span>
    <div>
        <h3>Store location</h3>
        @if ($store?->address && $store?->maps_place_id)
            <a class="text-link" href="https://www.google.com/maps/search/?{{ http_build_query(['api' => 1, 'query' => $store->address, 'query_place_id' => $store->maps_place_id], '', '&', PHP_QUERY_RFC3986) }}">Open in Google Maps</a>
        @else
            <p>Google Maps will be available once the store location is confirmed.</p>
        @endif
    </div>
</div>
