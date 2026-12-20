<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class GoogleReviews
{
    public function settings(bool $lock = false): object
    {
        $s = DB::table('review_settings')->where('id', 1)->when($lock, fn ($q) => $q->lockForUpdate())->firstOrFail();
        $today = now('Asia/Kathmandu')->toDateString();
        if ($s->usage_date !== $today) {
            $s->daily_used = 0;
            if (substr((string) $s->usage_date, 0, 7) !== substr($today, 0, 7)) {
                $s->monthly_used = 0;
            }
        }
        $s->usage_date = $today;

        return $s;
    }

    public function validLinks(?string $id, ?string $url): bool
    {
        return preg_match('/\A[A-Za-z0-9_-]{10,255}\z/', (string) $id)
            && ($url === 'https://search.google.com/local/writereview?placeid='.$id
                || preg_match('~\Ahttps://g\.page/r/[A-Za-z0-9_-]+/review/?\z~', (string) $url));
    }

    public function visible(object $s): bool
    {
        return $s->enabled && $this->validLinks($s->place_id, $s->review_url);
    }

    public function fetch(): ?array
    {
        $key = config('reviews.key');
        if (blank($key)) {
            return null;
        }

        // Serialize reservations across workers, then release the lock before network I/O.
        $id = DB::transaction(function () {
            $s = $this->settings(true);
            if (! $this->visible($s) || $s->daily_used >= $s->daily_limit || $s->monthly_used >= $s->monthly_limit) {
                return null;
            }
            DB::table('review_settings')->where('id', 1)->update([
                'usage_date' => $s->usage_date,
                'daily_used' => $s->daily_used + 1,
                'monthly_used' => $s->monthly_used + 1,
            ]);

            return $s->place_id;
        });
        if (! $id) {
            return null;
        }

        try {
            $response = Http::withoutRedirecting()->connectTimeout(3)->timeout(6)->withHeaders([
                'X-Goog-Api-Key' => $key,
                'X-Goog-FieldMask' => 'id,rating,userRatingCount,reviews,attributions,googleMapsLinks.reviewsUri',
            ])->get('https://places.googleapis.com/v1/places/'.$id);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->ok() || $response->json('id') !== $id
            || ! is_array($response->json('reviews') ?? [])
            || ! is_array($response->json('attributions') ?? [])) {
            return null;
        }

        return [
            'rating' => $response->json('rating'),
            'count' => $response->json('userRatingCount'),
            'reviews' => array_slice($response->json('reviews') ?? [], 0, 5),
            'providers' => $response->json('attributions') ?? [],
            'url' => $response->json('googleMapsLinks.reviewsUri'),
        ];
    }
}
