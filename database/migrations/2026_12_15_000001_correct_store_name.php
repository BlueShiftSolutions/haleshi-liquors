<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE store_settings ALTER COLUMN business_name SET DEFAULT 'Halesi Liquors'");

        DB::table('store_settings')->where('id', 1)
            ->whereRaw('LOWER(TRIM(business_name)) = ?', ['haleshi liquors'])
            ->update(['business_name' => 'Halesi Liquors']);
    }

    public function down(): void
    {
        // Keep the official name. Reverting client-managed text would risk overwriting edits.
    }
};
