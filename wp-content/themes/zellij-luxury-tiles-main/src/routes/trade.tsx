import { createFileRoute } from "@tanstack/react-router";

import { ContentPage } from "@/components/site/ContentPage";

export const Route = createFileRoute("/trade")({
  head: () => ({
    meta: [
      { title: "Trade Program for Architects & Designers | Kasbah" },
      {
        name: "description",
        content:
          "Trade pricing, sample boxes and project support for architects, interior designers and contractors specifying Moroccan zellij.",
      },
      { property: "og:title", content: "Trade Program | Kasbah" },
      { property: "og:description", content: "Trade pricing and project support for specifiers." },
    ],
  }),
  component: () => (
    <ContentPage settingsKey="trade" eyebrow="For professionals" fallbackTitle="Trade Program" />
  ),
});
