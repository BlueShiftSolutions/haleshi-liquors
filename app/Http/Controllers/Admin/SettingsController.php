<?php

namespace App\Http\Controllers\Admin;

use App\Models\StoreSetting;
use App\Services\ProductImageUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SettingsController
{
    private const SOCIAL_HOSTS = [
        'facebook_url' => ['facebook.com', 'www.facebook.com', 'm.facebook.com'],
        'instagram_url' => ['instagram.com', 'www.instagram.com'],
        'tiktok_url' => ['tiktok.com', 'www.tiktok.com'],
    ];

    public function edit(): View
    {
        return view('admin.settings', ['store' => StoreSetting::with('hours')->find(1) ?? new StoreSetting]);
    }

    public function update(Request $request, ProductImageUpload $processor): RedirectResponse
    {
        $file = ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp'];
        $data = $request->validate([
            'business_name' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:4000',
            'address' => 'nullable|string|max:255',
            'phone' => ['nullable', 'string', 'max:40', 'regex:/\A\+?[0-9][0-9 ()-]{5,38}\z/'],
            'email' => 'nullable|email:rfc|max:254',
            'maps_place_id' => ['nullable', 'string', 'max:255', 'regex:/\A[A-Za-z0-9_-]+\z/'],
            'facebook_url' => 'nullable|url:https|max:500',
            'instagram_url' => 'nullable|url:https|max:500',
            'tiktok_url' => 'nullable|url:https|max:500',
            'logo' => $file,
            'hero' => $file,
            'remove_logo' => 'sometimes|boolean',
            'remove_hero' => 'sometimes|boolean',
            'hours' => 'sometimes|array|max:28',
            'hours.*' => 'array:iso_weekday,opens_at,closes_at,closes_next_day',
            'hours.*.iso_weekday' => 'required|integer|between:1,7',
            'hours.*.opens_at' => 'required|date_format:H:i',
            'hours.*.closes_at' => 'required|date_format:H:i',
            'hours.*.closes_next_day' => 'sometimes|boolean',
        ]);
        foreach (self::SOCIAL_HOSTS as $field => $allowed) {
            if (isset($data[$field])) {
                $url = parse_url($data[$field]);
                if (! in_array(strtolower($url['host'] ?? ''), $allowed, true)
                    || isset($url['user']) || isset($url['pass']) || isset($url['port'])) {
                    throw ValidationException::withMessages([$field => 'Enter an HTTPS link on the selected social platform.']);
                }
            }
        }
        $hours = $this->validatedHours($data['hours'] ?? []);

        $fields = Arr::only($data, ['business_name', 'description', 'address', 'phone', 'email', 'maps_place_id', ...array_keys(self::SOCIAL_HOSTS)]);
        $newKeys = [];
        try {
            foreach (['logo', 'hero'] as $slot) {
                if ($request->hasFile($slot)) {
                    [$bytes] = $processor->encode($request->file($slot));
                    $newKeys[$slot] = (string) Str::uuid();
                    Storage::disk('local')->put(self::path($newKeys[$slot]), $bytes);
                }
            }

            $previous = DB::transaction(function () use ($fields, $hours, $newKeys, $request): array {
                DB::table('store_settings')->insertOrIgnore(['id' => 1, 'created_at' => now(), 'updated_at' => now()]);
                $store = StoreSetting::query()->lockForUpdate()->findOrFail(1);
                $previous = [];
                foreach (['logo', 'hero'] as $slot) {
                    $column = $slot.'_key';
                    if (isset($newKeys[$slot]) || $request->boolean('remove_'.$slot)) {
                        $previous[] = $store->{$column};
                        $store->{$column} = $newKeys[$slot] ?? null;
                    }
                }
                $store->fill($fields)->save();
                $store->hours()->delete();
                $store->hours()->createMany($hours);

                return $previous;
            });
        } catch (Throwable $failure) {
            foreach ($newKeys as $key) {
                $processor->discard(self::path($key));
            }
            throw $failure;
        }
        foreach (array_filter($previous) as $key) {
            $processor->discard(self::path($key));
        }

        return to_route('admin.settings.edit')->with('status', 'Store settings saved.');
    }

    public function image(string $slot, string $key): StreamedResponse
    {
        abort_unless(in_array($slot, ['logo', 'hero'], true) && Str::isUuid($key), 404);
        $active = StoreSetting::query()->whereKey(1)->value($slot.'_key');
        $path = self::path($key);
        abort_unless($active === $key && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store']);
    }

    private static function path(string $key): string
    {
        return "store-brand/{$key}.webp";
    }

    private function validatedHours(array $hours): array
    {
        $ranges = [];
        $week = 7 * 1440;

        foreach ($hours as $key => $interval) {
            [$openHour, $openMinute] = explode(':', $interval['opens_at']);
            [$closeHour, $closeMinute] = explode(':', $interval['closes_at']);
            $open = $openHour * 60 + $openMinute;
            $close = $closeHour * 60 + $closeMinute;
            $overnight = (bool) ($interval['closes_next_day'] ?? false);
            if ((! $overnight && $close <= $open) || ($overnight && $close > $open)) {
                throw ValidationException::withMessages(["hours.{$key}.closes_at" => 'Check the closing time and the closes next day option.']);
            }
            $offset = ($interval['iso_weekday'] - 1) * 1440;
            $end = $offset + $close + ($overnight ? 1440 : 0);
            $ranges[] = [$offset + $open, min($end, $week)];
            if ($end > $week) {
                $ranges[] = [0, $end - $week];
            }
            $hours[$key]['closes_next_day'] = $overnight;
        }

        sort($ranges);
        foreach ($ranges as $index => [$start, $end]) {
            if (isset($ranges[$index + 1]) && $ranges[$index + 1][0] < $end) {
                throw ValidationException::withMessages(['hours' => 'Opening hours overlap. Adjust the intervals before saving.']);
            }
        }

        return $hours;
    }
}
