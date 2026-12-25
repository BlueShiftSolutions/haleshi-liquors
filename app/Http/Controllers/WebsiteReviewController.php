<?php

namespace App\Http\Controllers;

use App\Services\GoogleReviews;
use App\Services\WebsiteReviews;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WebsiteReviewController
{
    public function index(Request $request, WebsiteReviews $reviews, GoogleReviews $google)
    {
        if (! $request->session()->has('website_review_opened')) {
            $request->session()->put('website_review_opened', now()->timestamp);
        }
        $settings = $google->settings();

        return view('website-reviews', $reviews->listing() + [
            'reviewSettings' => $google->visible($settings) ? $settings : null,
        ]);
    }

    public function store(Request $request, WebsiteReviews $reviews)
    {
        abort_if($request->user(), 403);
        try {
            $this->submit($request, $reviews);
        } catch (ValidationException $error) {
            throw $error->redirectTo(route('website-reviews.index').'#customer-reviews');
        }

        return redirect(route('website-reviews.index').'#customer-reviews')->with('review_success', 'Thank you. Your review is now published.');
    }

    private function submit(Request $request, WebsiteReviews $reviews): void
    {
        $url = '~(?:[a-z][a-z0-9+.-]*://|www\.|(?:[\p{L}\p{N}-]+\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]+)\b|(?:\d{1,3}\.){3}\d{1,3})~iu';
        $plain = static function ($attribute, $value, $fail) use ($url) {
            if (! preg_match('/[\p{L}\p{N}]/u', $value)
                || preg_match($url, preg_replace('/\p{Cf}/u', '', $value))) {
                $fail('Enter plain text without website links.');
            }
        };
        $data = $request->validate([
            'visitor_name' => ['bail', 'required', 'string', 'min:2', 'max:80', $plain],
            'rating' => ['bail', 'required', 'integer', 'between:1,5', 'regex:/^[1-5]$/'],
            'review_text' => ['bail', 'required', 'string', 'min:10', 'max:1000', $plain],
            'company_site' => ['prohibited'],
        ]);
        $opened = $request->session()->get('website_review_opened');
        if (! $opened || now()->timestamp - $opened < config('website_reviews.minimum_seconds')) {
            throw ValidationException::withMessages(['review_text' => 'Please wait a moment, then submit again. Your text is still here.']);
        }
        unset($data['company_site']);
        $reviews->publish($request, $data);
    }
}
