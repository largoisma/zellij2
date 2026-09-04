import { createFileRoute, Link } from "@tanstack/react-router";

import { CatalogHero } from "@/components/site/Catalog";

export const Route = createFileRoute("/account")({
  head: () => ({
    meta: [
      { title: "Your Account | Ait Manos" },
      {
        name: "description",
        content: "Access your Ait Manos orders, samples and saved zellij tiles.",
      },
      { property: "og:title", content: "Your Account | Ait Manos" },
      { property: "og:description", content: "Orders, samples and saved tiles." },
      { name: "robots", content: "noindex" },
    ],
  }),
  component: AccountPage,
});

function AccountPage() {
  return (
    <div>
      <CatalogHero
        eyebrow="Account"
        title="Your account"
        description="Order tracking and saved tiles are coming soon. In the meantime our studio can look up any order for you."
      />
      <div className="container-wide max-w-2xl py-14 text-sm text-muted-foreground lg:py-20">
        <p>
          Need an update on an order or sample box? Email us from the{" "}
          <Link to="/contact" className="text-primary underline-offset-4 hover:underline">
            contact page
          </Link>{" "}
          with your order reference and we'll respond within one business day.
        </p>
      </div>
    </div>
  );
}
