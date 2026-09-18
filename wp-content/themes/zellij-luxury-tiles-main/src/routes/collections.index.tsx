import { createFileRoute } from "@tanstack/react-router";
import { useQuery } from "@tanstack/react-query";

import { CatalogHero } from "@/components/site/Catalog";
import { assetUrl } from "@/lib/assets";
import { taxonomiesQuery } from "@/lib/store";
import { siteUrl } from "@/lib/wp-api";

export const Route = createFileRoute("/collections/")({
  head: () => ({
    meta: [
      { title: "Zellij Collections | Kasbah" },
      {
        name: "description",
        content: "Explore our curated collections of handmade Moroccan zellij tiles.",
      },
      { property: "og:title", content: "Zellij Collections | Kasbah" },
      {
        property: "og:description",
        content: "Curated collections of handmade Moroccan zellij tiles.",
      },
    ],
  }),
  component: CollectionsIndex,
});

function CollectionsIndex() {
  const { data: taxonomies } = useQuery(taxonomiesQuery);
  const collections = (taxonomies ?? []).filter((t) => t.type === "collection");

  return (
    <div>
      <CatalogHero
        eyebrow="Curated"
        title="Zellij Collections"
        description="Palettes assembled by our studio — each collection pairs glazes, formats and patterns that belong together."
      />
      <div className="container-wide grid gap-8 py-14 sm:grid-cols-2 lg:py-20">
        {collections.map((c) => (
          <a
            key={c.id}
            href={siteUrl(c.url)}
            className="group relative block overflow-hidden rounded-sm"
          >
            <div className="aspect-[16/11] w-full bg-secondary">
              <img
                src={assetUrl(c.image_url, "images/insp-kitchen.jpg")}
                alt={c.image_alt || c.name}
                loading="lazy"
                width={1200}
                height={825}
                className="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
              />
            </div>
            <div className="absolute inset-0 bg-gradient-to-t from-foreground/75 via-foreground/15 to-transparent" />
            <div className="absolute inset-x-0 bottom-0 p-7 text-background">
              <h2 className="font-display text-2xl">{c.name}</h2>
              {c.description ? (
                <p className="mt-1.5 max-w-md text-sm text-background/85">{c.description}</p>
              ) : null}
              <span className="mt-4 inline-block border-b border-background/60 pb-0.5 text-[0.7rem] tracking-[0.16em] uppercase">
                Explore collection
              </span>
            </div>
          </a>
        ))}
      </div>
    </div>
  );
}
