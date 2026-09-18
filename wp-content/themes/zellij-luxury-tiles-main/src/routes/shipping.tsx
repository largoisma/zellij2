import { createFileRoute } from "@tanstack/react-router";

import { ContentPage } from "@/components/site/ContentPage";

export const Route = createFileRoute("/shipping")({
  head: () => ({
    meta: [
      { title: "Shipping Zellij Worldwide | Kasbah" },
      {
        name: "description",
        content:
          "How we crate and ship handmade Moroccan zellij to Europe, the UK, North America and beyond, with lead times and freight guidance.",
      },
      { property: "og:title", content: "Shipping Zellij Worldwide | Kasbah" },
      { property: "og:description", content: "Crating, lead times and worldwide freight." },
    ],
  }),
  component: () => (
    <ContentPage settingsKey="shipping" eyebrow="Logistics" fallbackTitle="Shipping" />
  ),
});
