@extends('admin.layout')
@section('heading', 'Website Reviews')
@section('intro', 'Visitor feedback is published immediately. Google reviews are separate.')
@section('admin-content')
    <section class="admin-panel wr-admin">
        <div class="wr-admin-top">
            <div>
                <h2>{{ $summary->total }} website {{ Str::plural('review', $summary->total) }}</h2>
                <p>Average rating: {{ $summary->total ? number_format($summary->average, 1).' / 5' : 'No ratings yet' }}</p>
            </div>
            <form method="post" action="{{ route('admin.website-reviews.toggle') }}">
                @csrf @method('PUT')
                <input type="hidden" name="accepting" value="{{ $accepting ? 0 : 1 }}">
                <button class="button">{{ $accepting ? 'Pause submissions' : 'Resume submissions' }}</button>
            </form>
        </div>
        <p>{{ $accepting ? 'Submissions are open.' : 'Submissions are paused. Existing reviews remain visible.' }}</p>
        @forelse ($entries as $entry)
            <article>
                <h3>{{ $entry->visitor_name }}</h3>
                <p>{{ $entry->rating }} / 5 · {{ $entry->created_at->timezone('Asia/Kathmandu')->format('j M Y, H:i') }} NPT</p>
                <p dir="auto">{{ $entry->review_text }}</p>
                <details>
                    <summary>Delete review</summary>
                    <form method="post" action="{{ route('admin.website-reviews.destroy', $entry) }}">
                        @csrf @method('DELETE')
                        <label><input type="checkbox" name="confirm_delete" value="{{ $entry->id }}" required> Permanently delete review #{{ $entry->id }} by {{ $entry->visitor_name }}. This cannot be undone.</label>
                        <button class="button">Confirm deletion</button>
                    </form>
                </details>
            </article>
        @empty
            <p>No website reviews yet.</p>
        @endforelse
        @if ($entries->hasPages())
            {{ $entries->links('partials.pagination', ['paginationLabel' => 'Website review pages']) }}
        @endif
    </section>
@endsection
