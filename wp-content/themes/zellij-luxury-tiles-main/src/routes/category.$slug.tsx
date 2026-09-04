import { createFileRoute } from "@tanstack/react-router";

import { TaxonomyPage } from "@/components/site/TaxonomyPage";
import { taxonomyQuery } from "@/lib/store";

export const Route = createFileRoute("/category/$slug")({
  loader: async ({ context, params }) => {
    return context.queryClient.ensureQueryData(taxonomyQuery("category", params.slug));
  },
  head: ({ loaderData, params }) => {
    const name = loaderData?.name ?? titleize(params.slug);
    return {
      meta: [
        { title: `${name} Zellij Tiles | Ait Manos` },
        {
          name: "description",
          content: `Shop handmade ${name.toLowerCase()} Moroccan zellij tiles, cut and glazed by hand in Fez and shipped worldwide.`,
        },
        { property: "og:title", content: `${name} Zellij Tiles | Ait Manos` },
        {
          property: "og:description",
          content: `Handmade ${name.toLowerCase()} zellij, made in Morocco.`,
        },
      ],
    };
  },
  component: CategoryRoute,
});

function titleize(slug: string) {
  return slug.replace(/-/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());
}

function CategoryRoute() {
  const { slug } = Route.useParams();
  return <TaxonomyPage type="category" slug={slug} eyebrow="Shop by Format" />;
}
