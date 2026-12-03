begin;

create schema if not exists private;
revoke all on schema private from public;
grant usage on schema private to anon, authenticated;

create table public.admin_profiles (
  user_id uuid primary key references auth.users(id) on delete cascade,
  created_at timestamptz not null default now()
);

create function private.is_admin()
returns boolean
language sql stable security definer set search_path = ''
as $$
  select exists (select 1 from public.admin_profiles where user_id = auth.uid());
$$;

revoke all on function private.is_admin() from public;
grant execute on function private.is_admin() to anon, authenticated;

create table public.categories (
  id uuid primary key default gen_random_uuid(),
  slug text not null unique check (slug ~ '^[a-z0-9]+(-[a-z0-9]+)*$'),
  name text not null check (length(btrim(name)) between 1 and 120),
  description text,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table public.products (
  id uuid primary key default gen_random_uuid(),
  category_id uuid not null references public.categories(id) on delete restrict,
  slug text not null unique check (slug ~ '^[a-z0-9]+(-[a-z0-9]+)*$'),
  name text not null check (length(btrim(name)) between 1 and 160),
  brand text not null check (length(btrim(brand)) between 1 and 120),
  description text,
  is_featured boolean not null default false,
  published_at timestamptz,
  archived_at timestamptz,
  search_document tsvector generated always as (
    to_tsvector('simple'::regconfig, name || ' ' || brand)
  ) stored,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create index products_category_idx on public.products (category_id);
create index products_search_idx on public.products using gin (search_document)
  where archived_at is null and published_at is not null;
create index products_catalogue_idx on public.products (name, id)
  where archived_at is null and published_at is not null;
create index products_featured_idx on public.products (name, id)
  where archived_at is null and published_at is not null and is_featured;

create table public.product_variants (
  id uuid primary key default gen_random_uuid(),
  product_id uuid not null references public.products(id) on delete cascade,
  volume_ml integer not null check (volume_ml > 0),
  price_npr numeric not null check (
    price_npr between 0 and 99999999.99 and scale(price_npr) <= 2
  ),
  in_stock boolean not null default false,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  unique (product_id, volume_ml)
);

create index product_variants_price_idx on public.product_variants (price_npr, product_id);

create table public.product_images (
  id uuid primary key default gen_random_uuid(),
  product_id uuid not null references public.products(id) on delete cascade,
  object_path text not null unique check (
    object_path ~ '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}[.](webp|avif)$'
  ),
  alt_text text not null check (length(btrim(alt_text)) between 1 and 240),
  width integer not null check (width > 0),
  height integer not null check (height > 0),
  sort_order integer not null default 0 check (sort_order >= 0),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  unique (product_id, sort_order) deferrable initially immediate
);

create table public.store_settings (
  id smallint primary key default 1 check (id = 1),
  description text,
  address text,
  phone text,
  email text,
  maps_place_id text,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table public.store_hours (
  store_id smallint not null default 1 references public.store_settings(id) on delete cascade,
  iso_weekday smallint not null check (iso_weekday between 1 and 7),
  opens_at time not null,
  closes_at time not null,
  closes_next_day boolean not null default false,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  primary key (store_id, iso_weekday, opens_at),
  check (opens_at < time '24:00' and closes_at < time '24:00'),
  check (
    (not closes_next_day and opens_at < closes_at)
    or (closes_next_day and opens_at >= closes_at)
  )
);

create function private.touch_updated_at()
returns trigger language plpgsql set search_path = ''
as $$
begin
  new.updated_at = now();
  return new;
end;
$$;

do $$
declare
  relation text;
begin
  foreach relation in array array[
    'categories', 'products', 'product_variants', 'product_images',
    'store_settings', 'store_hours'
  ] loop
    execute format('alter table public.%I enable row level security', relation);
    execute format('revoke all on public.%I from public, anon, authenticated', relation);
    execute format('grant select on public.%I to anon, authenticated', relation);
    execute format('grant insert, update, delete on public.%I to authenticated', relation);
    execute format(
      'create policy admin_write on public.%I for all to authenticated
       using ((select private.is_admin())) with check ((select private.is_admin()))',
      relation
    );
    execute format(
      'create trigger touch_updated_at before update on public.%I
       for each row execute function private.touch_updated_at()', relation
    );
  end loop;
end;
$$;

alter table public.admin_profiles enable row level security;
revoke all on public.admin_profiles from public, anon, authenticated;
grant select on public.admin_profiles to authenticated;
create policy own_admin_profile on public.admin_profiles
  for select to authenticated using (user_id = (select auth.uid()));

create policy public_categories on public.categories
  for select to anon, authenticated using (true);
create policy public_products on public.products
  for select to anon, authenticated
  using (published_at <= now() and archived_at is null);
create policy public_variants on public.product_variants
  for select to anon, authenticated using (
    exists (select 1 from public.products where id = product_id
      and published_at <= now() and archived_at is null)
  );
create policy public_images on public.product_images
  for select to anon, authenticated using (
    exists (select 1 from public.products where id = product_id
      and published_at <= now() and archived_at is null)
  );
create policy public_store on public.store_settings
  for select to anon, authenticated using (true);
create policy public_hours on public.store_hours
  for select to anon, authenticated using (true);

insert into storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
values ('product-images', 'product-images', false, 5242880, array['image/webp', 'image/avif']);

create policy admin_product_objects on storage.objects
  for all to authenticated
  using (bucket_id = 'product-images' and (select private.is_admin()))
  with check (
    bucket_id = 'product-images' and (select private.is_admin())
    and name ~ '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}[.](webp|avif)$'
  );

commit;
