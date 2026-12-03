<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedInteger('lock_version')->default(0);
            $table->char('creation_key', 64)->nullable()->unique();
        });

        Schema::create('product_urls', function (Blueprint $table): void {
            $table->string('slug', 180)->primary();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->boolean('was_public')->default(false);
        });

        DB::table('product_urls')->insertUsing(
            ['slug', 'product_id', 'was_public'],
            DB::table('products')->select('slug', 'id')->selectRaw(
                'published_at IS NOT NULL AND published_at <= CURRENT_TIMESTAMP AND (archived_at IS NULL OR published_at < archived_at)'
            )
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('product_urls');
        Schema::table('products', function (Blueprint $table): void {
            $table->dropUnique(['creation_key']);
            $table->dropColumn(['lock_version', 'creation_key']);
        });
    }
};
