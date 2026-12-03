# Development log

## 2026-12-03 · Milestone 1

- Initialized a new Git repository on `main` in the empty project directory.
- Established the App Router preview, strict TypeScript, linting, formatting, design tokens and environment template.
- Added the initial PostgreSQL migration, public and administrator RLS policies, an administrator allowlist and a private image bucket.
- Added migration tests using embedded PostgreSQL with minimal Auth and Storage schemas. The Docker engine was unreachable during the initial environment check.
- Evaluated managed Next.js hosting, Supabase and Maps costs. The client domain, content and service credentials remain pending.
- Verified a clean npm install, lint, formatting, strict type checking, six migration tests, the production build and an HTTP smoke check for the preview, generated stylesheet, headers, noindex and 404 response. npm audit reported zero known vulnerabilities.
- Attempted to start Supabase CLI 3.5.0. Docker Desktop's Linux engine pipe was unavailable, so live Auth and Storage behavior remains unverified.


## 2026-12-03 · Milestone 1B

- Preserved the first implementation on the local Git branch archive/milestone-1-nextjs at 82816f9. Replaced the active Next.js, React, Supabase, and PostgreSQL tooling with Laravel 13, Blade, Eloquent, MariaDB/MySQL and locally compiled Tailwind CSS.
- Preserved the brand tokens and planned storefront functionality. Added the shared-hosting schema, publication scope, private WebP storage and protected administrator sign-in, sign-out, provisioning and upload entry points.
- Passed 16 PHPUnit tests with 100 assertions on PHP 8.4.28 and MariaDB 10.11.20. Verified migration, rollback and reapply, then exported and imported the empty schema and migration ledger into a separate database.
- Passed Composer validation and production platform checks, PHP syntax and Pint checks, a clean npm install, Tailwind compilation and dependency audits. The generated CSS measured 12,976 bytes before transport compression.
- Passed local Apache 2.4.58 and PHP 8.4.28 smoke checks for both public-directory layouts using production-only Composer dependencies and compiled CSS. Checked rewrites, CSS, admin redirection, CSRF, secure cookie attributes, noindex, and public denial of private paths.
- Documented terminal and panel-only deployment, renewal and host compatibility criteria, and restoration. Live shared hosting, provider terms, SSL and the domain remain pending. Milestone 2 is subject to explicit approval.


## 2026-12-03 · Milestone 2

- Built the homepage, catalogue, product detail, About, Contact and Location, privacy draft, and custom 404. The preview uses a temporary red-and-white wordmark because an approved logo and homepage reference were unavailable in the supplied workspace.
- Added a local fixture seeder with 12 sample products, four categories, variant prices and stock. Store contact, address, map and hours remain pending verified details.
- Verified the 16 unchanged foundation tests and eight storefront tests. The browser audit covered seven page types at 320, 375, 390, 768, 1024, 1440 and 1920 pixels. It also exercised keyboard mobile navigation, search, filters, variants and pagination, checked 20 internal links and reported zero axe violations on the 14 desktop and mobile page captures.
- Corrected hero overflow found during the first visual pass. Final browser measurements reported zero horizontal overflow and zero main/footer overlap across all 49 checks.

### Preview image provenance

Generated with the built-in ImageGen tool. The hero is stored in public/images/storefront-640.webp and public/images/storefront-1200.webp. The four product crops are in resources/preview/ and are imported into private storage by the local fixture seeder.

**Hero prompt**

> Use case: product-mockup. Website hero photograph for a Nepal bottle-shop catalogue development preview. Landscape 3:2 editorial still life. Four unbranded glass beverage bottles at different heights on a deep burgundy counter and matte wine-red seamless backdrop. Amber square-shoulder bottle, dark green wine bottle, clear pale gold bottle, shorter brown bottle. Understated cream paper labels with no legible text, warm directional window light from the upper left, natural glass reflections, rich shadows, premium minimalist retailer photography. Center/right grouping with generous breathing room, crop safe at top and bottom. No lettering, people, watermarks or actual brands.

**Product prompt**

> Product photography contact sheet to be cut into four independent 4:5 portraits. Overall vertical 4:5 aspect ratio. An exactly 2x2 grid with invisible equal boundaries. Each quadrant has a single full-height centered bottle from cap to base with generous margins and pale warm gray studio background. Top left: amber square whisky bottle with burnt-red label. Top right: dark glass red wine bottle with ivory label and burgundy foil. Bottom left: brown long-neck beer bottle with muted green label. Bottom right: clear sparkling water bottle with pale blue label. Each bottle is independently lit, sharp and isolated with a subtle grounding shadow; no shadows or objects cross the midlines. No recognizable brands, no writing, no frame lines. Refined e-commerce catalog sample photography.


### Local Lighthouse results

Lighthouse 13.7.0 with headless Chrome 158 on Windows, local PHP 8.4.28, MariaDB 10.11.20 and seeded preview data. One run per page and preset. Mobile used simulated 150 ms RTT, 1.6 Mbps throughput and 4× CPU slowdown. Desktop used simulated 40 ms RTT and 10 Mbps throughput.

| Page | Mobile performance | Desktop performance | Accessibility | Mobile LCP | Desktop LCP | CLS | SEO |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Home | 100 | 99 | 100 | 1.56 s | 0.76 s | 0 | 66 |
| Catalogue | 99 | 97 | 100 | 1.93 s | 0.96 s | 0 | 63 |
| Product | 100 | 100 | 100 | 1.25 s | 0.53 s | 0 | 66 |

The only scored SEO audit that failed was crawlability, which is deliberately blocked for previews. Live hosting performance, field metrics and indexable SEO remain unmeasured.


## 2026-12-03 · Milestone 3

- Added a responsive administrator dashboard and management pages for products, bottle variants, publication, private images, categories, store settings and password changes. Added category order and optional business branding through an additive migration. Preserved the Windows preview launcher.
- Preserved the existing security checks and verified 34 PHPUnit tests with 309 assertions on MariaDB 10.11.20. This includes the 24 existing tests, with the catalogue query budget adjusted from six to seven to include shared branding, and ten administration tests.
- Captured 18 Chrome screenshots at 1440 and 390 pixels. Checked eight authenticated views at 320, 390 and 1440 pixels with zero horizontal overflow or page errors. Axe showed zero violations for the 16 audited desktop and mobile admin views.
- On a phone-width Chrome viewport, created a category and product variant, uploaded a preview image, published the product, cancelled and confirmed archival, restored it as a draft, saved store hours, and verified that a password change invalidated a separate browser session.
- Applied the additive migration to the local preview after a database export. The preview retained its 12 sample products and zero administrator rows. Browser exercises used an isolated review database and a temporary administrator.


## 2026-12-03 · Milestone 4

- Added automatic unique product slugs, an advanced URL field, and visibility-aware historical redirects. Normal title changes preserve existing URLs. Published aliases resolve directly to the current URL and are never reassigned.
- Added exact server-side NPR price normalization for international and Nepali grouping. The draft form now starts with one bottle size, accepts an optional first photo, preserves entered text on validation errors, and uses a submission token to make safe replays return the same draft.
- Passed 61 PHPUnit tests with 448 assertions on MariaDB 10.11.20 and PHP 8.4.28. Failure injection confirmed rollback for failed variant or image writes, cleaning interrupted uploads, and preserving the original photo when replacement failed. PHP syntax, Pint, JavaScript syntax, production asset compilation and both dependency audits passed.
- Chrome verified draft-to-storefront publication, both grouped price formats, exact variants and stock, featured placement, catalogue and related products, and live branding, hours and location updates. Three 320px page checks had no horizontal overflow or axe violations. Two independent PHP server processes verified replay, simultaneous slug allocation and stale-update protection.
- Exported the existing local preview before the additive migration. Test Whisky's original row, variants, image metadata and photo fingerprints matched after migration. No fixture cleanup was run.

### Local regression comparison

Compared the exact Milestone 3 commit against Milestone 4 with the same 12 seeded products, PHP runtime and Chrome 158. Lighthouse 13.7.0 ran one sample per configuration on loopback, with simulated 150 ms RTT and 4× CPU slowdown on mobile, and simulated 40 ms RTT on desktop. Both releases scored 100 for accessibility with CLS and TBT of zero in every audited configuration.

| Page and profile | Performance M3 → M4 | LCP M3 → M4 |
| --- | ---: | ---: |
| Home mobile | 98 → 100 | 2.18 → 1.70 s |
| Home desktop | 100 → 100 | 0.73 → 0.67 s |
| Catalogue mobile | 98 → 98 | 1.94 → 1.95 s |
| Catalogue desktop | 94 → 96 | 1.22 → 1.11 s |
| Product mobile | 100 → 100 | 1.37 → 1.37 s |
| Dashboard mobile | 100 → 100 | 0.90 → 0.90 s |
| Dashboard desktop | 100 → 100 | 0.24 → 0.25 s |
| Add product mobile | 100 → 100 | 0.90 → 0.90 s |

Live-host and field measurements remain pending. Preview noindex protections stayed enabled.


## 2026-12-03 · Milestone 5

- Added the production HTTPS origin check, forced debug suppression, redacted exception logging, encrypted production sessions, inherited-account denial, separate product release approval and verified-business gates. Added canonical URLs, category pages, Open Graph metadata, gated LocalBusiness data, robots and sitemap. Preview indexing stayed disabled.
- The verified ZIP was built from 4254192 using Composer production dependencies and compiled Tailwind assets. Verified SHA-256 and exercised both direct public and fixed public_html layouts on local Apache 2.4.58 over HTTPS with PHP 8.4.28. An HTTP host mismatch, missing CSRF, a copied development login and private-file probes were denied. The configured production account signed in and signed out successfully.
- Backed up synthetic data from an isolated MariaDB 10.11.20 database and its private media directory. Simulated loss of the published record and photo, then imported the snapshot into a second database with a separate storage directory. Compared every restored table and all three WebP hashes. Simulated a failed release using an unavailable database, checked the generic 500 and redacted logs, then recovered the working release with the matched backup. The active preview was not used for restoration and retains 13 products. Test Whisky and its photo still match the earlier fingerprints.
- Passed 67 PHPUnit tests with 508 assertions, including all 61 earlier tests. PHP syntax, Pint, the fixed-public entrypoint, production dependency installation and CSS compilation passed. Composer and npm returned no known vulnerability advisories. A targeted history scan found no populated application key or database password assignment and no private-key blocks.
- Chrome passed 84 page-and-width checks over 320, 375, 390, 768, 1024, 1440 and 1920 pixels. Checked 39 internal links, zero unexpected console errors, and 16 axe audits with zero violations.

### Lighthouse comparison

One Lighthouse 13.7 local run per preset on Chrome 158 with the same seeded 12-product catalogue as the Milestone 4 comparison. Mobile used simulated 150 ms RTT, 1.6 Mbps throughput and 4× CPU slowdown. Desktop used simulated 40 ms RTT and 10 Mbps throughput. Accessibility was 100 and CLS and TBT were zero throughout.

| Page and profile | Performance M4 → M5 | LCP M4 → M5 |
| --- | ---: | ---: |
| Home mobile | 100 → 100 | 1.70 → 1.64 s |
| Home desktop | 100 → 100 | 0.67 → 0.62 s |
| Catalogue mobile | 98 → 99 | 1.95 → 1.85 s |
| Catalogue desktop | 96 → 97 | 1.11 → 1.02 s |
| Product mobile | 100 → 100 | 1.37 → 1.32 s |
| Dashboard mobile | 100 → 100 | 0.90 → 0.90 s |
| Dashboard desktop | 100 → 100 | 0.25 → 0.24 s |
| Add product mobile | 100 → 100 | 0.90 → 0.90 s |

The selected provider, hosted resources, live certificate and field metrics are unverified. The release approval migration was tested in isolation and has not been applied to the active development database. A public launch remains subject to owner, legal, data and provider review.

## 2026-12-03 · Milestone 5A

- Added separately managed left and right homepage photo slideshows. The public switch defaults off pending advertising and hosting-policy review. An isolated Chrome rehearsal enabled the panels with preview photography. At 390, 1024, 1280 and 1440px, the page requested zero slide photos. At 1536, 1920 and 2560px, it requested two initially, with both panels aligned to the hero and its original 1200px width preserved. All seven viewports had zero horizontal overflow.
- Verified independent five-second rotation, focus pause, explicit pause, reduced motion, product links, product search and local photo previews. Chrome logged zero console errors. Axe reported zero violations for each of the homepage, slideshow admin and deletion dialog at 390px and 1920px.
- Added administrator-only permanent deletion with exact confirmation, transaction rollback, post-commit cleanup, audit logging and permanent slug reservations. In the isolated rehearsal, cancel preserved the product, a request without a CSRF token returned 419 and exact confirmation deleted the product and returned 404 at its former URL. Development data and photographs were excluded from the rehearsal.
- PHP 8.4.28 and MariaDB 10.11.20 passed all 67 earlier tests plus five new tests, 72 total and 603 assertions. The Tailwind production build passed.
- Lighthouse 13.7.0 locally scored 100 performance and 100 accessibility with CLS 0 across all five runs. Homepage LCP was 1.746s mobile and 0.597s desktop against 1.639s and 0.621s in Milestone 5. With both panels visible at 1920px, LCP was 0.698s. The mobile product editor measured 0.902s against 0.903s, and the new slideshow admin measured 1.532s. These are local single runs per profile.
- Updated owner, deployment and recovery instructions. The updated shared-hosting package includes the migration and compiled frontend assets. Live-host and advertising-policy verification remain pending.
