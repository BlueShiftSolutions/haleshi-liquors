# Haleshi Mart

Foundation for an English-language storefront and in-store product catalogue for Haleshi Mart, a bottle shop in Nepal. The current route is a local development preview.

## Local development

Use Node.js 24 and npm. Run from the repository root.

```sh
npm ci
npm run dev
```

Open http://localhost:3000. The preview and the automated tests run without a Supabase account, Docker, or external credentials. Copy `.env.example` to `.env.local` when connecting services. The publishable key is intended for public clients. Keep privileged keys in the server-side secret store when they are needed.

## Checks

```sh
npm run format:check
npm run lint
npm run typecheck
npm test
npm run build
npm audit
```

The test suite runs the versioned migration in embedded PostgreSQL with minimal Supabase schemas. Fixtures exist only inside the tests.

## Verify against local Supabase

With Docker running, use the [Supabase CLI](https://supabase.com/docs/guides/local-development/cli/getting-started) from the repository root.

```sh
npx supabase@3.5.0 start
npx supabase@3.5.0 db reset --local
```

The reset recreates the local database and discards its data. The checked-in config disables local signups and seeding. A future hosted project needs its own signup settings and administrator provisioning. See [architecture](ARCHITECTURE.md) for access, recovery and cost decisions.

## Project records

- [Project specification](PROJECT_SPEC.md)
- [Architecture](ARCHITECTURE.md)
- [Development log](DEVELOPMENT_LOG.md)
