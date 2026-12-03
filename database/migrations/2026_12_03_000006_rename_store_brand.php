<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->string('business_name', 100)->nullable()->default('Haleshi Liquors')->change();
        });

        DB::table('store_settings')->where('id', 1)
            ->where(fn ($query) => $query->whereNull('business_name')
                ->orWhereRaw('LOWER(TRIM(business_name)) IN (?, ?)', ['', 'haleshi mart']))
            ->update(['business_name' => 'Haleshi Liquors']);
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->string('business_name', 100)->nullable()->change();
        });
    }
};
