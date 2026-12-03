<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('administrators', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 160)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('slug', 180)->unique();
            $table->string('name', 160);
            $table->string('brand', 120);
            $table->text('description')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['archived_at', 'published_at', 'id'], 'products_visibility_idx');
            $table->index(['category_id', 'archived_at', 'published_at', 'id'], 'products_category_catalogue_idx');
            $table->index(['is_featured', 'archived_at', 'published_at', 'id'], 'products_featured_idx');
            $table->fullText(['name', 'brand'], 'products_search_idx');
        });

        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('volume_ml');
            $table->decimal('price_npr', 10, 2);
            $table->boolean('in_stock')->default(false);
            $table->timestamps();

            $table->unique(['product_id', 'volume_ml']);
            $table->index(['price_npr', 'product_id']);
        });

        Schema::create('product_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->uuid('object_key')->unique();
            $table->string('alt_text', 240);
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->unsignedInteger('sort_order');
            $table->timestamps();

            $table->unique(['product_id', 'sort_order']);
        });

        Schema::create('store_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->default(1)->primary();
            $table->text('description')->nullable();
            $table->string('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('maps_place_id')->nullable();
            $table->timestamps();
        });

        Schema::create('store_hours', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('store_id')->default(1);
            $table->foreign('store_id')->references('id')->on('store_settings')->cascadeOnDelete();
            $table->unsignedTinyInteger('iso_weekday');
            $table->time('opens_at');
            $table->time('closes_at');
            $table->boolean('closes_next_day')->default(false);
            $table->timestamps();

            $table->unique(['store_id', 'iso_weekday', 'opens_at']);
        });

        DB::statement('ALTER TABLE product_variants ADD CONSTRAINT product_variants_valid CHECK (volume_ml > 0 AND price_npr >= 0)');
        DB::statement('ALTER TABLE product_images ADD CONSTRAINT product_images_dimensions CHECK (width > 0 AND height > 0)');
        DB::statement('ALTER TABLE store_settings ADD CONSTRAINT store_settings_singleton CHECK (id = 1)');
        DB::statement("ALTER TABLE store_hours ADD CONSTRAINT store_hours_valid CHECK (
            iso_weekday BETWEEN 1 AND 7
            AND opens_at >= '00:00:00' AND opens_at < '24:00:00'
            AND closes_at >= '00:00:00' AND closes_at < '24:00:00'
            AND ((closes_next_day = 0 AND opens_at < closes_at)
              OR (closes_next_day = 1 AND opens_at >= closes_at))
        )");
    }

    public function down(): void
    {
        foreach (['store_hours', 'store_settings', 'product_images', 'product_variants', 'products', 'categories', 'administrators'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
