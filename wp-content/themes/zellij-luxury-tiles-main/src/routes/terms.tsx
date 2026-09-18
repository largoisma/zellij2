import { createFileRoute } from "@tanstack/react-router";

import { ContentPage } from "@/components/site/ContentPage";

export const Route = createFileRoute("/terms")({
  head: () => ({
    meta: [
      { title: "Terms & Conditions | Kasbah" },
      {
        name: "description",
        content: "Terms of sale for handmade Moroccan zellij orders, samples and custom projects.",
      },
      { property: "og:title", content: "Terms & Conditions | Kasbah" },
      { property: "og:description", content: "Terms of sale for zellij orders." },
    ],
  }),
  component: () => (
    <ContentPage settingsKey="terms" eyebrow="Legal" fallbackTitle="Terms & Conditions" />
  ),
});
