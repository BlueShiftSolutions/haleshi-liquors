<?php

namespace App\Http\Controllers\Admin;

use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomepageContentController
{
    private const FIELDS = [
        'heading' => ['Main heading', 180, 3],
        'description' => ['Description paragraph', 1200, 5],
        'search_heading' => ['Search section heading', 100, null],
        'search_placeholder' => ['Search input placeholder', 100, null],
        'search_button' => ['Search button text', 40, null],
        'catalogue_link' => ['Catalogue link text', 100, null],
    ];

    public function edit(Request $request): View
    {
        $store = StoreSetting::find(1) ?? new StoreSetting;
        $copy = $store->homepageCopy();
        $draft = array_filter($request->session()->getOldInput(), 'is_string');

        return view('admin.homepage-content', [
            'fields' => self::FIELDS,
            'copy' => array_replace($copy, array_intersect_key($draft, $copy)),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        $labels = [];
        foreach (self::FIELDS as $field => [$label, $limit, $rows]) {
            $rules[$field] = ['required', 'string', 'max:'.$limit];
            if ($rows === null) {
                $rules[$field][] = 'not_regex:/[\r\n]/';
            }
            $labels[$field] = $label;
        }
        $copy = $request->validate($rules, attributes: $labels);

        StoreSetting::query()->upsert([
            ['id' => 1, 'homepage_content' => json_encode($copy, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)],
        ], ['id'], ['homepage_content']);

        return to_route('admin.homepage-content.edit')->with('status', 'Homepage content saved.');
    }

    public function restore(): RedirectResponse
    {
        StoreSetting::query()->whereKey(1)->update(['homepage_content' => null]);

        return to_route('admin.homepage-content.edit')->with('status', 'Default homepage content restored.');
    }
}
