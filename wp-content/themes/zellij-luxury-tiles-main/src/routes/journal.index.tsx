import { createFileRoute, Link } from "@tanstack/react-router";
import { useQuery } from "@tanstack/react-query";

import { CatalogHero } from "@/components/site/Catalog";
import { assetUrl } from "@/lib/assets";
import { postsQuery } from "@/lib/store";

export const Route = createFileRoute("/journal/")({
  head: () => ({
    meta: [
      { title: "The Zellij Journal | Ait Manos" },
      {
        name: "description",
        content:
          "Notes on Moroccan zellij: choosing colours, installation, maintenance, craftsmanship and interior trends.",
      },
      { property: "og:title", content: "The Zellij Journal | Ait Manos" },
      { property: "og:description", content: "Notes on zellij design, craft and installation." },
    ],
  }),
  component: JournalIndex,
});

function JournalIndex() {
  const { data: posts } = useQuery(postsQuery);
  const published = (posts ?? []).filter((p) => p.published);

  return (
    <div>
      <CatalogHero
        eyebrow="Journal"
        title="Notes from the atelier"
        description="Design inspiration, installation know-how and the craft behind Moroccan zellij."
      />
      <div className="container-wide grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-3 lg:py-20">
        {published.map((post) => (
          <article key={post.id}>
            <Link
              to="/journal/$slug"
              params={{ slug: post.slug }}
              className="group block overflow-hidden rounded-sm bg-secondary"
            >
              <img
                src={assetUrl(post.cover_url, "images/craft-cutting.jpg")}
                alt={post.cover_alt || post.title}
                loading="lazy"
                width={900}
                height={600}
                className="aspect-[3/2] w-full object-cover transition-transform duration-700 group-hover:scale-105"
              />
            </Link>
            <p className="eyebrow mt-5">{post.category ?? "Journal"}</p>
            <h2 className="mt-2 font-display text-xl leading-snug">
              <Link
                to="/journal/$slug"
                params={{ slug: post.slug }}
                className="transition-colors hover:text-primary"
              >
                {post.title}
              </Link>
            </h2>
            {post.excerpt ? (
              <p className="mt-2 text-sm leading-relaxed text-muted-foreground">{post.excerpt}</p>
            ) : null}
          </article>
        ))}
      </div>
    </div>
  );
}
