# Customer Reviews

The review_settings migration creates one disabled row, separate from the store directions settings. Run migrations with the release before serving the Reviews page. Deploy the rebuilt CSS and public/js/reviews.js with the PHP changes.

## Before activation

1. Confirm the store has a public Google Business Profile. Verify its Place ID, the direct review form link and the read-reviews destination against the actual store on both desktop and mobile. The admin form checks format and allowed hosts only. No lookup occurs on save.
2. Enable Places API (New) for a billing-enabled Google Cloud project. Restrict a dedicated server key to that API and the server's outbound IP addresses. Set GOOGLE_PLACES_API_KEY in the private server environment. Reload application configuration. Never put the key in frontend variables, source control or a browser request.
3. Publish the store’s approved terms and privacy policy, including Google Maps terms and Google privacy links. The existing privacy page is a draft. Confirm applicable Google Maps Platform conditions before enabling.
4. In Admin → Customer Reviews, enter the ID and the business's https://g.page/r/…/review link or https://search.google.com/local/writereview?placeid=… with the matching Place ID. Set limits and enable. Test one explicit Show Reviews click. Check the rendered attribution, author links, review links, review count, usage counters and fallback. Verify Write a Review opens the correct form.

## Operation

The single server uses Laravel sessions, CSRF, same-origin AJAX checks, an atomic per-session attempt marker, and IP limits of 3 per minute and 6 per hour. Keep proxy client IP handling correct. A shared cache is needed for consistent throttling across multiple instances. Automated visitors can still consume quota. The database serializes reservations across instances. Daily and calendar-month counters reset at Kathmandu midnight and cannot exceed 30 and 900 respectively. Failed attempts count. Reducing limits or disabling the section does not erase usage.

Only the Places Details request runs on click. No retry, prefetch, persistent review storage or background refresh occurs. A tab marker suppresses duplicate attempts across reloads. After a reload visitors can follow the direct Google link. Review text and ratings are never saved. Avoid caching the JSON response or session-specific HTML in a reverse proxy. Cloud billing depends on the requested fields and other API use.

References: [Place Details](https://developers.google.com/maps/documentation/places/web-service/place-details), [Google Maps policies](https://developers.google.com/maps/documentation/places/web-service/policies), [API security](https://developers.google.com/maps/api-security-best-practices).
