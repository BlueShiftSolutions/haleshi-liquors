<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_reviews', function (Blueprint $table) {
            $table->id();
            $table->string('visitor_name', 80);
            $table->unsignedTinyInteger('rating')->index();
            $table->text('review_text');
            $table->timestamps();
            $table->index(['created_at', 'id']);
        });
        DB::statement('ALTER TABLE website_reviews ADD CONSTRAINT valid_website_rating CHECK (rating BETWEEN 1 AND 5)');

        Schema::create('website_review_controls', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->boolean('accepting')->default(true);
        });
        DB::table('website_review_controls')->insert(['id' => 1]);

        Schema::create('website_review_limits', function (Blueprint $table) {
            $table->id();
            $table->char('session_hash', 64)->index();
            $table->char('network_hash', 64)->index();
            $table->char('text_hash', 64)->index();
            $table->timestamp('expires_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_review_limits');
        Schema::dropIfExists('website_review_controls');
        Schema::dropIfExists('website_reviews');
    }
};
