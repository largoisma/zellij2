import { useEffect, useRef, useState } from "react";
import { Minus, Plus, X } from "lucide-react";
import { useQuery } from "@tanstack/react-query";
import { toast } from "sonner";

import { Button } from "@/components/ui/button";
import { useCart } from "@/lib/cart";
import { formatPrice, settingsQuery, str } from "@/lib/store";
import { cn } from "@/lib/utils";
import { siteUrl } from "@/lib/wp-api";

export function MiniCartDrawer() {
  const cart = useCart();
  const { closeDrawer, drawerOpen } = cart;
  const { data: settings } = useQuery(settingsQuery);
  const closeButtonRef = useRef<HTMLButtonElement>(null);
  const [adminBarOffset, setAdminBarOffset] = useState(0);
  const copy = settings?.["mini_cart"];
  const header = settings?.["header"];

  useEffect(() => {
    const updateAdminBarOffset = () => {
      const adminBar = document.getElementById("wpadminbar");
      if (!adminBar || window.getComputedStyle(adminBar).display === "none") {
        setAdminBarOffset(0);
        return;
      }

      const rect = adminBar.getBoundingClientRect();
      setAdminBarOffset(rect.top <= 0 && rect.bottom > 0 ? Math.round(rect.bottom) : 0);
    };

    updateAdminBarOffset();
    window.addEventListener("resize", updateAdminBarOffset);
    window.addEventListener("scroll", updateAdminBarOffset, { passive: true });
    return () => {
      window.removeEventListener("resize", updateAdminBarOffset);
      window.removeEventListener("scroll", updateAdminBarOffset);
    };
  }, []);

  useEffect(() => {
    if (!drawerOpen) return;
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    closeButtonRef.current?.focus();

    const closeOnEscape = (event: KeyboardEvent) => {
      if (event.key === "Escape") closeDrawer();
    };
    window.addEventListener("keydown", closeOnEscape);
    return () => {
      document.body.style.overflow = previousOverflow;
      window.removeEventListener("keydown", closeOnEscape);
    };
  }, [drawerOpen, closeDrawer]);

  const cartUrl = str(header, "cart_url", "/cart");
  const checkoutUrl = str(copy, "checkout_url", "/checkout");
  const shopUrl = str(copy, "continue_url", "/shop");

  return (
    <div
      className={cn(
        "fixed inset-x-0 bottom-0 z-[100] overflow-hidden transition-[visibility]",
        cart.drawerOpen ? "visible pointer-events-auto" : "invisible pointer-events-none delay-300",
      )}
      style={{ top: `${adminBarOffset}px` }}
      aria-hidden={!cart.drawerOpen}
    >
      <button
        type="button"
        aria-label="Close your bag"
        tabIndex={cart.drawerOpen ? 0 : -1}
        onClick={cart.closeDrawer}
        className={cn(
          "absolute inset-0 h-full w-full cursor-default bg-foreground/45 transition-opacity duration-300",
          cart.drawerOpen ? "opacity-100" : "opacity-0",
        )}
      />

      <aside
        id="mini-cart-drawer"
        role="dialog"
        aria-modal="true"
        aria-labelledby="mini-cart-title"
        className={cn(
          "absolute inset-y-0 right-0 flex h-full w-full max-w-[27rem] flex-col border-l border-border bg-background shadow-2xl transition-transform duration-300 ease-out",
          cart.drawerOpen ? "translate-x-0" : "translate-x-full",
        )}
      >
        <div
          data-mini-cart-header
          className="relative box-border flex min-h-[70px] shrink-0 items-center justify-between border-b border-border px-[22px] py-[18px]"
        >
          <h2
            id="mini-cart-title"
            className="m-0 flex items-center p-0 font-display text-xl leading-[1.2]"
          >
            {str(copy, "title", "Your Bag")}{" "}
            <span className="font-body text-sm">({cart.count})</span>
          </h2>
          <button
            ref={closeButtonRef}
            type="button"
            aria-label="Close your bag"
            onClick={cart.closeDrawer}
            className="relative right-0 top-0 m-0 flex h-10 w-10 shrink-0 items-center justify-center p-0 transition-colors hover:text-primary"
          >
            <X className="h-5 w-5" />
          </button>
        </div>

        <div data-mini-cart-list className="min-h-0 flex-1 overflow-y-auto overscroll-contain">
          {!cart.ready ? (
            <div className="grid min-h-full place-items-center px-6 text-center text-sm text-muted-foreground">
              {str(copy, "loading_text", "Loading your bag…")}
            </div>
          ) : cart.lines.length === 0 ? (
            <div className="flex min-h-full flex-col items-center justify-center px-6 py-12 text-center">
              <p className="font-display text-2xl">
                {str(copy, "empty_text", "Your bag is empty")}
              </p>
              <Button asChild className="mt-7 min-w-48" onClick={cart.closeDrawer}>
                <a href={siteUrl(shopUrl)}>{str(copy, "continue_label", "Continue shopping")}</a>
              </Button>
            </div>
          ) : (
            <ul className="divide-y divide-border px-5 sm:px-6">
              {cart.lines.map((line) => {
                const updating = cart.isUpdating(line.key);
                return (
                  <li key={line.key} className={cn("flex gap-4 py-5", updating && "opacity-60")}>
                    <a
                      href={siteUrl(`/product/${encodeURIComponent(line.slug)}`)}
                      onClick={cart.closeDrawer}
                      className="w-24 shrink-0 overflow-hidden bg-secondary"
                    >
                      <img
                        src={line.image}
                        alt={line.imageAlt || line.name}
                        width={300}
                        height={300}
                        decoding="async"
                        className="aspect-square h-full w-full object-cover"
                      />
                    </a>

                    <div className="flex min-w-0 flex-1 flex-col">
                      <div className="flex items-start justify-between gap-3">
                        <div className="min-w-0">
                          <a
                            href={siteUrl(`/product/${encodeURIComponent(line.slug)}`)}
                            onClick={cart.closeDrawer}
                            className="font-medium leading-snug transition-colors hover:text-primary"
                          >
                            {line.name}
                          </a>
                          {line.variantSummary ? (
                            <p className="mt-1 text-xs leading-relaxed text-muted-foreground">
                              {line.variantSummary}
                            </p>
                          ) : null}
                          {line.squareMetres ? (
                            <p className="mt-1 text-xs text-muted-foreground">
                              {line.squareMetres}m² · {formatPrice(line.pricePerSqm ?? 0)} per m²
                            </p>
                          ) : line.isSample ? (
                            <p className="mt-1 text-xs text-muted-foreground">{line.unit}</p>
                          ) : null}
                        </div>
                        <button
                          type="button"
                          aria-label={`Remove ${line.name}`}
                          disabled={updating}
                          onClick={() => {
                            void cart
                              .remove(line.key)
                              .catch(() =>
                                toast.error("This item could not be removed. Please try again."),
                              );
                          }}
                          className="grid h-8 w-8 shrink-0 place-items-center text-muted-foreground transition-colors hover:text-foreground disabled:pointer-events-none"
                        >
                          <X className="h-4 w-4" />
                        </button>
                      </div>

                      <div className="mt-auto flex items-end justify-between gap-3 pt-4">
                        <div className="flex h-9 items-center border border-border">
                          <button
                            type="button"
                            aria-label={`Decrease ${line.name} quantity`}
                            disabled={updating}
                            onClick={() => {
                              void cart
                                .setQuantity(line.key, line.quantity - 1)
                                .catch(() =>
                                  toast.error(
                                    "The quantity could not be updated. Please try again.",
                                  ),
                                );
                            }}
                            className="grid h-full w-9 place-items-center hover:text-primary disabled:pointer-events-none"
                          >
                            <Minus className="h-3.5 w-3.5" />
                          </button>
                          <span className="w-8 text-center text-sm" aria-label="Quantity">
                            {line.quantity}
                          </span>
                          <button
                            type="button"
                            aria-label={`Increase ${line.name} quantity`}
                            disabled={updating}
                            onClick={() => {
                              void cart
                                .setQuantity(line.key, line.quantity + 1)
                                .catch(() =>
                                  toast.error(
                                    "The quantity could not be updated. Please try again.",
                                  ),
                                );
                            }}
                            className="grid h-full w-9 place-items-center hover:text-primary disabled:pointer-events-none"
                          >
                            <Plus className="h-3.5 w-3.5" />
                          </button>
                        </div>
                        <p className="font-medium">{formatPrice(line.lineTotal)}</p>
                      </div>
                    </div>
                  </li>
                );
              })}
            </ul>
          )}
        </div>

        {cart.ready && cart.lines.length > 0 ? (
          <div
            data-mini-cart-summary
            className="shrink-0 border-t border-border bg-background px-5 py-5 sm:px-6"
          >
            <div className="flex items-center justify-between text-sm font-semibold tracking-[0.08em] uppercase">
              <span>{str(copy, "subtotal_label", "Subtotal")}</span>
              <span>{formatPrice(cart.subtotal)}</span>
            </div>
            <p className="mt-2 text-xs leading-relaxed text-muted-foreground">
              {str(copy, "shipping_message", "Shipping and taxes are confirmed at checkout.")}
            </p>
            <Button asChild size="lg" className="mt-5 w-full" onClick={cart.closeDrawer}>
              <a href={siteUrl(checkoutUrl)}>{str(copy, "checkout_label", "Checkout")}</a>
            </Button>
            <Button
              asChild
              size="lg"
              variant="outline"
              className="mt-2 w-full"
              onClick={cart.closeDrawer}
            >
              <a href={siteUrl(cartUrl)}>{str(copy, "view_bag_label", "View bag")}</a>
            </Button>
          </div>
        ) : null}
      </aside>
    </div>
  );
}
