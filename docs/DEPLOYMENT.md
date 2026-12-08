
# Shared-hosting deployment

This is the private release procedure. The application remains excluded from indexing pending launch approval.

## Hosting acceptance

- PHP 8.3 or a newer Laravel 13 supported version. Prefer a patched PHP 8.4 or newer release if offered. Enable Ctype, cURL, DOM, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PCRE, PDO, PDO MySQL, Session, Tokenizer, XML, XMLWriter and GD with JPEG, PNG and WebP decoding and WebP encoding.
- MySQL 8.4 LTS or MariaDB 10.11 LTS or newer supported release. Use InnoDB, utf8mb4, strict mode, CHECK constraints and FULLTEXT indexes.
- Allow at least 128 MiB of PHP memory and preferably 256 MiB. Set upload_max_filesize to at least 6 MiB, post_max_size and any host request limit to at least 8 MiB. The application accepts images up to 5 MiB and four megapixels.
- Allow about 1 GB of initial disk space and check the inode allowance, database quota and available transfer against your photo catalogue. The server needs persistent, PHP-writable storage. Keep durable backups off-host.
- The panel must support HTTPS with a renewing certificate, Apache rewriting or an equivalent front controller, and private application files outside the document root. Use FileInfo, AuthConfig and Options (Indexes) overrides for the bundled Apache rules, or ask the provider for equivalent server rules. MultiViews and directory listing should be disabled.
- Confirm the NPR 1,500–2,500 **annual renewal** price including taxes, SSL and backup/export access. Get written confirmation that the provider allows this specific catalogue. A live provider has yet to be selected or validated.

[Laravel deployment requirements](https://laravel.com/docs/13.x/deployment#server-requirements) · [MariaDB supported release lifetimes](https://mariadb.org/about/#mariadb-server-long-term-release-maintenance-periods)

## Build and stage

1. Use a clean, committed checkout with Composer 2, PHP and Node.js 24 on the build machine. On Windows run the repository's release builder.

~~~powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\deployment\build-release.ps1 -OutputDirectory C:\private\haleshi-releases
~~~

   The builder installs locked Composer production dependencies, compiles CSS from the npm lockfile and writes the ZIP, source revision and SHA-256. For portable PHP and Composer, pass their executable and PHAR paths with the documented script parameters. The shared server requires neither Composer nor Node.js at runtime.
2. Verify the download against the SHA-256. Extract into a private release directory in the hosting account. The bundle contains no environment, data dump, local upload, session, generated preview photo or dev dependency. It is a code release, not a data export.
3. Set the document root to the release's **public/** directory. If the main domain is fixed to **public_html**, keep the extracted application at **~/haleshi-liquors** and copy only the contents of **public/**, including **.htaccess**, into **public_html**. Copy **deployment/fixed-public-index.php.example** to **public_html/index.php** after checking the sibling matches. That index overrides Laravel's public path for the copied CSS and JS. Keep the private app, vendor, backups and storage outside the web root. Do not point the domain at the release root.
4. Put **deployment/production.env.example** into the private app as **.env**. Set the real HTTPS origin as APP_URL (host and optional port, no path). Preserve APP_ENV=production, APP_DEBUG=false, SITE_INDEXABLE=false, and SITE_BUSINESS_VERIFIED=false until separate review. Create a new application encryption key and new database credentials. Use an account scoped to this database. Avoid credentials in shell command arguments, logs or Git. Use restrictive permissions, typically 600 for .env, 644 for public static files and 750 or 755 for directories according to server ownership. Grant PHP write access to storage and bootstrap/cache without granting world-write access. Configure PHP with display_errors off and private logging.
5. Enable SSL and the HTTP-to-HTTPS redirect in the hosting panel. The application checks the configured HTTPS origin. If the host terminates TLS upstream, obtain a provider-supported configuration that reports HTTPS to PHP and verify it in staging. Keep directory indexing disabled.

## Database and administrator options

- **With a terminal:** From the private app run **php artisan key:generate** once for a new environment, then **php artisan migrate --force** and **php artisan admin:provision "owner@example.com"**, replacing the example address. Provision a unique new password. Database changes must be rehearsed and backed up first. After deployment, **php artisan optimize** is optional when the final configuration is loaded on the server. Clear/rebuild caches when configuration changes.
- **With a control panel only:** Prepare a private staging copy on a local machine with the same database engine and version. Set APP_ENV=production and use the actual deployment configuration values, with local staging database credentials during preparation. Generate a new APP_KEY in the staging environment and transfer it through the private environment file. Migrate an empty database. Provision a new administrator while in production mode so the account is marked for production. Import a reviewed dump of that clean database, including its migration ledger, using phpMyAdmin. Exclude developer accounts, sample data and local passwords. Bind the hosted .env to the hosted database. Normal web admin actions then work with no shell. Use a trusted staged SQL workflow for later vetted changes. Apply each planned migration against a cloned backup first and update the migration ledger only after successful changes. If a required migration, account recovery, or access control cannot be performed safely, arrange limited help from the provider before proceeding.

## Verification and rollback

Keep the candidate access-restricted while verifying.

- Check HTTP redirects to HTTPS, the certificate chain and expiry, expected host, HSTS and secure session cookies. Confirm the homepage, catalogue, category, product and admin sign-in work from the configured origin with CSS and images. Confirm debug exception details are absent. Verify production accounts can log in and logout, and copied development accounts cannot.
- Check sitemap, canonical URLs, draft/archived media denial and noindex. Probe **/.env**, **/.git/config**, **/composer.json**, **/vendor/autoload.php**, a private storage URL, and a synthetic probe file ending in **.sql**. The private paths should fail with 403 or 404. Remove the synthetic probe after the test. Restricted files belong outside the document root even when the additional Apache rules deny access.
- Keep the prior approved release and a matching private database/media snapshot. If application files alone fail and schema is compatible, restore the approved release's matching runtime and public assets together, with its own file configuration. When a migration or data update is incompatible, keep writes paused, restore the previous database and media into fresh isolated destinations, verify them, then switch configuration back. Preserve the failed instance until you can reconcile later writes. Avoid rolling back to an earlier build that lacks the current fixture and administrator guards while publicly reachable.

See [developer maintenance](MAINTENANCE.md) for backup, restore and release data review.

## Milestone 5A rollout

The preferred domain is **haleshiliquors.com.np**, pending availability and registration approval. Keep using the actual provisioned HTTPS origin in APP_URL. On an existing installation update APP_NAME to **Haleshi Liquors** without changing the app key, database connection or administrator credentials. The branding migration changes the default and corrects blank or legacy store names. It preserves uploaded files and independently configured store names. If an uploaded logo contains the former lettering, replace it in Store settings using the approved artwork.

Existing fixed-document-root installations can keep their private application directory. Set the index template's `$appRoot` to the actual path when applying an upgrade.

Back up the database and private media together before migrating. Run the new migration before exposing the admin routes or editor. Include **public/js/side-slides.js** and the compiled CSS when replacing a fixed document root. Permanent deletion and side slideshow administration are available after migration.

Keep **SITE_SIDE_SLIDESHOWS=false** in the production environment and verify that the homepage and catalogue omit slideshow panels. Public slideshow photos are also gated. Once applicable alcohol advertising rules, hosting terms and owner approval are verified, the operator can change that setting and rebuild the config cache if used. The owner can then enable each panel independently. Check the homepage with both eligible and unpublished products before the controlled rollout.

On the loopback development site, set **SITE_SIDE_SLIDESHOW_PREVIEW=true** in the local environment and turn on either populated panel in **Side Slideshows**. If the administration page reports a missing `side_slideshows` table after a code update, confirm the database in use, back it up, and run `php artisan migrate` before reopening the page.
