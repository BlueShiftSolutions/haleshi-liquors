<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(): View
    {
        $active = Product::query()->whereNull('archived_at');
        $inStock = (clone $active)->whereHas('variants', fn ($query) => $query->where('in_stock', true))->count();

        return view('admin.home', [
            'stats' => [
                'Total products' => Product::count(),
                'Published products' => Product::query()->published()->count(),
                'In-stock products' => $inStock,
                'Out-of-stock products' => (clone $active)->count() - $inStock,
                'Total categories' => Category::count(),
                'Draft products' => (clone $active)->whereNull('published_at')->count(),
            ],
            'recent' => Product::with('category')->latest('updated_at')->latest('id')->limit(6)->get(),
        ]);
    }
}
