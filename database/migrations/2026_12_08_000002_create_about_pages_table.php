<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('about_pages', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->json('draft');
            $table->json('published');
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
        });

        $store = ! app()->isProduction() || config('site.business_verified')
            ? DB::table('store_settings')->where('id', 1)->first()
            : null;
        $brand = $store?->business_name ?: 'Haleshi Liquors';
        $content = json_encode([
            'title' => "About {$brand}",
            'intro' => $store?->description ?: "{$brand} is a bottle shop in Nepal. Our catalogue helps you check bottle sizes, prices and availability before visiting the store.",
            'visit_heading' => 'Plan your visit',
            'visit_description' => 'Browse the catalogue or check store details and opening hours.',
            'catalogue_label' => 'Browse catalogue',
            'catalogue_url' => '/catalogue',
            'contact_label' => 'Contact and location',
            'contact_url' => '/contact',
            'seo_title' => "About {$brand}",
            'seo_description' => "Learn about {$brand} and find information for planning a store visit.",
            'sections' => [],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $now = now();
        DB::table('about_pages')->insert([
            'id' => 1, 'draft' => $content, 'published' => $content, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('about_pages');
    }
};
