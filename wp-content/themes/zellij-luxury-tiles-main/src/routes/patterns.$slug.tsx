import { createFileRoute } from "@tanstack/react-router";

import { TaxonomyPage } from "@/components/site/TaxonomyPage";

export const Route = createFileRoute("/patterns/$slug")({
  head: ({ params }) => {
    const name = params.slug.replace(/-/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());
    return {
      meta: [
        { title: `${name} Zellij Pattern | Ait Manos` },
        {
          name: "description",
          content: `Traditional ${name.toLowerCase()} zellij patterns, hand-cut and assembled by Moroccan maalems.`,
        },
        { property: "og:title", content: `${name} Zellij Pattern | Ait Manos` },
        {
          property: "og:description",
          content: `Hand-assembled ${name.toLowerCase()} zellij patterns.`,
        },
      ],
    };
  },
  component: PatternRoute,
});

function PatternRoute() {
  const { slug } = Route.useParams();
  return <TaxonomyPage type="pattern" slug={slug} eyebrow="Shop by Pattern" />;
}
