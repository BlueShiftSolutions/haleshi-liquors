<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => DB::table('website_review_limits')
    ->where('expires_at', '<=', now())->delete())->name('website-reviews:prune-expired')->hourly();
