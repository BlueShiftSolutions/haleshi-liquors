<section id="customer-reviews" class="shell wr" aria-labelledby="wr-title">
    <div class="wr-head">
        <div>
            <p class="eyebrow">On this website</p>
            <h1 id="wr-title">Customer Reviews</h1>
            @if ($summary->total)
                <p class="wr-score"><span aria-hidden="true">★</span> <strong>{{ number_format($summary->average, 1) }}</strong> / 5 · {{ $summary->total }} {{ Str::plural('review', $summary->total) }}</p>
            @else
                <p>No website reviews yet.{{ $accepting ? ' Be the first to share your experience.' : '' }}</p>
            @endif
        </div>
    </div>
    @if (session('review_success'))
        <p role="status" class="wr-note">{{ session('review_success') }}</p>
    @endif
    @if (! $accepting)
        <p class="wr-note">New reviews are temporarily paused.</p>
    @elseif (auth()->check())
        <p class="wr-note">You’re signed in as an administrator. Only visitors can submit reviews.</p>
    @else
        <details class="wr-compose" @if ($errors->any()) open @endif>
            <summary class="wr-action">Write a Review</summary>
            <form method="post" action="{{ route('website-reviews.store') }}" id="review-form">
                @csrf
                <input type="text" hidden name="company_site" tabindex="-1" autocomplete="off" aria-hidden="true">
                <h3>Share your experience</h3>
                <p>Your name and review will appear publicly as soon as you submit. <a href="{{ route('privacy') }}">Privacy information</a></p>
                @if ($errors->any())
                    <div role="alert" class="wr-alert">
                        @foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach
                    </div>
                @endif
                <div class="wr-fields">
                    <label>Your name
                        <input name="visitor_name" autocomplete="nickname" maxlength="80" required value="{{ is_string(old('visitor_name')) ? old('visitor_name') : '' }}">
                    </label>
                    <fieldset>
                        <legend>Your rating</legend>
                        <div class="wr-stars">
                            @for ($star = 1; $star <= 5; $star++)
                                <label>
                                    <input type="radio" name="rating" value="{{ $star }}" aria-label="{{ $star }} {{ Str::plural('star', $star) }}" @checked((string) $star === old('rating')) required>
                                    <span aria-hidden="true">★</span>
                                </label>
                            @endfor
                        </div>
                    </fieldset>
                </div>
                <label>Your review
                    <textarea name="review_text" rows="4" required aria-describedby="wr-guidance">{{ is_string(old('review_text')) ? old('review_text') : '' }}</textarea>
                </label>
                <small id="wr-guidance">10–1,000 characters. Please leave out links and private details.</small>
                <button class="wr-action" type="submit">Publish Review</button>
            </form>
        </details>
    @endif
    @if ($entries->isNotEmpty())
        <div class="wr-grid">
            @foreach ($entries as $entry)
                <article>
                    <h3>{{ $entry->visitor_name }}</h3>
                    <div class="wr-meta">
                        <span role="img" aria-label="{{ $entry->rating }} out of 5 stars">{{ str_repeat('★', $entry->rating) }}{{ str_repeat('☆', 5 - $entry->rating) }}</span>
                        <time datetime="{{ $entry->created_at->toAtomString() }}">{{ $entry->created_at->timezone('Asia/Kathmandu')->format('j M Y') }}</time>
                    </div>
                    <p dir="auto">{{ $entry->review_text }}</p>
                </article>
            @endforeach
        </div>
    @endif
    @if ($entries->hasPages())
        {{ $entries->links('partials.pagination', ['paginationLabel' => 'Website review pages']) }}
    @endif
</section>
<section class="shell wr-google" aria-labelledby="google-link-title">
    <div>
        <h2 id="google-link-title">Google Reviews</h2>
        <p>Read reviews shared separately on Google Maps.</p>
    </div>
    <a class="wr-action" href="https://www.google.com/maps/search/?api=1&amp;query=Halesi+Liquor&amp;query_place_id=ChIJdc3CCzwb6zkROSWZURMn8PE" target="_blank" rel="noopener noreferrer">View Google Reviews <span aria-hidden="true">↗</span></a>
</section>
