# Architecture

## Runtime and budget

Laravel 13 renders Blade on standard Apache/PHP hosting. It supports PHP 8.3 and receives security fixes through March 17, 2028. Node.js 24 and the Tailwind 4 CLI build minified CSS locally. The application has no client-side JavaScript dependency. MySQL or MariaDB owns relational data. Laravel uses file-backed sessions and rate limits, synchronous execution, and private local image storage. [Laravel support policy](https://laravel.com/docs/13.x/releases)

The hosting target is **NPR 1,500–2,500 per year** against the NPR 15,000 project development budget. Managed authentication, external storage, Redis, VPS, and worker subscriptions are unnecessary. No provider is selected and the target is unverified. Before recommending a plan, confirm the tax-inclusive renewal price, PHP and GD features, database version, document-root support, CPU/memory/process/IO and inode limits, free certificate renewal, backup/export access, and written acceptable-use terms for a Nepalese alcohol catalogue. Domain ownership and registration for `haleshimart.com.np` are pending.

The contact page can use Google Maps' **Share → Embed a map** iframe for the verified shop pin and a directions link using Maps URLs. Store a validated Google Maps embed URL if the chosen embed needs it. Restrict the future iframe source and add a narrow CSP rule when the contact page is implemented. Maps URLs require no API key. [Google Maps sharing](https://support.google.com/maps/answer/7101463) · [Google Maps URLs](https://developers.google.com/maps/documentation/urls/get-started)

## Database and public visibility

| Table | Design |
| --- | --- |
| `administrators` | Unique email, password hash and timestamps |
| `categories` | Unique slugs, names and descriptions |
| `products` | Category FK, unique slug, name, brand, description, featured flag and publication/archive dates |
| `product_variants` | Product FK, unique bottle volume per product, exact `DECIMAL(10,2)` NPR price and stock flag |
| `product_images` | Product FK, ordered UUID object keys, alt text and intrinsic dimensions |
| `store_settings` | Singleton description, address, contact and Maps Place ID |
| `store_hours` | Weekly intervals in Nepal local time, including overnight closing |

Eloquent supplies bound parameters and relationships. The database enforces nonnegative price and valid volume. The Eloquent price setter validates the submitted decimal before the database can round it. Persist application price writes through that setter and treat values as decimal strings. Products cascade to their variants and image records. The category FK restricts deletion while in use. The eventual hours editor should reject overlapping intervals.

Public product lookups must start with the `published()` scope. It excludes missing/future publication times and any archive marker. The public image endpoint applies that scope across the product relationship. Extend this boundary to product pages, search, sitemap and any future structured data. The schema indexes category and visibility lookups, featured products, and variant prices and provides full-text search over name and brand. Use bound search parameters, deterministic pagination, and keep price and stock filters tied to variants. Application datetimes are UTC, while opening interval times represent Nepal local time.

## Storefront reads and assets

The public controllers render Blade from Eloquent. Catalogue search matches bounded name and brand terms with escaped, bound LIKE parameters. It uses substring matching for a small in-store catalogue. The full-text index remains available if a larger inventory calls for a different search strategy. A price range checks both limits against the same variant and lists only matching variants. Results are ordered by name and ID, eight at a time, and preserve validated filters in pagination links.

Catalogue cards eager-load their categories, matching variants and first image. The populated catalogue uses seven SELECTs, including its count, category options and shared business branding, as verified by its feature test. Home and related sections cap card lists at four. Image URLs recheck publication status at request time and retain no-store behavior. The hero uses a WebP source set, generated demo images are optimized WebP, and cards load their images lazily. Apache can cache static WebP and versioned CSS for one day when mod_headers is available.

The local preview command seeds only demo-prefixed records. The production publication scope excludes that prefix, including for related products and private image routes. Keep these fixtures out of deployment data. Store details come from the singleton settings and weekly hours. The location block shows a placeholder until a confirmed address and Place ID are present, then offers a keyless Google Maps link.
## Security and image handling

- Administrators are provisioned at a trusted terminal. The single session guard uses bcrypt, an authenticated route group and password-change session checks. Login regenerates the session and logout invalidates it. The app rate-limits login by IP and failed account/IP pair, with a separate authenticated upload limit.
- Laravel web middleware provides CSRF protection. Production sessions require secure, HTTP-only cookies with SameSite=Lax by default. Laravel serves no public registration endpoint. Keep credentials and `APP_KEY` in the private server environment. Public indexing requires production mode plus an explicit flag, and admin responses remain excluded.
- Uploads accept JPEG, PNG and WebP up to 5 MiB. The handler checks media type, extension, dimensions and decoded pixels, limits source size to four megapixels, and re-encodes to WebP at up to 1,600 pixels on the longest side. The handler ignores the client filename when writing and stores a generated UUID under `storage/app/private/product-images`. The write is coordinated with the database and failed writes attempt file cleanup. Image reads use a validated UUID and recheck publication status on every request.
- The eventual image replacement and product deletion workflows should remove superseded bytes after successful database commits and reconcile orphaned files during maintenance. Keep the application and uploads on persistent storage outside the public root.

## Administration

Administrator routes use the existing session guard, CSRF checks, password-hash session checks, and no-store and noindex headers. Password change requires the current password. Authentication and upload throttles apply at the server. Admin forms use a small same-origin script for repeatable sizes and hours, suggested slugs, and destructive-action confirmations. Validation and relational rules stay server-side.

Products are created as drafts. Publication, withdrawal, archival and restoration run as explicit operations. Restore clears publication so the owner can review it before publishing again. Product changes and variant replacement use a database transaction with a product row lock. Image uploads and swaps use the same product lock. The first ordered image is the cover. Admin previews can read draft images through authenticated routes, while public media continues to check publication.

Category ordering is stored in sort_order. Deletion checks all assigned products, including archived ones, and the foreign key enforces this restriction at the database boundary. Brand settings add a business name, HTTPS social links and UUID references for logo and hero files. Hours validation includes cross-midnight and cross-week overlap. The image processor re-encodes product and brand uploads as WebP in private storage. Old asset files are removed after the related database write succeeds. Product and brand reads resolve against the current database state.

## Catalogue integration

The product URL registry reserves canonical paths and historical paths in one unique namespace. It is backfilled from existing products. Normal name edits keep the current path. Explicit renames retain paths used while the product was published. Redirects look up the subject using the same publication scope as the catalogue, target the current path directly, and use HTTP 301 with a no-store cache policy. Historical URLs cannot be reassigned, including to the original product, to avoid reversal loops. Pre-migration URLs that are already missing from the database cannot be reconstructed automatically.

Draft creation uses a per-admin form token backed by a database-unique idempotency key. The product and its variants, URL registration and optional initial image metadata are saved in one transaction. Variant price grouping is validated before commas are removed. The resulting decimal is checked against the existing DECIMAL(10,2) boundary. Product edits lock the product row and compare the submitted revision to prevent stale forms from overwriting newer details or inventory. Publication actions advance the same revision. Normal image changes use the existing independent product image workflow.

Uploaded bytes are stored as private WebP. If the transaction fails, cleanup deletes the staged file only after checking that its key is unreferenced. A process crash or an unavailable database can leave a file for reconciliation. Keeping a possibly committed file is safer than removing a live product photo. The README describes the fixture and orphan review procedure.

## Minimum hosting requirements

| Item | Requirement |
| --- | --- |
| PHP | PHP 8.3+ in a supported release, preferably 8.4 or newer. Enable Ctype, cURL, DOM, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PCRE, PDO, PDO MySQL, Session, Tokenizer, XML, XMLWriter and GD with JPEG, PNG and WebP decode/encode. |
| Database | MySQL 8.4 LTS or MariaDB 10.11 LTS or a newer supported release, with InnoDB, strict SQL mode, enforced CHECK constraints, FULLTEXT indexes and utf8mb4. |
| Memory and upload | PHP `memory_limit` at least 128 MiB, preferably 256 MiB. Set `upload_max_filesize=6M`, `post_max_size=8M` or higher, and permit at least 8 MiB at the web server. The app enforces a 5 MiB per-image limit. |
| Storage | Budget at least 1 GB initially for a small catalogue, dependencies, logs and working headroom. Size the plan and inode allowance to the real image count. Include space for an update and keep durable backup copies off-host. |
| Web server | Apache 2.4 with PHP handling, URL rewriting and `.htaccess` support for FileInfo, Options (Indexes) and AuthConfig, or equivalent provider-managed configuration. Disable directory listings and MultiViews. Laravel's public files alone belong in the document root. |
| SSL and control panel | Hosting-provided SSL with automatic renewal and HTTPS redirect, per-domain PHP selection, database administration/import/export and file management. |
| Build tools | Composer 2 on the build machine and Node.js 24 to compile Tailwind. Upload prepared `vendor/` and `public/assets/` where server tooling is unavailable. |

[Laravel PHP requirements](https://laravel.com/docs/13.x/deployment#server-requirements) · [MariaDB release maintenance](https://mariadb.org/about/#mariadb-server-long-term-release-maintenance-periods) · [cPanel PHP selection](https://docs.cpanel.net/cpanel/software/multiphp-manager-for-cpanel/)

## Production release gates

Production requires the configured HTTPS origin, disables debug rendering, encrypts file-backed sessions and requires a production-provisioned administrator. Public product queries require explicit approval in addition to publication. Generated fixture media stays out of the package, and public business details and LocalBusiness markup require a separate verification flag. Indexing requires production mode, verified business details and explicit indexing approval.

The canonical origin comes from APP_URL. Category paths have their own canonical URLs, variant URLs point to the corresponding product, and the XML sitemap includes only current public catalogue URLs. The draft privacy page and search/price filter results carry noindex. The sitemap remains privately inspectable when indexing is disabled. See the [release instructions](docs/DEPLOYMENT.md) for the hardened packaging workflow and [developer maintenance](docs/MAINTENANCE.md) for release approval and recovery.

## Deployment procedure

1. Build a fresh local release from both lockfiles. Run `composer install --no-dev --prefer-dist --optimize-autoloader`, then `npm ci && npm run build`. Include `vendor/`, compiled `public/assets/`, the hidden `public/.htaccess` file, application source and required writable directories. Exclude `node_modules/`, test fixtures, `.git`, local credentials, logs, sessions and any cached config compiled on the workstation. Run `composer check-platform-reqs --no-dev` against the target runtime or an equivalent local PHP installation.
2. Upload outside the current document root by control panel or SFTP. Set the domain's document root to the release's `public/` directory. For a fixed primary-domain `public_html`, keep the application at a sibling path such as `~/haleshi-mart` and copy only the contents of `public/` into `public_html`. In that deployed `index.php`, resolve all three relative paths for maintenance, vendor autoload and bootstrap from `__DIR__.'/../haleshi-mart'`. Call `$app->usePublicPath(__DIR__)` before handling the request. Verify the host allows PHP to read that private sibling. [cPanel document-root configuration](https://docs.cpanel.net/cpanel/domains/domains/manage-the-domain/#new-document-root)
3. Create a private database and account-scoped credentials. Set `APP_ENV=production`, `APP_DEBUG=false`, an HTTPS `APP_URL`, a new `APP_KEY`, `SESSION_DRIVER=file`, `SESSION_SECURE_COOKIE=true`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync` and `SITE_INDEXABLE=false`. Place configuration outside the document root, and grant the PHP account write access to `storage/` and `bootstrap/cache/`. Keep migrations off the web.
4. With a terminal, use `php artisan migrate --force` and provision the first administrator with `php artisan admin:provision <email>`. Laravel can generate the key with `php artisan key:generate`. Optionally run `php artisan optimize` on the server after configuration is final.
5. Without a terminal, generate the key in a trusted local environment with `php artisan key:generate --show`. Run the migrations in a clean local database on the same engine/version, provision the intended administrator with the local command, export that database including the `migrations` ledger, and import via phpMyAdmin. The dump contains a password hash and must stay private. Rehearse any later upgrade against a private restored copy. With panel-only access, apply reviewed upgrade SQL and update the migration ledger only after the SQL succeeds. Never import an initial release dump over live business data.
6. Enable provider SSL renewal and HTTPS redirection. Verify rewriting, CSS, login/logout, CSRF, protected routes, HTTPS cookie attributes and noindex. Request `/.env`, `/composer.json`, `/vendor/autoload.php` and private storage paths to confirm they are inaccessible. Rehearse replacement and rollback in a protected environment and keep SQL exports outside the web root.

## Backup and restoration

Assign an owner and agree the recovery point and retention before launch. Export a consistent database snapshot and the matching private product and brand image directories. For a manual backup, pause writes while capturing both and record the release commit and timestamp. Store encrypted copies off-host, with a separately protected copy of configuration and `APP_KEY`. Keep provider backups as additional copies and verify exports can be downloaded.

Restore the matching code and CSS into an isolated private environment. Import the SQL and restore files under `storage/app/private/product-images` and `storage/app/private/store-brand`, reapply permissions, restore the key if appropriate, and create fresh sessions. Check migration status, administrator access, catalogue visibility, matching image objects, NPR prices, HTTPS and public-root isolation before switching traffic. Reconcile any changes since the snapshot. During updates preserve the private uploads directory and test restoration before discarding the previous release.
