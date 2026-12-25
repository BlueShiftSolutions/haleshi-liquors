# Native website reviews release and recovery

Local plan only. Production changes require explicit release approval.

## Before release

1. Record the active image and preserve it. Check the live Git base, database version, existing migration list, and absence of the three new tables. Take a fresh verified snapshot of the database, media, app configuration and edge configuration outside the public root. Keep secrets out of Git and logs.
2. The existing edge rejects the new path. In the dedicated Nginx HTTPS configuration, make an exact location for /website-reviews by duplicating the current public proxy stanza on the host. Keep all upstream settings and the existing private edge verification header. Replace only the location matcher and its method guard. Do not expand the general public route permissions.

       location = /website-reviews {
           if ($request_method !~ ^(GET|HEAD|POST)$) { return 405; }
           # Retain the existing public proxy directives here, including the private header.
       }

   This is a schematic, not an installable replacement. Keep the fixed Host, clear Forwarded and X-Forwarded-Host, overwrite X-Forwarded-For with $remote_addr and preserve the existing HTTPS middleware patch. Never trust arbitrary client forwarding headers. Keep the backend loopback-only. Syntax-check the dedicated config before its reload. The admin wildcard already covers the admin endpoints.
3. Build the image with the new CSS and migration. Run the forward migration before switching traffic. MariaDB DDL can partially commit. If interrupted, inspect the new tables and migration ledger before retrying. Never drop a populated table to retry.
4. Arrange one scheduler invocation per minute as the existing rootless container owner. For a user systemd timer use OnCalendar=*-*-* *:*:00 with AccuracySec=1s and a oneshot service with ExecStart=/usr/bin/podman exec haleshi-demo-web php artisan schedule:run. Verify timer state, journal, container clock, and schedule:list. Confirm website-reviews:prune-expired runs at minute zero. Monitor missed hours. A missed run delays physical removal but does not extend enforcement beyond expiry.
5. Verify public GET and HEAD, invalid POST with no review insertion, admin access control, aggregate display, unchanged catalogue and Google counters. Keep Google Places disabled. Do not create synthetic reviews in production.

## Application-only rollback

1. Pause submissions if possible, drain writes and take a new verified snapshot. Record review count and checksums for website_reviews, website_review_controls and website_review_limits, plus existing business tables and media.
2. Disable the new scheduler invocation, remove just the new edge location and validate the dedicated config. Revert only DEMO_IMAGE to the recorded prior image and recreate only the web container using the existing compose project. Keep app.env, database and media volumes in place. Do not use ctl rollback, migrate:rollback, fresh migrations or a pre-release dump restore. The generic rollback replaces both database and media.
3. Verify the application health, login protection and unchanged checksums before reopening. Preserve the forward migration ledger and all three tables. Continue pruning only expired fingerprint rows during an extended rollback through an approved compatible task. Restore the submission switch to its owner-approved state only on a subsequent approved release.
4. For database corruption, restore the backup into an isolated database and reconcile post-snapshot writes and deletions before any production replacement. A backup alone cannot recover later reviews.
