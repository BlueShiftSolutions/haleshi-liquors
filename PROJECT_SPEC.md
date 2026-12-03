# Haleshi Liquors project specification

## Objective and scope

Build a fast, accessible English-language website for a Nepal bottle shop. Customers can browse in-store products and find the shop. Authorized shop staff can maintain catalogue and store information.

| Area             | Approved functionality                                                                                                                                  |
| ---------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Home             | Logo, navigation, search, hero, categories, featured products, contact, opening hours, map and footer                                                   |
| Catalogue        | Search, category and price filters, pagination, loading/empty/error states, photos, brand, size, NPR price and stock                                    |
| Product detail   | Human-readable URLs and relevant product information by bottle size                                                                                     |
| Supporting pages | About, Contact and Location, Privacy Policy, custom 404                                                                                                 |
| Admin            | Real database counts, product and category management, archive or delete, image upload and replacement, prices, stock, featured flag and store settings |
| Local SEO        | Unique metadata, canonical URLs, sitemap, robots, Open Graph, eligible structured data and Search Console readiness                                     |

Checkout, payments, delivery, customer registration, accounting and POS are outside the approved scope.

## Brand and content

Use white, deep red and dark typography, generous spacing and restrained motion. The logo brief calls for white lettering and a minimal bottle symbol on red. Use approved product photography and verified client details. Label prototype content as development fixtures. The preferred domain is `haleshiliquors.com.np`, pending ownership and registration.

## Delivery

1. Foundation, including repository tooling, design tokens, schema, migrations and tests.
2. Public website and responsive layouts.
3. Authentication, authorization and administrative interface.
4. Database, image, search and filtering integration.
5. Production performance, security, accessibility, SEO and deployment preparation.

Milestone 1B replaces the initial technology stack with Laravel 13, Blade, Tailwind and MySQL or MariaDB for conventional PHP shared hosting. The annual hosting target is NPR 1,500–2,500, subject to renewal pricing and compatibility. Milestone 1B is approved. Milestone 2 is approved. Milestone 3 is approved. Milestone 4 is approved. The current authorization covers Milestone 5 production-readiness work and private verification. Hosting purchase, public deployment and indexing require separate approval. Each subsequent milestone requires explicit approval.

## Launch acceptance

- Verify applicable Nepalese alcohol rules and current Google policies before publishing promotions, structured data or regulated product information.
- Verify desktop, tablet and mobile layouts, broken links, accessibility and SEO metadata.
- Exercise authentication, authorization, CRUD, uploads, search, filters, price and stock changes, cache invalidation and database failures.
- Measure Lighthouse performance, accessibility and SEO with a target of 95+ each. Measure LCP below 2.5 seconds, CLS below 0.1 and INP below 200 ms under representative conditions.
- Validate HTTPS, security headers, upload validation, rate limits and backup recovery in the deployment environment.
