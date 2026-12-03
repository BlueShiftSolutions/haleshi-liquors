# Architecture

## Decisions

- Use the Next.js App Router with strict TypeScript on Node.js 24. The development preview is statically generated. Public routes can be server-rendered or cached by data type. Keep admin requests dynamic. Invalidate affected catalogue and store caches after committed writes and bound cache lifetimes around scheduled publication.
- Tailwind CSS 4 theme variables define reusable brand, typography, focus, width and corner-radius tokens. Start with the system font stack for local rendering without font requests.
- PostgreSQL and Supabase provide relational constraints, Auth and Storage. Versioned SQL owns the schema. Install Supabase application clients when the authorized work starts using them.
- ESLint 10 uses dedicated Next.js, React Hooks and TypeScript rules. Several plugins in the bundled Next.js lint preset currently declare peers through ESLint 9, which has reached end of life. Prettier handles formatting separately. Node's built-in runner and dev-only PGlite execute the actual migration against embedded PostgreSQL.
- The preview emits baseline security headers and noindex metadata. Define a tested Content Security Policy, HTTPS/HSTS settings and endpoint rate limits as the corresponding routes and host are introduced.

## Data model

| Table              | Role                                                                                                   |
| ------------------ | ------------------------------------------------------------------------------------------------------ |
| `categories`       | Unique slugs, names and descriptions                                                                   |
| `products`         | Category reference, unique slug, name, brand, description, featured flag and publication/archive times |
| `product_variants` | One row per product and bottle volume, with exact numeric NPR price and stock flag                     |
| `product_images`   | Ordered image references, alt text and intrinsic dimensions                                            |
| `store_settings`   | Singleton with business description, address, phone, email and Google Place ID                         |
| `store_hours`      | Weekly opening intervals in Nepal local time, including intervals that close the next day              |
| `admin_profiles`   | Administrator allowlist linked to Supabase Auth identities                                             |

Price constraints accept nonnegative values with up to two decimal places. Parse and validate decimal input at the server boundary before persisting. Product deletion cascades to variant and image records. Category deletion is restricted while a product references it. The eventual settings form should reject overlapping opening intervals.

The migration indexes category lookups, variant price queries, featured and catalogue sorting, and generated full-text search over names and brands. Use parameterized queries and deterministic pagination. Keep variants attached to the matched product when interpreting price and stock.

## Access and image lifecycle

Anonymous roles can read current published catalogue rows, published image metadata, categories and store settings. The database checks membership in the administrator allowlist for writes and access to inactive products. Create Auth users through a trusted operator workflow and add their IDs to the allowlist. Disable public registration in the hosted project before exposing authentication.

Future admin handlers must verify the server-side session and use the user's credentials for authorized writes so RLS stays in effect. Keep elevated credentials server-only and narrowly scoped.

The private `product-images` bucket accepts WebP and AVIF up to 5 MiB under generated object names. The upload handler must validate size, decoded format and dimensions, re-encode image bytes and apply appropriate limits before storage. For public delivery, resolve image metadata using a public database query before signing or serving its matching object. Use immutable names on replacement. After SQL commits, remove the prior object or queue it for retry. If SQL fails, remove the newly uploaded object. Keep signed URL expiration and cache lifetimes aligned.

## Backup and recovery

1. Before launch, assign a recovery owner and agree on recovery point, recovery time and retention targets.
2. Enable and monitor the provider's database backups. Keep an encrypted off-project copy of database data and independently back up the actual image objects by key. Retain the migration history and document deployment and Auth settings separately.
3. Restore into an isolated project using the provider's restore workflow. Restore image bytes, configure Auth and access, and verify representative products, prices, files, login and RLS before cutover.
4. During an incident, pause writes, record the selected restore point and reconcile changes since that point before restoring service. Rehearse the workflow before launch and after material changes.

Supabase database backups cover Storage metadata. Back up image bytes separately. [Supabase backup documentation](https://supabase.com/docs/guides/platform/backups)

## Infrastructure cost estimate

| Service                                             | Estimated USD per month | Basis                                                                                                                                                                                               |
| --------------------------------------------------- | ----------------------: | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Local development                                   |                       0 | Existing development machine                                                                                                                                                                        |
| Supabase Pro                                        |                 From 25 | One production project on included Micro compute. Extra projects, usage and recovery add-ons can increase cost. [Supabase pricing](https://supabase.com/pricing)                                    |
| Vercel Pro                                          |                 From 20 | Managed Next.js hosting for commercial use, with usage and team costs subject to plan limits. [Vercel pricing](https://vercel.com/pricing)                                                          |
| Google Maps Embed API                               |                       0 | Embed requests are free. Google requires a billing-enabled project and a restricted API key for the API. [Maps Embed quickstart](https://developers.google.com/maps/documentation/embed/quickstart) |
| Domain, transactional email and off-project backups |                     TBD | Domain ownership, authentication workflow and backup retention are pending                                                                                                                          |

The illustrative paid baseline is **USD 45/month** before taxes, usage, extra projects or services. Vercel Pro and Supabase Pro are budgeting candidates. Hosting and billing decisions remain pending client approval.
