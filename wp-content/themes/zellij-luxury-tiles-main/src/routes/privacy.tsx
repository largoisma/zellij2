import { createFileRoute } from "@tanstack/react-router";

import { ContentPage } from "@/components/site/ContentPage";

export const Route = createFileRoute("/privacy")({
  head: () => ({
    meta: [
      { title: "Privacy Policy | Kasbah" },
      {
        name: "description",
        content: "How Kasbah collects, stores and uses customer data for orders and enquiries.",
      },
      { property: "og:title", content: "Privacy Policy | Kasbah" },
      { property: "og:description", content: "How we handle your data." },
    ],
  }),
  component: () => (
    <ContentPage settingsKey="privacy" eyebrow="Legal" fallbackTitle="Privacy Policy" />
  ),
});
