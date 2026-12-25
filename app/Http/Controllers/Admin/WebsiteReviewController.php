<?php

namespace App\Http\Controllers\Admin;

use App\Models\WebsiteReview;
use App\Services\WebsiteReviews;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebsiteReviewController
{
    public function index(WebsiteReviews $reviews)
    {
        return view('admin.website-reviews', $reviews->listing());
    }

    public function toggle(Request $request)
    {
        $request->validate(['accepting' => ['required', 'boolean']]);
        DB::table('website_review_controls')->where('id', 1)->update(['accepting' => $request->boolean('accepting')]);

        return back()->with('status', $request->boolean('accepting') ? 'Submissions reopened.' : 'Submissions paused. Published reviews remain visible.');
    }

    public function destroy(Request $request, WebsiteReview $review)
    {
        $request->validate(['confirm_delete' => ['required', 'string', 'in:'.$review->id]]);
        abort_unless(WebsiteReview::whereKey($review->id)->delete(), 404);
        Log::notice('Website review deleted', ['review_id' => $review->id, 'admin_id' => $request->user()->getAuthIdentifier()]);

        return redirect()->route('admin.website-reviews.index')->with('status', 'Review permanently deleted.');
    }
}
