import { createFileRoute } from "@tanstack/react-router";

import { ContentPage } from "@/components/site/ContentPage";

export const Route = createFileRoute("/care")({
  head: () => ({
    meta: [
      { title: "Zellij Care & Maintenance | Ait Manos" },
      {
        name: "description",
        content:
          "Everyday care for handmade Moroccan zellij — cleaning products to use and avoid, resealing and long-term maintenance.",
      },
      { property: "og:title", content: "Zellij Care & Maintenance | Ait Manos" },
      { property: "og:description", content: "Cleaning, resealing and long-term care." },
    ],
  }),
  component: () => <ContentPage settingsKey="care" eyebrow="Guide" fallbackTitle="Care Guide" />,
});
