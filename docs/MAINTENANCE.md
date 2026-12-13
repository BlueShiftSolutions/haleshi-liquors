
# Developer maintenance and recovery

## Routine checks

Build with npm ci and npm run build on a development machine. Run composer lint, composer test, composer audit --locked and npm audit. Test database credentials must identify an isolated MySQL/MariaDB database ending in _test or _ci. Inspect the hosting PHP runtime and Composer platform requirements before upgrades. Review local rotating warnings/errors, DB capacity, disk and inode usage, SSL renewal and backup results. Production exception logs omit message, request values and SQL bindings. Diagnose unexpected failures using a protected local reproduction and the error type and timestamp.

## Data release checklist

- Use a clean production database. Import only individually verified genuine products, categories, variants, current and historical URL mappings and matching private photos. There is no data dump in the release ZIP. Items in a copied database start unapproved under the release migration. Preview-marked or demo-prefixed products cannot be released by the review command.
- Leave all local samples and the manually created **Test Whisky** and its ring photo intact. Exclude them from any production import or approval. Keep an owner-approved list by row ID and media key. Never purge using a product name, date, prefix or photo alone.
- Replace the temporary branding and generated review photography with client-approved assets during launch preparation. The release excludes the demo files, and production suppresses the built-in preview hero.
- **Open catalogue correction.** In Admin → Products, review the lead photograph for **Chivas Regal (12 years)** (`chivas-regal-12-years`). Replace it with a verified photograph of that product once approved artwork is available. Check its homepage highlight separately because slideshow images are managed independently.
- Verify business name, address, phone, hours, map point and related links against the owner's records. Keep business verification disabled until that review is complete. LocalBusiness JSON-LD then uses only reviewed details; no reviews, ratings or offers are synthesized. Publish a reviewed privacy policy before launch; the current draft is always noindex.
- Provision a new administrator against the production-mode app and use a different password from any test account. Copied administrator records start blocked by the production-provisioning check. Use the terminal or the isolated clean database workflow in [deployment](DEPLOYMENT.md). Also generate a new APP_KEY and use newly provisioned database credentials.
- From a trusted terminal, run **php artisan product:review-release ID** for each individually verified genuine item. Read the displayed record and confirm only after reviewing its content and photos. **--revoke** withdraws production approval. With a panel-only deployment, run the same command against the clean local import database before exporting it. Publication in the admin and production approval are separate checks.
- Keep SITE_INDEXABLE=false during setup and rehearsal. Keep the candidate access-restricted. SEO metadata and the sitemap can be inspected privately. Indexing, the public domain and any Google Business Profile remain separate client-approved launch actions. Verify legal requirements and provider policy before public launch.

[Google's canonical guidance](https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls) · [Google's local business structured data requirements](https://developers.google.com/search/docs/appearance/structured-data/local-business)

## Backup

Pause admin writes and package a matched snapshot of the database plus **storage/app/private/product-images**, **storage/app/private/store-brand**, **storage/app/private/side-slides**, and **storage/app/private/about-sections** when present. With CLI access, use mysqldump or mariadb-dump for the single database with **--single-transaction --quick** and a prompted password or private options file. Avoid concurrent DDL. Without a terminal, export the same database with phpMyAdmin and download the private media directories through the panel. Record the UTC snapshot time and source revision, and compute SHA-256 hashes for the SQL export and image files or archive. Test that the resulting export can be read. Back up before every production change and after catalogue edits that would be costly to re-enter.

Store encrypted copies separately from the website. An affordable option is a locally encrypted 7z archive with encrypted filenames, copied to an existing private cloud account and an encrypted external drive. Keep the decryption details separate. Retain several recent dated copies, and store the hosting configuration and APP_KEY separately in the owner's private password manager. Database exports can contain administrator password hashes. Treat those exports as sensitive material even when the catalogue content is public.

## Isolated restore and incident recovery

1. Pick the matching SQL/media snapshot. Set up a new database and a different private storage directory. Verify the names before any import. Set the rehearsal app's DB credentials and LARAVEL_STORAGE_PATH only on that instance. Keep the production database unreachable from the rehearsal process.
2. Check hashes, import the SQL, then copy the media directories. Preserve relative paths and permissions. Verify migration status, count product, category, variant, slide and media records, decode representative files, open a current and historical URL, and check administrator access with credentials safe for the rehearsal. Clear restored sessions. For assumed key compromise, generate a new key and re-provision credentials before reopening.
3. For accidental loss, compare the damaged instance with the restored snapshot. Reconcile later price, stock or settings changes before switching. Move the restored database and private storage pointers together under maintenance. Prefer restoring into new destinations rather than overwriting the incident instance.
4. For failed releases, restore the previously verified runtime and matching public files first. If schema or media changed incompatibly, restore the matched snapshot privately as above. Review the HTTPS origin, noindex, admin and media checks before traffic returns. Keep the failed release and incident state for diagnosis.
5. Repeat this rehearsal periodically. A database-only restore cannot recover product photos. Never put dumps, exported archives or private test files in the document root.

### Deletion records and file cleanup

The private daily log at **storage/logs/catalogue-audit-YYYY-MM-DD.log** records the timestamp, product ID and administrator ID for completed deletions. Configure the host to keep this location writable. The log rotates with a 30-day retention.

Product deletion commits before media cleanup. After a storage failure or interrupted request, compare UUID-named files against **product_images.object_key** or **side_slides.object_key** in the matching directory. Pause catalogue writes, back up the database and media, and verify each key against the database before removing an orphan.

Keep the **product_urls** rows whose product IDs are null. They reserve the removed product's URLs. Schema rollback refuses to discard these reservations. Use the matched pre-upgrade snapshot if rollback requires returning to a schema without reservations, and reconcile changes made since that snapshot before switching.

[MariaDB logical backup documentation](https://mariadb.com/docs/server/mariadb-quickstart-guides/mariadb-backup-guide)
