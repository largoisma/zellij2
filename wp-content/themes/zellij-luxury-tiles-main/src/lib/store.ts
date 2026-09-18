import { queryOptions } from "@tanstack/react-query";
import { apiGet } from "@/lib/wp-api";

export type Taxonomy = {
  id: string;
  type: string;
  slug: string;
  name: string;
  url: string;
  description: string | null;
  image_url: string | null;
  image_alt?: string | null;
  hex: string | null;
  featured: boolean;
  sort_order: number;
};

export type Variant = {
  id: string;
  product_id: string;
  option_type: string;
  attribute_name?: string | null;
  option_slug?: string | null;
  value: string;
  hex: string | null;
  swatch_image_url?: string | null;
  price_delta: number;
  stock: number;
  sort_order: number;
};

export type Spec = { label: string; value: string };
export type SquareMetreQuantity = {
  enabled: boolean;
  min: number;
  max: number;
  options: number[];
};

export type WooCommerceVariation = {
  id: number;
  attributes: Record<string, string>;
  labels: Record<string, string>;
  price: number;
  in_stock: boolean;
  stock_quantity: number | null;
  sku: string | null;
  image_url: string | null;
  image_alt: string | null;
  image_thumbnail: string | null;
  swatch_color: string | null;
};

export type Product = {
  id: string;
  slug: string;
  name: string;
  short_description: string | null;
  description: string | null;
  price: number;
  sale_price: number | null;
  sample_price: number | null;
  unit: string;
  sku: string | null;
  stock: number;
  in_stock: boolean;
  featured: boolean;
  best_seller: boolean;
  status: string;
  images: string[];
  image_alts?: string[];
  image_thumbnails?: string[];
  image_srcset?: string | null;
  image_sizes?: string | null;
  sqm_quantity?: SquareMetreQuantity;
  specs: Spec[];
  installation: string | null;
  care: string | null;
  shipping_info: string | null;
  returns_info: string | null;
  sort_order: number;
  created_at: string;
  product_taxonomies?: { taxonomy_id: string }[];
  product_variants?: Variant[];
  requires_options?: boolean;
  default_attributes?: Record<string, string>;
  woocommerce_variations?: WooCommerceVariation[];
};

export type Project = {
  id: string;
  slug: string;
  title: string;
  location: string | null;
  description: string | null;
  image_url: string | null;
  image_alt?: string | null;
  gallery: string[];
  product_ids: string[];
  featured: boolean;
  sort_order: number;
};

export type Post = {
  id: string;
  slug: string;
  title: string;
  excerpt: string | null;
  body: string | null;
  cover_url: string | null;
  cover_alt?: string | null;
  category: string | null;
  author: string | null;
  published: boolean;
  published_at: string;
};

export type Testimonial = {
  id: string;
  author: string;
  role: string | null;
  location: string | null;
  quote: string;
  rating: number;
  sort_order: number;
  image_url?: string | null;
  image_alt?: string | null;
};

export type MenuItem = {
  id: string;
  title: string;
  url: string;
  target: string;
  hex?: string | null;
  children: MenuItem[];
};

export type Settings = Record<string, Record<string, unknown>>;

type MenuLocation = "primary" | "footer_shop" | "footer_collections" | "footer_info";
type SitePayload = {
  settings: Settings;
  menus: Record<MenuLocation, MenuItem[]>;
  testimonials: Testimonial[];
};

const siteQueryKey = ["site"] as const;
const fetchSite = (): Promise<SitePayload> => apiGet<SitePayload>("site");

function normalizeProduct(row: Record<string, unknown>): Product {
  const salePrice = row["sale_price"];
  const samplePrice = row["sample_price"];
  return {
    ...(row as unknown as Product),
    images: Array.isArray(row["images"]) ? (row["images"] as string[]) : [],
    image_thumbnails: Array.isArray(row["image_thumbnails"])
      ? (row["image_thumbnails"] as string[])
      : [],
    specs: Array.isArray(row["specs"]) ? (row["specs"] as Spec[]) : [],
    price: Number(row["price"] ?? 0),
    sale_price: salePrice == null ? null : Number(salePrice),
    sample_price: samplePrice == null ? null : Number(samplePrice),
    status: row["status"] === "publish" ? "published" : String(row["status"] ?? ""),
  };
}

type CatalogPayload = { products: Product[]; taxonomies: Taxonomy[] };

async function fetchCatalog(): Promise<CatalogPayload> {
  const data = await apiGet<{ products: Record<string, unknown>[]; taxonomies: Taxonomy[] }>(
    "catalog",
  );
  return {
    products: data.products.map(normalizeProduct),
    taxonomies: data.taxonomies,
  };
}

const catalogQueryKey = ["catalog"] as const;

export const settingsQuery = queryOptions({
  queryKey: siteQueryKey,
  staleTime: 60_000,
  queryFn: fetchSite,
  select: (data): Settings => data.settings,
});

export const taxonomiesQuery = queryOptions({
  queryKey: catalogQueryKey,
  staleTime: 60_000,
  queryFn: fetchCatalog,
  select: (data): Taxonomy[] => data.taxonomies,
});

export function taxonomyQuery(type: string, slug: string) {
  return queryOptions({
    queryKey: ["taxonomy", type, slug],
    staleTime: 0,
    queryFn: async (): Promise<Taxonomy | null> => {
      const terms = await apiGet<Taxonomy[]>("taxonomies");
      return terms.find((term) => term.type === type && term.slug === slug) ?? null;
    },
  });
}

export const productsQuery = queryOptions({
  queryKey: catalogQueryKey,
  staleTime: 30_000,
  queryFn: fetchCatalog,
  select: (data): Product[] => data.products,
});

export function productQuery(slug: string) {
  return queryOptions({
    queryKey: ["product", slug],
    staleTime: 60_000,
    queryFn: async (): Promise<Product | null> => {
      try {
        const data = await apiGet<Product>(`products/${encodeURIComponent(slug)}`);
        return normalizeProduct(data as unknown as Record<string, unknown>);
      } catch (error) {
        if (error instanceof Error && error.message === "Product not found.") return null;
        throw error;
      }
    },
  });
}

export const projectsQuery = queryOptions({
  queryKey: ["projects"],
  staleTime: 60_000,
  queryFn: async (): Promise<Project[]> => {
    const data = await apiGet<Project[]>("projects");
    return data.map((r) => ({
      ...(r as unknown as Project),
      gallery: Array.isArray(r.gallery) ? (r.gallery as string[]) : [],
      product_ids: Array.isArray(r.product_ids) ? (r.product_ids as string[]) : [],
    }));
  },
});

export const postsQuery = queryOptions({
  queryKey: ["posts"],
  staleTime: 60_000,
  queryFn: async (): Promise<Post[]> => {
    return apiGet<Post[]>("posts");
  },
});

export const testimonialsQuery = queryOptions({
  queryKey: siteQueryKey,
  staleTime: 60_000,
  queryFn: fetchSite,
  select: (data): Testimonial[] => data.testimonials ?? [],
});

export function menuQuery(location: MenuLocation) {
  return queryOptions({
    queryKey: siteQueryKey,
    staleTime: 60_000,
    queryFn: fetchSite,
    select: (data): MenuItem[] => data.menus[location] ?? [],
  });
}

export function effectivePrice(p: Product) {
  return p.sale_price != null && p.sale_price > 0 ? p.sale_price : p.price;
}

export function formatPrice(value: number, currency = "EUR") {
  return new Intl.NumberFormat("en-GB", {
    style: "currency",
    currency,
    maximumFractionDigits: 0,
  }).format(value);
}

export function str(bag: Record<string, unknown> | undefined, key: string, fallback = "") {
  const v = bag?.[key];
  return typeof v === "string" && v.length > 0 ? v : fallback;
}

export function enabled(
  bag: Record<string, unknown> | undefined,
  key = "enabled",
  fallback = true,
) {
  const value = bag?.[key];
  if (value == null || value === "") return fallback;
  return value === true || value === 1 || value === "1" || value === "true" || value === "on";
}

export function list<T = Record<string, unknown>>(
  bag: Record<string, unknown> | undefined,
  key: string,
): T[] {
  const v = bag?.[key];
  return Array.isArray(v) ? (v as T[]) : [];
}
