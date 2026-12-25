<dl class="store-details">
    @if ($store?->displayHours())
        <div>
            <dt>Opening hours</dt>
            <dd>@foreach ($store->displayHours() as $line)<span>{{ $line }}</span>@endforeach</dd>
        </div>
    @endif
    @if ($store?->address)
        <div><dt>Address</dt><dd>{{ $store->address }}</dd></div>
    @endif
    @if ($store?->phone || $store?->email)
        <div>
            <dt>Contact</dt>
            <dd>
                @if ($store->phone)
                    <span><a class="text-link" href="tel:{{ preg_replace('/[^+0-9]/', '', $store->phone) }}">{{ $store->phone }}</a></span>
                @endif
                @if ($store->email)
                    <span><a class="text-link" href="mailto:{{ $store->email }}">{{ $store->email }}</a></span>
                @endif
            </dd>
        </div>
    @endif
</dl>
@if ($store?->phone || $store?->maps_place_id)
    <div class="visit-actions">
        @if ($store->maps_place_id)
            <a href="{{ $store->mapUrl(true) }}" target="_blank" rel="noopener noreferrer">Get Directions <span aria-hidden="true">↗</span></a>
        @endif
        @if ($store->phone && request()->routeIs('contact'))
            <a href="tel:{{ preg_replace('/[^+0-9]/', '', $store->phone) }}">Call Store</a>
        @endif
    </div>
@endif
