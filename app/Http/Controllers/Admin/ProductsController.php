<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Services\NprPrice;
use App\Services\ProductEditor;
use App\Services\ProductUrls;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductsController
{
    public function __construct(private ProductEditor $editor, private ProductUrls $urls) {}

    public function index(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->query(), [
            'q' => 'nullable|string|max:100',
            'category' => 'nullable|integer|exists:categories,id',
            'status' => 'nullable|in:published,draft,scheduled,archived',
            'stock' => 'nullable|in:in,out',
        ]);
        if ($validator->fails()) {
            return to_route('admin.products.index')->withErrors($validator);
        }
        $filters = $validator->validated();
        $query = Product::query()->with('category')
            ->withExists(['variants as has_stock' => fn ($query) => $query->where('in_stock', true)]);
        if (filled($filters['q'] ?? null)) {
            $term = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn ($query) => $query->whereRaw("name LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("brand LIKE ? ESCAPE '!'", [$term]));
        }
        $query->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category_id', $category));
        $status = $filters['status'] ?? null;
        match ($status) {
            'published' => $query->whereNull('archived_at')->where('published_at', '<=', now()),
            'draft' => $query->whereNull('archived_at')->whereNull('published_at'),
            'scheduled' => $query->whereNull('archived_at')->where('published_at', '>', now()),
            'archived' => $query->whereNotNull('archived_at'),
            default => $query,
        };
        $stock = $filters['stock'] ?? null;
        if ($stock) {
            $inStock = fn ($query) => $query->where('in_stock', true);
            $query->whereNull('archived_at');
            $stock === 'in' ? $query->whereHas('variants', $inStock) : $query->whereDoesntHave('variants', $inStock);
        }

        return view('admin.products.index', [
            'products' => $query->latest('updated_at')->latest('id')->paginate(15)->appends($filters),
            'categories' => Category::query()->ordered()->get(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Product);
    }

    public function edit(Product $product): View
    {
        return $this->form($product->load(['images', 'variants' => fn ($query) => $query->orderBy('volume_ml')]));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Product);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        return $this->save($request, $product);
    }

    public function status(Request $request, Product $product): RedirectResponse
    {
        $action = $request->validate(['action' => 'required|in:publish,unpublish,archive,restore'])['action'];

        DB::transaction(function () use ($action, $product): void {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
            if (($locked->archived_at !== null) !== ($action === 'restore')) {
                throw ValidationException::withMessages(['action' => 'Reload the product and choose an available action.']);
            }
            $this->urls->remember($locked);
            $changes = match ($action) {
                'publish' => ['published_at' => now()],
                'unpublish' => ['published_at' => null],
                'archive' => ['archived_at' => now()],
                'restore' => ['archived_at' => null, 'published_at' => null],
            };
            $locked->forceFill($changes + ['lock_version' => (int) $locked->lock_version + 1])->save();
            $this->urls->remember($locked);
        });

        return to_route('admin.products.edit', $product)->with('status', match ($action) {
            'publish' => 'Product published.',
            'unpublish' => 'Product moved to drafts.',
            'archive' => 'Product archived.',
            'restore' => 'Product restored as a draft.',
        });
    }

    private function form(Product $product): View
    {
        return view('admin.products.form', ['product' => $product, 'categories' => Category::query()->ordered()->get(), 'creationToken' => (string) Str::uuid()]);
    }

    private function save(Request $request, Product $product): RedirectResponse
    {
        $input = $request->all();
        if (is_array($input['variants'] ?? null)) {
            foreach ($input['variants'] as $key => $variant) {
                if (is_array($variant) && array_key_exists('price_npr', $variant) && $variant['price_npr'] !== null) {
                    $input['variants'][$key]['price_npr'] = NprPrice::normalize($variant['price_npr']) ?? 'invalid';
                }
            }
        }
        $draftOnly = $product->exists ? 'prohibited' : 'nullable';
        $data = Validator::make($input, [
            'name' => 'required|string|max:160',
            'brand' => 'required|string|max:120',
            'description' => 'nullable|string|max:10000',
            'category_id' => 'required|integer|exists:categories,id',
            'slug' => ['nullable', 'string', 'max:180', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
            'is_featured' => 'sometimes|boolean',
            'revision' => 'sometimes|integer|min:0',
            'creation_token' => [$draftOnly, 'uuid'],
            'initial_image' => [$draftOnly, 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp'],
            'initial_alt_text' => [$draftOnly, 'required_with:initial_image', 'string', 'max:240'],
            'variants' => 'sometimes|array|max:24',
            'variants.*' => 'array:volume_ml,price_npr,in_stock',
            'variants.*.volume_ml' => 'required|integer|min:1|max:100000|distinct',
            'variants.*.price_npr' => ['required', 'regex:'.NprPrice::DECIMAL],
            'variants.*.in_stock' => 'sometimes|boolean',
        ], [
            'slug.regex' => 'Use lowercase letters, numbers and hyphens.',
            'variants.*.price_npr.regex' => 'Bottle size :position price must be 0 to 99,999,999.99 NPR, with valid grouping and up to two decimal places.',
            'variants.*.price_npr.required' => 'Enter a price for bottle size :position.',
        ])->validate();
        $data['is_featured'] = $request->boolean('is_featured');
        $saved = $this->editor->save($product, $data, $request->user()->id);

        return to_route('admin.products.edit', $saved)->with('status', $saved->wasRecentlyCreated
            ? 'Draft product created.'
            : ($product->exists ? 'Product saved.' : 'This draft is already saved.'));
    }
}
