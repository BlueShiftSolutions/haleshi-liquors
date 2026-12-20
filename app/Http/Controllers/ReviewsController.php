<?php

namespace App\Http\Controllers;

use App\Services\GoogleReviews;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewsController
{
    public function edit(GoogleReviews $reviews)
    {
        return view('admin.reviews', ['settings' => $reviews->settings()]);
    }

    public function update(Request $request, GoogleReviews $reviews)
    {
        $data = $request->validate([
            'enabled' => ['sometimes', 'boolean'],
            'place_id' => ['nullable', 'string', 'max:255', 'regex:/\A[A-Za-z0-9_-]{10,255}\z/'],
            'review_url' => ['nullable', 'string', 'max:512'],
            'daily_limit' => ['required', 'integer', 'between:1,30'],
            'monthly_limit' => ['required', 'integer', 'between:1,900'],
        ]);
        $data['enabled'] = $request->boolean('enabled');
        if (($data['enabled'] || filled($data['review_url'] ?? null))
            && ! $reviews->validLinks($data['place_id'] ?? null, $data['review_url'] ?? null)) {
            throw ValidationException::withMessages(['review_url' => 'Enter the Place ID and a Google review link in one of the supported formats.']);
        }
        if ($data['enabled'] && blank(config('reviews.key'))) {
            throw ValidationException::withMessages(['enabled' => 'Configure the server API key before enabling reviews.']);
        }

        DB::table('review_settings')->where('id', 1)->update($data);

        return back()->with('status', 'Review settings saved.');
    }

    public function show(Request $request, GoogleReviews $reviews)
    {
        abort_unless($request->ajax() && $request->header('Sec-Fetch-Site', 'same-origin') === 'same-origin', 403);
        $session = hash('sha256', $request->session()->getId());
        abort_unless(Cache::add('reviews:'.$session, true, now()->addMinutes(config('session.lifetime'))), 429);
        $result = $reviews->fetch();

        return response()->json($result ?? [], $result === null ? 503 : 200)
            ->header('Cache-Control', 'no-store, private');
    }
}
