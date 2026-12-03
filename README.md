# Haleshi Liquors

English-language storefront and in-store catalogue for a bottle shop in Nepal. The Laravel catalogue and administration application is prepared for a private shared-hosting release. Public launch awaits approval. The previous implementation is preserved on `archive/milestone-1-nextjs`.

## Windows preview on this workstation

From the project directory, run `.\start-dev.ps1`. If your terminal restricts scripts, run this command to allow the launcher for that PowerShell process.

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\start-dev.ps1
```

The launcher starts or reuses MariaDB on `127.0.0.1:34318` and the PHP preview on [127.0.0.1:8000](http://127.0.0.1:8000). It validates the existing local `.env` and database before opening the browser. Use `-NoBrowser` to skip opening a tab. Runtime files and logs are in `%LOCALAPPDATA%\HaleshiMart`. New PowerShell sessions can resolve `php`, `composer` and `mariadb` through the Windows user PATH.

## Local development on a fresh machine

Install PHP 8.3+ with the extensions in [Architecture](ARCHITECTURE.md#minimum-hosting-requirements), Composer 2, Node.js 24 and MySQL 8.4 LTS or MariaDB 10.11 LTS or later in a supported series. Create a local database and copy `.env.example` to `.env` with local credentials.

```sh
composer install
php artisan key:generate
php artisan migrate
npm ci
npm run build
php artisan serve
```

Open http://127.0.0.1:8000. To populate a disposable local database with sample products, run `php artisan storefront:seed-preview` after migrating. The fixture command is idempotent for its own records and only runs with `APP_ENV=local`. The preview labels sample data and stays excluded from indexing by default.

## Administrator setup

After starting the local database, apply pending migrations and provision the shop owner's account. Replace the example email with the intended administrator's email.

```powershell
php artisan migrate
php artisan admin:provision "owner@example.com"
```

The command prompts for a password and confirmation in the terminal. Use at least 14 characters and at most 72 bytes. Open [administrator sign-in](http://127.0.0.1:8000/admin/login). Password changes in the dashboard require the current password and invalidate other existing sign-ins. A trusted operator can reset an account with `php artisan admin:provision "owner@example.com" --reset-password`.

Create a category, then add a product as a draft. The form starts with one bottle size and supports additional sizes with separate prices and stock. Prices accept plain decimal input and valid grouping, such as 1200.00, 1,200.00 and 1,20,000.00. The first optional photo can be included when creating the draft. Re-select it if validation returns the form.

The product name generates a URL automatically. Change the URL only through Advanced URL settings. Editing the name keeps the saved URL. Old published URLs redirect to the current one while the product is published. Choose Publish product to list the draft. Restoring an archived product returns it to drafts.

The dashboard counts in-stock and out-of-stock products among non-archived items. A product is in stock when at least one variant is in stock. In Store settings, leave unconfirmed contact details and map information blank. Enter a verified address and Google Maps Place ID to show directions.

## Development fixture review before launch

1. Back up the source database and private product and brand image directories together. Record the release commit and verify the backup in a private test environment.
2. Ask the owner to review a list of products with IDs, names, slugs, categories and image previews. The local sample seeder uses demo-prefixed URLs, which can help identify candidates. A name, slug prefix, placeholder image or date is never sufficient authorization to delete a record. The manually created **Test Whisky** and its ring photo remain in the local preview and require explicit owner approval for any removal.
3. Prefer a clean database for the launch candidate. Run migrations, provision the intended administrator and import only owner-approved genuine records and their corresponding images. Preserve each approved record's ID, or verify and remap its category, variant, image and historical URL references together. Do not run the local preview seeder on that database.
4. If transitioning an existing mixed database, use the admin archive action only for individually owner-approved fixtures. Archival temporarily removes them from the storefront and can be undone by restoring them as drafts. Retain the underlying rows and files unless the owner separately approves deletion. Check the homepage, search, current and historical product URLs and image endpoints for unintended fixture exposure before any launch.
5. After an interrupted storage operation, compare private object keys against all product-image and store-brand references in a restored or read-only copy first. Review unmatched keys with the owner and verify the retained backups before removing any confirmed orphan.

## Checks

Create a separate, disposable MySQL or MariaDB database ending in `_test` or `_ci`. Put its credentials in `.env.testing` or set the corresponding environment variables. Tests rebuild this database and create their own fixtures.

```sh
composer lint
composer test
composer audit
npm run build
npm audit
```

## Project records

- [Project specification](PROJECT_SPEC.md)
- [Architecture, deployment and recovery](ARCHITECTURE.md)
- [Development log](DEVELOPMENT_LOG.md)

## Release and operational guides

- [Owner guide](docs/OWNER_GUIDE.md)
- [Shared-hosting deployment and release builder](docs/DEPLOYMENT.md)
- [Developer maintenance, fixture review and recovery](docs/MAINTENANCE.md)
- [Production security review](docs/SECURITY_AUDIT.md)
