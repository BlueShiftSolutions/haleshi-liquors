<?php

namespace App\Services;

class StoreLinks
{
    public const HOSTS = [
        'facebook_url' => ['facebook.com', 'www.facebook.com', 'm.facebook.com'],
        'instagram_url' => ['instagram.com', 'www.instagram.com'],
        'tiktok_url' => ['tiktok.com', 'www.tiktok.com'],
    ];

    public static function valid(string $field, string $value): bool
    {
        $url = parse_url($value);

        return ($url['scheme'] ?? null) === 'https'
            && in_array(strtolower($url['host'] ?? ''), self::HOSTS[$field] ?? [], true)
            && ! isset($url['user']) && ! isset($url['pass']) && ! isset($url['port'])
            && filter_var($value, FILTER_VALIDATE_URL) !== false;
    }
}
