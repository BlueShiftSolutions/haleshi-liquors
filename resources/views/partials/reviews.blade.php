<section class="shell customer-reviews" aria-labelledby="reviews-heading" data-reviews>
    <div class="review-intro">
        <div>
            <p class="eyebrow">On Google Maps</p>
            <h2 id="reviews-heading">Customer Reviews</h2>
            <p>See what customers say about Halesi Liquors or share your experience.</p>
        </div>
        <div class="review-actions">
            <button type="button" data-load="{{ route('reviews.show') }}" data-token="{{ csrf_token() }}" aria-controls="google-reviews" hidden>Show Reviews</button>
            <a href="{{ $settings->review_url }}" rel="noopener noreferrer">Write a Review <span aria-hidden="true">↗</span></a>
        </div>
    </div>
    <div id="google-reviews" aria-live="polite"></div>
    <a class="review-source" href="https://search.google.com/local/reviews?placeid={{ $settings->place_id }}" rel="noopener noreferrer">View reviews on Google Maps ↗</a>
</section>
<script defer src="{{ asset('js/reviews.js') }}?v={{ filemtime(public_path('js/reviews.js')) }}"></script>
