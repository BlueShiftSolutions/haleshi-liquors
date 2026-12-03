<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Services\ProductImageUpload;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SeedStorefrontPreview extends Command
{
    protected $signature = 'storefront:seed-preview';

    protected $description = 'Add clearly labeled development-only catalogue fixtures';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('Preview seeding is available only in the local environment.');

            return self::FAILURE;
        }

        $groups = [
            ['whisky', 'Whisky', ['Amber Blend', 'Oak Cask', 'Malt Reserve'], 1450, [375, 750]],
            ['wine', 'Wine', ['Cabernet Red', 'Dry White', 'Rosé'], 1100, [375, 750]],
            ['beer', 'Beer', ['Pale Lager', 'Amber Ale', 'Wheat Beer'], 320, [330, 650]],
            ['mixers', 'Mixers', ['Sparkling Water', 'Tonic Water', 'Ginger Soda'], 120, [250, 500]],
        ];

        foreach ($groups as [$key, $label, $names, $price, $sizes]) {
            $category = Category::firstOrCreate(['slug' => 'demo-'.$key], ['name' => $label]);
            $bytes = file_get_contents(resource_path("preview/{$key}.webp"));
            foreach ($names as $index => $name) {
                $product = $category->products()->firstOrCreate(['slug' => 'demo-'.Str::slug($name)], [
                    'name' => $name,
                    'brand' => 'Sample Collection',
                    'description' => 'A development sample used to demonstrate the catalogue and bottle-size selection.',
                    'is_featured' => $index === 0,
                    'published_at' => now(),
                ]);

                $product->forceFill(['is_preview' => true])->save();

                foreach ($sizes as $sizeIndex => $size) {
                    $product->variants()->firstOrCreate(['volume_ml' => $size], [
                        'price_npr' => (string) ($price + $index * 35 + $sizeIndex * intdiv($price, 2)),
                        'in_stock' => $sizeIndex === 0,
                    ]);
                }

                $image = $product->images()->firstOrCreate(['sort_order' => 0], [
                    'object_key' => (string) Str::uuid(),
                    'alt_text' => "Illustrative {$label} bottle",
                    'width' => 480,
                    'height' => 600,
                ]);
                Storage::disk('local')->put(ProductImageUpload::path($image->object_key), $bytes);
            }
        }

        $this->info('Preview catalogue seeded. All products, prices and stock are development samples.');

        return self::SUCCESS;
    }
}
