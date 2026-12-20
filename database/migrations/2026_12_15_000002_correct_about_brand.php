<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $page = DB::table('about_pages')->where('id', 1)->lockForUpdate()->first();
            if (! $page) {
                return;
            }

            $updates = [];
            foreach (['draft', 'published'] as $column) {
                $content = json_decode($page->$column, false, 512, JSON_THROW_ON_ERROR);
                foreach (['title', 'intro', 'seo_title', 'seo_description'] as $field) {
                    if (is_string($content->$field ?? null)) {
                        $content->$field = preg_replace('/\bHaleshi Liquors\b/i', 'Halesi Liquors', $content->$field, -1, $count);
                        if ($count) {
                            $updates[$column] = json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                        }
                    }
                }
            }

            if ($updates) {
                DB::table('about_pages')->where('id', 1)->update($updates);
            }
        });
    }

    public function down(): void
    {
        // Preserve subsequent client edits.
    }
};
