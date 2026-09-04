import { createFileRoute } from "@tanstack/react-router";

import { ContentPage } from "@/components/site/ContentPage";

export const Route = createFileRoute("/returns")({
  head: () => ({
    meta: [
      { title: "Returns & Breakages | Ait Manos" },
      {
        name: "description",
        content:
          "Our returns policy for handmade Moroccan zellij, including breakage claims, overage guidance and made-to-order pieces.",
      },
      { property: "og:title", content: "Returns & Breakages | Ait Manos" },
      { property: "og:description", content: "Returns, breakage claims and overage guidance." },
    ],
  }),
  component: () => <ContentPage settingsKey="returns" eyebrow="Policy" fallbackTitle="Returns" />,
});
