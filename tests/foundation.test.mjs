import assert from "node:assert/strict";
import { readFile } from "node:fs/promises";
import { after, before, test } from "node:test";
import { URL } from "node:url";
import { PGlite } from "@electric-sql/pglite";

const db = new PGlite();
const admin = "00000000-0000-4000-8000-000000000001";
const visitor = "00000000-0000-4000-8000-000000000002";
const imagePath = "00000000-0000-4000-8000-000000000003.webp";

before(async () => {
  // Minimal Supabase schemas for exercising the actual migration in PostgreSQL.
  await db.exec(`
    create role anon;
    create role authenticated;
    create schema auth;
    create table auth.users (id uuid primary key);
    create function auth.uid() returns uuid language sql stable
    as $$ select nullif(current_setting('request.jwt.claim.sub', true), '')::uuid $$;
    grant usage on schema auth to authenticated, anon;
    create schema storage;
    create table storage.buckets (
      id text primary key, name text, public boolean, file_size_limit bigint,
      allowed_mime_types text[]
    );
    create table storage.objects (bucket_id text references storage.buckets(id), name text);
    alter table storage.objects enable row level security;
    grant usage on schema storage to anon, authenticated;
    grant select on storage.objects to anon;
    grant select, insert, update, delete on storage.objects to authenticated;
  `);
  await db.exec(
    await readFile(
      new URL(
        "../supabase/migrations/20261203000100_foundation.sql",
        import.meta.url,
      ),
      "utf8",
    ),
  );
  await db.query("insert into auth.users values ($1), ($2)", [admin, visitor]);
  await db.query("insert into admin_profiles (user_id) values ($1)", [admin]);
  await db.exec(`
    insert into categories (slug, name) values ('fixture', 'Test fixture');
    insert into products (category_id, slug, name, brand, published_at, archived_at)
    select categories.id, fixture.slug, 'Test fixture', 'Fixture only',
      fixture.published_at, fixture.archived_at
    from categories cross join (values
      ('visible', now(), null::timestamptz),
      ('draft', null, null),
      ('scheduled', now() + interval '1 day', null),
      ('archived', now(), now())
    ) as fixture(slug, published_at, archived_at);
    insert into product_variants (product_id, volume_ml, price_npr)
    select id, 100, 12.34 from products;
    insert into product_images (product_id, object_path, alt_text, width, height)
    select id, id::text || '.webp', 'Test fixture', 10, 10 from products;
  `);
});

after(() => db.close());

function asRole(role, userId, run) {
  return db.transaction(async (transaction) => {
    await transaction.exec(
      role === "anon" ? "set local role anon" : "set local role authenticated",
    );
    await transaction.query(
      "select set_config('request.jwt.claim.sub', $1, true)",
      [userId],
    );
    return run(transaction);
  });
}

test("anonymous catalogue reads hide draft, future and archived products and children", async () => {
  await asRole("anon", "", async (tx) => {
    assert.deepEqual((await tx.query("select slug from products")).rows, [
      { slug: "visible" },
    ]);
    assert.equal(
      (await tx.query("select price_npr::text from product_variants")).rows[0]
        .price_npr,
      "12.34",
    );
    assert.equal(
      (await tx.query("select id from product_variants")).rows.length,
      1,
    );
    assert.equal(
      (await tx.query("select id from product_images")).rows.length,
      1,
    );
  });
});

test("administrator can update stock and see the full catalogue", async () => {
  await asRole("authenticated", admin, async (tx) => {
    assert.equal((await tx.query("select id from products")).rows.length, 4);
    const result = await tx.query(
      "update product_variants set in_stock = true returning in_stock",
    );
    assert.equal(result.rows.length, 4);
    assert.ok(result.rows.every(({ in_stock }) => in_stock));
  });
});

test("anonymous and ordinary authenticated users cannot edit catalogue records", async () => {
  for (const [role, uid] of [
    ["anon", ""],
    ["authenticated", visitor],
  ]) {
    await assert.rejects(
      asRole(role, uid, (tx) =>
        tx.query(
          "insert into categories (slug, name) values ('blocked', 'Blocked')",
        ),
      ),
      { code: "42501" },
    );
  }
  await asRole("authenticated", visitor, async (tx) => {
    assert.equal(
      (await tx.query("update products set name = 'Blocked' returning id")).rows
        .length,
      0,
    );
    assert.equal(
      (await tx.query("select user_id from admin_profiles")).rows.length,
      0,
    );
  });
});

test("authenticated users cannot provision administrator profiles", async () => {
  for (const uid of [admin, visitor]) {
    await assert.rejects(
      asRole("authenticated", uid, (tx) =>
        tx.query("insert into admin_profiles (user_id) values ($1)", [visitor]),
      ),
      { code: "42501" },
    );
  }
});

test("variant validation rejects negative, excessive and sub-paisa prices", async () => {
  for (const price of ["-0.01", "100000000.00", "12.345", "NaN"]) {
    await assert.rejects(
      asRole("authenticated", admin, (tx) =>
        tx.query("update product_variants set price_npr = $1", [price]),
      ),
      { code: "23514" },
    );
  }
});

test("private storage accepts authorized product objects and hides them from visitors", async () => {
  const insert = (tx, path) =>
    tx.query("insert into storage.objects values ('product-images', $1)", [
      path,
    ]);
  await assert.rejects(
    asRole("authenticated", visitor, (tx) => insert(tx, imagePath)),
    { code: "42501" },
  );
  await assert.rejects(
    asRole("authenticated", admin, (tx) => insert(tx, "fixture.svg")),
    { code: "42501" },
  );
  await asRole("authenticated", admin, (tx) => insert(tx, imagePath));
  for (const [role, uid] of [
    ["anon", ""],
    ["authenticated", visitor],
  ]) {
    await asRole(role, uid, async (tx) => {
      assert.equal(
        (await tx.query("select name from storage.objects")).rows.length,
        0,
      );
    });
  }
});
