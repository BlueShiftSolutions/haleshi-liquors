<?php

namespace App\Http\Controllers\Admin;

use App\Models\Product;
use App\Models\SideSlide;
use App\Services\ProductImageUpload;
use App\Services\SideSlidePhotos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SideSlidesController
{
    public function index(): View
    {
        return view('admin.slides', [
            'sides' => DB::table('side_slideshows')->pluck('enabled', 'side'),
            'slides' => SideSlide::with('product:id,name,brand')->orderBy('position')->orderBy('id')->get()->groupBy('side'),
            'products' => Product::orderBy('name')->orderBy('id')->get(['id', 'name', 'brand']),
        ]);
    }

    public function toggle(Request $request, string $side): RedirectResponse
    {
        $data = $request->validate(['enabled' => 'required|boolean']);
        DB::table('side_slideshows')->where('side', $side)->update($data);

        return $this->saved($side);
    }

    public function store(Request $request, string $side, ProductImageUpload $encoder, SideSlidePhotos $photos): RedirectResponse
    {
        return $this->save($request, $side, $encoder, $photos);
    }

    public function update(Request $request, SideSlide $slide, ProductImageUpload $encoder, SideSlidePhotos $photos): RedirectResponse
    {
        return $this->save($request, $slide->side, $encoder, $photos, $slide);
    }

    public function preview(SideSlide $slide, SideSlidePhotos $photos): StreamedResponse
    {
        return $photos->response($slide->object_key);
    }

    public function move(Request $request, SideSlide $slide): RedirectResponse
    {
        $direction = $request->validate(['direction' => 'required|in:up,down'])['direction'];
        DB::transaction(function () use ($slide, $direction): void {
            $this->lockSide($slide->side);
            $ordered = SideSlide::where('side', $slide->side)->orderBy('position')->orderBy('id')->lockForUpdate()->get();
            $index = $ordered->search(fn (SideSlide $candidate) => $candidate->id === $slide->id);
            abort_if($index === false, 404);
            $target = $index + ($direction === 'up' ? -1 : 1);
            if (isset($ordered[$target])) {
                $swap = $ordered[$index];
                $ordered[$index] = $ordered[$target];
                $ordered[$target] = $swap;
                foreach ($ordered as $position => $item) {
                    $item->update(['position' => $position]);
                }
            }
        }, 3);

        return $this->saved($slide->side);
    }

    public function destroy(SideSlide $slide, SideSlidePhotos $photos): RedirectResponse
    {
        DB::transaction(function () use ($slide, $photos): void {
            $this->lockSide($slide->side);
            $locked = SideSlide::lockForUpdate()->findOrFail($slide->id);
            $locked->delete();
            DB::afterCommit(fn () => $photos->discardUnreferenced($locked->object_key));
        }, 3);

        return $this->saved($slide->side);
    }

    private function save(Request $request, string $side, ProductImageUpload $encoder, SideSlidePhotos $photos, ?SideSlide $slide = null): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'enabled' => 'required|boolean',
            'image' => [$slide ? 'nullable' : 'required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp'],
        ]);
        $file = $data['image'] ?? null;
        $key = null;
        $bytes = null;
        if ($file) {
            [$bytes, $width, $height] = $encoder->encode($file);
            if ($height <= $width) {
                throw ValidationException::withMessages(['image' => 'Choose a portrait photo taller than it is wide.']);
            }
            $key = (string) Str::uuid();
        }
        unset($data['image']);

        try {
            DB::transaction(function () use ($side, $slide, $data, $key, $bytes, $photos): void {
                $this->lockSide($side);
                $locked = $slide ? SideSlide::lockForUpdate()->findOrFail($slide->id) : new SideSlide;
                if (! $slide && SideSlide::where('side', $side)->count() >= 24) {
                    throw ValidationException::withMessages(['image' => 'Each side can hold up to 24 slides.']);
                }
                $oldKey = $locked->object_key;
                if ($key !== null) {
                    if (! Storage::disk('local')->put(SideSlidePhotos::path($key), $bytes)) {
                        throw ValidationException::withMessages(['image' => 'The photo could not be saved. Please try again.']);
                    }
                    $locked->object_key = $key;
                }
                if (! $slide) {
                    $locked->side = $side;
                    $locked->position = (SideSlide::where('side', $side)->max('position') ?? -1) + 1;
                }
                $locked->fill($data)->save();
                if ($key && $oldKey) {
                    DB::afterCommit(fn () => $photos->discardUnreferenced($oldKey));
                }
            });
        } catch (Throwable $failure) {
            if ($key) {
                $photos->discardUnreferenced($key);
            }
            throw $failure;
        }

        return $this->saved($side);
    }

    private function lockSide(string $side): void
    {
        DB::table('side_slideshows')->where('side', $side)->lockForUpdate()->first();
    }

    private function saved(string $side): RedirectResponse
    {
        return redirect(route('admin.slides.index').'#'.$side)->with('status', ucfirst($side).' slideshow saved.');
    }
}
