@extends('storefront')

@section('title', 'Contact and location | Haleshi Liquors')
@section('description', 'Find Haleshi Liquors store hours, contact information and directions.')

@section('content')
    <div class="shell page-section">
        <h1>Contact and location</h1>
        <p class="page-intro">Store hours, address and directions for your visit to {{ $store?->business_name ?: 'Haleshi Liquors' }}.</p>

        <div class="visit-panel contact-panel">
            <div>
                <h2>Store information</h2>
                @include('partials.store-details')
            </div>
            @include('partials.map')
        </div>
    </div>
@endsection
