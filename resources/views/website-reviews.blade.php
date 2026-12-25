@extends('storefront')
@section('title', 'Website reviews | Halesi Liquors')
@section('description', 'Read visitor feedback about Halesi Liquors.')
@section('content')
    @include('partials.website-reviews', ['homepage' => false])
@endsection
