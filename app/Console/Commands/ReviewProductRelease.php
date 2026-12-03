<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReviewProductRelease extends Command
{
    protected $signature = 'product:review-release {id : Product ID} {--revoke : Hide it from the production storefront}';

    protected $description = 'Approve one individually verified product for production display, or revoke that approval';

    public function handle(): int
    {
        $product = Product::query()->find($this->argument('id'));
        if ($product === null) {
            $this->error('Product not found.');

            return self::FAILURE;
        }

        $revoke = $this->option('revoke');
        if (! $revoke && ($product->is_preview || str_starts_with($product->slug, 'demo-'))) {
            $this->error('Preview products cannot be approved.');

            return self::FAILURE;
        }

        $this->line(sprintf('Product #%d | %s | %s', $product->id, $product->name, $product->slug));
        if (! $this->confirm($revoke ? 'Revoke production approval?' : 'Has the owner verified this genuine product and all its media for publication?')) {
            return self::FAILURE;
        }

        return DB::transaction(function () use ($product, $revoke): int {
            $locked = Product::query()->lockForUpdate()->find($product->id);
            if ($locked === null || (! $revoke && (
                $locked->updated_at != $product->updated_at || $locked->lock_version !== $product->lock_version
                || $locked->is_preview || str_starts_with($locked->slug, 'demo-')
            ))) {
                $this->error('Product changed during review. Review the current version before approving.');

                return self::FAILURE;
            }

            $locked->forceFill(['release_approved_at' => $revoke ? null : now()])->save();
            $this->info($revoke ? 'Production approval revoked.' : 'Production approval recorded.');

            return self::SUCCESS;
        });
    }
}
