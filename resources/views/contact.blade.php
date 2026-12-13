@extends('storefront')

@section('content')
    <div class="shell page">
        <nav class="crumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span aria-current="page">Visit us</span></nav>
        <div class="page-title"><h1>Contact and location</h1><p>Store hours, address and directions.</p></div>
    </div>
    @include('partials.visit')
@endsection
