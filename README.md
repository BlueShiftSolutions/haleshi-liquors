# Haleshi Mart

Laravel foundation for an English-language storefront and in-store product catalogue for a bottle shop in Nepal. Milestone 1B covers the shared-hosting architecture, preview, database and secured administrator entry points. The previous implementation is preserved on `archive/milestone-1-nextjs`.

## Local development

Install PHP 8.3+ with the extensions in [Architecture](ARCHITECTURE.md#minimum-hosting-requirements), Composer 2, Node.js 24 and MySQL 8.4 LTS or MariaDB 10.11 LTS or later in a supported series. Create a local database and copy `.env.example` to `.env` with local credentials.

```sh
composer install
php artisan key:generate
php artisan migrate
npm ci
npm run build
php artisan serve
```

Open http://127.0.0.1:8000. Provision an administrator with `php artisan admin:provision <email>`. The command prompts for a password and confirmation. Use `--reset-password` to rotate an existing administrator's password. Administrator sign-in is at `/admin/login`. The preview is excluded from indexing by default.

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
