import { createClient } from "@supabase/supabase-js";

const url = process.env.VITE_SUPABASE_URL;
const key = process.env.VITE_SUPABASE_PUBLISHABLE_KEY;

if (!url || !key) {
  throw new Error("The Supabase URL or publishable key is missing.");
}

const client = createClient(url, key, {
  auth: { persistSession: false, autoRefreshToken: false },
});

async function rows(table, select = "*") {
  const { data, error } = await client.from(table).select(select);
  if (error) throw error;
  return data ?? [];
}

const content = {
  settings: await rows("site_settings"),
  taxonomies: await rows("taxonomies"),
  products: await rows("products", "*, product_taxonomies(taxonomy_id), product_variants(*)"),
  projects: await rows("projects"),
  posts: await rows("posts"),
  testimonials: await rows("testimonials"),
};

process.stdout.write(JSON.stringify(content));
