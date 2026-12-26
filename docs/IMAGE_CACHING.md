# Browser caching for storefront media

Proposed production change. The current HTTPS edge hides upstream Cache-Control
and sets private, no-store globally. Keep proxy_hide_header and the existing
security headers. In the http context define the following map.

```nginx
map $args $halesi_product_policy {
    default "private, no-store";
    "size=card" "private, no-cache";
}
map "$status:$uri" $halesi_cache_policy {
    default "private, no-store";
    "~^(200|304):/store-media/(hero|logo)/[a-f0-9-]{36}$" "private, max-age=86400";
    "~^(200|304):/side-media/[a-f0-9-]{36}$" "private, no-cache";
    "~^(200|304):/media/[a-f0-9-]{36}$" $halesi_product_policy;
}
```

In the dedicated server block replace only the existing Cache-Control line with

```nginx
add_header Cache-Control $halesi_cache_policy always;
```

After approval, back up the edge file, preserve ownership and mode, validate
as the service user, reload and check 200, 304 and 404 responses. Check that
the browser retains the ETag and that authenticated pages, draft previews and
errors remain private, no-store. Reverting the header change restores the
previous policy for future responses. Existing fresh browser copies of brand
art can last up to a day. Replacing artwork generates a new UUID immediately.

Cloudflare compatibility

Use a proxied hostname on standard HTTPS port 443. Keep the full query string
in cache keys (w and size select different bytes). Do not override private
headers or enable Cache Everything. Shared caching would require a separate
public asset policy, session-free responses and invalidation on withdrawal.
Keep admin, previews, publication-controlled images and HTML out of shared caches.

https://developers.cloudflare.com/fundamentals/reference/network-ports/
https://developers.cloudflare.com/cache/concepts/default-cache-behavior/
