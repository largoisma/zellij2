import { createFileRoute } from "@tanstack/react-router";

import { Catalog } from "@/components/site/Catalog";

type ShopSearch = { q?: string | undefined };

export const Route = createFileRoute("/shop")({
  validateSearch: (search: Record<string, unknown>): ShopSearch => ({
    q: typeof search["q"] === "string" && search["q"] ? (search["q"] as string) : undefined,
  }),
  head: () => ({
    meta: [
      { title: "Shop Handmade Moroccan Zellij Tiles | Kasbah" },
      {
        name: "description",
        content:
          "Browse handmade Moroccan zellij tiles by colour, shape, size and finish, including squares, bejmat, hexagons, star and cross, and mosaic borders.",
      },
      { property: "og:title", content: "Shop Handmade Moroccan Zellij Tiles | Kasbah" },
      {
        property: "og:description",
        content: "Handmade zellij tiles from Fez, filtered by colour, shape, size and finish.",
      },
    ],
  }),
  component: ShopPage,
});

function ShopPage() {
  const { q } = Route.useSearch();
  return (
    <Catalog
      eyebrow="The Collection"
      title={q ? `Search: ${q}` : "All Zellij"}
      description="Every tile is cut and glazed by hand in Fez. Filter by colour, shape, format and finish to find the right zellij for your project."
      searchTerm={q}
    />
  );
}
