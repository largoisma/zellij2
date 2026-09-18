import { createFileRoute } from "@tanstack/react-router";

import { ContentPage } from "@/components/site/ContentPage";

export const Route = createFileRoute("/installation")({
  head: () => ({
    meta: [
      { title: "Zellij Installation Guide | Kasbah" },
      {
        name: "description",
        content:
          "How to install handmade Moroccan zellij: substrate preparation, adhesives, joint width, grouting and sealing.",
      },
      { property: "og:title", content: "Zellij Installation Guide | Kasbah" },
      { property: "og:description", content: "Substrate, adhesive, joints, grout and sealing." },
    ],
  }),
  component: () => (
    <ContentPage settingsKey="installation" eyebrow="Guide" fallbackTitle="Installation Guide" />
  ),
});
