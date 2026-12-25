@extends('storefront')

@section('content')
    <div class="shell page">
        <nav class="crumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span aria-current="page">Visit us</span></nav>
        <div class="page-title"><h1>Contact and location</h1></div>
        <section class="visit-card" aria-labelledby="shop-title">
            <div class="visit-copy">
                <h2 id="shop-title">{{ $business ?? $store?->business_name ?? 'Halesi Liquors' }}</h2>
                @include('partials.store-details')
            </div>
            @if ($store?->maps_embed_url && preg_match(\App\Models\StoreSetting::MAP_PATTERN, $store->maps_embed_url))
                @include('partials.map')
            @endif
        </section>
    </div>
@endsection
