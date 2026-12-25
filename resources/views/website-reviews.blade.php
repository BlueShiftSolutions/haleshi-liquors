@extends('storefront')
@section('title', 'Website reviews | Halesi Liquors')
@section('description', 'Read visitor feedback about Halesi Liquors.')
@section('content')
    @include('partials.website-reviews')
    @if ($reviewSettings)
        @include('partials.reviews', ['settings' => $reviewSettings])
    @endif
@endsection
