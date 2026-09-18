import { createFileRoute } from "@tanstack/react-router";

import { ContentPage } from "@/components/site/ContentPage";

export const Route = createFileRoute("/faq")({
  head: () => ({
    meta: [
      { title: "Zellij FAQ | Kasbah" },
      {
        name: "description",
        content:
          "Answers about ordering handmade Moroccan zellij: lead times, samples, tolerances, sealing, freight and returns.",
      },
      { property: "og:title", content: "Zellij FAQ | Kasbah" },
      { property: "og:description", content: "Common questions about ordering handmade zellij." },
    ],
  }),
  component: () => (
    <ContentPage settingsKey="faq" eyebrow="Help" fallbackTitle="Frequently Asked Questions" />
  ),
});
