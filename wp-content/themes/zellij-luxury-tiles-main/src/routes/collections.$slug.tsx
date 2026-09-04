import { createFileRoute } from "@tanstack/react-router";

import { TaxonomyPage } from "@/components/site/TaxonomyPage";
import { taxonomyQuery } from "@/lib/store";

export const Route = createFileRoute("/collections/$slug")({
  loader: async ({ context, params }) => {
    return context.queryClient.ensureQueryData(taxonomyQuery("collection", params.slug));
  },
  head: ({ loaderData, params }) => {
    const name =
      loaderData?.name ?? params.slug.replace(/-/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());
    return {
      meta: [
        { title: `${name} Collection | Ait Manos` },
        {
          name: "description",
          content: `The ${name} zellij collection — curated handmade Moroccan tiles for floors, walls, kitchens and hammams.`,
        },
        { property: "og:title", content: `${name} Collection | Ait Manos` },
        { property: "og:description", content: `Curated handmade zellij: the ${name} collection.` },
      ],
    };
  },
  component: CollectionRoute,
});

function CollectionRoute() {
  const { slug } = Route.useParams();
  return <TaxonomyPage type="collection" slug={slug} eyebrow="Collection" />;
}
