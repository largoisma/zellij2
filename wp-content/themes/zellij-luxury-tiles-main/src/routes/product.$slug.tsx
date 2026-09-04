import { useEffect, useMemo, useState } from "react";
import { createFileRoute, Link } from "@tanstack/react-router";
import { useQuery } from "@tanstack/react-query";
import { Heart, Minus, Plus, Truck, ShieldCheck, Hammer } from "lucide-react";
import { toast } from "sonner";

import { Button } from "@/components/ui/button";
import {
  Accordion,
  AccordionContent,
  AccordionItem,
  AccordionTrigger,
} from "@/components/ui/accordion";
import { ProductGrid } from "@/components/site/Catalog";
import { SectionHeading, ZellijDivider } from "@/components/site/decor";
import { assetUrl } from "@/lib/assets";
import { useCart } from "@/lib/cart";
import { useWishlist } from "@/lib/wishlist";
import {
  effectivePrice,
  formatPrice,
  productQuery,
  productsQuery,
  settingsQuery,
  taxonomiesQuery,
  list,
  str,
  type Variant,
} from "@/lib/store";
import { cn } from "@/lib/utils";

export const Route = createFileRoute("/product/$slug")({
  loader: async ({ context, params }) => {
    await context.queryClient.ensureQueryData(productQuery(params.slug));
  },
  head: ({ params }) => {
    const name = params.slug.replace(/-/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());
    return {
      meta: [
        { title: `${name} | Handmade Moroccan Zellij | Ait Manos` },
        {
          name: "description",
          content: `${name} — handmade Moroccan zellij tile, cut and glazed by hand in Fez. Samples available, shipped worldwide.`,
        },
        { property: "og:title", content: `${name} | Ait Manos` },
        {
          property: "og:description",
          content: `${name} — handmade Moroccan zellij, made in Fez.`,
        },
        { property: "og:type", content: "product" },
      ],
    };
  },
  component: ProductPage,
});

function ProductPage() {
  const { slug } = Route.useParams();
  const { data: product, isLoading } = useQuery(productQuery(slug));
  const { data: products } = useQuery(productsQuery);
  const { data: taxonomies } = useQuery(taxonomiesQuery);
  const { data: settings } = useQuery(settingsQuery);
  const cart = useCart();
  const wishlist = useWishlist();

  const [activeImage, setActiveImage] = useState(0);
  const [quantity, setQuantity] = useState(1);
  const [selectedSqm, setSelectedSqm] = useState(1);
  const [choices, setChoices] = useState<Record<string, string>>({});

  const sqmSignature = product?.sqm_quantity?.options.join(",") ?? "";
  useEffect(() => {
    if (product?.sqm_quantity?.enabled && product.sqm_quantity.options.length) {
      setSelectedSqm(product.sqm_quantity.options[0]);
    } else {
      setSelectedSqm(1);
    }
  }, [product?.id, sqmSignature]);

  const variantGroups = useMemo(() => {
    const groups = new Map<string, Variant[]>();
    for (const v of product?.product_variants ?? []) {
      const arr = groups.get(v.option_type) ?? [];
      arr.push(v);
      groups.set(v.option_type, arr);
    }
    for (const arr of groups.values()) arr.sort((a, b) => a.sort_order - b.sort_order);
    return [...groups.entries()];
  }, [product]);

  if (isLoading) {
    return <div className="container-wide py-24 text-center text-muted-foreground">Loading…</div>;
  }
  if (!product) {
    return (
      <div className="container-wide py-24 text-center">
        <h1 className="font-display text-3xl">Product not found</h1>
        <Button asChild className="mt-6">
          <Link to="/shop">Back to shop</Link>
        </Button>
      </div>
    );
  }

  const images = product.images.length
    ? product.images.map((image) => assetUrl(image, "images/cat-square.jpg"))
    : [assetUrl(null, "images/cat-square.jpg")];
  const thumbnails = images.map((image, index) =>
    assetUrl(product.image_thumbnails?.[index], image),
  );
  const fallbackImage = assetUrl(null, "images/cat-square.jpg");
  const base = effectivePrice(product);
  const delta = variantGroups.reduce((sum, [type, vs]) => {
    const chosen = vs.find((v) => v.value === choices[type]);
    return sum + (chosen?.price_delta ?? 0);
  }, 0);
  const selectedValues = Object.values(choices);
  const selectedWooVariation = (product.woocommerce_variations ?? []).find((variation) => {
    const variationValues = Object.values(variation.labels);
    return (
      selectedValues.length === variantGroups.length &&
      selectedValues.every((value) => variationValues.includes(value))
    );
  });
  const unitPrice = selectedWooVariation?.price ?? base + delta;
  const sqmOptions = product.sqm_quantity?.enabled ? product.sqm_quantity.options : [];
  const sqmEnabled = sqmOptions.length > 0;
  const selectedArea = sqmEnabled && sqmOptions.includes(selectedSqm) ? selectedSqm : 1;
  const areaPrice = unitPrice * selectedArea;
  const variantSummary = variantGroups
    .map(([type]) => choices[type])
    .filter(Boolean)
    .join(" · ");
  const tags = (taxonomies ?? []).filter((t) =>
    new Set((product.product_taxonomies ?? []).map((x) => x.taxonomy_id)).has(t.id),
  );
  const category = tags.find((term) => term.type === "category");
  const related = (products ?? [])
    .filter((p) => p.id !== product.id && p.status === "published")
    .slice(0, 3);
  const variation = settings?.["variation"];
  const variationPoints = list<{ title?: string; body?: string }>(variation, "points");
  const inStock = product.in_stock && product.stock > 0;

  async function addToCart(isSample: boolean) {
    if (product!.requires_options && !selectedWooVariation) {
      toast.error("Please choose every product option before adding it to your bag.");
      return;
    }
    await cart.add({
      productId: product!.id,
      slug: product!.slug,
      name: product!.name,
      image: images[0] ?? "",
      unit: isSample ? "sample tile" : product!.unit,
      unitPrice: isSample ? (product!.sample_price ?? 10) : areaPrice,
      quantity: isSample ? 1 : quantity,
      variantSummary,
      isSample,
      squareMetres: !isSample && sqmEnabled ? selectedArea : undefined,
      pricePerSqm: !isSample && sqmEnabled ? unitPrice : undefined,
      variationId: selectedWooVariation?.id,
      variation: selectedWooVariation?.attributes,
    });
    toast.success(isSample ? "Sample added to cart" : `${product!.name} added to cart`);
  }

  return (
    <div>
      <nav aria-label="Breadcrumb" className="container-wide pt-6 text-xs text-muted-foreground">
        <ol className="flex flex-wrap items-center gap-2">
          <li>
            <Link to="/" className="hover:text-primary">
              Home
            </Link>
          </li>
          <li aria-hidden="true">/</li>
          <li>
            <Link to="/shop" className="hover:text-primary">
              Shop
            </Link>
          </li>
          <li aria-hidden="true">/</li>
          {category ? (
            <>
              <li>
                <a href={category.url} className="hover:text-primary">
                  {category.name}
                </a>
              </li>
              <li aria-hidden="true">/</li>
            </>
          ) : null}
          <li className="text-foreground">{product.name}</li>
        </ol>
      </nav>

      <div className="container-wide grid gap-10 py-8 lg:grid-cols-2 lg:gap-16 lg:py-12">
        <div>
          <div className="overflow-hidden rounded-sm bg-secondary">
            <img
              src={images[activeImage] ?? images[0]}
              alt={product.image_alts?.[activeImage] || product.name}
              width={1200}
              height={1200}
              fetchPriority="high"
              decoding="async"
              onError={(event) => {
                if (event.currentTarget.src !== fallbackImage)
                  event.currentTarget.src = fallbackImage;
              }}
              className="aspect-square w-full object-cover transition-transform duration-500 hover:scale-[1.6]"
            />
          </div>
          {images.length > 1 ? (
            <div className="mt-3 grid grid-cols-4 gap-3">
              {thumbnails.map((src, i) => (
                <button
                  key={src}
                  type="button"
                  onClick={() => setActiveImage(i)}
                  aria-label={`View image ${i + 1}`}
                  className={cn(
                    "overflow-hidden rounded-sm border-2 transition-colors",
                    i === activeImage ? "border-primary" : "border-transparent",
                  )}
                >
                  <img
                    src={src}
                    alt={product.image_alts?.[i] || `${product.name} — view ${i + 1}`}
                    loading="lazy"
                    decoding="async"
                    width={300}
                    height={300}
                    onError={(event) => {
                      if (event.currentTarget.src !== fallbackImage) {
                        event.currentTarget.src = fallbackImage;
                      }
                    }}
                    className="aspect-square w-full object-cover"
                  />
                </button>
              ))}
            </div>
          ) : null}
        </div>

        <div>
          <p className="eyebrow">{tags.find((t) => t.type === "collection")?.name ?? "Zellij"}</p>
          <h1 className="mt-3 text-3xl lg:text-4xl">{product.name}</h1>
          <div className="mt-4">
            <div className="flex items-baseline gap-3">
              <span className="text-2xl">{formatPrice(areaPrice)}</span>
              {product.sale_price ? (
                <span className="text-base text-muted-foreground line-through">
                  {formatPrice(product.price * selectedArea)}
                </span>
              ) : null}
              {!sqmEnabled ? (
                <span className="text-sm text-muted-foreground">{product.unit}</span>
              ) : null}
            </div>
            {sqmEnabled ? (
              <p className="mt-1 text-sm text-muted-foreground">{formatPrice(unitPrice)} per m²</p>
            ) : null}
          </div>
          {product.short_description ? (
            <p className="mt-5 leading-relaxed text-muted-foreground">
              {product.short_description}
            </p>
          ) : null}

          <ZellijDivider className="my-7" />

          <div className="space-y-6">
            {variantGroups.map(([type, variants]) => (
              <div key={type}>
                <p className="text-sm font-medium">
                  {type}
                  {choices[type] ? (
                    <span className="ml-2 text-muted-foreground">{choices[type]}</span>
                  ) : null}
                </p>
                <div className="mt-3 flex flex-wrap gap-2">
                  {variants.map((v) => {
                    const selected = choices[type] === v.value;
                    return (
                      <button
                        key={v.id}
                        type="button"
                        onClick={() => setChoices((prev) => ({ ...prev, [type]: v.value }))}
                        aria-pressed={selected}
                        className={cn(
                          "flex items-center gap-2 rounded-sm border px-3.5 py-2 text-sm transition-colors",
                          selected
                            ? "border-primary bg-primary/8 text-foreground"
                            : "border-border hover:border-primary/60",
                        )}
                      >
                        {v.hex ? (
                          <span
                            className="h-3.5 w-3.5 rounded-full border border-border"
                            style={{ backgroundColor: v.hex }}
                            aria-hidden="true"
                          />
                        ) : null}
                        {v.value}
                      </button>
                    );
                  })}
                </div>
              </div>
            ))}

            {sqmEnabled ? (
              <div className="grid gap-4 border-y border-border py-5 sm:grid-cols-[7rem_1fr] sm:gap-5">
                <div>
                  <p className="text-sm font-medium">Quantity</p>
                  <p className="mt-1 text-xs text-muted-foreground">m²</p>
                </div>
                <div
                  className="flex flex-wrap gap-2.5"
                  role="group"
                  aria-label="Quantity in square metres"
                >
                  {sqmOptions.map((squareMetre) => {
                    const selected = selectedArea === squareMetre;
                    return (
                      <button
                        key={squareMetre}
                        type="button"
                        onClick={() => setSelectedSqm(squareMetre)}
                        aria-pressed={selected}
                        className={cn(
                          "grid h-11 min-w-12 place-items-center border px-3 text-sm transition-colors",
                          selected
                            ? "border-foreground bg-foreground text-background"
                            : "border-border bg-background text-foreground hover:border-foreground/60",
                        )}
                      >
                        {squareMetre}M²
                      </button>
                    );
                  })}
                </div>
              </div>
            ) : null}

            <div className="flex flex-wrap items-center gap-3">
              <div className="flex items-center rounded-sm border border-border">
                <button
                  type="button"
                  aria-label="Decrease quantity"
                  className="grid h-11 w-11 place-items-center hover:text-primary"
                  onClick={() => setQuantity((q) => Math.max(1, q - 1))}
                >
                  <Minus className="h-4 w-4" />
                </button>
                <span className="w-10 text-center">{quantity}</span>
                <button
                  type="button"
                  aria-label="Increase quantity"
                  className="grid h-11 w-11 place-items-center hover:text-primary"
                  onClick={() => setQuantity((q) => q + 1)}
                >
                  <Plus className="h-4 w-4" />
                </button>
              </div>
              <Button
                size="lg"
                className="flex-1"
                onClick={() =>
                  void addToCart(false).catch(() =>
                    toast.error("This product could not be added. Please try again."),
                  )
                }
              >
                Add to cart — {formatPrice(areaPrice * quantity)}
              </Button>
              <Button
                variant="outline"
                size="icon"
                className="h-11 w-11"
                aria-label="Save to wishlist"
                aria-pressed={wishlist.has(product.id)}
                onClick={() => wishlist.toggle(product.id)}
              >
                <Heart
                  className={cn("h-4 w-4", wishlist.has(product.id) && "fill-primary text-primary")}
                />
              </Button>
            </div>

            {product.sample_price ? (
              <Button
                variant="secondary"
                className="w-full"
                onClick={() =>
                  void addToCart(true).catch(() =>
                    toast.error("The sample could not be added. Please try again."),
                  )
                }
              >
                Order a sample — {formatPrice(product.sample_price)}
              </Button>
            ) : null}

            <p className="text-sm text-muted-foreground">
              {inStock
                ? `In stock — ${product.stock} ${product.unit} ready to ship`
                : "Made to order — approx. 4–6 weeks production"}
              {product.sku ? ` · SKU ${product.sku}` : ""}
            </p>

            <ul className="grid gap-3 border-t border-border pt-6 text-sm text-muted-foreground sm:grid-cols-3">
              <li className="flex items-center gap-2">
                <Hammer className="h-4 w-4 text-primary" /> Handmade in Fez
              </li>
              <li className="flex items-center gap-2">
                <Truck className="h-4 w-4 text-primary" /> Worldwide shipping
              </li>
              <li className="flex items-center gap-2">
                <ShieldCheck className="h-4 w-4 text-primary" /> Crated & insured
              </li>
            </ul>
          </div>

          <Accordion type="multiple" className="mt-10">
            {product.description ? <ProductDescription body={product.description} /> : null}
            {product.specs.length ? (
              <AccordionItem value="specs">
                <AccordionTrigger>Specifications</AccordionTrigger>
                <AccordionContent>
                  <dl className="divide-y divide-border text-sm">
                    {product.specs.map((s) => (
                      <div key={s.label} className="flex justify-between gap-6 py-2.5">
                        <dt className="text-muted-foreground">{s.label}</dt>
                        <dd className="text-right">{s.value}</dd>
                      </div>
                    ))}
                  </dl>
                </AccordionContent>
              </AccordionItem>
            ) : null}
            {product.installation ? (
              <Detail title="Installation" body={product.installation} />
            ) : null}
            {product.care ? <Detail title="Care & maintenance" body={product.care} /> : null}
            {product.shipping_info ? (
              <Detail title="Shipping" body={product.shipping_info} />
            ) : null}
            {product.returns_info ? <Detail title="Returns" body={product.returns_info} /> : null}
          </Accordion>
        </div>
      </div>

      {variationPoints.length ? (
        <section className="border-y border-border bg-secondary">
          <div className="container-wide py-16 lg:py-20">
            <SectionHeading
              eyebrow="Handmade, not machine-made"
              title={str(variation, "title", "Natural Zellij Variation")}
              description={str(variation, "intro") || undefined}
            />
            <div className="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
              {variationPoints.map((p, i) => (
                <div key={i} className="surface-card rounded-sm p-6">
                  <h3 className="font-display text-lg">{p.title}</h3>
                  <p className="mt-2 text-sm leading-relaxed text-muted-foreground">{p.body}</p>
                </div>
              ))}
            </div>
          </div>
        </section>
      ) : null}

      {related.length ? (
        <section className="container-wide py-16 lg:py-20">
          <SectionHeading eyebrow="Complete the look" title="You may also like" align="left" />
          <ProductGrid products={related} taxonomies={taxonomies ?? []} />
        </section>
      ) : null}
    </div>
  );
}

function Detail({ title, body }: { title: string; body: string }) {
  return (
    <AccordionItem value={title}>
      <AccordionTrigger>{title}</AccordionTrigger>
      <AccordionContent>
        <div className="space-y-3 leading-relaxed text-muted-foreground">
          {body.split("\n\n").map((p, i) => (
            <p key={i}>{p}</p>
          ))}
        </div>
      </AccordionContent>
    </AccordionItem>
  );
}

function ProductDescription({ body }: { body: string }) {
  return (
    <AccordionItem value="Description">
      <AccordionTrigger>Description</AccordionTrigger>
      <AccordionContent>
        <div
          className="space-y-3 leading-relaxed text-muted-foreground [&_h1]:font-display [&_h1]:text-lg [&_h1]:text-foreground [&_h2]:font-display [&_h2]:text-lg [&_h2]:text-foreground [&_h3]:font-display [&_h3]:text-base [&_h3]:text-foreground"
          dangerouslySetInnerHTML={{ __html: body }}
        />
      </AccordionContent>
    </AccordionItem>
  );
}
