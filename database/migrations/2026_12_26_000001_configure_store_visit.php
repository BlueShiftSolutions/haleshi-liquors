<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->text('maps_embed_url')->nullable();
        });

        DB::transaction(function () {
            $store = DB::table('store_settings')->where('id', 1)->lockForUpdate()->first();
            if (! $store) {
                return;
            }

            $defaults = [
                'phone' => '+9779802051234',
                'address' => 'Dibyeshwori Planning, Bhaktapur Road, Madhyapur Thimi, Bagmati Province 30703, Nepal.',
                'maps_place_id' => config('store_map.place_id'),
            ];
            if (blank($store->maps_place_id) || $store->maps_place_id === $defaults['maps_place_id']) {
                $defaults['maps_embed_url'] = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3533.02906973865!2d85.367918!3d27.685496399999995!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x39eb1b3c0bc2cd75%3A0xf1f0271351992539!2sHalesi%20Liquor!5e0!3m2!1sen!2snp!4v1798191258431!5m2!1sen!2snp';
            }
            $missing = array_filter($defaults, fn ($field) => blank($store->$field), ARRAY_FILTER_USE_KEY);
            if ($missing) {
                DB::table('store_settings')->where('id', 1)->update($missing);
            }
            if (! DB::table('store_hours')->where('store_id', 1)->exists()) {
                foreach (range(1, 7) as $day) {
                    DB::table('store_hours')->insert([
                        'store_id' => 1, 'iso_weekday' => $day, 'opens_at' => '10:00:00',
                        'closes_at' => '00:00:00', 'closes_next_day' => true,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Preserve any client edits to the existing phone, address and hours.
        Schema::table('store_settings', fn (Blueprint $table) => $table->dropColumn('maps_embed_url'));
    }
};
