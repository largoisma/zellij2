import { useMemo, useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { ChevronDown, SlidersHorizontal } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { Label } from "@/components/ui/label";
import { Sheet, SheetContent, SheetTitle, SheetTrigger } from "@/components/ui/sheet";
import { ProductCard } from "@/components/site/ProductCard";
import {
  effectivePrice,
  productsQuery,
  taxonomiesQuery,
  type Product,
  type Taxonomy,
} from "@/lib/store";

const SORTS = [
  { value: "featured", label: "Featured" },
  { value: "best", label: "Best Selling" },
  { value: "new", label: "Newest" },
  { value: "asc", label: "Price: Low to High" },
  { value: "desc", label: "Price: High to Low" },
] as const;

const FILTER_TYPES: { type: string; label: string }[] = [
  { type: "color", label: "Colour" },
  { type: "shape", label: "Shape" },
  { type: "category", label: "Format" },
  { type: "collection", label: "Collection" },
  { type: "finish", label: "Finish" },
];

export function Catalog({
  title,
  eyebrow,
  description,
  image,
  lockedTaxonomyId,
  searchTerm,
}: {
  title: string;
  eyebrow?: string | undefined;
  description?: string | undefined;
  image?: string | null | undefined;
  lockedTaxonomyId?: string | undefined;
  searchTerm?: string | undefined;
}) {
  const { data: products, isLoading } = useQuery(productsQuery);
  const { data: taxonomies } = useQuery(taxonomiesQuery);
  const [selected, setSelected] = useState<string[]>([]);
  const [inStockOnly, setInStockOnly] = useState(false);
  const [sort, setSort] = useState<string>("featured");

  const all = useMemo(() => products ?? [], [products]);
  const tax = useMemo(() => taxonomies ?? [], [taxonomies]);

  const filtered = useMemo(() => {
    const term = (searchTerm ?? "").trim().toLowerCase();
    const taxonomyNames = new Map(tax.map((item) => [item.id, item.name]));
    // WooCommerce uses "publish"; retain "published" for legacy imported data.
    let out = all.filter((p) => p.status === "publish" || p.status === "published");

    if (lockedTaxonomyId) {
      out = out.filter((p) =>
        (p.product_taxonomies ?? []).some((t) => t.taxonomy_id === lockedTaxonomyId),
      );
    }
    if (term) {
      out = out.filter((p) => {
        const assignedCategoryNames = (p.product_taxonomies ?? [])
          .map((relation) => taxonomyNames.get(relation.taxonomy_id) ?? "")
          .join(" ");
        return `${p.name} ${p.sku ?? ""} ${p.short_description ?? ""} ${p.description ?? ""} ${assignedCategoryNames}`
          .toLowerCase()
          .includes(term);
      });
    }
    if (selected.length) {
      out = out.filter((p) => {
        const ids = new Set((p.product_taxonomies ?? []).map((t) => t.taxonomy_id));
        return selected.every((id) => ids.has(id));
      });
    }
    if (inStockOnly) out = out.filter((p) => p.in_stock && p.stock > 0);

    const sorted = [...out];
    if (sort === "asc") sorted.sort((a, b) => effectivePrice(a) - effectivePrice(b));
    else if (sort === "desc") sorted.sort((a, b) => effectivePrice(b) - effectivePrice(a));
    else if (sort === "new") sorted.sort((a, b) => b.created_at.localeCompare(a.created_at));
    else if (sort === "best") sorted.sort((a, b) => Number(b.best_seller) - Number(a.best_seller));
    else sorted.sort((a, b) => Number(b.featured) - Number(a.featured));
    return sorted;
  }, [all, tax, lockedTaxonomyId, searchTerm, selected, inStockOnly, sort]);

  const filterGroups = FILTER_TYPES.map((ft) => ({
    ...ft,
    options: tax.filter((t) => t.type === ft.type && t.id !== lockedTaxonomyId),
  })).filter((g) => g.options.length > 0);

  function toggle(id: string) {
    setSelected((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
  }

  const filterPanel = (
    <div className="space-y-8">
      {filterGroups.map((group) => (
        <fieldset key={group.type}>
          <legend className="eyebrow">{group.label}</legend>
          <div className="mt-4 space-y-2.5">
            {group.options.map((opt) => (
              <div key={opt.id} className="flex items-center gap-2.5">
                <Checkbox
                  id={`f-${opt.id}`}
                  checked={selected.includes(opt.id)}
                  onCheckedChange={() => toggle(opt.id)}
                />
                <Label
                  htmlFor={`f-${opt.id}`}
                  className="flex cursor-pointer items-center gap-2 text-sm font-normal"
                >
                  {opt.hex ? (
                    <span
                      className="h-3.5 w-3.5 rounded-full border border-border"
                      style={{ backgroundColor: opt.hex }}
                      aria-hidden="true"
                    />
                  ) : null}
                  {opt.name}
                </Label>
              </div>
            ))}
          </div>
        </fieldset>
      ))}
      <fieldset>
        <legend className="eyebrow">Availability</legend>
        <div className="mt-4 flex items-center gap-2.5">
          <Checkbox
            id="f-stock"
            checked={inStockOnly}
            onCheckedChange={(v) => setInStockOnly(Boolean(v))}
          />
          <Label htmlFor="f-stock" className="cursor-pointer text-sm font-normal">
            In stock only
          </Label>
        </div>
      </fieldset>
      {selected.length || inStockOnly ? (
        <Button
          variant="ghost"
          size="sm"
          onClick={() => {
            setSelected([]);
            setInStockOnly(false);
          }}
        >
          Clear all filters
        </Button>
      ) : null}
    </div>
  );

  return (
    <div>
      <CatalogHero title={title} eyebrow={eyebrow} description={description} image={image} />

      <div className="container-wide py-12 lg:py-16">
        <div className="grid gap-10 lg:grid-cols-[16rem_1fr] lg:gap-14">
          <aside className="hidden lg:block">{filterPanel}</aside>

          <div>
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border pb-4">
              <p className="text-sm text-muted-foreground">
                {isLoading ? "Loading…" : `${filtered.length} products`}
              </p>
              <div className="flex items-center gap-2">
                <Sheet>
                  <SheetTrigger asChild>
                    <Button variant="outline" size="sm" className="lg:hidden">
                      <SlidersHorizontal className="h-4 w-4" />
                      Filters
                    </Button>
                  </SheetTrigger>
                  <SheetContent side="left" className="w-[min(20rem,88vw)] overflow-y-auto">
                    <SheetTitle className="font-display text-xl">Filters</SheetTitle>
                    <div className="mt-6">{filterPanel}</div>
                  </SheetContent>
                </Sheet>
                <div className="relative">
                  <select
                    value={sort}
                    onChange={(event) => setSort(event.target.value)}
                    aria-label="Sort products"
                    className="h-9 w-[11.5rem] cursor-pointer appearance-none rounded-md border border-input bg-transparent px-3 py-2 pr-9 text-sm shadow-sm ring-offset-background focus:outline-none focus:ring-1 focus:ring-ring"
                  >
                    {SORTS.map((s) => (
                      <option key={s.value} value={s.value}>
                        {s.label}
                      </option>
                    ))}
                  </select>
                  <ChevronDown
                    className="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 opacity-50"
                    aria-hidden="true"
                  />
                </div>
              </div>
            </div>

            {isLoading ? (
              <ProductGridSkeleton />
            ) : filtered.length === 0 ? (
              <p className="py-20 text-center text-muted-foreground">
                No products match these filters yet.
              </p>
            ) : (
              <ProductGrid products={filtered} taxonomies={tax} />
            )}
          </div>
        </div>
      </div>
    </div>
  );
}

export function ProductGrid({
  products,
  taxonomies,
}: {
  products: Product[];
  taxonomies: Taxonomy[];
}) {
  return (
    <div className="grid grid-cols-1 items-stretch gap-x-6 gap-y-12 pt-10 min-[26rem]:grid-cols-2 lg:grid-cols-3">
      {products.map((p, index) => (
        <ProductCard key={p.id} product={p} taxonomies={taxonomies} priority={index < 3} />
      ))}
    </div>
  );
}

function ProductGridSkeleton() {
  return (
    <div className="grid grid-cols-1 gap-x-6 gap-y-12 pt-10 min-[26rem]:grid-cols-2 lg:grid-cols-3">
      {Array.from({ length: 6 }).map((_, i) => (
        <div key={i} className="animate-pulse">
          <div className="aspect-[4/5] w-full rounded-sm bg-secondary" />
          <div className="mt-4 h-4 w-2/3 rounded bg-secondary" />
          <div className="mt-2 h-3 w-1/3 rounded bg-secondary" />
        </div>
      ))}
    </div>
  );
}

export function CatalogHero({
  title,
  eyebrow,
  description,
  image,
}: {
  title: string;
  eyebrow?: string | undefined;
  description?: string | undefined;
  image?: string | null | undefined;
}) {
  return (
    <section className="relative border-b border-border bg-secondary">
      {image ? (
        <div className="absolute inset-0">
          <img
            src={image}
            alt=""
            aria-hidden="true"
            fetchPriority="high"
            decoding="async"
            className="h-full w-full object-cover"
          />
          <div className="absolute inset-0 bg-background/78" />
        </div>
      ) : null}
      <div className="container-wide relative py-14 text-center lg:py-20">
        {eyebrow ? <p className="eyebrow">{eyebrow}</p> : null}
        <h1 className="mt-3 text-4xl text-balance lg:text-5xl">{title}</h1>
        {description ? (
          <p className="mx-auto mt-4 max-w-2xl text-[0.95rem] leading-relaxed text-muted-foreground">
            {description}
          </p>
        ) : null}
      </div>
    </section>
  );
}
