<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoriesController
{
    public function index(): View
    {
        return view('admin.categories.index', ['categories' => Category::query()->ordered()->withCount('products')->get()]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category]);
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Category);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        return $this->save($request, $category);
    }

    public function move(Request $request, Category $category): RedirectResponse
    {
        $direction = $request->validate(['direction' => 'required|in:up,down'])['direction'];
        DB::transaction(function () use ($direction, $category): void {
            $ordered = Category::query()->ordered()->lockForUpdate()->get()->all();
            $index = array_search($category->id, array_column($ordered, 'id'), true);
            if ($index === false) {
                abort(404);
            }
            $target = $index + ($direction === 'up' ? -1 : 1);
            if (isset($ordered[$target])) {
                [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]];
                foreach ($ordered as $position => $item) {
                    $item->forceFill(['sort_order' => $position])->save();
                }
            }
        });

        return to_route('admin.categories.index')->with('status', 'Category order saved.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        DB::transaction(function () use ($category): void {
            $locked = Category::query()->lockForUpdate()->findOrFail($category->id);
            if ($locked->products()->exists()) {
                throw ValidationException::withMessages(['category' => 'Move the products to another category before deleting this one.']);
            }
            $locked->delete();
        });

        return to_route('admin.categories.index')->with('status', 'Category deleted.');
    }

    private function save(Request $request, Category $category): RedirectResponse
    {
        $slug = Rule::unique('categories', 'slug');
        if ($category->exists) {
            $slug->ignore($category);
        }
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'slug' => ['required', 'string', 'max:160', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug],
            'description' => 'nullable|string|max:3000',
        ]);
        $category->fill($data);
        if (! $category->exists) {
            $category->sort_order = (Category::max('sort_order') ?? 0) + 1;
        }
        $category->save();

        return to_route('admin.categories.index')->with('status', 'Category saved.');
    }
}
