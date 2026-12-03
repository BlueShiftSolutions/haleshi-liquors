@extends('storefront')

@section('title', 'About us | Haleshi Liquors')
@section('description', 'About Haleshi Liquors, a bottle shop in Nepal.')

@section('content')
    <div class="shell page-section prose-page">
        <h1>About {{ $store?->business_name ?: 'Haleshi Liquors' }}</h1>
        <p class="page-intro">{{ $store?->description ?: ($store?->business_name ?: 'Haleshi Liquors').' is a bottle shop in Nepal. Our catalogue helps you check bottle sizes, prices and availability before visiting the store.' }}</p>
        <div class="information-panel">
            <h2>Plan your visit</h2>
            <p>Browse the catalogue or check store details and opening hours.</p>
            <div class="page-actions">
                <a class="button" href="{{ route('catalogue') }}">Browse catalogue</a>
                <a class="text-link" href="{{ route('contact') }}">Contact and location</a>
            </div>
        </div>
    </div>
@endsection
