<?php

namespace App\Services;

use App\Models\WebsiteReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WebsiteReviews
{
    public function listing(bool $homepage = false): array
    {
        $query = WebsiteReview::latest()->orderByDesc('id');

        return [
            'summary' => WebsiteReview::summary(),
            'entries' => $homepage ? $query->limit(6)->get() : $query->paginate(12),
            'accepting' => DB::table('website_review_controls')->where('id', 1)->value('accepting'),
        ];
    }

    public function publish(Request $request, array $fields): void
    {
        $hash = static fn (string $value) => hash_hmac('sha256', $value, config('app.key'));
        $normalized = mb_strtolower(preg_replace('/[\s\p{Z}\p{Cf}]+/u', '', $fields['review_text']));
        $keys = [
            'session_hash' => $hash('session:'.$request->session()->getId()),
            'network_hash' => $hash('network:'.$request->ip()),
            'text_hash' => $hash('text:'.$normalized),
        ];

        DB::transaction(function () use ($fields, $keys) {
            // This singleton serializes the quota checks, insert and emergency switch.
            $control = DB::table('website_review_controls')->where('id', 1)->lockForUpdate()->firstOrFail();
            if (! $control->accepting) {
                throw ValidationException::withMessages(['review_text' => 'New reviews are paused.']);
            }
            $now = now();
            DB::table('website_review_limits')->where('expires_at', '<=', $now)->delete();
            foreach (['text_hash' => 1, 'session_hash' => config('website_reviews.per_session'), 'network_hash' => config('website_reviews.per_ip')] as $column => $limit) {
                if (DB::table('website_review_limits')->where($column, $keys[$column])->count() >= $limit) {
                    throw ValidationException::withMessages(['review_text' => 'This review was already submitted or the 24-hour submission limit was reached.']);
                }
            }

            WebsiteReview::create($fields);
            DB::table('website_review_limits')->insert($keys + ['expires_at' => $now->copy()->addHours(24)]);
        }, 3);
    }
}
