@extends('storefront')

@section('title', 'Privacy policy draft | Halesi Liquors')
@section('description', 'Draft privacy information for the Halesi Liquors catalogue website.')

@section('content')
    <article class="shell page-section prose-page">
        <h1>Privacy policy draft</h1>
        <p class="page-intro">This draft describes how the Halesi Liquors catalogue preview handles information. The store must confirm the final policy before launch.</p>
        <section>
            <h2>Catalogue searches</h2>
            <p>Search terms and filters are sent to the server to display matching products. They can appear in the address bar, browser history and routine server logs. Avoid entering personal information into catalogue search.</p>
        </section>
        <section>
            <h2>Cookies and server logs</h2>
            <p>The site uses session cookies for request security and administrator sign-in. The hosting provider may log technical details such as IP addresses and request times. Retention and access arrangements are pending confirmation.</p>
        </section>
        <section>
            <h2>Website reviews</h2>
            <p>Your display name, rating, review and submission date become public immediately after validation. Do not include private details. Website reviews are independent of Google Maps.</p>
            <p>We temporarily limit attempts by IP address. For 24 hours after publication we compare keyed fingerprints of the session, IP address and normalized text to prevent spam. Expired entries are cleared during cleanup or the next successful submission.</p>
            <p>Administrators can permanently remove a review. To request removal, <a class="text-link" href="{{ route('contact') }}">contact the store</a> with the display name and date. Deletion logs retain only the review and administrator identifiers and time.</p>
        </section>
        <section>
            <h2>Google Maps reviews</h2>
            <p>When available, Show Reviews requests live reviews through our server. Google may receive your IP address when your browser loads reviewer photos. We keep usage counts and temporarily limit requests by session and IP address. We do not save review content. Google Maps features are subject to the <a href="https://www.google.com/help/terms_maps/">Google Maps terms</a>, <a href="https://policies.google.com/terms">Google Terms of Service</a> and <a href="https://policies.google.com/privacy">Google Privacy Policy</a>.</p>
        </section>
        <section>
            <h2>External links</h2>
            <p>A directions link opens Google Maps when a verified location is available. The external service handles information under its own privacy policy.</p>
        </section>
        <section>
            <h2>Google Maps</h2>
            <p>Loading the interactive map on Visit us sends your IP address and browser information to Google.</p>
        </section>
        <section>
            <h2>Privacy enquiries</h2>
            <p>See <a class="text-link" href="{{ route('contact') }}">contact and location</a> for the store’s published contact information.</p>
        </section>
    </article>
@endsection
