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
