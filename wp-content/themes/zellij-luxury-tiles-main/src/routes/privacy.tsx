import { createFileRoute } from "@tanstack/react-router";

import { ContentPage } from "@/components/site/ContentPage";

export const Route = createFileRoute("/privacy")({
  head: () => ({
    meta: [
      { title: "Privacy Policy | Ait Manos" },
      {
        name: "description",
        content: "How Ait Manos collects, stores and uses customer data for orders and enquiries.",
      },
      { property: "og:title", content: "Privacy Policy | Ait Manos" },
      { property: "og:description", content: "How we handle your data." },
    ],
  }),
  component: () => <ContentPage settingsKey="privacy" eyebrow="Legal" fallbackTitle="Privacy Policy" />,
});
