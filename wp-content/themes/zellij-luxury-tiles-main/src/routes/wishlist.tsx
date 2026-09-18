import { createFileRoute, Link } from "@tanstack/react-router";
import { useQuery } from "@tanstack/react-query";
import { Heart, ShoppingBag, Trash2 } from "lucide-react";
import { toast } from "sonner";

import { Button } from "@/components/ui/button";
import { useCart } from "@/lib/cart";
import { assetUrl } from "@/lib/assets";
import { effectivePrice, formatPrice, productsQuery } from "@/lib/store";
import { useWishlist } from "@/lib/wishlist";

export const Route = createFileRoute("/wishlist")({
  head: () => ({
    meta: [
      { title: "Wishlist | Kasbah" },
      { name: "description", content: "Your saved Kasbah zellij tiles and products." },
      { name: "robots", content: "noindex,follow" },
    ],
  }),
  component: WishlistPage,
});

function WishlistPage() {
  const { data: products = [], isLoading } = useQuery(productsQuery);
  const wishlist = useWishlist();
  const cart = useCart();
  const saved = wishlist.items
    .map((item) => ({ item, product: products.find((product) => product.id === item.productId) }))
    .filter((entry) => entry.product);

  return (
    <div>
      <section className="border-b border-border bg-secondary/55">
        <div className="container-wide py-12 text-center lg:py-16">
          <p className="eyebrow">Your selection</p>
          <h1 className="mt-3 text-4xl lg:text-5xl">Wishlist</h1>
        </div>
      </section>

      <div className="container-wide py-12 lg:py-16">
        {isLoading ? (
          <p className="py-16 text-center text-muted-foreground">Loading your wishlist…</p>
        ) : saved.length === 0 ? (
          <div className="mx-auto max-w-lg py-16 text-center">
            <Heart className="mx-auto h-8 w-8 text-primary" />
            <h2 className="mt-5 text-2xl">Your wishlist is empty</h2>
            <p className="mt-2 text-sm text-muted-foreground">
              Save your favourite tiles and collections using the heart icon.
            </p>
            <Button asChild className="mt-7">
              <Link to="/shop">Continue Shopping</Link>
            </Button>
          </div>
        ) : (
          <div className="space-y-4">
            {saved.map(({ item, product }) => {
              if (!product) return null;
              const image = item.image || assetUrl(product.images[0], "images/cat-square.jpg");
              const price = item.unitPrice ?? effectivePrice(product);
              const inStock = item.inStock ?? product.in_stock;
              const squareMetres = product.sqm_quantity?.enabled
                ? product.sqm_quantity.options[0]
                : undefined;
              const canAdd = inStock && (!product.requires_options || Boolean(item.variationId));

              return (
                <article
                  key={product.id}
                  className="grid gap-5 border-b border-border pb-6 sm:grid-cols-[9rem_minmax(0,1fr)] lg:grid-cols-[11rem_minmax(0,1fr)_auto] lg:items-center"
                >
                  <Link
                    to="/product/$slug"
                    params={{ slug: product.slug }}
                    className="block overflow-hidden rounded-sm bg-secondary"
                  >
                    <img
                      src={image}
                      alt={product.image_alts?.[0] || product.name}
                      className="aspect-square h-full w-full object-cover"
                    />
                  </Link>

                  <div className="min-w-0">
                    <h2 className="text-xl">
                      <Link
                        to="/product/$slug"
                        params={{ slug: product.slug }}
                        className="transition-colors hover:text-primary"
                      >
                        {product.name}
                      </Link>
                    </h2>
                    {item.variantSummary ? (
                      <p className="mt-1 text-sm text-muted-foreground">{item.variantSummary}</p>
                    ) : null}
                    <p className="mt-3 font-medium">{formatPrice(price)}</p>
                    <p className="mt-1 text-sm text-muted-foreground">
                      {inStock ? "In stock" : "Out of stock"}
                    </p>
                  </div>

                  <div className="flex flex-wrap gap-2 sm:col-start-2 lg:col-start-auto">
                    {canAdd ? (
                      <Button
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
                              variantSummary: item.variantSummary || "",
                              isSample: false,
                              squareMetres,
                              pricePerSqm: squareMetres ? price : undefined,
                              variationId: item.variationId,
                              variation: item.variation,
                            })
                            .then(
                              () => toast.success(`${product.name} added to cart`),
                              () =>
                                toast.error("This product could not be added. Please try again."),
                            );
                        }}
                      >
                        <ShoppingBag className="h-4 w-4" />
                        Add to Cart
                      </Button>
                    ) : product.requires_options ? (
                      <Button asChild>
                        <Link to="/product/$slug" params={{ slug: product.slug }}>
                          Choose Options
                        </Link>
                      </Button>
                    ) : (
                      <Button disabled>Out of stock</Button>
                    )}
                    <Button
                      type="button"
                      variant="outline"
                      onClick={() => {
                        wishlist.remove(product.id);
                        toast.success("Removed from wishlist");
                      }}
                    >
                      <Trash2 className="h-4 w-4" />
                      Remove
                    </Button>
                  </div>
                </article>
              );
            })}
          </div>
        )}
      </div>
    </div>
  );
}
