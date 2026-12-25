<?php

namespace App\Http\Controllers;

use App\Models\AboutPage;
use App\Models\Category;
use App\Models\Product;
use App\Models\SideSlide;
use App\Models\StoreSetting;
use App\Services\SideSlideVisibility;
use App\Services\SitePublication;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class StorefrontController
{
    public function home(Request $request): View
    {
        $store = $this->store();

        $reviews = app(\App\Services\GoogleReviews::class);
        $settings = $reviews->settings();

        if (! $request->session()->has('website_review_opened')) {
            $request->session()->put('website_review_opened', now()->timestamp);
        }

        return view('welcome', [
            'websiteReviews' => app(\App\Services\WebsiteReviews::class)->listing(true),
            'reviewSettings' => $reviews->visible($settings) ? $settings : null,
            'categories' => Category::query()->whereHas('products', fn ($query) => $query->published())->ordered()->get(),
            'products' => $this->cards()->where('is_featured', true)->latest('published_at')->orderBy('id')->limit(8)->get(),
            'store' => $store,
            'copy' => ($store ?? new StoreSetting)->homepageCopy(),
            'aboutIntro' => AboutPage::query()->find(1)?->published['intro'] ?? 'Learn about the store and its catalogue.',
            'sideSlides' => $this->sideSlides($request),
        ]);
    }

    public function category(Request $request, string $slug): View
    {
        $category = Category::query()->where('slug', $slug)->whereHas('products', fn ($query) => $query->published())->firstOrFail();

        return $this->catalogueView($request, $category);
    }

    public function catalogue(Request $request): View
    {
        return $this->catalogueView($request);
    }

    private function catalogueView(Request $request, ?Category $category = null): View
    {
        $requested = $request->only(['q', 'category', 'min', 'max', 'sort']);
        if ($category !== null) {
            $requested['category'] = $category->slug;
        }
        $input = array_filter($requested, 'is_string');
        $price = 'regex:/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/';
        $validator = Validator::make($requested, [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:160', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
            'min' => ['nullable', $price],
            'max' => ['nullable', $price],
            'sort' => ['nullable', 'in:name,low,high'],
        ]);
        $validator->after(function ($validator) use ($input): void {
            if ($validator->errors()->isEmpty() && filled($input['min'] ?? null) && filled($input['max'] ?? null)
                && BigDecimal::of($input['min'])->isGreaterThan($input['max'])) {
                $validator->errors()->add('max', 'Maximum price must be at least the minimum price.');
            }
        });
        $errors = $validator->errors();
        $filters = $errors->isEmpty() ? array_filter($validator->validated(), fn ($value) => filled($value)) : [];

        $priced = function ($query) use ($filters): void {
            $query->when(isset($filters['min']), fn ($q) => $q->where('price_npr', '>=', $filters['min']))
                ->when(isset($filters['max']), fn ($q) => $q->where('price_npr', '<=', $filters['max']));
        };
        $query = $this->cards($priced);
        if (in_array($filters['sort'] ?? null, ['low', 'high'], true)) {
            $query->withMin(['variants as catalogue_price' => $priced], 'price_npr')
                ->orderByRaw('catalogue_price IS NULL')
                ->orderBy('catalogue_price', $filters['sort'] === 'low' ? 'asc' : 'desc');
        }
        $query->orderBy('name')->orderBy('id');
        if (isset($filters['category'])) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $filters['category']));
        }
        if (isset($filters['min']) || isset($filters['max'])) {
            $query->whereHas('variants', $priced);
        }

        foreach (array_slice(preg_split('/\s+/u', $filters['q'] ?? '', -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 8) as $word) {
            $like = '%'.strtr($word, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn ($q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$like])->orWhereRaw("brand LIKE ? ESCAPE '!'", [$like]));
        }

        $categories = Category::query()->whereHas('products', fn ($query) => $query->published())->ordered()->get();
        $paginationFilters = $filters;
        if ($category !== null) {
            unset($paginationFilters['category']);
        }
        $products = $errors->isEmpty() ? $query->paginate(24)->appends($paginationFilters) : null;
        abort_if($products !== null && $products->currentPage() > $products->lastPage(), 404);

        return view('catalogue', [
            'products' => $products,
            'categories' => $categories,
            'categoryPage' => $category,
            'seoCategory' => $category ?? $categories->firstWhere('slug', $filters['category'] ?? null),
            'filters' => $input,
            'filterErrors' => $errors,
            'store' => $this->store(),
        ]);
    }

    public function product(Request $request, string $slug): View|RedirectResponse
    {
        $product = Product::query()->published()->where('slug', $slug)->with([
            'category', 'images', 'variants' => fn ($query) => $query->orderBy('volume_ml'),
        ])->first();
        $size = $request->query('size');
        if ($product === null) {
            $current = Product::query()->published()
                ->where('id', DB::table('product_urls')->select('product_id')->where('slug', $slug)->where('was_public', true))
                ->value('slug');
            abort_if($current === null || $current === $slug, 404);

            $parameters = ['slug' => $current];
            if (is_string($size) && strlen($size) <= 6 && ctype_digit($size)) {
                $parameters['size'] = $size;
            }

            return redirect()->away(SitePublication::url('products.show', $parameters), 301)->header('Cache-Control', 'private, no-store');
        }
        $variant = is_string($size) && ctype_digit($size)
            ? $product->variants->firstWhere('volume_ml', (int) $size)
            : null;

        return view('product', [
            'product' => $product,
            'variant' => $variant ?? $product->variants->first(),
            'store' => $this->store(),
            'related' => $this->cards()->where('category_id', $product->category_id)->whereKeyNot($product->id)
                ->orderBy('name')->orderBy('id')->limit(4)->get(),
        ]);
    }

    public function information(string $page): View
    {
        return view($page, ['store' => $this->store()]);
    }

    private function sideSlides(Request $request): ?Collection
    {
        if (! SideSlideVisibility::allows($request)) {
            return null;
        }

        return SideSlide::query()->eligible()
            ->with(['product:id,name,slug,category_id', 'product.category:id,name'])
            ->orderBy('position')->orderBy('id')->get()->groupBy('side');
    }

    private function cards(?callable $priced = null): Builder
    {
        return Product::query()->published()->with([
            'category',
            'images' => fn ($query) => $query->limit(1),
            'variants' => function ($query) use ($priced): void {
                if ($priced !== null) {
                    $priced($query);
                }
                $query->orderBy('price_npr')->orderBy('volume_ml');
            },
        ]);
    }

    private function store(): ?StoreSetting
    {
        return SitePublication::showStoreDetails() ? StoreSetting::query()->with('hours')->find(1) : null;
    }
}
