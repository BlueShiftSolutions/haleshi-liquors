<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->boolean('is_preview')->default(false);
            $table->timestamp('release_approved_at')->nullable();
        });
        Schema::table('administrators', fn (Blueprint $table) => $table->boolean('production_provisioned')->default(false));
    }

    public function down(): void
    {
        Schema::table('administrators', fn (Blueprint $table) => $table->dropColumn('production_provisioned'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['is_preview', 'release_approved_at']));
    }
};
