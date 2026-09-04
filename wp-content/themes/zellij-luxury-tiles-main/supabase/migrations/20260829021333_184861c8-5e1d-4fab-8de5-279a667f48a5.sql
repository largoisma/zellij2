-- roles
create type public.app_role as enum ('admin','staff','user');

create table public.profiles (
  id uuid primary key references auth.users(id) on delete cascade,
  email text,
  full_name text,
  created_at timestamptz not null default now()
);
grant select, insert, update on public.profiles to authenticated;
grant all on public.profiles to service_role;
alter table public.profiles enable row level security;
create policy "own profile" on public.profiles for select to authenticated using (auth.uid() = id);
create policy "own profile update" on public.profiles for update to authenticated using (auth.uid() = id) with check (auth.uid() = id);
create policy "own profile insert" on public.profiles for insert to authenticated with check (auth.uid() = id);

create table public.user_roles (
  id uuid primary key default gen_random_uuid(),
  user_id uuid not null references auth.users(id) on delete cascade,
  role public.app_role not null,
  unique (user_id, role)
);
grant select on public.user_roles to authenticated;
grant all on public.user_roles to service_role;
alter table public.user_roles enable row level security;
create policy "read own roles" on public.user_roles for select to authenticated using (user_id = auth.uid());

create or replace function public.has_role(_user_id uuid, _role public.app_role)
returns boolean language sql stable security definer set search_path = public as $$
  select exists (select 1 from public.user_roles where user_id = _user_id and role = _role)
$$;

create or replace function public.is_admin()
returns boolean language sql stable security definer set search_path = public as $$
  select exists (select 1 from public.user_roles where user_id = auth.uid() and role in ('admin','staff'))
$$;

create or replace function public.update_updated_at_column()
returns trigger language plpgsql set search_path = public as $$
begin new.updated_at = now(); return new; end; $$;

-- site settings
create table public.site_settings (
  key text primary key,
  value jsonb not null default '{}'::jsonb,
  updated_at timestamptz not null default now()
);
grant select on public.site_settings to anon, authenticated;
grant insert, update, delete on public.site_settings to authenticated;
grant all on public.site_settings to service_role;
alter table public.site_settings enable row level security;
create policy "public read settings" on public.site_settings for select to anon, authenticated using (true);
create policy "admin write settings" on public.site_settings for all to authenticated using (public.is_admin()) with check (public.is_admin());
create trigger t_site_settings_updated before update on public.site_settings for each row execute function public.update_updated_at_column();

-- taxonomies: category | collection | color | pattern | shape | finish | size
create table public.taxonomies (
  id uuid primary key default gen_random_uuid(),
  type text not null,
  slug text not null,
  name text not null,
  description text,
  image_url text,
  hex text,
  featured boolean not null default false,
  sort_order int not null default 0,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  unique (type, slug)
);
grant select on public.taxonomies to anon, authenticated;
grant insert, update, delete on public.taxonomies to authenticated;
grant all on public.taxonomies to service_role;
alter table public.taxonomies enable row level security;
create policy "public read taxonomies" on public.taxonomies for select to anon, authenticated using (true);
create policy "admin write taxonomies" on public.taxonomies for all to authenticated using (public.is_admin()) with check (public.is_admin());
create trigger t_tax_updated before update on public.taxonomies for each row execute function public.update_updated_at_column();

-- products
create table public.products (
  id uuid primary key default gen_random_uuid(),
  slug text not null unique,
  name text not null,
  short_description text,
  description text,
  price numeric(10,2) not null default 0,
  sale_price numeric(10,2),
  sample_price numeric(10,2),
  unit text not null default 'per m²',
  sku text,
  stock int not null default 100,
  in_stock boolean not null default true,
  featured boolean not null default false,
  best_seller boolean not null default false,
  status text not null default 'published',
  images jsonb not null default '[]'::jsonb,
  specs jsonb not null default '[]'::jsonb,
  installation text,
  care text,
  shipping_info text,
  returns_info text,
  sort_order int not null default 0,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);
grant select on public.products to anon, authenticated;
grant insert, update, delete on public.products to authenticated;
grant all on public.products to service_role;
alter table public.products enable row level security;
create policy "public read products" on public.products for select to anon, authenticated using (status = 'published' or public.is_admin());
create policy "admin write products" on public.products for all to authenticated using (public.is_admin()) with check (public.is_admin());
create trigger t_products_updated before update on public.products for each row execute function public.update_updated_at_column();

create table public.product_taxonomies (
  product_id uuid not null references public.products(id) on delete cascade,
  taxonomy_id uuid not null references public.taxonomies(id) on delete cascade,
  primary key (product_id, taxonomy_id)
);
grant select on public.product_taxonomies to anon, authenticated;
grant insert, update, delete on public.product_taxonomies to authenticated;
grant all on public.product_taxonomies to service_role;
alter table public.product_taxonomies enable row level security;
create policy "public read pt" on public.product_taxonomies for select to anon, authenticated using (true);
create policy "admin write pt" on public.product_taxonomies for all to authenticated using (public.is_admin()) with check (public.is_admin());

create table public.product_variants (
  id uuid primary key default gen_random_uuid(),
  product_id uuid not null references public.products(id) on delete cascade,
  option_type text not null,
  value text not null,
  hex text,
  price_delta numeric(10,2) not null default 0,
  stock int not null default 100,
  sort_order int not null default 0,
  created_at timestamptz not null default now()
);
grant select on public.product_variants to anon, authenticated;
grant insert, update, delete on public.product_variants to authenticated;
grant all on public.product_variants to service_role;
alter table public.product_variants enable row level security;
create policy "public read variants" on public.product_variants for select to anon, authenticated using (true);
create policy "admin write variants" on public.product_variants for all to authenticated using (public.is_admin()) with check (public.is_admin());

-- projects gallery
create table public.projects (
  id uuid primary key default gen_random_uuid(),
  slug text not null unique,
  title text not null,
  location text,
  description text,
  image_url text,
  gallery jsonb not null default '[]'::jsonb,
  product_ids jsonb not null default '[]'::jsonb,
  featured boolean not null default false,
  sort_order int not null default 0,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);
grant select on public.projects to anon, authenticated;
grant insert, update, delete on public.projects to authenticated;
grant all on public.projects to service_role;
alter table public.projects enable row level security;
create policy "public read projects" on public.projects for select to anon, authenticated using (true);
create policy "admin write projects" on public.projects for all to authenticated using (public.is_admin()) with check (public.is_admin());
create trigger t_projects_updated before update on public.projects for each row execute function public.update_updated_at_column();

-- blog
create table public.posts (
  id uuid primary key default gen_random_uuid(),
  slug text not null unique,
  title text not null,
  excerpt text,
  body text,
  cover_url text,
  category text,
  author text,
  published boolean not null default true,
  published_at timestamptz not null default now(),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);
grant select on public.posts to anon, authenticated;
grant insert, update, delete on public.posts to authenticated;
grant all on public.posts to service_role;
alter table public.posts enable row level security;
create policy "public read posts" on public.posts for select to anon, authenticated using (published or public.is_admin());
create policy "admin write posts" on public.posts for all to authenticated using (public.is_admin()) with check (public.is_admin());
create trigger t_posts_updated before update on public.posts for each row execute function public.update_updated_at_column();

-- testimonials
create table public.testimonials (
  id uuid primary key default gen_random_uuid(),
  author text not null,
  role text,
  location text,
  quote text not null,
  rating int not null default 5,
  sort_order int not null default 0,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);
grant select on public.testimonials to anon, authenticated;
grant insert, update, delete on public.testimonials to authenticated;
grant all on public.testimonials to service_role;
alter table public.testimonials enable row level security;
create policy "public read testimonials" on public.testimonials for select to anon, authenticated using (true);
create policy "admin write testimonials" on public.testimonials for all to authenticated using (public.is_admin()) with check (public.is_admin());
create trigger t_testi_updated before update on public.testimonials for each row execute function public.update_updated_at_column();

-- inquiries
create table public.inquiries (
  id uuid primary key default gen_random_uuid(),
  kind text not null default 'contact',
  name text not null,
  email text not null,
  phone text,
  company text,
  country text,
  project_type text,
  quantity text,
  preferred_colors text,
  dimensions text,
  message text,
  attachment_url text,
  status text not null default 'new',
  created_at timestamptz not null default now()
);
grant insert on public.inquiries to anon, authenticated;
grant select, update, delete on public.inquiries to authenticated;
grant all on public.inquiries to service_role;
alter table public.inquiries enable row level security;
create policy "anyone can submit" on public.inquiries for insert to anon, authenticated with check (true);
create policy "admin read inquiries" on public.inquiries for select to authenticated using (public.is_admin());
create policy "admin manage inquiries" on public.inquiries for update to authenticated using (public.is_admin()) with check (public.is_admin());
create policy "admin delete inquiries" on public.inquiries for delete to authenticated using (public.is_admin());

-- newsletter
create table public.subscribers (
  id uuid primary key default gen_random_uuid(),
  email text not null unique,
  created_at timestamptz not null default now()
);
grant insert on public.subscribers to anon, authenticated;
grant select, delete on public.subscribers to authenticated;
grant all on public.subscribers to service_role;
alter table public.subscribers enable row level security;
create policy "anyone subscribe" on public.subscribers for insert to anon, authenticated with check (true);
create policy "admin read subs" on public.subscribers for select to authenticated using (public.is_admin());
create policy "admin delete subs" on public.subscribers for delete to authenticated using (public.is_admin());

-- orders
create table public.orders (
  id uuid primary key default gen_random_uuid(),
  order_number text not null unique default ('ZLJ-' || upper(substr(replace(gen_random_uuid()::text,'-',''),1,8))),
  user_id uuid,
  customer_name text not null,
  email text not null,
  phone text,
  address_line1 text,
  address_line2 text,
  city text,
  postal_code text,
  country text,
  notes text,
  subtotal numeric(10,2) not null default 0,
  shipping numeric(10,2) not null default 0,
  total numeric(10,2) not null default 0,
  status text not null default 'pending',
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);
grant insert on public.orders to anon, authenticated;
grant select, update, delete on public.orders to authenticated;
grant all on public.orders to service_role;
alter table public.orders enable row level security;
create policy "anyone place order" on public.orders for insert to anon, authenticated with check (true);
create policy "admin or owner read orders" on public.orders for select to authenticated using (public.is_admin() or user_id = auth.uid());
create policy "admin update orders" on public.orders for update to authenticated using (public.is_admin()) with check (public.is_admin());
create policy "admin delete orders" on public.orders for delete to authenticated using (public.is_admin());
create trigger t_orders_updated before update on public.orders for each row execute function public.update_updated_at_column();

create table public.order_items (
  id uuid primary key default gen_random_uuid(),
  order_id uuid not null references public.orders(id) on delete cascade,
  product_id uuid references public.products(id) on delete set null,
  product_name text not null,
  variant_summary text,
  unit_price numeric(10,2) not null default 0,
  quantity int not null default 1,
  line_total numeric(10,2) not null default 0
);
grant insert on public.order_items to anon, authenticated;
grant select, update, delete on public.order_items to authenticated;
grant all on public.order_items to service_role;
alter table public.order_items enable row level security;
create policy "anyone insert items" on public.order_items for insert to anon, authenticated with check (true);
create policy "admin read items" on public.order_items for select to authenticated using (public.is_admin());
create policy "admin manage items" on public.order_items for update to authenticated using (public.is_admin()) with check (public.is_admin());
create policy "admin delete items" on public.order_items for delete to authenticated using (public.is_admin());

-- profile bootstrap
create or replace function public.handle_new_user()
returns trigger language plpgsql security definer set search_path = public as $$
begin
  insert into public.profiles (id, email, full_name)
  values (new.id, new.email, coalesce(new.raw_user_meta_data->>'full_name',''))
  on conflict (id) do nothing;
  return new;
end; $$;
create trigger on_auth_user_created after insert on auth.users for each row execute function public.handle_new_user();