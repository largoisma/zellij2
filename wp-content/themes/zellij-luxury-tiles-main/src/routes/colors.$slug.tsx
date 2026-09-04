import { createFileRoute } from "@tanstack/react-router";

import { TaxonomyPage } from "@/components/site/TaxonomyPage";

export const Route = createFileRoute("/colors/$slug")({
  head: ({ params }) => {
    const name = params.slug.replace(/-/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());
    return {
      meta: [
        { title: `${name} Zellij Tiles | Ait Manos` },
        {
          name: "description",
          content: `Handmade Moroccan zellij tiles in ${name.toLowerCase()} glazes. Natural shade variation, made by hand in Fez.`,
        },
        { property: "og:title", content: `${name} Zellij Tiles | Ait Manos` },
        {
          property: "og:description",
          content: `Explore our ${name.toLowerCase()} zellij glazes.`,
        },
      ],
    };
  },
  component: ColorRoute,
});

function ColorRoute() {
  const { slug } = Route.useParams();
  return <TaxonomyPage type="color" slug={slug} eyebrow="Shop by Colour" />;
}
