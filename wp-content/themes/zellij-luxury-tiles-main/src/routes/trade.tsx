import { createFileRoute } from "@tanstack/react-router";

import { ContentPage } from "@/components/site/ContentPage";

export const Route = createFileRoute("/trade")({
  head: () => ({
    meta: [
      { title: "Trade Program for Architects & Designers | Ait Manos" },
      {
        name: "description",
        content:
          "Trade pricing, sample boxes and project support for architects, interior designers and contractors specifying Moroccan zellij.",
      },
      { property: "og:title", content: "Trade Program | Ait Manos" },
      { property: "og:description", content: "Trade pricing and project support for specifiers." },
    ],
  }),
  component: () => (
    <ContentPage settingsKey="trade" eyebrow="For professionals" fallbackTitle="Trade Program" />
  ),
});
