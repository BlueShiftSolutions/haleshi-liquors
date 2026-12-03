<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_urls', fn (Blueprint $table) => $table->dropForeign(['product_id']));
        Schema::table('product_urls', fn (Blueprint $table) => $table->unsignedBigInteger('product_id')->nullable()->change());
        Schema::table('product_urls', fn (Blueprint $table) => $table->foreign('product_id')->references('id')->on('products')->nullOnDelete());

        Schema::create('side_slideshows', function (Blueprint $table): void {
            $table->string('side', 5)->primary();
            $table->boolean('enabled')->default(false);
        });
        DB::table('side_slideshows')->insert([['side' => 'left'], ['side' => 'right']]);

        Schema::create('side_slides', function (Blueprint $table): void {
            $table->id();
            $table->string('side', 5);
            $table->foreign('side')->references('side')->on('side_slideshows');
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->uuid('object_key')->unique();
            $table->unsignedInteger('position');
            $table->boolean('enabled')->default(true);
            $table->index(['side', 'position']);
        });
    }

    public function down(): void
    {
        if (DB::table('product_urls')->whereNull('product_id')->exists()) {
            throw new LogicException('Rollback would discard deleted-product URL reservations. Restore a matched backup instead.');
        }

        Schema::dropIfExists('side_slides');
        Schema::dropIfExists('side_slideshows');
        Schema::table('product_urls', fn (Blueprint $table) => $table->dropForeign(['product_id']));
        Schema::table('product_urls', fn (Blueprint $table) => $table->unsignedBigInteger('product_id')->change());
        Schema::table('product_urls', fn (Blueprint $table) => $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete());
    }
};
