<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->boolean('enabled')->default(false);
            $table->string('place_id')->nullable();
            $table->string('review_url', 512)->nullable();
            $table->unsignedInteger('daily_limit')->default(30);
            $table->unsignedInteger('monthly_limit')->default(900);
            $table->date('usage_date')->nullable();
            $table->unsignedInteger('daily_used')->default(0);
            $table->unsignedInteger('monthly_used')->default(0);
        });
        DB::table('review_settings')->insert(['id' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('review_settings');
    }
};
