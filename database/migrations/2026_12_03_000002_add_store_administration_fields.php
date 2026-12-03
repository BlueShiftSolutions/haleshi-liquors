<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->unsignedInteger('sort_order')->default(0);
            $table->index(['sort_order', 'name']);
        });

        Schema::table('store_settings', function (Blueprint $table): void {
            $table->string('business_name', 100)->nullable();
            $table->string('facebook_url', 500)->nullable();
            $table->string('instagram_url', 500)->nullable();
            $table->string('tiktok_url', 500)->nullable();
            $table->uuid('logo_key')->nullable();
            $table->uuid('hero_key')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', fn (Blueprint $table) => $table->dropColumn([
            'business_name', 'facebook_url', 'instagram_url', 'tiktok_url', 'logo_key', 'hero_key',
        ]));
        Schema::table('categories', function (Blueprint $table): void {
            $table->dropIndex(['sort_order', 'name']);
            $table->dropColumn('sort_order');
        });
    }
};
