@extends('storefront')

@section('title', 'Privacy policy draft | Haleshi Liquors')
@section('description', 'Draft privacy information for the Haleshi Liquors catalogue website.')

@section('content')
    <article class="shell page-section prose-page">
        <h1>Privacy policy draft</h1>
        <p class="page-intro">This draft describes how the Haleshi Liquors catalogue preview handles information. The store must confirm the final policy before launch.</p>
        <section>
            <h2>Catalogue searches</h2>
            <p>Search terms and filters are sent to the server to display matching products. They can appear in the address bar, browser history and routine server logs. Avoid entering personal information into catalogue search.</p>
        </section>
        <section>
            <h2>Cookies and server logs</h2>
            <p>The site uses session cookies for request security and administrator sign-in. The hosting provider may log technical details such as IP addresses and request times. Retention and access arrangements are pending confirmation.</p>
        </section>
        <section>
            <h2>External links</h2>
            <p>A directions link opens Google Maps when a verified location is available. The external service handles information under its own privacy policy.</p>
        </section>
        <section>
            <h2>Privacy enquiries</h2>
            <p>See <a class="text-link" href="{{ route('contact') }}">contact and location</a> for the store’s published contact information.</p>
        </section>
    </article>
@endsection
