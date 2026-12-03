# Haleshi Mart

English-language storefront and in-store catalogue for a bottle shop in Nepal. Milestone 3 adds an administrator dashboard to the public catalogue and Laravel shared-hosting foundation. The previous implementation is preserved on `archive/milestone-1-nextjs`.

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

Create a category, add a product as a draft, and enter each bottle size, price and stock flag. Save the draft before adding photos. Choose Publish product to list it on the storefront. Restoring an archived product returns it to drafts. Change an established product slug only if you can update any links to its previous URL.

The dashboard counts in-stock and out-of-stock products among non-archived items. A product is in stock when at least one variant is in stock. In Store settings, leave unconfirmed contact details and map information blank. Enter a verified address and Google Maps Place ID to show directions.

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
