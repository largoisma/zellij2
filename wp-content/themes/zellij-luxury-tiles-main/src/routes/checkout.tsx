import { useState } from "react";
import { createFileRoute, Link, useNavigate } from "@tanstack/react-router";
import { toast } from "sonner";

import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { CatalogHero } from "@/components/site/Catalog";
import { useCart } from "@/lib/cart";
import { formatPrice } from "@/lib/store";
import { apiPost } from "@/lib/wp-api";

export const Route = createFileRoute("/checkout")({
  head: () => ({
    meta: [
      { title: "Checkout | Ait Manos" },
      {
        name: "description",
        content: "Complete your handmade Moroccan zellij order and receive a shipping quote.",
      },
      { property: "og:title", content: "Checkout | Ait Manos" },
      { property: "og:description", content: "Complete your zellij order." },
    ],
  }),
  component: CheckoutPage,
});

function CheckoutPage() {
  const cart = useCart();
  const navigate = useNavigate();
  const [busy, setBusy] = useState(false);

  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (cart.lines.length === 0) return;
    const form = new FormData(e.currentTarget);
    setBusy(true);

    try {
      await apiPost("orders", {
        customer_name: String(form.get("name") ?? ""),
        email: String(form.get("email") ?? ""),
        phone: String(form.get("phone") ?? ""),
        address_line1: String(form.get("address1") ?? ""),
        address_line2: String(form.get("address2") ?? ""),
        city: String(form.get("city") ?? ""),
        postal_code: String(form.get("postal") ?? ""),
        country: String(form.get("country") ?? ""),
        notes: String(form.get("notes") ?? ""),
        subtotal: cart.subtotal,
        total: cart.subtotal,
        items: cart.lines.map((line) => ({
          product_id: line.productId,
          product_name: line.name,
          variant_summary: [line.isSample ? "Sample" : null, line.variantSummary]
            .filter(Boolean)
            .join(" · "),
          unit_price: line.unitPrice,
          square_metres: line.squareMetres,
          price_per_sqm: line.pricePerSqm,
          is_sample: line.isSample,
          quantity: line.quantity,
          line_total: line.unitPrice * line.quantity,
        })),
      });
    } catch {
      setBusy(false);
      toast.error("We couldn't place your order. Please try again.");
      return;
    }
    setBusy(false);

    await cart.clear().catch(() => undefined);
    toast.success("Order received — we'll email your shipping quote shortly.");
    void navigate({ to: "/" });
  }

  return (
    <div>
      <CatalogHero
        eyebrow="Almost there"
        title="Checkout"
        description="Tell us where the zellij is going. We confirm crating and freight costs by email before taking payment."
      />
      <div className="container-wide py-12 lg:py-16">
        {cart.lines.length === 0 ? (
          <div className="py-16 text-center">
            <p className="text-muted-foreground">Your cart is empty.</p>
            <Button asChild className="mt-6">
              <Link to="/shop">Shop Zellij</Link>
            </Button>
          </div>
        ) : (
          <form onSubmit={submit} className="grid gap-12 lg:grid-cols-[1fr_20rem]">
            <div className="space-y-8">
              <fieldset className="space-y-4">
                <legend className="eyebrow mb-4">Contact</legend>
                <Field name="name" label="Full name" required />
                <div className="grid gap-4 sm:grid-cols-2">
                  <Field name="email" label="Email" type="email" required />
                  <Field name="phone" label="Phone" />
                </div>
              </fieldset>

              <fieldset className="space-y-4">
                <legend className="eyebrow mb-4">Shipping address</legend>
                <Field name="address1" label="Address" required />
                <Field name="address2" label="Apartment, suite (optional)" />
                <div className="grid gap-4 sm:grid-cols-3">
                  <Field name="city" label="City" required />
                  <Field name="postal" label="Postal code" required />
                  <Field name="country" label="Country" required />
                </div>
              </fieldset>

              <div>
                <Label htmlFor="notes">Project notes (optional)</Label>
                <Textarea id="notes" name="notes" rows={4} className="mt-2" />
              </div>
            </div>

            <aside className="surface-card h-fit rounded-sm p-6">
              <h2 className="font-display text-xl">Your order</h2>
              <ul className="mt-5 space-y-3 text-sm">
                {cart.lines.map((l) => (
                  <li key={l.key} className="flex justify-between gap-3">
                    <span className="min-w-0 text-muted-foreground">
                      {l.name} {l.squareMetres ? `· ${l.squareMetres}m²` : ""} × {l.quantity}
                    </span>
                    <span>{formatPrice(l.unitPrice * l.quantity)}</span>
                  </li>
                ))}
              </ul>
              <div className="mt-5 flex justify-between border-t border-border pt-4 text-base font-medium">
                <span>Total</span>
                <span>{formatPrice(cart.subtotal)}</span>
              </div>
              <p className="mt-3 text-xs leading-relaxed text-muted-foreground">
                Freight is quoted separately once we confirm crate size and destination.
              </p>
              <Button type="submit" className="mt-6 w-full" disabled={busy}>
                {busy ? "Placing order…" : "Place order"}
              </Button>
            </aside>
          </form>
        )}
      </div>
    </div>
  );
}

function Field({
  name,
  label,
  type = "text",
  required = false,
}: {
  name: string;
  label: string;
  type?: string;
  required?: boolean;
}) {
  return (
    <div>
      <Label htmlFor={name}>{label}</Label>
      <Input id={name} name={name} type={type} required={required} className="mt-2" />
    </div>
  );
}
