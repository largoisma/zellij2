import { createFileRoute } from "@tanstack/react-router";

import { ContentPage } from "@/components/site/ContentPage";

export const Route = createFileRoute("/custom")({
  head: () => ({
    meta: [
      { title: "Custom Zellij Projects | Ait Manos" },
      {
        name: "description",
        content:
          "Commission bespoke Moroccan zellij: custom glazes, patterns, panels and fountains cut by hand in Fez for your project.",
      },
      { property: "og:title", content: "Custom Zellij Projects | Ait Manos" },
      { property: "og:description", content: "Bespoke glazes, patterns and hand-cut panels." },
    ],
  }),
  component: () => (
    <ContentPage settingsKey="custom" eyebrow="Bespoke" fallbackTitle="Custom Zellij" />
  ),
});
