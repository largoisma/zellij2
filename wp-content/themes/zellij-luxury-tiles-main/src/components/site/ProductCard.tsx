import { Link } from "@tanstack/react-router";
import { Heart, ShoppingBag } from "lucide-react";
import { toast } from "sonner";

import { Button } from "@/components/ui/button";
import { assetUrl } from "@/lib/assets";
import { useCart } from "@/lib/cart";
import { useWishlist } from "@/lib/wishlist";
import { effectivePrice, formatPrice, type Product, type Taxonomy } from "@/lib/store";
import { cn } from "@/lib/utils";

export function ProductCard({
  product,
  taxonomies = [],
  className,
  priority = false,
}: {
  product: Product;
  taxonomies?: Taxonomy[] | undefined;
  className?: string | undefined;
  priority?: boolean | undefined;
}) {
  const cart = useCart();
  const wishlist = useWishlist();
  const price = effectivePrice(product);
  const squareMetres = product.sqm_quantity?.enabled ? product.sqm_quantity.options[0] : undefined;
  const onSale = product.sale_price != null && product.sale_price > 0;
  const image = assetUrl(product.images[0], "images/cat-square.jpg");
  const fallbackImage = assetUrl(undefined, "images/cat-square.jpg");
  const ids = new Set((product.product_taxonomies ?? []).map((t) => t.taxonomy_id));
  const tags = taxonomies.filter((t) => ids.has(t.id));
  const colour = tags.find((t) => t.type === "color");
  const shape = tags.find((t) => t.type === "shape");
  const sizes = (product.product_variants ?? []).filter((v) => v.option_type === "Size");
  const wished = wishlist.has(product.id);

  return (
    <article className={cn("group relative flex h-full flex-col", className)}>
      <Link
        to="/product/$slug"
        params={{ slug: product.slug }}
        className="relative block overflow-hidden rounded-sm bg-secondary"
        aria-label={product.name}
      >
        <div className="aspect-[4/5] w-full">
          <img
            src={image}
            srcSet={product.image_srcset || undefined}
            sizes={
              product.image_sizes || "(min-width: 1024px) 27vw, (min-width: 416px) 45vw, 100vw"
            }
            alt={product.image_alts?.[0] || product.name}
            loading={priority ? "eager" : "lazy"}
            fetchPriority={priority ? "high" : "auto"}
            decoding="async"
            width={1024}
            height={1280}
            onError={(event) => {
              const target = event.currentTarget;
              if (target.src !== fallbackImage) {
                target.srcset = "";
                target.src = fallbackImage;
              }
            }}
            className="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.04]"
          />
        </div>
        {onSale ? (
          <span className="absolute left-3 top-3 rounded-sm bg-primary px-2.5 py-1 text-[0.625rem] font-semibold tracking-[0.14em] uppercase text-primary-foreground">
            Sale
          </span>
        ) : null}
        {!product.in_stock || product.stock <= 0 ? (
          <span className="absolute left-3 top-3 rounded-sm bg-foreground/85 px-2.5 py-1 text-[0.625rem] font-semibold tracking-[0.14em] uppercase text-background">
            Made to order
          </span>
        ) : null}
      </Link>

      <button
        type="button"
        onClick={() => {
          wishlist.toggle(product.id);
          toast.success(wished ? "Removed from wishlist" : "Saved to wishlist");
        }}
        aria-label={wished ? "Remove from wishlist" : "Save to wishlist"}
        aria-pressed={wished}
        className="absolute right-3 top-3 grid h-9 w-9 place-items-center rounded-full bg-card/90 text-foreground shadow-[var(--shadow-soft)] transition-colors hover:bg-card"
      >
        <Heart className={cn("h-4 w-4", wished && "fill-primary text-primary")} />
      </button>

      <div className="flex flex-1 flex-col pt-4">
        <h3 className="text-lg leading-snug">
          <Link
            to="/product/$slug"
            params={{ slug: product.slug }}
            className="transition-colors hover:text-primary"
          >
            {product.name}
          </Link>
        </h3>

        <p className="mt-1 text-xs tracking-wide text-muted-foreground">
          {[colour?.name, shape?.name, sizes.length > 1 ? `${sizes.length} sizes` : null]
            .filter(Boolean)
            .join(" · ")}
        </p>

        <div className="mt-2 flex items-baseline gap-2">
          <span className="text-[0.95rem] font-medium">{formatPrice(price)}</span>
          {onSale ? (
            <span className="text-xs text-muted-foreground line-through">
              {formatPrice(product.price)}
            </span>
          ) : null}
          <span className="text-xs text-muted-foreground">{product.unit}</span>
        </div>

        <div className="mt-auto flex gap-2 pt-4">
          {product.requires_options ? (
            <Button asChild size="sm" className="flex-1">
              <Link to="/product/$slug" params={{ slug: product.slug }}>
                <ShoppingBag className="h-4 w-4" />
                Choose options
              </Link>
            </Button>
          ) : (
            <Button
              size="sm"
              className="flex-1"
              onClick={() => {
                void cart
                  .add({
                    productId: product.id,
                    slug: product.slug,
                    name: product.name,
                    image,
                    unit: product.unit,
                    unitPrice: price * (squareMetres ?? 1),
                    quantity: 1,
                    variantSummary: "",
                    isSample: false,
                    squareMetres,
                    pricePerSqm: squareMetres ? price : undefined,
                  })
                  .then(
                    () => toast.success(`${product.name} added to cart`),
                    () => toast.error("This product could not be added. Please try again."),
                  );
              }}
            >
              <ShoppingBag className="h-4 w-4" />
              Add to cart
            </Button>
          )}
          <Button asChild size="sm" variant="outline">
            <Link to="/product/$slug" params={{ slug: product.slug }}>
              View
            </Link>
          </Button>
        </div>
      </div>
    </article>
  );
}
