import { createFileRoute, Link } from "@tanstack/react-router";
import { Minus, Plus, Trash2 } from "lucide-react";

import { Button } from "@/components/ui/button";
import { CatalogHero } from "@/components/site/Catalog";
import { useCart } from "@/lib/cart";
import { formatPrice } from "@/lib/store";

export const Route = createFileRoute("/cart")({
  head: () => ({
    meta: [
      { title: "Your Cart | Ait Manos" },
      {
        name: "description",
        content: "Review your handmade Moroccan zellij selection before checkout.",
      },
      { property: "og:title", content: "Your Cart | Ait Manos" },
      { property: "og:description", content: "Review your zellij selection before checkout." },
    ],
  }),
  component: CartPage,
});

function CartPage() {
  const cart = useCart();

  return (
    <div>
      <CatalogHero eyebrow="Your Selection" title="Cart" />
      <div className="container-wide py-12 lg:py-16">
        {cart.lines.length === 0 ? (
          <div className="py-16 text-center">
            <p className="text-muted-foreground">Your cart is empty.</p>
            <Button asChild className="mt-6">
              <Link to="/shop">Shop Zellij</Link>
            </Button>
          </div>
        ) : (
          <div className="grid gap-12 lg:grid-cols-[1fr_20rem]">
            <ul className="divide-y divide-border border-y border-border">
              {cart.lines.map((line) => (
                <li key={line.key} className="flex gap-4 py-6 sm:gap-6">
                  <Link
                    to="/product/$slug"
                    params={{ slug: line.slug }}
                    className="w-24 shrink-0 sm:w-32"
                  >
                    <img
                      src={line.image}
                      alt={line.name}
                      loading="lazy"
                      width={256}
                      height={320}
                      className="aspect-[4/5] w-full rounded-sm object-cover"
                    />
                  </Link>
                  <div className="flex min-w-0 flex-1 flex-col">
                    <div className="flex flex-wrap justify-between gap-2">
                      <div className="min-w-0">
                        <h2 className="text-lg leading-snug">
                          <Link to="/product/$slug" params={{ slug: line.slug }}>
                            {line.name}
                          </Link>
                        </h2>
                        <p className="mt-1 text-xs text-muted-foreground">
                          {[line.isSample ? "Sample tile" : line.unit, line.variantSummary]
                            .filter(Boolean)
                            .join(" · ")}
                        </p>
                        {line.squareMetres ? (
                          <dl className="mt-2 space-y-0.5 text-xs text-muted-foreground">
                            <div className="flex gap-1">
                              <dt>Quantity:</dt>
                              <dd>{line.squareMetres}m²</dd>
                            </div>
                            <div className="flex gap-1">
                              <dt>Price per m²:</dt>
                              <dd>{formatPrice(line.pricePerSqm ?? 0)}</dd>
                            </div>
                          </dl>
                        ) : null}
                      </div>
                      <p className="font-medium">{formatPrice(line.unitPrice * line.quantity)}</p>
                    </div>

                    <div className="mt-auto flex flex-wrap items-center gap-3 pt-4">
                      <div className="flex items-center rounded-sm border border-border">
                        <button
                          type="button"
                          aria-label="Decrease quantity"
                          className="grid h-9 w-9 place-items-center hover:text-primary"
                          onClick={() => cart.setQuantity(line.key, line.quantity - 1)}
                        >
                          <Minus className="h-3.5 w-3.5" />
                        </button>
                        <span className="w-9 text-center text-sm">{line.quantity}</span>
                        <button
                          type="button"
                          aria-label="Increase quantity"
                          className="grid h-9 w-9 place-items-center hover:text-primary"
                          onClick={() => cart.setQuantity(line.key, line.quantity + 1)}
                        >
                          <Plus className="h-3.5 w-3.5" />
                        </button>
                      </div>
                      <button
                        type="button"
                        onClick={() => cart.remove(line.key)}
                        className="flex items-center gap-1.5 text-xs text-muted-foreground hover:text-destructive"
                      >
                        <Trash2 className="h-3.5 w-3.5" /> Remove
                      </button>
                    </div>
                  </div>
                </li>
              ))}
            </ul>

            <aside className="surface-card h-fit rounded-sm p-6">
              <h2 className="font-display text-xl">Order summary</h2>
              <dl className="mt-5 space-y-3 text-sm">
                <div className="flex justify-between">
                  <dt className="text-muted-foreground">Subtotal</dt>
                  <dd>{formatPrice(cart.subtotal)}</dd>
                </div>
                <div className="flex justify-between">
                  <dt className="text-muted-foreground">Shipping</dt>
                  <dd className="text-muted-foreground">Quoted at checkout</dd>
                </div>
              </dl>
              <div className="mt-5 flex justify-between border-t border-border pt-4 text-base font-medium">
                <span>Total</span>
                <span>{formatPrice(cart.subtotal)}</span>
              </div>
              <Button asChild className="mt-6 w-full">
                <Link to="/checkout">Proceed to checkout</Link>
              </Button>
              <Button asChild variant="ghost" className="mt-2 w-full">
                <Link to="/shop">Continue shopping</Link>
              </Button>
            </aside>
          </div>
        )}
      </div>
    </div>
  );
}
