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
</dl>
